<?php

namespace App\Providers;

use App\Services\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Shared-hosting safety net: ensure i18n helper files are loaded even if
        // vendor/composer/autoload_files.php has not been regenerated after deploy.
        foreach (['dates.php', 'locale.php'] as $helper) {
            $path = app_path('Helpers/' . $helper);
            if (is_file($path)) {
                require_once $path;
            }
        }

        $this->app->singleton(TenantContext::class, function () {
            return new TenantContext();
        });

        $this->app->bind(\App\Support\Sync\HostResolver::class, \App\Support\Sync\DnsHostResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('testing')) {
            $this->configureIsolatedTestEnvironment();
        }

        // C12 §6: o dompdf usa base_path('public') por omissão; no alojamento a pasta pública é outra
        // (index.php chama usePublicPath) e toda a geração de PDF falhava com "Cannot resolve public path".
        if (!config('dompdf.public_path')) {
            config(['dompdf.public_path' => $this->app->publicPath()]);
        }

        // C11.6: expiração, inactividade e conta activa para tokens Sanctum.
        \Laravel\Sanctum\Sanctum::authenticateAccessTokensUsing(
            [\App\Support\Auth\ApiTokenPolicy::class, 'accepts']
        );

        // C13 (SEC-02/SEC-09): limites por IP na recuperação de palavra-passe. Limitadores com nome,
        // porque o throttle:N,M simples partilha a mesma chave (domínio|IP) entre rotas.
        RateLimiter::for('password-reset-request', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset-verify', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // C13 SEC-01: api/v1/public/* sem sessão. O IP é o da ligação: TRUSTED_PROXIES vazio
        // por omissão, por isso X-Forwarded-For não altera a chave.
        RateLimiter::for('public-api', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Fail closed before test traits can run migrations or seeders.
     * All configured names are redirected to independent in-memory SQLite databases,
     * so selecting a named connection cannot fall back to an external server.
     */
    private function configureIsolatedTestEnvironment(): void
    {
        $argv = implode(' ', $_SERVER['argv'] ?? []);
        if (PHP_SAPI !== 'cli' || ! (str_contains($argv, 'phpunit') || str_contains($argv, 'pest'))) {
            throw new \RuntimeException('APP_ENV=testing is restricted to the PHPUnit/Pest CLI test runner.');
        }

        $connections = config('database.connections', []);
        if (! is_array($connections) || $connections === []) {
            throw new \RuntimeException('No database connections are configured for tests.');
        }

        foreach (array_keys($connections) as $name) {
            config(["database.connections.{$name}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]]);
        }

        config(['database.default' => 'sqlite']);
        config(['queue.default' => 'sync']);
        config(['cache.default' => 'array']);
        config(['session.driver' => 'array']);
        config(['mail.default' => 'array']);
        config(['filesystems.default' => 'local']);

        // Laravel HTTP calls must be explicitly faked by each test.
        \Illuminate\Support\Facades\Http::preventStrayRequests();

        // Lote 1 §1: redireccionar filesystem, logs, sessões, cache, uploads e discos
        // nomeados para uma área temporária descartável, para que nenhum teste escreva
        // em storage/ de desenvolvimento ou produção.
        $this->isolateTestFilesystem();

        // Lote 1 §2: guarda fail-closed — migrations e seeders só avançam se a conexão
        // efectiva for SQLite :memory:, confirmado pelo PDO ao vivo (não só pela config).
        $this->guardDisposableDatabaseWrites();
    }

    /**
     * Redirect every writable filesystem surface to a disposable temp directory while
     * testing. Changing storage_path() alone is not enough: disk roots, log paths,
     * session/cache paths and the dompdf font/temp dirs were already materialised as
     * absolute strings at config-load time, so each one is rewritten explicitly here.
     * Development and production are untouched — this method only runs under testing.
     */
    private function isolateTestFilesystem(): void
    {
        $storage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zbiz-test-storage-'.getmypid();

        // Move the global storage root; storage_path() now resolves inside the temp dir.
        $this->app->useStoragePath($storage);

        // Create the writable sub-tree so code that checks is_writable()/is_dir()
        // (e.g. the /api/health storage probe) and raw fopen() writers see a real,
        // disposable directory instead of a missing path.
        foreach ([
            $storage.'/logs',
            $storage.'/framework/sessions',
            $storage.'/framework/cache/data',
            $storage.'/app/private',
            $storage.'/app/public',
            $storage.'/app/s3',
            $storage.'/fonts',
            $storage.'/dompdf',
        ] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }

        config([
            // Named local disks: roots were computed from the old storage_path().
            'filesystems.disks.local.root'  => $storage.'/app/private',
            'filesystems.disks.public.root' => $storage.'/app/public',
            // Any accidental use of the s3 disk must stay on local disk inside the temp
            // area and never open a network connection during tests.
            'filesystems.disks.s3' => [
                'driver' => 'local',
                'root'   => $storage.'/app/s3',
                'throw'  => false,
                'report' => false,
            ],
            // Logs: force a non-writing default and point every file channel into temp.
            'logging.default'                 => 'null',
            'logging.channels.single.path'    => $storage.'/logs/laravel.log',
            'logging.channels.daily.path'     => $storage.'/logs/laravel.log',
            'logging.channels.emergency.path' => $storage.'/logs/laravel.log',
            // File session/cache fall-backs (drivers are array in tests, but keep paths safe).
            'session.files'               => $storage.'/framework/sessions',
            'cache.stores.file.path'      => $storage.'/framework/cache/data',
            'cache.stores.file.lock_path' => $storage.'/framework/cache/data',
        ]);

        // dompdf materialises font_dir/font_cache from storage_path('fonts') and temp_dir
        // from sys_get_temp_dir(); redirect them so PDF tests never touch real storage.
        if (config()->has('dompdf.options.font_dir')) {
            config(['dompdf.options.font_dir' => $storage.'/fonts']);
        }
        if (config()->has('dompdf.options.font_cache')) {
            config(['dompdf.options.font_cache' => $storage.'/fonts']);
        }
        if (config()->has('dompdf.options.temp_dir')) {
            config(['dompdf.options.temp_dir' => $storage.'/dompdf']);
        }
    }

    /**
     * Fail-closed guard against migrations/seeders running on anything but a disposable
     * in-memory database. It checks the EFFECTIVE connection — opening the live PDO and
     * reading its driver and database name — not merely the declared env/config, so a
     * tampered or inherited connection is refused before the first write. Registered only
     * under testing, so legitimate production migrations are never affected.
     */
    private function guardDisposableDatabaseWrites(): void
    {
        $assert = static function (?string $connection = null): void {
            $name = $connection ?: (string) config('database.default');
            $conn = DB::connection($name);
            $driver = $conn->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $database = (string) $conn->getDatabaseName();

            if ($driver !== 'sqlite' || $database !== ':memory:') {
                throw new \RuntimeException(sprintf(
                    'Test DB guard: refusing migration/seed — effective connection "%s" is not SQLite :memory: (driver=%s, database=%s).',
                    $name,
                    (string) $driver,
                    $database
                ));
            }
        };

        $writeCommands = [
            'migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:reset',
            'migrate:rollback', 'migrate:install', 'db:seed', 'db:wipe', 'schema:dump',
        ];

        Event::listen(\Illuminate\Console\Events\CommandStarting::class, function ($event) use ($assert, $writeCommands): void {
            if (! in_array($event->command, $writeCommands, true)) {
                return;
            }

            $connection = null;
            try {
                if ($event->input->hasParameterOption('--database')) {
                    $value = $event->input->getParameterOption('--database');
                    $connection = is_string($value) && $value !== '' ? $value : null;
                }
            } catch (\Throwable) {
                $connection = null;
            }

            $assert($connection);
        });

        Event::listen(\Illuminate\Database\Events\MigrationsStarted::class, function ($event) use ($assert): void {
            $connection = null;
            $options = $event->options ?? null;
            if (is_array($options) && isset($options['database']) && is_string($options['database']) && $options['database'] !== '') {
                $connection = $options['database'];
            }

            $assert($connection);
        });
    }
}
