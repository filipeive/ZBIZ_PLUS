<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\UserController;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C11.6 — expiração, revogação e conta activa para tokens Sanctum. */
#[Group('c11-remediation')]
class C11SanctumTokenLifecycleTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private User $cashierA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        $this->cashierA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa A', 'email' => 'caixa.a@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
    }

    private function token(User $user, string $name = 'dispositivo'): string
    {
        return $user->createToken($name)->plainTextToken;
    }

    private function api(string $token)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function row(string $plain): ?PersonalAccessToken
    {
        return PersonalAccessToken::findToken($plain);
    }

    // ------------------------------------------------------------ expiração

    public function test_login_issues_token_with_absolute_expiry(): void
    {
        $res = $this->postJson('/api/v1/auth/login', ['email' => $this->cashierA->email, 'password' => 'password-c11'])->assertOk();

        $row = $this->row($res->json('token'));
        $this->assertNotNull($row->expires_at);
        $this->assertTrue($row->expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertSame($row->expires_at->toIso8601String(), $res->json('expires_at'));
    }

    public function test_expired_token_is_refused_with_401(): void
    {
        $plain = $this->token($this->cashierA);
        $this->row($plain)->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_idle_token_is_refused_and_recently_used_legacy_token_still_works(): void
    {
        $idle = $this->token($this->cashierA, 'parado');
        $this->row($idle)->forceFill(['last_used_at' => now()->subDays(31), 'created_at' => now()->subDays(60)])->save();
        $legacy = $this->token($this->cashierA, 'antigo');
        $this->row($legacy)->forceFill(['expires_at' => null, 'last_used_at' => now()->subDay(), 'created_at' => now()->subYear()])->save();

        $this->api($idle)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->api($legacy)->getJson('/api/v1/auth/user')->assertOk();
    }

    public function test_legacy_cutoff_ends_tokens_without_expiry_only(): void
    {
        $legacy = $this->token($this->cashierA, 'antigo');
        $this->row($legacy)->forceFill(['expires_at' => null])->save();
        $modern = $this->token($this->cashierA, 'novo');
        $this->row($modern)->forceFill(['expires_at' => now()->addDays(10)])->save();

        config(['sanctum.legacy_tokens_valid_until' => now()->addDay()->toIso8601String()]);
        $this->api($legacy)->getJson('/api/v1/auth/user')->assertOk();

        config(['sanctum.legacy_tokens_valid_until' => now()->subDay()->toIso8601String()]);
        $this->api($legacy)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->api($modern)->getJson('/api/v1/auth/user')->assertOk();
    }

    // ------------------------------------------------------------ revogação

    public function test_deactivation_by_admin_web_and_api_revokes_tokens(): void
    {
        $plain = $this->token($this->cashierA);
        $this->actAsTenantUser($this->adminA)->post("/users/{$this->cashierA->id}/toggle-status");
        $this->assertFalse((bool) $this->cashierA->fresh()->is_active);
        $this->assertSame(0, $this->cashierA->tokens()->count());
        $this->assertTrue(UserActivity::where('action', 'api_tokens_revoked')->where('model_id', $this->cashierA->id)->exists());
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();

        $this->cashierA->refresh()->forceFill(['is_active' => true])->save();
        $plain2 = $this->token($this->cashierA);
        $this->api($this->token($this->adminA))->patchJson("/api/v1/users/{$this->cashierA->id}/toggle-status")->assertOk();
        $this->assertFalse((bool) $this->cashierA->fresh()->is_active);
        $this->api($plain2)->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_inactive_account_token_never_authenticates_even_if_not_revoked(): void
    {
        $plain = $this->token($this->cashierA);
        User::whereKey($this->cashierA->id)->update(['is_active' => false]); // sem eventos: token fica na BD

        $this->assertSame(1, $this->cashierA->tokens()->count());
        foreach (['/api/v1/auth/user', '/api/v1/products', '/api/v1/dashboard/counters'] as $uri) {
            $this->api($plain)->getJson($uri)->assertUnauthorized();
        }
    }

    public function test_inactive_session_user_gets_redirect_or_401_never_500(): void
    {
        User::whereKey($this->cashierA->id)->update(['is_active' => false]);
        $inactive = $this->cashierA->fresh();

        $this->actAsTenantUser($inactive)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_password_changes_revoke_tokens(): void
    {
        // Web: perfil do próprio utilizador.
        $plain = $this->token($this->cashierA);
        $this->actAsTenantUser($this->cashierA)->patch('/profile/password', [
            'current_password' => 'password-c11', 'password' => 'Nova-password-c11', 'password_confirmation' => 'Nova-password-c11',
        ])->assertSessionHasNoErrors();
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();

        // API: reposição pelo admin. (A reposição web com palavra-passe temporária responde 500
        // por divergência pré-existente entre o modelo TemporaryPassword e a tabela; ver doc C11.6.)
        $plain = $this->token($this->cashierA);
        $this->api($this->token($this->adminA))->postJson("/api/v1/users/{$this->cashierA->id}/reset-password", [
            'password' => 'Reposta-pelo-admin-c11', 'password_confirmation' => 'Reposta-pelo-admin-c11',
        ])->assertOk();
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->assertSame(0, $this->cashierA->tokens()->count(), 'reposição por terceiro revoga todos');

        // Recuperação por e-mail (password broker).
        $plain = $this->token($this->cashierA);
        $this->app['auth']->forgetGuards();
        auth()->guard('web')->logout();
        $resetToken = Password::broker()->createToken($this->cashierA->fresh());
        $this->post('/reset-password', [
            'token' => $resetToken, 'email' => $this->cashierA->email,
            'password' => 'Recuperada-c11!', 'password_confirmation' => 'Recuperada-c11!',
        ]);
        $this->assertTrue(Hash::check('Recuperada-c11!', $this->cashierA->fresh()->password));
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    // ------------------------------------------------------------ logout e revogação individual

    public function test_logout_revokes_only_the_current_token(): void
    {
        $a = $this->token($this->cashierA, 'telemovel');
        $b = $this->token($this->cashierA, 'tablet');

        $this->api($a)->postJson('/api/v1/auth/logout')->assertOk();
        $this->api($a)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->api($b)->getJson('/api/v1/auth/user')->assertOk();
    }

    public function test_logout_with_session_authentication_does_not_500(): void
    {
        $this->actAsTenantUser($this->cashierA)->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_user_can_list_and_revoke_own_tokens_but_not_others(): void
    {
        $current = $this->token($this->cashierA, 'atual');
        $this->token($this->cashierA, 'outro');
        $foreign = $this->adminA->createToken('do-admin');

        $list = $this->api($current)->getJson('/api/v1/auth/tokens')->assertOk();
        $this->assertCount(2, $list->json('data'));
        $this->assertStringNotContainsString(explode('|', $current)[1], $list->getContent());
        $this->assertStringNotContainsString('"token"', $list->getContent());
        $this->assertSame(1, collect($list->json('data'))->where('current', true)->count());

        $other = collect($list->json('data'))->firstWhere('name', 'outro');
        $this->api($current)->deleteJson("/api/v1/auth/tokens/{$other['id']}")->assertOk();
        $this->api($current)->deleteJson("/api/v1/auth/tokens/{$foreign->accessToken->id}")->assertNotFound();

        $this->assertSame(1, $this->cashierA->tokens()->count());
        $this->assertSame(1, $this->adminA->tokens()->count());
    }

    // ------------------------------------------------------------ revogação administrativa

    public function test_admin_can_revoke_tokens_of_manageable_users(): void
    {
        $plain = $this->token($this->cashierA);
        $this->api($this->token($this->adminA))->postJson("/api/v1/users/{$this->cashierA->id}/revoke-tokens")
            ->assertOk()->assertJsonPath('revoked', 1);
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();

        $plain = $this->token($this->cashierA);
        $this->app['auth']->forgetGuards();
        $this->actAsTenantUser($this->adminA)->post("/users/{$this->cashierA->id}/revoke-tokens")->assertRedirect();
        $this->api($plain)->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_administrative_revocation_respects_hierarchy_and_tenant(): void
    {
        $settings = $this->tenantA->fresh()->settings;
        $settings['role_permissions']['manager'][] = 'manage_users';
        $this->tenantA->forceFill(['settings' => $settings])->save();
        Cache::flush();

        $this->token($this->adminA);
        $this->token($this->adminB);
        $manager = $this->token($this->managerA);

        $this->api($manager)->postJson("/api/v1/users/{$this->adminA->id}/revoke-tokens")->assertForbidden();
        $this->api($manager)->postJson("/api/v1/users/{$this->adminB->id}/revoke-tokens")->assertNotFound();
        $this->api($this->token($this->cashierA))->postJson("/api/v1/users/{$this->adminA->id}/revoke-tokens")->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actAsTenantUser($this->managerA)->post("/users/{$this->adminA->id}/revoke-tokens")->assertForbidden();

        $this->assertSame(1, $this->adminA->tokens()->count());
        $this->assertSame(1, $this->adminB->tokens()->count());
    }

    public function test_temporary_password_generator_uses_all_classes(): void
    {
        $gen = new \ReflectionMethod(UserController::class, 'generateSecurePassword');
        $controller = app(UserController::class);
        $seen = [];
        for ($i = 0; $i < 50; $i++) {
            $p = $gen->invoke($controller, 12);
            $this->assertSame(12, strlen($p));
            $this->assertMatchesRegularExpression('/[a-z]/', $p);
            $this->assertMatchesRegularExpression('/[A-Z]/', $p);
            $this->assertMatchesRegularExpression('/[0-9]/', $p);
            $this->assertMatchesRegularExpression('/[!@#$%&*]/', $p);
            $seen[$p] = true;
        }
        $this->assertCount(50, $seen);
        $this->assertStringNotContainsString('str_shuffle(', (string) file_get_contents(app_path('Http/Controllers/UserController.php')));
    }
}
