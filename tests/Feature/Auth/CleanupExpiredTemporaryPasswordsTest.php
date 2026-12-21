<?php

namespace Tests\Feature\Auth;

use App\Models\Branch;
use App\Models\Role;
use App\Models\TemporaryPassword;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 3.1: a limpeza agendada consultava a coluna inexistente `used` (o correcto é `is_used`),
 * o que a fazia falhar com erro SQL no esquema real. Regressão: o comando corre e apaga
 * apenas as senhas expiradas há mais de N dias e as usadas há mais de N dias.
 */
class CleanupExpiredTemporaryPasswordsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        $tenant = Tenant::create(['name' => 'Loja '.$email, 'slug' => 'loja-'.md5($email), 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'LX', 'is_main' => true, 'is_active' => true]);
        $role = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'U', 'email' => $email, 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    public function test_cleanup_removes_only_old_expired_and_old_used_passwords(): void
    {
        $user = $this->user('a@cleanup.local');

        // 1. Expirada há muito, por usar -> apagada.
        $expiredOld = TemporaryPassword::create([
            'user_id' => $user->id, 'password' => Hash::make('x'),
            'expires_at' => now()->subDays(30), 'is_used' => false,
        ]);

        // 2. Activa (futura, por usar) -> mantida.
        $active = TemporaryPassword::create([
            'user_id' => $user->id, 'password' => Hash::make('x'),
            'expires_at' => now()->addDays(1), 'is_used' => false,
        ]);

        // 3. Usada há muito tempo -> apagada.
        $usedOld = TemporaryPassword::create([
            'user_id' => $user->id, 'password' => Hash::make('x'),
            'expires_at' => now()->addDays(1), 'is_used' => true, 'used_at' => now()->subDays(30),
        ]);

        // 4. Usada há pouco -> mantida.
        $usedRecent = TemporaryPassword::create([
            'user_id' => $user->id, 'password' => Hash::make('x'),
            'expires_at' => now()->addDays(1), 'is_used' => true, 'used_at' => now()->subDay(),
        ]);

        $this->artisan('passwords:cleanup', ['--days' => 7])->assertExitCode(0);

        $this->assertDatabaseMissing('temporary_passwords', ['id' => $expiredOld->id]);
        $this->assertDatabaseMissing('temporary_passwords', ['id' => $usedOld->id]);
        $this->assertDatabaseHas('temporary_passwords', ['id' => $active->id]);
        $this->assertDatabaseHas('temporary_passwords', ['id' => $usedRecent->id]);
    }
}
