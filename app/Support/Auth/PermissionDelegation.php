<?php

namespace App\Support\Auth;

use App\Exceptions\SensitiveSettingWriteException;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionService;
use App\Support\Settings\SensitiveSettings;

/**
 * Política de delegação de permissões e papéis (C11.3).
 *
 * - Super admin: plataforma; delega tudo e é o único que gere super admins.
 * - Admin do tenant: tem todas as permissões e delega qualquer uma no seu tenant.
 * - Restantes (ex.: gerente com manage_settings/manage_users): só delegam
 *   permissões que eles próprios têm e que não sejam privilegiadas, nunca
 *   alteram o próprio perfil, nunca atribuem papéis com mais permissões do que
 *   as suas, nem gerem administradores.
 */
final class PermissionDelegation
{
    /** Permissões que só admins (ou o super admin) podem conceder ou retirar. */
    public const PRIVILEGED_PERMISSIONS = [
        'manage_integrations', 'manage_settings', 'backup_system', 'view_logs',
        'manage_users', 'create_users', 'edit_users', 'delete_users', 'activate_users',
    ];

    /** Papéis cujo conjunto de permissões não é configurável por tenant. */
    public const NON_CONFIGURABLE_ROLES = ['admin', 'super_admin'];

    private static int $rolePermissionWrites = 0;

    public static function isFullDelegator(User $actor): bool
    {
        return $actor->isSuperAdmin() || $actor->hasRole('admin');
    }

    public static function canDelegate(User $actor, string $permission): bool
    {
        if (!array_key_exists($permission, config('auth_permissions.all_permissions', []))) {
            return false;
        }
        if (self::isFullDelegator($actor)) {
            return true;
        }

        return !in_array($permission, self::PRIVILEGED_PERMISSIONS, true) && $actor->hasPermission($permission);
    }

    /**
     * Valida uma alteração completa de `role_permissions`, comparando os mapas
     * EFECTIVOS antes e depois (um perfil omitido volta às permissões por omissão).
     *
     * @return list<string> violações (vazio quando permitida)
     */
    public static function rolePermissionsViolations(User $actor, ?Tenant $tenant, mixed $requested): array
    {
        if (!is_array($requested)) {
            return ['Formato de permissões inválido.'];
        }

        $known = array_keys(config('auth_permissions.all_permissions', []));
        $roleNames = array_values(array_unique(array_merge(
            Role::query()->pluck('name')->all(),
            array_keys(config('auth_permissions.role_permissions', []))
        )));
        $violations = [];

        foreach ($requested as $role => $perms) {
            $role = (string) $role;
            if (!is_array($perms)) {
                return ["Formato inválido para o perfil {$role}."];
            }
            foreach ($perms as $p) {
                if (!is_string($p) || !in_array($p, $known, true)) {
                    return ["Permissão desconhecida no perfil {$role}."];
                }
            }
            if ($role !== '_known' && !in_array($role, $roleNames, true)) {
                return ["Perfil desconhecido: {$role}."];
            }
        }

        $before = PermissionService::getRolePermissionsMap($tenant);
        $simulated = new Tenant();
        $simulated->setRawAttributes(['settings' => json_encode(array_merge((array) ($tenant?->settings ?? []), ['role_permissions' => $requested]))]);
        $after = PermissionService::getRolePermissionsMap($simulated);

        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $role) {
            $b = array_values(array_unique($before[$role] ?? []));
            $a = array_values(array_unique($after[$role] ?? []));
            $changed = array_values(array_unique(array_merge(array_diff($a, $b), array_diff($b, $a))));

            if ($changed === []) {
                continue;
            }
            if (in_array($role, self::NON_CONFIGURABLE_ROLES, true)) {
                $violations[] = "O perfil {$role} não é configurável.";
                continue;
            }
            if (self::isFullDelegator($actor)) {
                continue;
            }
            if ($actor->role?->name === $role) {
                $violations[] = 'Não pode alterar as permissões do seu próprio perfil.';
                continue;
            }
            foreach ($changed as $p) {
                if (!self::canDelegate($actor, $p)) {
                    $violations[] = "Sem autorização para delegar a permissão {$p}.";
                }
            }
        }

        return array_values(array_unique($violations));
    }

    /** @return array<string, array{added: list<string>, removed: list<string>}> */
    public static function rolePermissionsDiff(?Tenant $tenant, array $requested): array
    {
        $before = PermissionService::getRolePermissionsMap($tenant);
        $simulated = new Tenant();
        $simulated->setRawAttributes(['settings' => json_encode(array_merge((array) ($tenant?->settings ?? []), ['role_permissions' => $requested]))]);
        $after = PermissionService::getRolePermissionsMap($simulated);

        $diff = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $role) {
            $added = array_values(array_diff($after[$role] ?? [], $before[$role] ?? []));
            $removed = array_values(array_diff($before[$role] ?? [], $after[$role] ?? []));
            if ($added || $removed) {
                $diff[$role] = ['added' => $added, 'removed' => $removed];
            }
        }

        return $diff;
    }

    /** Papel que o actor pode atribuir a um utilizador. */
    public static function canAssignRole(User $actor, Role $role, ?Tenant $tenant = null): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }
        if ($role->name === 'super_admin') {
            return false;
        }
        if ($actor->hasRole('admin')) {
            return true;
        }
        if (in_array($role->name, self::NON_CONFIGURABLE_ROLES, true)) {
            return false;
        }

        $rolePerms = PermissionService::getRolePermissionsMap($tenant ?? $actor->tenant)[$role->name] ?? [];
        foreach ($rolePerms as $p) {
            if (in_array($p, self::PRIVILEGED_PERMISSIONS, true) || !$actor->hasPermission($p)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<int> ids dos papéis atribuíveis pelo actor */
    public static function assignableRoleIds(User $actor, ?Tenant $tenant = null): array
    {
        return Role::query()->get()
            ->filter(fn (Role $r) => self::canAssignRole($actor, $r, $tenant))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** O actor pode gerir (editar, desactivar, apagar, redefinir senha) o utilizador alvo? */
    public static function canManageUser(User $actor, User $target): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }
        if ($target->isSuperAdmin()) {
            return false;
        }
        if ($target->hasRole('admin')) {
            return $actor->hasRole('admin');
        }

        return true;
    }

    // ---------------------------------------------------- guarda de persistência

    public static function allowRolePermissionWrites(callable $callback): mixed
    {
        self::$rolePermissionWrites++;
        try {
            return $callback();
        } finally {
            self::$rolePermissionWrites--;
        }
    }

    /** `tenants.settings.role_permissions` só muda em HTTP pelo caminho validado. */
    public static function assertTenantRolePermissionsWritable(array $before, array $after): void
    {
        if (($before['role_permissions'] ?? null) == ($after['role_permissions'] ?? null)) {
            return;
        }
        if (SensitiveSettings::inHttp() && self::$rolePermissionWrites === 0) {
            throw new SensitiveSettingWriteException('As permissões dos perfis só podem ser alteradas pelo formulário de permissões, com autorização de delegação.');
        }
    }
}
