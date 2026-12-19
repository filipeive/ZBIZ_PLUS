<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\Auth\PrivilegedPasswordPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Criação e recuperação de acesso do super admin da plataforma (C11.1).
 *
 * - Nunca usa palavras-passe por omissão; exige uma palavra-passe explícita e robusta.
 * - Nunca imprime, regista ou devolve a palavra-passe.
 * - A criação nunca altera uma conta existente; a recuperação é uma operação
 *   explícita que também revoga tokens, sessões e "lembrar-me".
 */
class SuperAdminProvisioner
{
    public function superAdminRole(): Role
    {
        return Role::firstOrCreate(
            ['name' => 'super_admin', 'guard_name' => 'web'],
            ['description' => 'Super Administrador da Plataforma']
        );
    }

    public function exists(): bool
    {
        return User::withoutGlobalScopes()->where('role_id', $this->superAdminRole()->id)->exists();
    }

    public function create(string $name, string $email, string $password, ?string $phone = null): User
    {
        $email = mb_strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email inválido.');
        }
        if ($errors = PrivilegedPasswordPolicy::errors($password, $email)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }
        if (User::withoutGlobalScopes()->where('email', $email)->exists()) {
            throw new RuntimeException('Já existe uma conta com este email. Para recuperar o acesso use zbiz:super-admin:reset-password.');
        }

        return DB::transaction(function () use ($name, $email, $password, $phone) {
            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => null,
                'branch_id' => null,
                'name'      => trim($name) !== '' ? trim($name) : 'Super Admin',
                'email'     => $email,
                'phone'     => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
                'password'  => Hash::make($password),
                'role_id'   => $this->superAdminRole()->id,
                'is_active' => true,
            ]);

            $this->audit($user, 'super_admin_created', 'Super admin criado por comando de instalação');

            return $user;
        });
    }

    /** Recuperação de acesso: nova palavra-passe e revogação de todas as sessões e tokens da conta. */
    public function resetPassword(User $user, string $password): void
    {
        if (!$user->isSuperAdmin()) {
            throw new RuntimeException('A conta indicada não é super admin.');
        }
        if ($errors = PrivilegedPasswordPolicy::errors($password, $user->email)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        DB::transaction(function () use ($user, $password) {
            $user->forceFill([
                'password'       => Hash::make($password),
                'remember_token' => Str::random(60),
                'is_active'      => true,
            ])->save();

            $user->tokens()->delete();

            if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $this->audit($user, 'super_admin_password_reset', 'Recuperação de acesso do super admin (tokens e sessões revogados)');
        });
    }

    private function audit(User $user, string $action, string $description): void
    {
        UserActivity::create([
            'user_id'     => $user->id,
            'tenant_id'   => null,
            'action'      => $action,
            'model_type'  => User::class,
            'model_id'    => $user->id,
            'description' => $description,
            'ip_address'  => app()->runningInConsole() ? 'cli' : request()?->ip(),
            'user_agent'  => app()->runningInConsole() ? 'artisan' : request()?->userAgent(),
        ]);
    }
}
