<?php

namespace App\Support\Sync;

use App\Models\Setting;

/**
 * Credencial de saída usada por esta instalação para enviar dados à nuvem (C9.1).
 *
 * Ordem: token próprio do tenant (definição `cloud_sync_token`) e, em falta,
 * o token configurado no ambiente desta instalação (CLOUD_SYNC_TOKEN).
 * Nunca há valor por omissão no código e o antigo valor público é ignorado.
 */
final class SyncCredentials
{
    public static function tenantToken(?int $tenantId): ?string
    {
        if (!$tenantId) {
            return null;
        }

        $value = Setting::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('key', 'cloud_sync_token')
            ->value('value');

        if (!is_string($value) || trim($value) === '' || MasterSyncToken::isLegacyDefault($value)) {
            return null;
        }

        return trim($value);
    }

    public static function environmentToken(): ?string
    {
        return MasterSyncToken::configured();
    }

    public static function outboundToken(?int $tenantId): ?string
    {
        return self::tenantToken($tenantId) ?? self::environmentToken();
    }

    /**
     * Token a enviar para um destino validado (C9.3): o token do tenant vai para
     * qualquer host autorizado; o token do ambiente (no servidor cloud, o mestre)
     * só vai para o host configurado pelo operador em CLOUD_SYNC_URL.
     */
    public static function outboundTokenFor(?int $tenantId, SyncTarget $target): ?string
    {
        $tenantToken = self::tenantToken($tenantId);
        if ($tenantToken !== null) {
            return $tenantToken;
        }

        $operatorHost = app(SyncTargetPolicy::class)->operatorHost();

        return $operatorHost !== null && $operatorHost === $target->host ? self::environmentToken() : null;
    }
}
