<?php

namespace Tests\Concurrency;

use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Role;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\StockReview;
use App\Models\UserActivity;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C12-B: prova de concorrência real das vendas offline (processos paralelos com pcntl_fork,
 * InnoDB, dados confirmados — sem a transacção do RefreshDatabase, que esconderia os bloqueios).
 *
 * Fora das suites por omissão. Só corre contra uma base MySQL/MariaDB DESCARTÁVEL, nomeada
 * explicitamente, porque recria o esquema (migrate:fresh) no início de cada teste:
 *
 *   ZBIZ_CONCURRENCY_DB=<base_descartavel> php vendor/bin/phpunit \
 *       --configuration=<phpunit com DB_DATABASE=<base_descartavel>> tests/Concurrency
 *
 * Nunca apontar para a base de desenvolvimento nem para uma base com dados.
 */
class C12BOfflineConcurrencyTest extends TestCase
{
    use BuildsTwoTenantSales;

    protected function setUp(): void
    {
        parent::setUp();
        $target = (string) getenv('ZBIZ_CONCURRENCY_DB');
        if ($target === '' || ! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            || DB::connection()->getDatabaseName() !== $target || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Prova de concorrência: exige ZBIZ_CONCURRENCY_DB igual à base MySQL/MariaDB descartável em uso e pcntl.');
        }
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]); // só a base descartável nomeada
        $this->setUpTwoTenants();
    }

    /** Lança $n filhos que arrancam ao mesmo tempo; devolve os códigos HTTP. */
    private function race(int $n, callable $work): array
    {
        DB::disconnect();
        $start = microtime(true) + 1.5;
        $dir = sys_get_temp_dir() . '/c12b-race-' . getmypid() . '-' . uniqid();
        mkdir($dir);
        $pids = [];
        for ($i = 0; $i < $n; $i++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                while (microtime(true) < $start) { usleep(200); }
                try { $code = $work($i); } catch (\Throwable $e) { $code = 'EXC:' . get_class($e) . ':' . $e->getMessage(); }
                file_put_contents("$dir/$i", (string) $code);
                posix_kill(getmypid(), SIGKILL); // sai sem o tearDown do PHPUnit
            }
            $pids[] = $pid;
        }
        foreach ($pids as $pid) { pcntl_waitpid($pid, $status); }
        DB::purge();
        $codes = [];
        for ($i = 0; $i < $n; $i++) { $codes[$i] = @file_get_contents("$dir/$i"); }

        return $codes;
    }

    private function syncSale(int $qty, string $offlineId)
    {
        $this->actingAs($this->cashierA);
        $this->useTenant($this->tenantA, $this->branchA);

        return $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posSale($this->productA, 100.00, $qty, ['offline_id' => $offlineId]),
        ]])->getStatusCode();
    }

    private function report(string $label, array $data): void
    {
        fwrite(STDERR, "\n[$label] " . json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    public function test_parallel_offline_syncs_never_oversell_and_flag_the_shortfall(): void
    {
        $n = 8;  // 8 vendas offline de 10 un. com stock 50
        $codes = $this->race($n, fn ($i) => $this->syncSale(10, "conc-over-$i"));

        $sales = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('offline_id', 'like', 'conc-over-%')->get();
        $out = (int) StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->where('movement_type', 'out')->sum('quantity');
        $reviews = StockReview::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->get();
        $global = (int) Product::withoutGlobalScopes()->whereKey($this->productA->id)->value('stock_quantity');
        $branch = (float) ProductBranch::withoutGlobalScopes()->where('product_id', $this->productA->id)->where('branch_id', $this->branchA->id)->value('stock_quantity');
        $tx = FinancialTransaction::withoutGlobalScopes()->where('reference_type', Sale::class)->whereIn('reference_id', $sales->pluck('id'))->count();
        $this->report('oversell', compact('codes', 'global', 'branch', 'out', 'tx') + ['sales' => $sales->count(), 'reviews' => $reviews->count(), 'shortfall' => (int) $reviews->sum('shortfall_quantity'), 'pending_sales' => $sales->where('stock_review_status', 'pending')->count()]);

        $this->assertSame(array_fill(0, $n, '200'), $codes);
        $this->assertCount($n, $sales);
        $this->assertSame(0, $global);
        $this->assertSame(0.0, $branch);
        $this->assertSame(50, $out);
        $this->assertSame(30, (int) $reviews->sum('shortfall_quantity'));
        $this->assertSame($n, $tx);
        foreach ($reviews as $r) {
            $this->assertSame((int) $r->quantity_sold, (int) $r->quantity_deducted + (int) $r->shortfall_quantity);
        }
        $this->assertSame($reviews->count(), $sales->where('stock_review_status', 'pending')->count());
    }

    public function test_the_same_offline_sale_synced_in_parallel_is_recorded_once(): void
    {
        $n = 6;  // o mesmo offline_id (60 un., stock 50) enviado por 6 pedidos em simultâneo
        $codes = $this->race($n, fn ($i) => $this->syncSale(60, 'conc-same'));

        $sales = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('offline_id', 'conc-same')->get();
        $moves = StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->get();
        $reviews = StockReview::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->get();
        $tx = FinancialTransaction::withoutGlobalScopes()->where('reference_type', Sale::class)->whereIn('reference_id', $sales->pluck('id'))->count();
        $global = (int) Product::withoutGlobalScopes()->whereKey($this->productA->id)->value('stock_quantity');
        $this->report('same-id', compact('codes', 'global', 'tx') + ['sales' => $sales->count(), 'moves' => $moves->count(), 'out' => (int) $moves->sum('quantity'), 'reviews' => $reviews->count()]);

        $this->assertNotContains(false, $codes);
        foreach ($codes as $c) { $this->assertStringStartsNotWith('EXC', (string) $c); $this->assertNotSame('500', $c); }
        $this->assertCount(1, $sales);
        $this->assertCount(1, $moves);
        $this->assertSame(50, (int) $moves->sum('quantity'));
        $this->assertCount(1, $reviews);
        $this->assertSame(10, (int) $reviews->first()->shortfall_quantity);
        $this->assertSame(1, $tx);
        $this->assertSame(0, $global);
    }

    public function test_parallel_resolutions_of_one_review_apply_once(): void
    {
        $this->assertSame(200, $this->syncSale(60, 'conc-resolve'));
        $review = StockReview::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $before = StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count();

        $n = 5;
        $codes = $this->race($n, function ($i) use ($review) {
            $this->actingAs($this->managerA);
            $this->useTenant($this->tenantA, $this->branchA);

            return $this->postJson("/stock-reviews/{$review->id}/resolve", [
                'resolution' => StockReview::RESOLUTION_MISSING_ENTRY,
                'reason' => "Entrada de fornecedor não registada (pedido $i)",
            ])->getStatusCode();
        });

        $after = StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count();
        $audit = UserActivity::withoutGlobalScopes()->where('action', 'stock_review_resolved')->where('model_id', $review->id)->count();
        $global = (int) Product::withoutGlobalScopes()->whereKey($this->productA->id)->value('stock_quantity');
        $fresh = $review->fresh();
        $this->report('resolve', compact('codes', 'before', 'after', 'audit', 'global') + ['status' => $fresh->status]);

        $counts = array_count_values($codes);
        $this->assertSame(1, $counts['200'] ?? 0);
        $this->assertSame($n - 1, $counts['409'] ?? 0);
        $this->assertSame($before + 2, $after);
        $this->assertSame(1, $audit);
        $this->assertSame(0, $global);
        $this->assertSame('resolved', $fresh->status);
    }
}
