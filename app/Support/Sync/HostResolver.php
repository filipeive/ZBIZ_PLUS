<?php

namespace App\Support\Sync;

/** Resolve um nome de host para os seus endereços IP (A e AAAA). Injectável para testes. */
interface HostResolver
{
    /** @return list<string> */
    public function resolve(string $host): array;
}
