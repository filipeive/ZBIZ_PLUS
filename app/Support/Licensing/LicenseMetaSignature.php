<?php

namespace App\Support\Licensing;

use Carbon\CarbonImmutable;

/**
 * C11 §7 (C10-E1): assinatura assimétrica (ECDSA P-256/SHA-256, openssl) dos metadados de
 * licença devolvidos pelo ingest da nuvem.
 *
 * - A nuvem assina com a chave privada (LICENSE_META_PRIVATE_KEY, PEM em base64) e indica o
 *   identificador da chave (LICENSE_META_KID).
 * - As instalações locais só aceitam uma renovação de licença vinda da sincronização se a
 *   assinatura for válida para um `kid` em LICENSE_META_PUBLIC_KEYS ("kid:pem_base64,..."),
 *   se o tenant_slug coincidir e se os metadados forem recentes.
 * - Várias chaves públicas em simultâneo permitem rodar a chave (transição por kid).
 * - Sem configuração, a nuvem não assina e as instalações ignoram renovações (fail-closed).
 */
final class LicenseMetaSignature
{
    private const VERSION = 'zbiz-license-meta-v1';

    /** Acrescenta kid e assinatura, se a nuvem tiver chave configurada. */
    public static function sign(array $meta): array
    {
        $kid = trim((string) config('license.meta_signing.kid', ''));
        $pem = self::decodePem((string) config('license.meta_signing.private_key', ''));
        if ($kid === '' || $pem === null) {
            return $meta;
        }
        $key = openssl_pkey_get_private($pem);
        if ($key === false) {
            return $meta;
        }

        $meta['kid'] = $kid;
        if (!openssl_sign(self::message($meta), $signature, $key, OPENSSL_ALGO_SHA256)) {
            unset($meta['kid']);

            return $meta;
        }
        $meta['signature'] = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        return $meta;
    }

    /** Verdadeiro só para metadados assinados por uma chave confiável, deste tenant e recentes. */
    public static function verify(array $meta, ?string $expectedTenantSlug): bool
    {
        $kid = is_string($meta['kid'] ?? null) ? $meta['kid'] : '';
        $sig = is_string($meta['signature'] ?? null) ? $meta['signature'] : '';
        $keys = self::publicKeys();
        if ($kid === '' || $sig === '' || !isset($keys[$kid])) {
            return false;
        }
        if ($expectedTenantSlug === null || !hash_equals($expectedTenantSlug, (string) ($meta['tenant_slug'] ?? ''))) {
            return false;
        }
        try {
            $serverTime = CarbonImmutable::parse((string) ($meta['server_time'] ?? ''));
        } catch (\Throwable) {
            return false;
        }
        $maxAge = max(1, (int) config('license.meta_signing.max_age_hours', 72));
        if ($serverTime->lt(now()->subHours($maxAge)) || $serverTime->gt(now()->addMinutes(10))) {
            return false;
        }

        $raw = base64_decode(strtr($sig, '-_', '+/') . str_repeat('=', (4 - strlen($sig) % 4) % 4), true);
        if ($raw === false) {
            return false;
        }

        return openssl_verify(self::message($meta), $raw, $keys[$kid], OPENSSL_ALGO_SHA256) === 1;
    }

    /** @return array<string, string> kid => PEM */
    public static function publicKeys(): array
    {
        $out = [];
        foreach (explode(',', (string) config('license.meta_signing.public_keys', '')) as $entry) {
            $entry = trim($entry);
            if ($entry === '' || !str_contains($entry, ':')) {
                continue;
            }
            [$kid, $b64] = explode(':', $entry, 2);
            $pem = self::decodePem($b64);
            if (trim($kid) !== '' && $pem !== null && openssl_pkey_get_public($pem) !== false) {
                $out[trim($kid)] = $pem;
            }
        }

        return $out;
    }

    private static function message(array $meta): string
    {
        return implode("\n", [
            self::VERSION,
            (string) ($meta['kid'] ?? ''),
            (string) ($meta['tenant_slug'] ?? ''),
            (string) ($meta['remote_license_status'] ?? ''),
            (string) ($meta['remote_license_expires_at'] ?? ''),
            (string) ($meta['remote_tenant_status'] ?? ''),
            (string) ($meta['server_time'] ?? ''),
        ]);
    }

    private static function decodePem(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (str_contains($value, '-----BEGIN')) {
            return $value;
        }
        $decoded = base64_decode($value, true);

        return $decoded !== false && str_contains($decoded, '-----BEGIN') ? $decoded : null;
    }
}
