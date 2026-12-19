<?php

namespace App\Support\Settings;

use App\Exceptions\SensitiveSettingWriteException;
use Illuminate\Support\Str;

/**
 * Política central de definições sensíveis (C11.2).
 *
 * A decisão nunca depende da colação SQL: os nomes são normalizados
 * (largura total, caracteres invisíveis, acentos, maiúsculas, separadores)
 * antes de qualquer comparação. Durante um pedido HTTP, uma chave sensível só
 * pode ser gravada dentro de {@see allowWrites()} (endpoint dedicado com
 * `manage_integrations`, activação de licença); fora do HTTP (CLI, filas) as
 * escritas são de confiança. Variantes não canónicas de chaves sensíveis
 * nunca são gravadas.
 */
final class SensitiveSettings
{
    /** Credenciais de integração: só o endpoint dedicado (manage_integrations). */
    public const INTEGRATION_KEYS = ['cloud_sync_token', 'cloud_sync_url'];

    /** Definições privilegiadas que os formulários genéricos de chave/valor nunca gravam. */
    public const PRIVILEGED_KEYS = ['role_permissions'];

    /** Nomes canónicos: ASCII minúsculo com sublinhados. */
    public const CANONICAL_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    /** Nomes que parecem segredos (aplicado à forma normalizada). */
    private const SECRET_PATTERN = '/(^|_)(token|tokens|secret|secrets|password|passwd|pwd|apikey|api_key|private_key|privatekey|credential|credentials)($|_)/';

    private static int $httpDepth = 0;
    private static int $allowDepth = 0;

    public static function fold(string $key): string
    {
        // Formas de largura total (U+FF01–U+FF5E) para ASCII.
        $key = preg_replace_callback('/[\x{FF01}-\x{FF5E}]/u', fn ($m) => mb_chr(mb_ord($m[0]) - 0xFEE0), $key) ?? $key;
        // Caracteres de formatação/controlo (zero-width, BOM…) e marcas combinatórias.
        $key = preg_replace('/[\p{Cf}\p{Cc}\p{Mn}]+/u', '', $key) ?? $key;
        $key = Str::ascii($key);
        $key = strtolower($key);
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? $key;

        return trim($key, '_');
    }

    public static function isCanonical(string $key): bool
    {
        return preg_match(self::CANONICAL_PATTERN, $key) === 1;
    }

    public static function isIntegrationKey(string $key): bool
    {
        return in_array(self::fold($key), self::INTEGRATION_KEYS, true);
    }

    public static function isSecretLike(string $key): bool
    {
        return preg_match(self::SECRET_PATTERN, self::fold($key)) === 1;
    }

    /** Chaves que exigem o caminho autorizado para serem gravadas. */
    public static function isSensitive(string $key): bool
    {
        return self::isIntegrationKey($key) || self::isSecretLike($key);
    }

    /** Chaves que nenhum formulário genérico pode gravar. */
    public static function isBlockedForGeneralForms(string $key): bool
    {
        return self::isSensitive($key) || in_array(self::fold($key), self::PRIVILEGED_KEYS, true);
    }

    /** Executa escritas sensíveis autorizadas (o chamador já verificou a permissão). */
    public static function allowWrites(callable $callback): mixed
    {
        self::$allowDepth++;
        try {
            return $callback();
        } finally {
            self::$allowDepth--;
        }
    }

    public static function enterHttp(): void
    {
        self::$httpDepth++;
    }

    public static function leaveHttp(): void
    {
        self::$httpDepth = max(0, self::$httpDepth - 1);
    }

    public static function inHttp(): bool
    {
        return self::$httpDepth > 0;
    }

    public static function guardActive(): bool
    {
        return self::$httpDepth > 0 && self::$allowDepth === 0;
    }

    /** Verificação de persistência de uma linha `settings`. */
    public static function assertSettingWritable(string $key, bool $valueChanging): void
    {
        $canonical = self::isCanonical($key);

        if (!$canonical && self::isSensitive($key)) {
            throw new SensitiveSettingWriteException('Nome de definição sensível não canónico recusado.');
        }

        if (self::$httpDepth > 0 && !$canonical) {
            throw new SensitiveSettingWriteException('Nome de definição inválido.');
        }

        if ($valueChanging && self::isSensitive($key) && self::guardActive()) {
            throw new SensitiveSettingWriteException('Esta definição só pode ser alterada pelo endpoint de integrações (manage_integrations).');
        }
    }

    /**
     * Verificação de persistência de `tenants.settings` (JSON): nenhuma chave sensível
     * pode ser acrescentada, alterada ou removida fora do caminho autorizado.
     */
    public static function assertTenantSettingsWritable(array $before, array $after): void
    {
        $sensitive = function (array $settings): array {
            $out = [];
            foreach ($settings as $k => $v) {
                if (is_string($k) && self::isSensitive($k)) {
                    $out[$k] = $v;
                }
            }
            ksort($out);

            return $out;
        };

        $old = $sensitive($before);
        $new = $sensitive($after);

        foreach (array_keys($new) as $k) {
            if (!self::isCanonical($k) && (!array_key_exists($k, $old) || $old[$k] !== $new[$k])) {
                throw new SensitiveSettingWriteException('Nome de definição sensível não canónico recusado.');
            }
        }

        if ($old !== $new && self::guardActive()) {
            throw new SensitiveSettingWriteException('Esta definição só pode ser alterada pelo endpoint de integrações (manage_integrations).');
        }
    }
}
