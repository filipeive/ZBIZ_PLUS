<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adiciona cabeçalhos de segurança HTTP recomendados para confiança digital (Trust & Safety),
 * proteção contra clickjacking, MIME sniffing e exposição de referrer.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), interest-cohort=()',
            false
        );

        $host = strtolower((string) $request->getHost());
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $isHttps = $request->isSecure() || str_starts_with((string) config('app.url'), 'https://');

        if ($isHttps && !$isLocalHost) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
                false
            );
        }

        return $response;
    }
}
