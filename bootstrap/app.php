<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $trustedProxiesEnv = trim((string) env('TRUSTED_PROXIES', ''));
        $trustedProxies = $trustedProxiesEnv !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $trustedProxiesEnv))))
            : [];

        $middleware->trustProxies(at: $trustedProxies);

        $middleware->prepend(\App\Http\Middleware\ForceCanonicalUrl::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // C11.2: activa o guarda de persistência de definições sensíveis durante pedidos HTTP.
        $middleware->prepend(\App\Http\Middleware\TrackSensitiveSettingsContext::class);

        $middleware->web(append: [
            \App\Http\Middleware\IdentifyTenant::class,
            \App\Http\Middleware\EnforceTenantRouteBindings::class,
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\IdentifyTenant::class,
            \App\Http\Middleware\EnforceTenantRouteBindings::class,
        ]);

        // O tenant tem de estar resolvido ANTES do route model binding, para que o
        // TenantScope (e o modo suporte) se apliquem aos modelos vinculados; o guarda
        // de bindings corre logo DEPOIS, para verificar também modelos sem scope.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\IdentifyTenant::class,
        );
        $middleware->appendToPriorityList(
            after: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            append: \App\Http\Middleware\EnforceTenantRouteBindings::class,
        );

        $middleware->alias([
            'tenant'        => \App\Http\Middleware\IdentifyTenant::class,
            'tenant.required' => \App\Http\Middleware\EnsureTenantResolved::class,
            'owner'         => \App\Http\Middleware\EnsureOwnerAccess::class,
            'feature'       => \App\Http\Middleware\EnsurePlanFeature::class,
            'subscription'  => \App\Http\Middleware\CheckSubscriptionStatus::class,
            'permissions'   => \App\Http\Middleware\CheckPermissions::class,
            'permission'    => \App\Http\Middleware\CheckPermissions::class,
            'search.log'    => \App\Http\Middleware\SearchLogger::class,
            'temp.password' => \App\Http\Middleware\CheckTemporaryPassword::class,
            'settings.integrations' => \App\Http\Middleware\ProtectIntegrationSettings::class,
            'role.delegation' => \App\Http\Middleware\EnforceRolePermissionDelegation::class,
            'mpesa.webhook' => \App\Http\Middleware\VerifyMpesaWebhook::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $isDatabaseConnectionError = static function (\Throwable $e): bool {
            $connectionDriverCodes = [1044, 1045, 1049, 2002, 2003, 2005, 2006, 2013];
            $connectionPatterns = [
                'Connection refused',
                'No such file or directory',
                'Access denied',
                'MySQL server has gone away',
                'Lost connection to MySQL server',
                "Can't connect to",
                'could not find driver',
                'SQLSTATE[HY000] [2002]',
                'SQLSTATE[HY000] [2003]',
                'SQLSTATE[HY000] [2006]',
                'SQLSTATE[HY000] [1045]',
                'SQLSTATE[HY000] [1049]',
            ];

            for ($cur = $e; $cur !== null; $cur = $cur->getPrevious()) {
                $errorInfo = property_exists($cur, 'errorInfo') && is_array($cur->errorInfo) ? $cur->errorInfo : [];
                $driverCode = isset($errorInfo[1]) ? (int) $errorInfo[1] : (int) $cur->getCode();
                if (in_array($driverCode, $connectionDriverCodes, true)) {
                    return true;
                }

                $sqlState = isset($errorInfo[0]) ? (string) $errorInfo[0] : (string) $cur->getCode();
                if (str_starts_with($sqlState, '08')) {
                    return true;
                }

                $msg = $cur->getMessage();
                foreach ($connectionPatterns as $pattern) {
                    if (str_contains($msg, $pattern)) {
                        return true;
                    }
                }
            }

            return false;
        };

        $exceptions->render(function (\PDOException $e, \Illuminate\Http\Request $request) use ($isDatabaseConnectionError) {
            if (!$isDatabaseConnectionError($e)) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'database_offline',
                    'message' => 'O serviço de base de dados está temporariamente indisponível ou a inicializar.',
                    'retry_after' => 10,
                ], 503);
            }

            return response()->view('errors.database', ['exception' => $e], 503);
        });
    })->create();
