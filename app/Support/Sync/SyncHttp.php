<?php

namespace App\Support\Sync;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** Cliente HTTP para destinos validados: IP fixado, sem redireccionamentos, timeouts e limite de resposta. */
final class SyncHttp
{
    public static function for(SyncTarget $target, int $timeoutSeconds, ?string $token = null): PendingRequest
    {
        $maxBytes = (int) config('services.sync.max_response_bytes', 1048576);
        $curl = [
            CURLOPT_PROTOCOLS       => $target->scheme === 'https' ? CURLPROTO_HTTPS : CURLPROTO_HTTP,
            CURLOPT_REDIR_PROTOCOLS => $target->scheme === 'https' ? CURLPROTO_HTTPS : CURLPROTO_HTTP,
            // C10-F06: ignorar HTTP(S)_PROXY/ALL_PROXY do ambiente; a fixação de IP só vale em ligação directa.
            CURLOPT_PROXY           => '',
            CURLOPT_NOPROXY         => '*',
        ];
        if ($target->pinnedIp !== null && !filter_var($target->host, FILTER_VALIDATE_IP)) {
            $ip = str_contains($target->pinnedIp, ':') ? '[' . $target->pinnedIp . ']' : $target->pinnedIp;
            $curl[CURLOPT_RESOLVE] = ["{$target->host}:{$target->port}:{$ip}"];
        }

        return Http::withOptions([
            'allow_redirects' => false,
            'proxy'           => '',
            'curl'            => $curl,
            // C10-F05: o limite aplica-se ao que é efectivamente recebido, com ou sem Content-Length.
            'progress'        => function ($downloadTotal, $downloaded) use ($maxBytes) {
                if ($downloaded > $maxBytes || $downloadTotal > $maxBytes) {
                    throw new RuntimeException('Resposta demasiado grande.');
                }
            },
            'on_headers'      => function (ResponseInterface $response) use ($maxBytes) {
                $length = (int) $response->getHeaderLine('Content-Length');
                if ($length > $maxBytes) {
                    throw new RuntimeException('Resposta demasiado grande.');
                }
            },
        ])
            ->connectTimeout(min(5, $timeoutSeconds))
            ->timeout($timeoutSeconds)
            ->withHeaders(array_filter(['X-Sync-Token' => $token, 'Accept' => 'application/json']));
    }

    /** Um redireccionamento nunca é seguido: é tratado como falha. */
    public static function isRedirect(int $status): bool
    {
        return $status >= 300 && $status < 400;
    }
}
