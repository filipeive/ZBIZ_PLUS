<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Hash;

/**
 * Dois tenants (A, B), admin de cada, gerente de A com manage_settings e
 * backup_system mas sem manage_integrations, e um super admin da plataforma.
 */
trait BuildsSecurityTenants
{
    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected User $adminA;
    protected User $adminB;
    protected User $managerA;
    protected User $superAdmin;

    protected function buildSecurityTenants(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano C9', 'slug' => 'plano-c9-' . uniqid(), 'monthly_price' => 1000,
            'features' => ['sales', 'reports', 'stock_basic', 'debts'], 'max_users' => 0, 'is_active' => true,
        ]);

        [$this->tenantA, $this->branchA] = $this->makeSecurityTenant('Empresa A C9', 'empresa-a-c9', $plan);
        [$this->tenantB, $this->branchB] = $this->makeSecurityTenant('Empresa B C9', 'empresa-b-c9', $plan);

        $managerPerms = array_values(array_unique(array_merge(
            config('auth_permissions.role_permissions.manager', []),
            ['manage_settings', 'backup_system']
        )));
        $this->tenantA->forceFill(['settings' => [
            'role_permissions' => [
                'manager' => $managerPerms,
                '_known'  => array_keys(config('auth_permissions.all_permissions', [])),
            ],
        ]])->save();

        $this->adminA = $this->makeSecurityUser($this->tenantA, $this->branchA, $adminRole, 'admin.a@c9.invalid');
        $this->adminB = $this->makeSecurityUser($this->tenantB, $this->branchB, $adminRole, 'admin.b@c9.invalid');
        $this->managerA = $this->makeSecurityUser($this->tenantA, $this->branchA, $managerRole, 'gerente.a@c9.invalid');
        $this->superAdmin = User::create([
            'tenant_id' => null, 'branch_id' => null, 'role_id' => $superRole->id,
            'name' => 'Plataforma', 'email' => 'owner@c9.invalid',
            'password' => Hash::make('owner-secret-c9'), 'is_active' => true,
        ]);
    }

    protected function actAsTenantUser(User $user)
    {
        $tenant = $user->tenant_id === $this->tenantA->id ? $this->tenantA : $this->tenantB;
        $branch = $user->tenant_id === $this->tenantA->id ? $this->branchA : $this->branchB;
        app(TenantContext::class)->setTenant($tenant)->setBranch($branch);

        return $this->actingAs($user);
    }

    private function makeSecurityTenant(string $name, string $slug, Plan $plan): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => strtoupper(substr($slug, 0, 8)), 'is_main' => true, 'is_active' => true]);
        Subscription::create([
            'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
        ]);

        return [$tenant, $branch];
    }

    private function makeSecurityUser(Tenant $tenant, Branch $branch, Role $role, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => $email, 'email' => $email, 'password' => Hash::make('password-c9'), 'is_active' => true,
        ]);
    }
}
