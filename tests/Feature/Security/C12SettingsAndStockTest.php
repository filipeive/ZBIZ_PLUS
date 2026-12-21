<?php

namespace Tests\Feature\Security;

use App\Exceptions\InsufficientStockException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C12 §1–§2: configuração de stock negativo (por empresa, auditada, sem recurso à empresa 1 nem a
 * definições globais) e redução de stock atómica (sem stock negativo, também entre pedidos concorrentes).
 */
class C12SettingsAndStockTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $this->adminA = $this->makeTenantUser($this->tenantA, $this->branchA, $adminRole, 'admin.a@c12.test', $this->cashA);
    }

    private function settingsPayload(array $extra = []): array
    {
        return array_merge(['company_name' => 'Empresa A', 'business_type' => 'retail', 'tax_rate' => 16], $extra);
    }

    private function negativeAllowed(Tenant $tenant): ?string
    {
        $settings = Tenant::withoutGlobalScopes()->whereKey($tenant->id)->value('settings');
        $settings = is_array($settings) ? $settings : (json_decode((string) $settings, true) ?: []);

        return isset($settings['allow_negative_stock']) ? (string) $settings['allow_negative_stock'] : null;
    }

    private function superAdmin(): User
    {
        return User::create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Plataforma', 'email' => 'owner@c12.invalid', 'password' => Hash::make('owner-c12'), 'is_active' => true,
        ]);
    }

    // ------------------------------------------------------------ §1 configuração

    public function test_settings_page_offers_the_negative_stock_toggle(): void
    {
        $this->actingAs($this->adminA)->get('/settings')->assertOk()->assertSee('name="allow_negative_stock"', false);
    }

    public function test_admin_toggles_negative_stock_for_own_tenant_only_and_it_is_audited(): void
    {
        $this->actingAs($this->adminA)->post('/settings', $this->settingsPayload(['allow_negative_stock' => '1']))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame('1', $this->negativeAllowed($this->tenantA));
        $this->assertNull($this->negativeAllowed($this->tenantB));
        $this->assertSame(1, UserActivity::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)
            ->where('action', 'inventory_policy_change')->count());

        // A regra passa a valer nas saídas de stock da empresa A, e só nela.
        $this->productA->updateStock(60, 'out');
        $this->assertSame(-10, (int) $this->productA->fresh()->stock_quantity);
        $this->expectException(InsufficientStockException::class);
        $this->productB->updateStock(60, 'out');
    }

    public function test_saving_settings_without_the_toggle_blocks_negative_stock_again(): void
    {
        $this->actingAs($this->adminA)->post('/settings', $this->settingsPayload(['allow_negative_stock' => '1']));
        $this->actingAs($this->adminA)->post('/settings', $this->settingsPayload())->assertSessionHas('success');

        $this->assertSame('0', $this->negativeAllowed($this->tenantA));
        $this->assertSame(2, UserActivity::withoutGlobalScopes()->where('action', 'inventory_policy_change')->count());
    }

    public function test_super_admin_without_tenant_context_cannot_write_settings_of_any_tenant(): void
    {
        $this->useTenant(null);
        $before = Tenant::withoutGlobalScopes()->orderBy('id')->pluck('settings', 'id')->all();
        $settingsBefore = Setting::withoutGlobalScopes()->count();

        $owner = $this->superAdmin();
        $this->actingAs($owner)->post('/settings', $this->settingsPayload(['allow_negative_stock' => '1', 'company_name' => 'Sequestrada']))
            ->assertSessionHas('error');
        $this->actingAs($owner)->postJson('/admin/settings', ['company_name' => 'Sequestrada'])
            ->assertStatus(422);

        $this->assertSame($before, Tenant::withoutGlobalScopes()->orderBy('id')->pluck('settings', 'id')->all());
        $this->assertSame($settingsBefore, Setting::withoutGlobalScopes()->count());
        $this->assertSame(0, Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'company_name')->count());
    }

    public function test_non_admin_cannot_change_the_inventory_policy(): void
    {
        $this->actingAs($this->cashierA)->post('/settings', $this->settingsPayload(['allow_negative_stock' => '1']))
            ->assertRedirect()->assertSessionHasErrors();

        $this->assertNull($this->negativeAllowed($this->tenantA));
    }

    public function test_admin_controller_no_longer_sends_exception_text_to_the_client(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/AdminController.php'));
        preg_match_all('/^.*getMessage\(\).*$/m', $source, $lines);

        foreach ($lines[0] as $line) {
            $this->assertMatchesRegularExpression('/Log::(error|warning|info)/', $line, 'getMessage() fora de um registo de log: ' . trim($line));
        }
    }

    // ------------------------------------------------------------ §2 stock negativo

    public function test_stale_model_cannot_take_stock_below_zero(): void
    {
        // Simula dois pedidos concorrentes: este modelo ainda "vê" 50 unidades, mas outro pedido
        // já deixou apenas 3. A redução condicional na base de dados é a fonte de verdade.
        $stale = Product::withoutGlobalScopes()->findOrFail($this->productA->id);
        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['stock_quantity' => 3]);

        try {
            $stale->updateStock(5, 'out');
            $this->fail('Era esperada InsufficientStockException.');
        } catch (InsufficientStockException $e) {
            $this->assertEquals(3, $e->available); // 2.3: available é float (decimal:3)
        }

        $this->assertSame(3, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());

        $stale->updateStock(3, 'out');
        $this->assertSame(0, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(0, (int) $stale->stock_quantity);
        $this->assertFalse($stale->isDirty('stock_quantity'));
    }

    public function test_server_wide_flag_allows_negative_stock_for_every_tenant(): void
    {
        config(['inventory.allow_negative_stock' => true]);

        $this->productB->updateStock(51, 'out');

        $this->assertSame(-1, (int) $this->productB->fresh()->stock_quantity);
    }

    public function test_manual_stock_out_above_available_is_refused_without_a_movement(): void
    {
        $this->actingAs($this->adminA)->post('/stock-movements', [
            'product_id' => $this->productA->id, 'movement_type' => 'out', 'quantity' => 51,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(50, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());

        $this->actingAs($this->adminA)->post('/stock-movements', [
            'product_id' => $this->productA->id, 'movement_type' => 'out', 'quantity' => 50,
        ])->assertRedirect(route('stock-movements.index'));
        $this->assertSame(0, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());
    }

    public function test_deleting_a_purchase_whose_stock_was_sold_is_refused_atomically(): void
    {
        $category = ExpenseCategory::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'name' => 'Compras C12']);
        $expense = Expense::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'user_id' => $this->adminA->id,
            'expense_category_id' => $category->id, 'financial_account_id' => $this->cashA->id, 'payment_method' => 'cash',
            'description' => 'Compra de 20 unidades', 'amount' => 200, 'expense_date' => now()->toDateString(),
            'product_id' => $this->productA->id, 'quantity' => 20,
        ]);
        // Restam 10 unidades: reverter a entrada de 20 deixaria o stock em −10.
        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['stock_quantity' => 10]);

        $this->actingAs($this->adminA)->delete("/expenses/{$expense->id}")->assertSessionHas('error');

        $this->assertNotNull(Expense::withoutGlobalScopes()->find($expense->id));
        $this->assertSame(10, (int) $this->productA->fresh()->stock_quantity);
    }

    public function test_concurrent_style_double_spend_on_the_same_row_leaves_stock_at_zero(): void
    {
        // Duas saídas de 30 com 50 em stock, cada uma a partir de um modelo carregado antes da outra.
        $first = Product::withoutGlobalScopes()->findOrFail($this->productA->id);
        $second = Product::withoutGlobalScopes()->findOrFail($this->productA->id);

        $first->updateStock(30, 'out');
        $this->expectException(InsufficientStockException::class);
        try {
            $second->updateStock(30, 'out');
        } finally {
            $this->assertSame(20, (int) $this->productA->fresh()->stock_quantity);
            $this->assertSame(1, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());
        }
    }

    public function test_a_concurrent_request_between_check_and_write_cannot_take_stock_below_zero(): void
    {
        // Reproduz a corrida real: logo após a primeira leitura de stock deste pedido, outro pedido
        // (aqui simulado na mesma ligação, em autocommit) retira 45 das 50 unidades. Com "verificar e
        // depois descontar" o stock final seria 50 − 45 − 40 = −35.
        $productId = $this->productA->id;
        $fired = false;
        DB::listen(function ($query) use (&$fired, $productId) {
            if ($fired || !preg_match('/^select/i', $query->sql) || !str_contains($query->sql, 'stock_quantity')) {
                return;
            }
            $fired = true;
            DB::table('products')->where('id', $productId)->where('stock_quantity', '>=', 45)
                ->update(['stock_quantity' => DB::raw('stock_quantity - 45')]);
        });

        try {
            $this->productA->updateStock(40, 'out');
        } catch (InsufficientStockException) {
            // aceitável: o pedido perdeu a corrida
        }

        $this->assertTrue($fired, 'o pedido concorrente simulado não chegou a correr');
        $this->assertGreaterThanOrEqual(0, (int) DB::table('products')->where('id', $productId)->value('stock_quantity'));
    }
}
