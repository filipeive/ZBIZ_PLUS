<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante redirecionamento permanente (301) para a versão canónica sem "www." e em HTTPS
 * nos domínios públicos de produção, preservando ambientes locais/offline e verificação SSL.
 */
class ForceCanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return $next($request);
        }

        if (config('app.installation_mode') === 'offline' || env('INSTALLATION_MODE') === 'offline') {
            return $next($request);
        }

        if (str_starts_with(ltrim($request->getPathInfo(), '/'), '.well-known')) {
            return $next($request);
        }

        $host = strtolower((string) $request->getHost());
        if ($this->isLocalOrPrivateHost($host)) {
            return $next($request);
        }

        $appUrl = (string) config('app.url', '');
        $forceHttps = str_starts_with(strtolower($appUrl), 'https://');
        $isSecure = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https';
        $hasWww = str_starts_with($host, 'www.');

        if ($hasWww || ($forceHttps && !$isSecure)) {
            $targetHost = $hasWww ? substr($host, 4) : $host;
            $targetScheme = ($forceHttps || $isSecure) ? 'https' : $request->getScheme();
            $requestUri = $request->getRequestUri();

            return redirect()->away("{$targetScheme}://{$targetHost}{$requestUri}", 301);
        }

        return $next($request);
    }

    private function isLocalOrPrivateHost(string $host): bool
    {
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return true;
        }

        return preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $host) === 1;
    }
}
