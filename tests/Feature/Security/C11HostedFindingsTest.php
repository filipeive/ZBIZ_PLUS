<?php

namespace Tests\Feature\Security;

use App\Models\OfflineSyncAttempt;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\TemporaryPassword;
use App\Models\User;
use App\Services\Backups\TenantScopedDumper;
use App\Support\Errors\PublicError;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C11 §9: correcções dos achados da validação no ambiente hospedado (P2, P5, N2, N3, P3-restauro).
 */
class C11HostedFindingsTest extends TestCase
{
    use RefreshDatabase;
    use BuildsSecurityTenants;

    private const MASTER = 'c11-s9-master-token-000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        config(['services.sync.token' => self::MASTER]);
    }

    // ------------------------------------------------------------ P2: mensagens internas

    public function test_public_error_hides_database_and_php_internals(): void
    {
        $sql = new QueryException('mysql', 'insert into `sales` (`subtotal`) values (?)', [1], new \PDOException('SQLSTATE[22003]: Out of range'));
        $msg = PublicError::message($sql);
        $this->assertStringNotContainsString('SQLSTATE', $msg);
        $this->assertStringNotContainsString('insert into', $msg);
        $this->assertMatchesRegularExpression('/\(ref: [A-Z0-9]{8}\)$/', $msg);

        $this->assertStringContainsString('(ref:', PublicError::message(new \TypeError('Argument #1 must be of type callable')));
        $this->assertStringContainsString('(ref:', PublicError::message(new \RuntimeException('Falha em /home2/x/app/Foo.php linha 3')));
        $this->assertSame('Stock insuficiente para «X».', PublicError::message(new \DomainException('Stock insuficiente para «X».')));
    }

    // ------------------------------------------------------------ N3: valores do ingest

    private function sku(): Product
    {
        return Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'name' => 'Produto S9', 'sku' => 'S9-SKU-1', 'type' => 'product',
            'purchase_price' => 10, 'selling_price' => 100, 'stock_quantity' => 10, 'is_active' => true,
        ]);
    }

    private function ingest(array $sale)
    {
        return $this->withHeader('X-Sync-Token', self::MASTER)->postJson('/api/sync/ingest', [
            'tenant_id' => $this->tenantA->id, 'tenant_slug' => $this->tenantA->slug, 'sales' => [$sale],
        ]);
    }

    public function test_ingest_rejects_out_of_range_values_without_sql_details(): void
    {
        $this->sku();
        $res = $this->ingest([
            'offline_id' => 'off-s9-range', 'branch_id' => $this->branchA->id,
            'subtotal' => 1e16, 'total_amount' => 1e16, 'amount_paid' => 1e16,
            'items' => [['product_sku' => 'S9-SKU-1', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertOk();

        $row = $res->json('sales_results.0');
        $this->assertSame(['error', 'invalid_values'], [$row['status'], $row['code']]);
        $this->assertStringNotContainsString('SQLSTATE', json_encode($res->json()));
        $this->assertStringContainsString('subtotal', $row['error']);
        $this->assertSame(0, Sale::withoutGlobalScopes()->where('offline_id', 'off-s9-range')->count());
    }

    public function test_ingest_flags_declared_totals_that_differ_from_lines_for_review(): void
    {
        $this->sku();
        $res = $this->ingest([
            'offline_id' => 'off-s9-mismatch', 'branch_id' => $this->branchA->id,
            'subtotal' => 5, 'total_amount' => 5, 'amount_paid' => 5,
            'items' => [['product_sku' => 'S9-SKU-1', 'quantity' => 2, 'unit_price' => 100]],
        ])->assertOk();

        $this->assertSame('created', $res->json('sales_results.0.status'));
        $attempt = OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-s9-mismatch')->sole();
        $this->assertFalse($attempt->reviewed);
        $this->assertSame(['declared' => 5, 'items' => 200], $attempt->errors['totals_mismatch']);
    }

    // ------------------------------------------------------------ P5: reposição web de password

    public function test_web_password_reset_works_and_forces_change_on_login(): void
    {
        $cashierRole = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);
        $cashier = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'role_id' => $cashierRole->id,
            'name' => 'Caixa S9', 'email' => 'caixa@s9.invalid', 'password' => Hash::make('antiga-s9-password'), 'is_active' => true,
        ]);
        $token = $cashier->createToken('s9')->plainTextToken;

        $res = $this->actAsTenantUser($this->adminA)->postJson("/users/{$cashier->id}/reset-password")->assertOk();
        $temporary = $res->json('password');
        $this->assertNotEmpty($temporary);

        $record = TemporaryPassword::where('user_id', $cashier->id)->sole();
        $this->assertTrue(Hash::check($temporary, $record->password_hash));
        $this->assertArrayNotHasKey('password', $record->toArray(), 'hash nunca serializado');
        $this->assertTrue($cashier->fresh()->hasActiveTemporaryPassword());
        $this->assertTrue(Hash::check($temporary, $cashier->fresh()->password));
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $cashier->id)->count(), 'tokens revogados');
        $this->assertNotEmpty($token);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/login', ['email' => 'caixa@s9.invalid', 'password' => $temporary])
            ->assertRedirect(route('password.change'));
        $this->assertTrue($cashier->fresh()->hasActiveTemporaryPassword(), 'continua activa até à troca');
        $this->get('/dashboard')->assertRedirect(route('password.change'));
    }

    // ------------------------------------------------------------ N2: TTL por created_at

    public function test_token_older_than_ttl_is_refused_even_with_future_expiry(): void
    {
        $plain = $this->adminA->createToken('s9')->plainTextToken;
        $id = (int) explode('|', $plain)[0];

        $this->withToken($plain)->getJson('/api/v1/auth/tokens')->assertOk();

        DB::table('personal_access_tokens')->where('id', $id)->update([
            'expires_at' => now()->addDay(),
            'last_used_at' => now(),
            'created_at' => now()->subMinutes((int) config('sanctum.token_ttl_minutes') + 1),
        ]);
        $this->app['auth']->forgetGuards();

        $this->withToken($plain)->getJson('/api/v1/auth/tokens')->assertUnauthorized();
    }

    // ------------------------------------------------------------ P3: exportação da empresa restaurável

    public function test_tenant_scoped_export_restores_into_an_empty_database_with_only_that_tenant(): void
    {
        $path = tempnam(sys_get_temp_dir(), 's9dump');
        app(TenantScopedDumper::class)->dump($this->tenantA, $path);

        $driver = DB::connection()->getDriverName();
        $restoreDb = null;
        if ($driver === 'sqlite') {
            $db = tempnam(sys_get_temp_dir(), 's9restore');
            $pdo = new \PDO('sqlite:' . $db);
        } else {
            // MySQL/MariaDB: base de dados temporária, numa ligação própria (o DDL não toca na
            // transacção do RefreshDatabase), eliminada no fim.
            $cfg = config('database.connections.' . config('database.default'));
            $dsn = !empty($cfg['unix_socket'])
                ? "mysql:unix_socket={$cfg['unix_socket']};charset=utf8mb4"
                : "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4";
            $pdo = new \PDO($dsn, $cfg['username'], $cfg['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $restoreDb = $cfg['database'] . '_s9_restore';
            $pdo->exec("DROP DATABASE IF EXISTS `{$restoreDb}`");
            $pdo->exec("CREATE DATABASE `{$restoreDb}`");
            $pdo->exec("USE `{$restoreDb}`");
        }
        $pdo->exec((string) file_get_contents($path));

        $this->assertSame([(string) $this->tenantA->id], array_map('strval', $pdo->query('select id from tenants')->fetchAll(\PDO::FETCH_COLUMN)));
        $emails = $pdo->query('select email from users order by email')->fetchAll(\PDO::FETCH_COLUMN);
        $this->assertContains($this->adminA->email, $emails);
        $this->assertNotContains($this->adminB->email, $emails);
        $this->assertNotContains($this->superAdmin->email, $emails);
        $this->assertSame(0, (int) $pdo->query('select count(*) from personal_access_tokens')->fetchColumn());
        $this->assertGreaterThan(0, (int) $pdo->query('select count(*) from migrations')->fetchColumn());

        @unlink($path);
        if ($restoreDb !== null) {
            $pdo->exec("DROP DATABASE IF EXISTS `{$restoreDb}`");
        } else {
            @unlink($db);
        }
    }
}
