<?php

namespace Tests\Feature\Finance;

use App\Actions\Debts\RegisterDebtPaymentAction;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C6.3 — pedidos realmente concorrentes (dois processos, duas ligações) sobre a mesma dívida.
 *
 * Só corre em MySQL/MariaDB: o SQLite em memória não partilha dados entre processos nem
 * implementa SELECT ... FOR UPDATE. Os dados têm de estar confirmados (sem a transacção do
 * RefreshDatabase) porque cada processo filho abre a sua própria ligação; o esquema é recriado
 * antes e depois, e só numa base cujo nome indica ser descartável de testes.
 */
class DebtPaymentConcurrencyTest extends TestCase
{
    use BuildsTwoTenantSales;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Requer MySQL/MariaDB (locks entre ligações).');
        }
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Requer a extensão pcntl.');
        }
        $this->assertDisposableDatabase();
        $this->artisan('migrate:fresh')->assertSuccessful();

        $this->setUpTwoTenants();
        $this->dir = sys_get_temp_dir() . '/zbiz-c6-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        if (isset($this->dir) && is_dir($this->dir)) {
            array_map('unlink', glob($this->dir . '/*') ?: []);
            rmdir($this->dir);
            // Deixa o esquema limpo para os testes seguintes (que usam RefreshDatabase).
            $this->artisan('migrate:fresh')->assertSuccessful();
        }
        parent::tearDown();
    }

    private function assertDisposableDatabase(): void
    {
        $database = (string) DB::connection()->getDatabaseName();
        if (! app()->environment('testing') || ! str_contains($database, 'test')) {
            $this->fail("Recusado: '{$database}' não é uma base de testes descartável.");
        }
    }

    private function makeDebt(): Debt
    {
        return Debt::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'debt_type' => 'money',
            'customer_name' => 'Cliente concorrente', 'original_amount' => '100.00', 'remaining_amount' => '100.00',
            'debt_date' => now()->toDateString(), 'due_date' => now()->addMonth()->toDateString(),
            'status' => 'active', 'description' => 'Teste de concorrência',
        ]);
    }

    /**
     * Lança um processo por pedido, todos arrancam ao mesmo tempo (barreira em ficheiro).
     *
     * @param  array<int, array{amount: string, key: ?string}>  $requests
     * @return array<int, string>  resultado de cada processo: ok:<id>[:replay] | rejected:<campo> | error:<msg>
     */
    private function runConcurrently(Debt $debt, array $requests): array
    {
        DB::disconnect(); // os filhos não podem herdar o socket do processo pai
        $go = $this->dir . '/go';
        $pids = [];

        foreach ($requests as $i => $request) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                $this->fail('pcntl_fork falhou');
            }
            if ($pid === 0) {
                $out = $this->dir . "/r{$i}";
                try {
                    DB::purge();
                    $this->useTenant($this->tenantA, $this->branchA);
                    while (! file_exists($go)) {
                        usleep(1000);
                    }
                    $payment = app(RegisterDebtPaymentAction::class)->execute(
                        Debt::withoutGlobalScopes()->findOrFail($debt->id),
                        ['amount' => $request['amount'], 'payment_method' => 'cash', 'payment_date' => now()->toDateString()],
                        $this->managerA->id,
                        false,
                        $request['key'],
                    );
                    file_put_contents($out, 'ok:' . $payment->id . ($payment->wasReplayed ? ':replay' : ''));
                } catch (ValidationException $e) {
                    file_put_contents($out, 'rejected:' . implode(',', array_keys($e->errors())));
                } catch (\Throwable $e) {
                    file_put_contents($out, 'error:' . get_class($e) . ' ' . $e->getMessage());
                }
                // Termina sem correr os destrutores nem os handlers de shutdown do PHPUnit.
                posix_kill(posix_getpid(), SIGKILL);
            }
            $pids[] = $pid;
        }

        usleep(200000);
        touch($go);
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }
        DB::reconnect();

        $results = [];
        foreach (array_keys($requests) as $i) {
            $results[$i] = (string) @file_get_contents($this->dir . "/r{$i}");
        }

        return $results;
    }

    private function receiptCount(Debt $debt): int
    {
        return FinancialTransaction::withoutGlobalScopes()
            ->where('reference_type', DebtPayment::class)
            ->whereIn('reference_id', DebtPayment::where('debt_id', $debt->id)->pluck('id'))
            ->count();
    }

    public function test_two_concurrent_requests_with_same_key_create_one_payment(): void
    {
        $debt = $this->makeDebt();

        $results = $this->runConcurrently($debt, [
            ['amount' => '40.00', 'key' => 'dup-click'],
            ['amount' => '40.00', 'key' => 'dup-click'],
            ['amount' => '40.00', 'key' => 'dup-click'],
        ]);

        foreach ($results as $r) {
            $this->assertStringStartsWith('ok:', $r, implode(' | ', $results));
        }
        $this->assertCount(1, array_unique(array_map(fn ($r) => explode(':', $r)[1], $results)), 'todos devolvem o mesmo pagamento');
        $this->assertSame(1, DebtPayment::where('debt_id', $debt->id)->count());
        $this->assertSame(1, $this->receiptCount($debt));
        $this->assertSame('40.00', $this->balance($this->cashA));
        $this->assertEquals(60.00, (float) $debt->fresh()->remaining_amount);
    }

    public function test_two_concurrent_full_payments_with_different_keys_cannot_overpay(): void
    {
        $debt = $this->makeDebt();

        $results = $this->runConcurrently($debt, [
            ['amount' => '100.00', 'key' => 'caixa-1'],
            ['amount' => '100.00', 'key' => 'caixa-2'],
        ]);

        sort($results);
        $this->assertStringStartsWith('ok:', $results[0], implode(' | ', $results));
        $this->assertSame('rejected:amount', $results[1], implode(' | ', $results));
        $this->assertSame(1, DebtPayment::where('debt_id', $debt->id)->count());
        $this->assertSame(1, $this->receiptCount($debt));
        $this->assertSame('100.00', $this->balance($this->cashA));
        $this->assertSame('paid', $debt->fresh()->status);
        $this->assertEquals(0.00, (float) $debt->fresh()->remaining_amount);
    }
}
