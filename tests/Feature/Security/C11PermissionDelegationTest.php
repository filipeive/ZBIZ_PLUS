<?php

namespace Tests\Feature\Security;

use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C11.3 — delegação de permissões e papéis (web e API). */
#[Group('c11-remediation')]
class C11PermissionDelegationTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private User $cashierA;
    private User $memberB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        $cashierRole = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);
        $this->cashierA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'role_id' => $cashierRole->id,
            'name' => 'Caixa A', 'email' => 'caixa.a@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
        $this->memberB = User::create([
            'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id, 'role_id' => $cashierRole->id,
            'name' => 'Caixa B', 'email' => 'caixa.b@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
    }

    private function map(): array
    {
        Cache::flush();

        return PermissionService::getRolePermissionsMap($this->tenantA->fresh());
    }

    private function postMatrix(User $actor, array $matrix, bool $json = false)
    {
        $payload = ['company_name' => 'Empresa A C9', 'business_type' => 'retail', 'role_permissions' => $matrix];

        return $json
            ? $this->actAsTenantUser($actor)->postJson('/settings', $payload)
            : $this->actAsTenantUser($actor)->post('/settings', $payload);
    }

    /** Concede manage_users ao gerente de A (fixture fora do HTTP). */
    private function giveManagerManageUsers(): void
    {
        $settings = $this->tenantA->fresh()->settings;
        $settings['role_permissions']['manager'][] = 'manage_users';
        $this->tenantA->forceFill(['settings' => $settings])->save();
        Cache::flush();
    }

    // -------------------------------------------------------- role_permissions

    public function test_manager_cannot_self_grant_privileged_permission(): void
    {
        $matrix = $this->map();
        $matrix['manager'][] = 'manage_integrations';

        $this->postMatrix($this->managerA, $matrix)->assertSessionHasErrors('role_permissions');
        $this->postMatrix($this->managerA, $matrix, true)->assertForbidden();

        $this->assertNotContains('manage_integrations', $this->map()['manager']);
        $this->assertTrue(UserActivity::where('action', 'privilege_escalation_blocked')->where('user_id', $this->managerA->id)->exists());
    }

    public function test_manager_cannot_grant_privileged_permission_to_another_role(): void
    {
        $matrix = $this->map();
        $matrix['cashier'][] = 'manage_integrations';
        $matrix['cashier'][] = 'manage_users';

        $this->postMatrix($this->managerA, $matrix)->assertSessionHasErrors('role_permissions');
        $this->assertNotContains('manage_integrations', $this->map()['cashier']);
    }

    public function test_manager_cannot_grant_a_permission_he_does_not_hold(): void
    {
        $this->assertFalse($this->managerA->hasPermission('delete_sales'));
        $matrix = $this->map();
        $matrix['cashier'][] = 'delete_sales';

        $this->postMatrix($this->managerA, $matrix)->assertSessionHasErrors('role_permissions');
        $this->assertNotContains('delete_sales', $this->map()['cashier']);
    }

    public function test_manager_cannot_change_his_own_role_even_to_remove(): void
    {
        $matrix = $this->map();
        $matrix['manager'] = array_values(array_diff($matrix['manager'], ['view_reports']));

        $this->postMatrix($this->managerA, $matrix)->assertSessionHasErrors('role_permissions');
        $this->assertContains('view_reports', $this->map()['manager']);
    }

    public function test_manager_can_delegate_non_privileged_permission_he_holds_and_it_is_audited(): void
    {
        $this->assertTrue($this->managerA->hasPermission('view_reports'));
        $matrix = $this->map();
        $matrix['cashier'] = array_values(array_unique(array_merge($matrix['cashier'], ['view_reports'])));

        $this->postMatrix($this->managerA, $matrix)->assertSessionHasNoErrors();

        $this->assertContains('view_reports', $this->map()['cashier']);
        $audit = UserActivity::where('action', 'role_permissions_updated')->latest('id')->firstOrFail();
        $this->assertStringContainsString('cashier +[view_reports]', $audit->description);
    }

    public function test_unchanged_matrix_still_allows_general_settings_for_manager(): void
    {
        $matrix = $this->map();
        $matrix['_known'] = array_keys(config('auth_permissions.all_permissions'));

        $this->actAsTenantUser($this->managerA)->post('/settings', [
            'company_name' => 'Nome Novo C11', 'business_type' => 'retail', 'role_permissions' => $matrix,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nome Novo C11', $this->tenantA->fresh()->name);
    }

    public function test_admin_can_delegate_privileged_permissions(): void
    {
        $matrix = $this->map();
        $matrix['manager'][] = 'manage_integrations';

        $this->postMatrix($this->adminA, $matrix)->assertSessionHasNoErrors();
        $this->assertContains('manage_integrations', $this->map()['manager']);
    }

    public function test_malformed_matrices_are_refused_without_saving(): void
    {
        $before = $this->map();

        foreach ([
            ['manager' => 'manage_integrations'],
            ['manager' => ['nao_existe']],
            ['dono' => ['view_reports']],
        ] as $bad) {
            $this->postMatrix($this->adminA, $bad)->assertSessionHasErrors('role_permissions');
        }
        $this->postMatrix($this->adminA, ['admin' => []])->assertSessionHasErrors('role_permissions');

        $this->assertSame($before, $this->map());
    }

    public function test_cashier_cannot_reach_the_settings_form(): void
    {
        $matrix = $this->map();
        $matrix['cashier'][] = 'manage_settings';

        $this->actAsTenantUser($this->cashierA)->postJson('/settings', ['company_name' => 'X', 'business_type' => 'retail', 'role_permissions' => $matrix])
            ->assertForbidden();
        $this->assertNotContains('manage_settings', $this->map()['cashier']);
    }

    public function test_role_permissions_cannot_be_changed_by_any_other_http_path(): void
    {
        Route::middleware('web')->post('/c11-probe-roles', function () {
            $t = \App\Models\Tenant::withoutGlobalScopes()->orderBy('id')->first();
            $s = $t->settings;
            $s['role_permissions']['cashier'][] = 'manage_integrations';
            $t->forceFill(['settings' => $s])->save();

            return 'gravado';
        });

        $this->postJson('/c11-probe-roles')->assertForbidden();
        $this->assertNotContains('manage_integrations', $this->map()['cashier']);
    }

    // -------------------------------------------------------- gestão de utilizadores (web)

    public function test_manager_with_manage_users_cannot_create_admin_or_super_admin(): void
    {
        $this->giveManagerManageUsers();
        $admin = Role::where('name', 'admin')->first();
        $super = Role::where('name', 'super_admin')->first();
        $cashier = Role::where('name', 'cashier')->first();

        foreach ([$admin, $super] as $role) {
            $this->actAsTenantUser($this->managerA)->post('/users', [
                'name' => 'X', 'email' => "x-{$role->name}@c11.invalid", 'role_id' => $role->id,
                'password' => 'password-c11-x', 'password_confirmation' => 'password-c11-x',
            ])->assertSessionHasErrors('role_id');
        }
        $this->actAsTenantUser($this->managerA)->post('/users', [
            'name' => 'Novo Caixa', 'email' => 'novo.caixa@c11.invalid', 'role_id' => $cashier->id,
            'password' => 'password-c11-x', 'password_confirmation' => 'password-c11-x',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::where('email', 'x-admin@c11.invalid')->exists());
        $this->assertTrue(User::where('email', 'novo.caixa@c11.invalid')->exists());
    }

    public function test_manager_cannot_promote_himself_or_manage_admins(): void
    {
        $this->giveManagerManageUsers();
        $admin = Role::where('name', 'admin')->first();

        $this->actAsTenantUser($this->managerA)->put("/users/{$this->managerA->id}", [
            'name' => $this->managerA->name, 'email' => $this->managerA->email, 'role_id' => $admin->id,
        ])->assertSessionHasErrors('role_id');
        $this->assertSame('manager', $this->managerA->fresh()->role->name);

        $this->actAsTenantUser($this->managerA)->put("/users/{$this->adminA->id}", [
            'name' => 'Admin alterado', 'email' => $this->adminA->email, 'role_id' => $admin->id,
        ])->assertForbidden();
        $this->actAsTenantUser($this->managerA)->post("/users/{$this->adminA->id}/toggle-status")->assertForbidden();
        $this->actAsTenantUser($this->managerA)->post("/users/{$this->adminA->id}/reset-password")->assertForbidden();
        $this->actAsTenantUser($this->managerA)->delete("/users/{$this->adminA->id}")->assertForbidden();

        $this->assertTrue((bool) $this->adminA->fresh()->is_active);
        $this->assertNotSame('Admin alterado', $this->adminA->fresh()->name);
    }

    public function test_manager_can_still_edit_a_cashier_keeping_its_role(): void
    {
        $this->giveManagerManageUsers();

        $this->actAsTenantUser($this->managerA)->put("/users/{$this->cashierA->id}", [
            'name' => 'Caixa Renomeado', 'email' => $this->cashierA->email, 'role_id' => $this->cashierA->role_id, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Caixa Renomeado', $this->cashierA->fresh()->name);
    }

    public function test_admin_cannot_assign_super_admin_nor_change_own_role(): void
    {
        $super = Role::where('name', 'super_admin')->first();
        $manager = Role::where('name', 'manager')->first();

        $this->actAsTenantUser($this->adminA)->put("/users/{$this->cashierA->id}", [
            'name' => $this->cashierA->name, 'email' => $this->cashierA->email, 'role_id' => $super->id,
        ])->assertSessionHasErrors('role_id');
        $this->actAsTenantUser($this->adminA)->put("/users/{$this->adminA->id}", [
            'name' => $this->adminA->name, 'email' => $this->adminA->email, 'role_id' => $manager->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertSame('cashier', $this->cashierA->fresh()->role->name);
        $this->assertSame('admin', $this->adminA->fresh()->role->name);
    }

    // -------------------------------------------------------- API

    public function test_api_users_requires_manage_users_not_manage_settings(): void
    {
        $this->assertTrue($this->managerA->hasPermission('manage_settings'));
        $this->assertFalse($this->managerA->hasPermission('manage_users'));

        $this->withToken($this->managerA->createToken('c11')->plainTextToken)->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'x@c11.invalid', 'password' => 'password-c11', 'role_id' => Role::where('name', 'super_admin')->value('id'),
        ])->assertForbidden();

        $this->assertFalse(User::where('email', 'x@c11.invalid')->exists());
    }

    public function test_api_role_assignment_follows_delegation_policy(): void
    {
        $this->giveManagerManageUsers();
        $token = $this->managerA->createToken('c11')->plainTextToken;
        $super = Role::where('name', 'super_admin')->value('id');
        $admin = Role::where('name', 'admin')->value('id');
        $cashier = Role::where('name', 'cashier')->value('id');

        foreach ([$super, $admin] as $roleId) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->postJson('/api/v1/users', [
                'name' => 'X', 'email' => "x{$roleId}@c11.invalid", 'password' => 'password-c11', 'role_id' => $roleId,
            ])->assertStatus(422)->assertJsonValidationErrors('role_id');
        }

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'branch@c11.invalid', 'password' => 'password-c11', 'role_id' => $cashier, 'branch_id' => $this->branchB->id,
        ])->assertStatus(422)->assertJsonValidationErrors('branch_id');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->putJson("/api/v1/users/{$this->managerA->id}", ['role_id' => $admin])->assertStatus(422);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->putJson("/api/v1/users/{$this->adminA->id}", ['name' => 'Admin X'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->putJson("/api/v1/users/{$this->memberB->id}", ['name' => 'B X'])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson("/api/v1/users/{$this->adminA->id}/reset-password", [
            'password' => 'password-c11-new', 'password_confirmation' => 'password-c11-new',
        ])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/users', [
            'name' => 'Caixa API', 'email' => 'caixa.api@c11.invalid', 'password' => 'password-c11', 'role_id' => $cashier,
        ])->assertCreated();

        $this->assertSame(0, User::whereHas('role', fn ($q) => $q->where('name', 'super_admin'))->where('tenant_id', $this->tenantA->id)->count());
        $this->assertSame('manager', $this->managerA->fresh()->role->name);
        $this->assertNotSame('Admin X', $this->adminA->fresh()->name);
        $this->assertNotSame('B X', $this->memberB->fresh()->name);
        $this->assertTrue(Hash::check('password-c9', $this->adminA->fresh()->password));
    }

    public function test_api_admin_cannot_create_super_admin(): void
    {
        $this->withToken($this->adminA->createToken('c11')->plainTextToken)->postJson('/api/v1/users', [
            'name' => 'X', 'email' => 'super@c11.invalid', 'password' => 'password-c11', 'role_id' => Role::where('name', 'super_admin')->value('id'),
        ])->assertStatus(422);

        $this->assertFalse(User::where('email', 'super@c11.invalid')->exists());
    }
}
