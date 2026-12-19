<?php

namespace App\Support\Sync;

/** Destino validado, com o IP fixado no momento da validação (contra DNS rebinding). */
final class SyncTarget
{
    public function __construct(
        public readonly string $url,
        public readonly string $scheme,
        public readonly string $host,
        public readonly int $port,
        public readonly ?string $pinnedIp,
    ) {
    }

    /** Mesmo host, outro caminho (ex.: /api/sync/backup-upload, /up). */
    public function withPath(string $path): self
    {
        $default = $this->scheme === 'https' ? 443 : 80;
        $port = $this->port === $default ? '' : ':' . $this->port;
        $hostPart = str_contains($this->host, ':') ? '[' . $this->host . ']' : $this->host;

        return new self("{$this->scheme}://{$hostPart}{$port}" . '/' . ltrim($path, '/'), $this->scheme, $this->host, $this->port, $this->pinnedIp);
    }
}
