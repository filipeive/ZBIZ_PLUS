<?php

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;

/**
 * Rotas de perfil estão no grupo de tenant (middleware tenant.required):
 * o utilizador de teste precisa de pertencer a uma empresa com subscrição activa.
 */
function profileTenantUser(array $attributes = []): User
{
    $plan = Plan::firstOrCreate(['slug' => 'plano-perfil'], [
        'name' => 'Plano Perfil', 'monthly_price' => 0, 'features' => [], 'max_users' => 0, 'is_active' => true,
    ]);
    $tenant = Tenant::create(['name' => 'Empresa Perfil', 'slug' => 'empresa-perfil-'.uniqid(), 'business_type' => 'retail', 'status' => 'active']);
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'SEDE'.$tenant->id, 'is_main' => true, 'is_active' => true]);
    Subscription::create([
        'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active',
        'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
    ]);

    return User::factory()->create(array_merge(['tenant_id' => $tenant->id, 'branch_id' => $branch->id], $attributes));
}

test('profile page is displayed', function () {
    $user = profileTenantUser();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = profileTenantUser();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = profileTenantUser();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = profileTenantUser();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = profileTenantUser();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('non admin user cannot escalate role_id when updating profile', function () {
    $cashierRole = \App\Models\Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);
    $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $user = profileTenantUser([
        'role_id' => $cashierRole->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name'    => 'Operador Sem Escalada',
            'email'   => $user->email,
            'role_id' => $adminRole->id,
        ]);

    $response->assertRedirect('/profile');
    $response->assertSessionHas('toast_type', 'error');
    $this->assertSame($cashierRole->id, $user->fresh()->role_id);
});

