<?php

namespace Tests\Support;

use App\Support\Sync\HostResolver;

/**
 * Resolvedor de DNS para testes: nenhum teste faz resolução real.
 * Por omissão todos os nomes resolvem para um IP público fixo; nomes
 * específicos podem ser mapeados para IPs internos para testar bloqueios.
 */
class FakeHostResolver implements HostResolver
{
    public const DEFAULT_PUBLIC_IP = '93.184.216.34';

    /** @param array<string, list<string>> $map */
    public function __construct(public array $map = [])
    {
    }

    public function resolve(string $host): array
    {
        return $this->map[strtolower($host)] ?? [self::DEFAULT_PUBLIC_IP];
    }
}
