<?php

namespace Tests\Feature\Api\V1;

use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Auth\ApiTokenPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * 1.9 (R-list): os endpoints de forgot/reset da API eram simulados (devolviam "sucesso"
 * sem redefinir nada). Agora usam o broker Laravel: envio real do link e redefinição real.
 */
class AuthPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'u@api.local'): User
    {
        $tenant = Tenant::create(['name' => 'Loja', 'slug' => 'loja-api', 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'LA', 'is_main' => true, 'is_active' => true]);
        $role = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'U', 'email' => $email, 'password' => Hash::make('old-password'), 'is_active' => true,
        ]);
    }

    public function test_forgot_password_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->postJson(route('api.v1.auth.forgot-password'), ['email' => $user->email])
            ->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_is_neutral_for_an_unknown_email(): void
    {
        Notification::fake();

        $this->postJson(route('api.v1.auth.forgot-password'), ['email' => 'nobody@api.local'])
            ->assertOk();

        Notification::assertNothingSent();
    }

    public function test_reset_password_with_a_valid_token_changes_the_password(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);

        $this->postJson(route('api.v1.auth.reset-password'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_reset_password_with_an_invalid_token_is_rejected_and_keeps_the_password(): void
    {
        $user = $this->user();

        $this->postJson(route('api.v1.auth.reset-password'), [
            'token'                 => 'invalid-token',
            'email'                 => $user->email,
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_reset_password_revokes_existing_api_tokens(): void
    {
        $user = $this->user();
        ApiTokenPolicy::issue($user, 'api-token');
        $this->assertSame(1, PersonalAccessToken::where('tokenable_id', $user->id)->count());

        $token = Password::createToken($user);
        $this->postJson(route('api.v1.auth.reset-password'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        $this->assertSame(0, PersonalAccessToken::where('tokenable_id', $user->id)->count());
    }
}
