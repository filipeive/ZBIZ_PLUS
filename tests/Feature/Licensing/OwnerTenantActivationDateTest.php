<?php

namespace Tests\Feature\Licensing;

use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerTenantActivationDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_save_tenant_activation_with_post_2038_expiration_date(): void
    {
        $this->seed(PlanSeeder::class);

        $ownerRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $owner = User::create([
            'name'      => 'Super Admin Test',
            'email'     => 'superadmin-date-test@zbizpos.com',
            'password'  => bcrypt('password123'),
            'role_id'   => $ownerRole->id,
            'is_active' => true,
        ]);

        $enterprisePlan = Plan::where('slug', 'enterprise')->firstOrFail();

        $tenant = Tenant::create([
            'name'              => 'fdsmultiservices',
            'slug'              => 'fdsmultiservices',
            'business_type'     => 'reprography',
            'email'             => 'filipedomingos198@gmail.com',
            'phone'             => '862134230',
            'status'            => 'trial',
            'installation_mode' => 'cloud',
            'license_status'    => 'active',
        ]);

        Subscription::create([
            'tenant_id'   => $tenant->id,
            'plan_id'     => $enterprisePlan->id,
            'status'      => 'trialing',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $response = $this->actingAs($owner)
            ->from(route('owner.tenants.show', $tenant))
            ->put(route('owner.tenants.update', $tenant), [
                'name'               => 'fdsmultiservices',
                'email'              => 'filipedomingos198@gmail.com',
                'phone'              => '862134230',
                'business_type'      => 'reprography',
                'status'             => 'active',
                'installation_mode'  => 'cloud',
                'license_expires_at' => '2098-12-11',
                'plan_id'            => $enterprisePlan->id,
            ]);

        $response->assertRedirect(route('owner.tenants.show', $tenant))
            ->assertSessionHas('success');

        $tenant->refresh();
        $subscription = Subscription::where('tenant_id', $tenant->id)->firstOrFail();

        $this->assertSame('active', $tenant->status);
        $this->assertSame('active', $tenant->license_status);
        $this->assertSame('2098-12-11', $tenant->license_expires_at?->format('Y-m-d'));
        $this->assertSame('2098-12-11', $tenant->subscription_ends_at?->format('Y-m-d'));
        $this->assertSame('2098-12-11', $subscription->current_period_ends_at?->format('Y-m-d'));
    }
}
