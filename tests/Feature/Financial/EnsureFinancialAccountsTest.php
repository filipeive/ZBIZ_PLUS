<?php

namespace Tests\Feature\Financial;

use App\Models\Branch;
use App\Models\FinancialAccount;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Financial\TenantFinancialAccountProvisioner;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 2.4.7: empresas (consola do dono) e filiais novas ficavam sem contas financeiras, pelo que
 * as vendas aí não lançavam no razão. Provisionamento idempotente + comando para instalações
 * já existentes.
 */
class EnsureFinancialAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function tenantWithBranch(string $slug): array
    {
        $tenant = Tenant::create(['name' => 'Loja '.$slug, 'slug' => $slug, 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'S', 'is_main' => true, 'is_active' => true]);

        return [$tenant, $branch];
    }

    private function accountCount(int $tenantId, int $branchId): int
    {
        return FinancialAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)->where('branch_id', $branchId)->count();
    }

    public function test_ensure_defaults_creates_the_two_accounts_and_is_idempotent(): void
    {
        [$tenant, $branch] = $this->tenantWithBranch('prov');
        $provisioner = app(TenantFinancialAccountProvisioner::class);

        $this->assertSame(2, $provisioner->ensureDefaults($tenant, $branch));
        $this->assertSame(2, $this->accountCount($tenant->id, $branch->id));

        // Segunda chamada não duplica.
        $this->assertSame(0, $provisioner->ensureDefaults($tenant, $branch));
        $this->assertSame(2, $this->accountCount($tenant->id, $branch->id));

        foreach (['caixa-principal', 'carteira-movel'] as $slug) {
            $this->assertDatabaseHas('financial_accounts', [
                'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'slug' => $slug,
            ]);
        }
    }

    public function test_ensure_defaults_does_not_touch_an_existing_account_balance(): void
    {
        [$tenant, $branch] = $this->tenantWithBranch('keep');
        FinancialAccount::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Caixa Principal',
            'slug' => 'caixa-principal', 'type' => 'cash', 'current_balance' => 999, 'is_active' => true, 'sort_order' => 1,
        ]);

        $this->assertSame(1, app(TenantFinancialAccountProvisioner::class)->ensureDefaults($tenant, $branch)); // só a carteira

        $caixa = FinancialAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)->where('branch_id', $branch->id)->where('slug', 'caixa-principal')->first();
        $this->assertEquals(999, (float) $caixa->current_balance, 'saldo existente intacto');
    }

    public function test_command_dry_run_writes_nothing_and_force_creates(): void
    {
        [$tenant, $branch] = $this->tenantWithBranch('cmd');

        $this->artisan('finances:ensure-accounts')->assertExitCode(0);
        $this->assertSame(0, $this->accountCount($tenant->id, $branch->id), 'dry-run não escreve');

        $this->artisan('finances:ensure-accounts', ['--force' => true])->assertExitCode(0);
        $this->assertSame(2, $this->accountCount($tenant->id, $branch->id), '--force cria');
    }

    public function test_command_tenant_filter_only_affects_the_named_tenant(): void
    {
        [$a, $ba] = $this->tenantWithBranch('alpha');
        [$b, $bb] = $this->tenantWithBranch('beta');

        $this->artisan('finances:ensure-accounts', ['--tenant' => 'alpha', '--force' => true])->assertExitCode(0);

        $this->assertSame(2, $this->accountCount($a->id, $ba->id));
        $this->assertSame(0, $this->accountCount($b->id, $bb->id), 'o outro tenant não é tocado');
    }

    public function test_creating_a_branch_through_the_controller_provisions_its_accounts(): void
    {
        $tenant = Tenant::create(['name' => 'Loja MB', 'slug' => 'loja-mb', 'business_type' => 'retail', 'status' => 'active']);
        $main = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'SEDE', 'is_main' => true, 'is_active' => true]);
        $plan = Plan::create(['name' => 'Multi', 'slug' => 'multi-mb', 'monthly_price' => 1, 'features' => ['multi_branch'], 'is_active' => true, 'max_users' => 0, 'max_branches' => 0]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);

        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $admin = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $main->id, 'role_id' => $role->id,
            'name' => 'Admin', 'email' => 'admin@mb.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        $known = array_keys(config('auth_permissions.all_permissions'));
        $tenant->forceFill(['settings' => ['role_permissions' => ['admin' => ['manage_settings'], '_known' => $known]]])->save();
        Cache::flush();

        app(TenantContext::class)->setTenant($tenant)->setBranch($main);

        $this->actingAs($admin)
            ->post(route('branches.store'), ['name' => 'Filial Norte'])
            ->assertRedirect(route('branches.index'));

        $new = Branch::where('tenant_id', $tenant->id)->where('name', 'Filial Norte')->firstOrFail();
        $this->assertSame(2, $this->accountCount($tenant->id, $new->id), 'a filial nova tem contas');
    }
}
