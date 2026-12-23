<?php

namespace Tests\Feature\I18n;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationLocaleTest extends TestCase
{
    use RefreshDatabase;

    private function seedPlan(): Plan
    {
        return Plan::firstOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'ZBIZ Starter',
                'description' => 'Plano inicial',
                'monthly_price' => 1250,
                'yearly_price' => 12500,
                'max_branches' => 1,
                'max_users' => 3,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }

    public function test_registration_page_renders_locale_selector_and_language_field(): void
    {
        $this->seedPlan();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="locale"', false)
            ->assertSee(route('locale.update'), false);
    }

    public function test_registration_persists_chosen_locale_on_tenant_user_and_session(): void
    {
        $this->seedPlan();

        $response = $this->post(route('register'), [
            'company_name' => 'Acme Global Lda',
            'business_type' => 'retail',
            'province' => 'Maputo Cidade',
            'city' => 'Maputo',
            'admin_name' => 'John Doe',
            'email' => 'john@acmeglobal.test',
            'phone' => '841234567',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'plan_slug' => 'starter',
            'locale' => 'en',
        ]);

        $response->assertRedirect(route('register.success'));
        $response->assertSessionHas('app_locale', 'en');

        $user = User::where('email', 'john@acmeglobal.test')->firstOrFail();
        $tenant = Tenant::findOrFail($user->tenant_id);

        $this->assertSame('en', $user->locale);
        $this->assertSame('en', $tenant->settings['locale'] ?? null);
        $this->assertSame('en', $tenant->settings['document_locale'] ?? null);
    }

    public function test_registration_rejects_unsupported_locale(): void
    {
        $this->seedPlan();

        $this->from(route('register'))
            ->post(route('register'), [
                'company_name' => 'Empresa Teste',
                'business_type' => 'retail',
                'province' => 'Maputo Cidade',
                'admin_name' => 'Maria',
                'email' => 'maria@teste.test',
                'phone' => '841234568',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'plan_slug' => 'starter',
                'locale' => 'fr',
            ])
            ->assertSessionHasErrors('locale');
    }
}
