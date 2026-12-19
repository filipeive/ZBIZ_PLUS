<?php

namespace App\Http\Middleware;

use App\Support\Settings\SensitiveSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Marca o processamento de um pedido HTTP: activa o guarda de persistência de definições sensíveis (C11.2). */
class TrackSensitiveSettingsContext
{
    public function handle(Request $request, Closure $next): Response
    {
        SensitiveSettings::enterHttp();
        try {
            return $next($request);
        } finally {
            SensitiveSettings::leaveHttp();
        }
    }
}
