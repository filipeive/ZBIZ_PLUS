<?php

namespace Tests\Feature\I18n;

use App\Http\Middleware\SetLocale;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 4.4 (passo 2): middleware SetLocale (precedência) + selector que persiste a escolha.
 */
class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function runMiddleware(?User $user, ?Tenant $tenant, ?string $sessionLocale): string
    {
        app(TenantContext::class)->setTenant($tenant);

        $request = Request::create('/dashboard', 'GET');
        $request->setLaravelSession($this->app['session']->driver());
        if ($sessionLocale !== null) {
            $request->session()->put('app_locale', $sessionLocale);
        }
        $request->setUserResolver(fn () => $user);

        app()->setLocale('xx'); // valor sentinela para confirmar que o middleware o altera
        config(['app.locale' => 'pt']); // setLocale() também mexe no config; fixar o default determinístico

        (new SetLocale())->handle($request, fn ($req) => response('ok'));

        return app()->getLocale();
    }

    public function test_session_choice_has_highest_precedence(): void
    {
        $user = new User(['locale' => 'pt']);
        $tenant = new Tenant(['settings' => ['locale' => 'pt']]);

        $this->assertSame('en', $this->runMiddleware($user, $tenant, 'en'));
    }

    public function test_user_preference_beats_tenant_default(): void
    {
        $user = new User(['locale' => 'en']);
        $tenant = new Tenant(['settings' => ['locale' => 'pt']]);

        $this->assertSame('en', $this->runMiddleware($user, $tenant, null));
    }

    public function test_tenant_default_used_when_no_user_preference(): void
    {
        $user = new User(['locale' => null]);
        $tenant = new Tenant(['settings' => ['locale' => 'en']]);

        $this->assertSame('en', $this->runMiddleware($user, $tenant, null));
    }

    public function test_falls_back_to_config_default_and_ignores_unsupported(): void
    {
        $user = new User(['locale' => 'fr']);          // não suportado → ignorado
        $tenant = new Tenant(['settings' => ['locale' => 'de']]); // não suportado → ignorado

        $this->assertSame('pt', $this->runMiddleware($user, $tenant, 'zz'));
    }

    private function makeUser(): User
    {
        $tenant = Tenant::create(['name' => 'Loja Loc', 'slug' => 'loja-loc', 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'LL', 'is_main' => true, 'is_active' => true]);
        $role = Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'Loc', 'email' => 'loc@loc.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    public function test_switch_route_persists_choice_for_authenticated_user(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect();

        $this->assertSame('en', $user->fresh()->locale);
        $this->assertSame('en', session('app_locale'));
    }

    public function test_switch_route_works_for_guest_via_session(): void
    {
        $this->post(route('locale.update'), ['locale' => 'en'])->assertRedirect();

        $this->assertSame('en', session('app_locale'));
    }

    public function test_switch_route_rejects_unsupported_locale(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->from('/profile')
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');

        $this->assertNull($user->fresh()->locale);
    }
}
