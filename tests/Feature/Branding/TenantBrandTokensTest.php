<?php

namespace Tests\Feature\Branding;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantBrandTokensTest extends TestCase
{
    use RefreshDatabase;

    private function tenantAdmin(string $slug, ?string $color, string $type = 'retail'): User
    {
        $tenant = Tenant::create([
            'name' => ucfirst($slug), 'slug' => $slug, 'business_type' => $type, 'status' => 'active',
            'settings' => $color ? ['primary_color' => $color] : [],
        ]);
        app(SubscriptionService::class)->startTrial($tenant, Plan::where('slug', 'pro')->firstOrFail());
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => strtoupper($slug), 'is_main' => true, 'is_active' => true]);
        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'Admin '.$slug, 'email' => $slug.'@brand.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_helper_picks_accessible_text_colour_for_light_and_dark_brands(): void
    {
        $this->assertSame('255 255 255', brand_color_tokens('#1d4ed8')['on_primary']); // blue -> white text
        $this->assertSame('255 255 255', brand_color_tokens('#7f1d1d')['on_primary']); // burgundy -> white text
        $this->assertSame('15 23 42', brand_color_tokens('#facc15')['on_primary']);    // yellow -> dark text
        $this->assertSame('#10b981', brand_color_tokens('not-a-colour')['hex']);       // invalid -> safe default
    }

    public function test_each_tenant_receives_its_own_brand_tokens_on_pos_and_dashboard(): void
    {
        $blue = $this->tenantAdmin('azul', '#1d4ed8');
        $burgundy = $this->tenantAdmin('bordeaux', '#7f1d1d');

        foreach (['pos.index', 'dashboard.index'] as $route) {
            $this->actingAs($blue)->get(route($route))
                ->assertOk()
                ->assertSee('--brand-primary-rgb: 29 78 216;', false)
                ->assertDontSee('--brand-primary-rgb: 127 29 29;', false);

            $this->actingAs($burgundy)->get(route($route))
                ->assertOk()
                ->assertSee('--brand-primary-rgb: 127 29 29;', false)
                ->assertDontSee('--brand-primary-rgb: 29 78 216;', false);
        }
    }

    public function test_tenant_without_custom_colour_uses_its_sector_default_not_universal_green(): void
    {
        // Retail sector default is sky (#0ea5e9), not the platform green.
        $retail = $this->tenantAdmin('loja', null, 'retail');

        $this->actingAs($retail)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('--brand-primary-rgb: 14 165 233;', false);
    }

    public function test_dashboard_hides_pos_and_shift_shortcuts_when_plan_has_no_pos(): void
    {
        $admin = $this->tenantAdmin('sem-pos', '#1d4ed8');
        $plan = Plan::create(['name' => 'Só Stock', 'slug' => 'so-stock', 'monthly_price' => 1, 'features' => ['stock_basic'], 'is_active' => true]);
        \App\Models\Subscription::where('tenant_id', $admin->tenant_id)->update(['plan_id' => $plan->id]);

        $this->actingAs($admin)->get(route('dashboard.index'))
            ->assertOk()
            ->assertDontSee('Terminal POS')
            ->assertDontSee('Abrir Caixa');
    }
}
