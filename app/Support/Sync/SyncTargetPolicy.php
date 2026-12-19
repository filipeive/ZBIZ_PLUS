<?php

namespace App\Support\Sync;

/**
 * Política de destinos de saída para sync e backups (C9.3).
 *
 * - O destino vem sempre da configuração do servidor (definição do tenant
 *   gravada pelo endpoint dedicado, ou CLOUD_SYNC_URL), nunca do pedido.
 * - Só HTTPS (HTTP apenas para hosts listados pelo operador em SYNC_INSECURE_HTTP_HOSTS).
 * - O host tem de estar na lista do operador: host de CLOUD_SYNC_URL + SYNC_ALLOWED_HOSTS.
 * - Sem credenciais no URL.
 * - Todos os IPs resolvidos têm de ser públicos (sem loopback, privados,
 *   link-local, CGNAT, reservados), excepto com SYNC_ALLOW_PRIVATE_TARGETS=true.
 * - O IP validado é fixado no pedido (CURLOPT_RESOLVE) e os redireccionamentos
 *   não são seguidos.
 */
final class SyncTargetPolicy
{
    public function __construct(private readonly HostResolver $resolver)
    {
    }

    /** Validação sem DNS (para gravar a definição). */
    public function assertStructurallyAllowed(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);

        if ($url === '' || $parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new UnsafeSyncTargetException('URL de sincronização inválido.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeSyncTargetException('O URL não pode conter credenciais.');
        }

        $scheme = strtolower($parts['scheme']);
        $host = rtrim(strtolower(trim($parts['host'], '[]')), '.');

        if (!in_array($scheme, ['https', 'http'], true)) {
            throw new UnsafeSyncTargetException('Protocolo não permitido.');
        }

        if ($scheme === 'http' && !in_array($host, $this->insecureHttpHosts(), true)) {
            throw new UnsafeSyncTargetException('Só são permitidos destinos HTTPS.');
        }

        if (!in_array($host, $this->allowedHosts(), true)) {
            throw new UnsafeSyncTargetException('Destino não autorizado pelo operador da plataforma.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) && !$this->isAllowedIp($host)) {
            throw new UnsafeSyncTargetException('Destino interno ou reservado não permitido.');
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            throw new UnsafeSyncTargetException('Porta inválida.');
        }

        return [$scheme, $host, $port];
    }

    /** Validação completa no momento do envio, com resolução e fixação do IP. */
    public function resolve(string $url): SyncTarget
    {
        [$scheme, $host, $port] = $this->assertStructurallyAllowed($url);

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return new SyncTarget(trim($url), $scheme, $host, $port, $host);
        }

        $ips = $this->resolver->resolve($host);
        if ($ips === []) {
            throw new UnsafeSyncTargetException('Não foi possível resolver o servidor de sincronização.', true);
        }

        foreach ($ips as $ip) {
            if (!$this->isAllowedIp($ip)) {
                throw new UnsafeSyncTargetException('Destino interno ou reservado não permitido.');
            }
        }

        return new SyncTarget(trim($url), $scheme, $host, $port, $ips[0]);
    }

    public function isAllowedIp(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        if ((bool) config('services.sync.allow_private_targets', false)) {
            return true;
        }

        // IPv4 embebido em IPv6 (::ffff:a.b.c.d) é avaliado como IPv4.
        if (preg_match('/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/i', $ip, $m)) {
            $ip = $m[1];
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !$this->inCidr($ip, '100.64.0.0', 10)   // CGNAT
            && !$this->inCidr($ip, '198.18.0.0', 15);  // benchmarking
    }

    /** @return list<string> */
    public function allowedHosts(): array
    {
        $hosts = $this->hostList(config('services.sync.allowed_hosts', []));
        $cloudHost = parse_url((string) config('services.sync.cloud_url'), PHP_URL_HOST);
        if (is_string($cloudHost) && $cloudHost !== '') {
            $hosts[] = rtrim(strtolower(trim($cloudHost, '[]')), '.');
        }

        return array_values(array_unique($hosts));
    }

    /** Host configurado pelo operador (CLOUD_SYNC_URL): o único que recebe o token do ambiente. */
    public function operatorHost(): ?string
    {
        $host = parse_url((string) config('services.sync.cloud_url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? rtrim(strtolower(trim($host, '[]')), '.') : null;
    }

    /** @return list<string> */
    private function insecureHttpHosts(): array
    {
        return $this->hostList(config('services.sync.insecure_http_hosts', []));
    }

    private function hostList(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(fn ($h) => rtrim(strtolower(trim((string) $h, " []")), '.'), $items)));
    }

    private function inCidr(string $ip, string $subnet, int $bits): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        $mask = -1 << (32 - $bits);

        return (ip2long($ip) & $mask) === (ip2long($subnet) & $mask);
    }
}
