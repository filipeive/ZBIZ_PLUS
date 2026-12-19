<?php

namespace App\Support\Sync;

/**
 * Token mestre de sincronização da plataforma (C9.1).
 *
 * Só existe quando CLOUD_SYNC_TOKEN (ou SYNC_TOKEN) está definido
 * explicitamente. Não há valor por omissão: sem configuração, a
 * autenticação por token mestre fica desactivada (falha fechada).
 * O antigo valor por omissão, público no histórico do código, é sempre
 * recusado; guarda-se apenas o seu sha256 para o reconhecer.
 */
final class MasterSyncToken
{
    /** sha256 do antigo valor por omissão publicado no código (nunca aceite). */
    private const LEGACY_DEFAULT_SHA256 = 'ad67ab75acc1a962a28313fad840828b578aff0b881952bc14115e7b32fa6237';

    /** Valor configurado e utilizável, ou null quando ausente/inválido. Nunca registar o retorno. */
    public static function configured(): ?string
    {
        $value = config('services.sync.token');

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || self::isLegacyDefault($value)) {
            return null;
        }

        return $value;
    }

    public static function isConfigured(): bool
    {
        return self::configured() !== null;
    }

    /** Comparação em tempo constante; falso se o mestre não estiver configurado. */
    public static function matches(?string $provided): bool
    {
        $master = self::configured();

        if ($master === null || $provided === null || trim($provided) === '') {
            return false;
        }

        return hash_equals($master, trim($provided));
    }

    public static function isLegacyDefault(?string $value): bool
    {
        return is_string($value) && hash_equals(self::LEGACY_DEFAULT_SHA256, hash('sha256', trim($value)));
    }
}
