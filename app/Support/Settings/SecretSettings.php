<?php

namespace App\Support\Settings;

use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * Definições que são segredos (C9.2): nunca são devolvidas em claro (HTML,
 * JSON, logs ou auditoria) nem gravadas pelos formulários gerais.
 * A interface mostra apenas "configurado / não configurado".
 */
final class SecretSettings
{
    /** Chaves secretas. */
    public const SECRET_KEYS = ['cloud_sync_token'];

    /** Chaves de integração que só o endpoint dedicado (manage_integrations) pode gravar. */
    public const INTEGRATION_KEYS = SensitiveSettings::INTEGRATION_KEYS;

    public static function redact(array|Collection $settings): array|Collection
    {
        $isCollection = $settings instanceof Collection;
        $array = $isCollection ? $settings->all() : $settings;

        // C11.2: remove também variantes e qualquer chave com aspecto de segredo.
        foreach (array_keys($array) as $key) {
            if (is_string($key) && (in_array(SensitiveSettings::fold($key), self::SECRET_KEYS, true) || SensitiveSettings::isSecretLike($key))) {
                unset($array[$key]);
            }
        }

        return $isCollection ? collect($array) : $array;
    }

    public static function isConfigured(?Tenant $tenant, string $key = 'cloud_sync_token'): bool
    {
        if (!$tenant) {
            return false;
        }

        $value = Setting::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('key', $key)
            ->value('value');

        if (!is_string($value) || trim($value) === '') {
            $value = $tenant->settings[$key] ?? null;
        }

        return is_string($value) && trim($value) !== '';
    }

    /** Estado configurado/não configurado de cada segredo, para a interface. */
    public static function status(?Tenant $tenant): array
    {
        $status = [];
        foreach (self::SECRET_KEYS as $key) {
            $status[$key . '_configured'] = self::isConfigured($tenant, $key);
        }

        return $status;
    }
}
