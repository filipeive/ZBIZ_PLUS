<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\FinancialAccount;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\LicenseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class OfflineSetupCommand extends Command
{
    use \App\Console\Concerns\ReadsPrivilegedPassword;

    protected $signature = 'zbiz:offline-setup
                            {--db=sqlite : Motor de BD local (sqlite ou mysql)}
                            {--cloud-url=https://zbizplus.online/api/sync/ingest : Endpoint de sincronização na nuvem}
                            {--sync-token= : Token inicial de sincronização (opcional; a activação da licença define-o)}
                            {--sync-mode=auto : Modo de sync (auto = quando houver internet, manual = apenas manual)}
                            {--license-key= : Chave serial ZBIZ-... ou token assinado}
                            {--license-file= : Caminho para ficheiro .lic/.txt contendo a licença}
                            {--admin-email= : Email do utilizador administrador local (por omissão usa o email da nuvem)}
                            {--admin-password= : Senha inicial do administrador local (obrigatória quando se cria a empresa; sem ela é pedida de forma oculta)}
                            {--env-path= : Caminho alternativo do .env (usado em testes)}
                            {--no-migrate : Não executar migrações/seeders (útil em testes)}';

    protected $description = 'Configura o ambiente local offline-first (Windows/Linux), base de dados, sincronização híbrida e licença inicial';

    public function handle(LicenseService $licenses): int
    {
        $db = strtolower(trim((string) $this->option('db'))) === 'mysql' ? 'mysql' : 'sqlite';
        $cloudUrl = trim((string) $this->option('cloud-url')) ?: 'https://zbizplus.online/api/sync/ingest';
        $syncToken = trim((string) $this->option('sync-token'));
        $syncMode = strtolower(trim((string) $this->option('sync-mode'))) === 'manual' ? 'manual' : 'auto';
        $customEnv = trim((string) $this->option('env-path'));
        $envPath = $customEnv !== '' ? $customEnv : base_path('.env');
        $examplePath = base_path('.env.example');

        if (!is_file($envPath)) {
            if (is_file($examplePath)) {
                copy($examplePath, $envPath);
            } else {
                file_put_contents($envPath, "APP_NAME=\"ZBIZ+\"\nAPP_KEY=\n");
            }
            $this->info("[1/4] Ficheiro de ambiente criado em {$envPath}");
        } else {
            $this->info("[1/4] Ficheiro de ambiente detetado em {$envPath}");
        }

        $envUpdates = [
            'APP_URL' => 'http://127.0.0.1:8000',
            'INSTALLATION_MODE' => 'offline',
            'DB_CONNECTION' => $db,
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'CLOUD_SYNC_URL' => $cloudUrl,
            'SYNC_MODE' => $syncMode,
        ];

        // Só grava o token se for indicado: sem valor por omissão (C9.1) e sem apagar um token já existente.
        if ($syncToken !== '') {
            $envUpdates['CLOUD_SYNC_TOKEN'] = $syncToken;
        }

        $removeKeys = $db === 'sqlite' ? ['DB_DATABASE'] : [];
        $this->upsertEnvFile($envPath, $envUpdates, $removeKeys);

        if ($db === 'sqlite' && !$this->option('no-migrate')) {
            $sqlitePath = database_path('database.sqlite');
            if (!is_dir(dirname($sqlitePath))) {
                mkdir(dirname($sqlitePath), 0775, true);
            }
            if (!is_file($sqlitePath)) {
                touch($sqlitePath);
            }
        }

        if ($customEnv === '') {
            config([
                'database.default' => $db,
                'services.sync.cloud_url' => $cloudUrl,
                'services.sync.token' => $syncToken !== '' ? $syncToken : config('services.sync.token'),
                'services.sync.mode' => $syncMode,
            ]);
            if ($db === 'sqlite') {
                config(['database.connections.sqlite.database' => database_path('database.sqlite')]);
            }
            DB::purge();
        }

        $this->info("[2/4] Configuração offline-first gravada (BD={$db}, SYNC_MODE={$syncMode}).");

        if (!$this->option('no-migrate')) {
            if ($customEnv === '') {
                Artisan::call('config:clear');
                config([
                    'database.default' => $db,
                    'services.sync.cloud_url' => $cloudUrl,
                    'services.sync.token' => $syncToken !== '' ? $syncToken : config('services.sync.token'),
                    'services.sync.mode' => $syncMode,
                ]);
                if ($db === 'sqlite') {
                    config(['database.connections.sqlite.database' => database_path('database.sqlite')]);
                }
                DB::purge();
            }

            $this->info('[3/4] A executar migrações e seeders essenciais...');
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DatabaseSeeder', '--force' => true]);
        } else {
            $this->line('[3/4] --no-migrate ativo: migrações ignoradas.');
        }

        $rawLicense = $this->resolveLicenseInput();
        if ($rawLicense !== null) {
            // C11.1: sem palavra-passe por omissão. Resolvida antes de criar a empresa ou activar a licença.
            $adminPassword = null;
            if (!Tenant::withoutGlobalScopes()->exists()) {
                $adminPassword = $this->resolveInitialAdminPassword();
                if ($adminPassword === null) {
                    return self::FAILURE;
                }
            }

            try {
                [$tenant, $adminEmail] = $this->ensureLocalTenantForLicense($rawLicense, $licenses, $adminPassword);
                $activated = $licenses->activateForTenant($rawLicense, $tenant);
                $this->info("[4/4] Licença ativada com sucesso para '{$tenant->name}' (Estado: {$activated->status}).");
                if ($adminEmail) {
                    $this->line("      Login administrador local: {$adminEmail}");
                }
            } catch (Throwable $e) {
                $this->error('[!] Falha ao ativar a licença fornecida: ' . $e->getMessage());
                return self::FAILURE;
            }
        } else {
            $this->line('[4/4] Nenhuma chave/ficheiro de licença fornecido agora (pode ativar posteriormente em /license/activate).');
        }

        return self::SUCCESS;
    }

    /** Palavra-passe do administrador inicial: --admin-password ou pergunta oculta; validada; nunca impressa. */
    private function resolveInitialAdminPassword(): ?string
    {
        $password = (string) $this->option('admin-password');
        if ($password === '') {
            $password = (string) $this->readPrivilegedPassword();
        }

        if ($password === '') {
            $this->error('[!] Indique a palavra-passe do administrador local (--admin-password ou modo interactivo). A empresa e o administrador não foram criados.');

            return null;
        }

        if ($errors = \App\Support\Auth\PrivilegedPasswordPolicy::errors($password)) {
            $this->error('[!] Palavra-passe do administrador recusada: ' . implode(' ', $errors) . ' A empresa e o administrador não foram criados.');

            return null;
        }

        return $password;
    }

    private function resolveLicenseInput(): ?string
    {
        $licenseFile = trim((string) $this->option('license-file'));
        if ($licenseFile !== '') {
            if (!is_file($licenseFile) || !is_readable($licenseFile)) {
                throw new \RuntimeException("Ficheiro de licença não encontrado ou ilegível: {$licenseFile}");
            }
            $fileContent = trim((string) file_get_contents($licenseFile));
            return $fileContent !== '' ? $fileContent : null;
        }

        $licenseKey = trim((string) $this->option('license-key'));
        return $licenseKey !== '' ? $licenseKey : null;
    }

    /**
     * @return array{0: Tenant, 1: ?string}
     */
    private function ensureLocalTenantForLicense(string $rawLicense, LicenseService $licenses, ?string $adminPassword = null): array
    {
        $existing = Tenant::withoutGlobalScopes()->first();
        if ($existing) {
            $existingEmail = User::withoutGlobalScopes()
                ->where('tenant_id', $existing->id)
                ->value('email');
            return [$existing, $existingEmail ?: $existing->email];
        }

        $verified = $licenses->verifyToken($rawLicense);
        $payload = $verified['payload'] ?? [];
        $tenantName = (string) (data_get($payload, 'tenant.name') ?: 'Empresa Local ZBIZ+');
        $tenantSlug = (string) (data_get($payload, 'tenant.slug') ?: (Str::slug($tenantName) ?: 'empresa-local'));
        $businessType = (string) (data_get($payload, 'tenant.business_type') ?: 'retail');
        $tenantEmail = data_get($payload, 'tenant.email');
        $tenantPhone = data_get($payload, 'tenant.phone');
        $tenantNuit = data_get($payload, 'tenant.nuit');

        $tenant = Tenant::create([
            'name' => $tenantName,
            'slug' => $tenantSlug,
            'subdomain' => $tenantSlug,
            'email' => is_string($tenantEmail) && trim($tenantEmail) !== '' ? trim($tenantEmail) : null,
            'phone' => is_string($tenantPhone) && trim($tenantPhone) !== '' ? trim($tenantPhone) : null,
            'nuit' => is_string($tenantNuit) && trim($tenantNuit) !== '' ? trim($tenantNuit) : null,
            'business_type' => $businessType,
            'currency' => 'MZN',
            'status' => 'active',
            'installation_mode' => 'offline',
            'license_status' => 'pending',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sede Principal',
            'code' => 'SEDE',
            'is_main' => true,
            'is_active' => true,
        ]);

        FinancialAccount::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'caixa-principal'],
            [
                'branch_id' => $branch->id,
                'name' => 'Caixa Principal',
                'type' => 'cash',
                'current_balance' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $customEmail = trim((string) $this->option('admin-email'));
        $adminEmail = $customEmail !== ''
            ? $customEmail
            : (filter_var((string) $tenantEmail, FILTER_VALIDATE_EMAIL)
                ? (string) $tenantEmail
                : 'admin@' . $tenantSlug . '.local');
        if ($adminPassword === null) {
            throw new \RuntimeException('Palavra-passe do administrador inicial em falta.');
        }

        if (!User::where('email', $adminEmail)->exists()) {
            User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => 'Administrador ' . $tenantName,
                'email' => $adminEmail,
                'phone' => is_string($tenantPhone) && trim($tenantPhone) !== '' ? trim($tenantPhone) : null,
                'password' => Hash::make($adminPassword),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]);
        }

        return [$tenant, $adminEmail];
    }

    private function upsertEnvFile(string $envPath, array $updates, array $removeKeys = []): void
    {
        $raw = (string) file_get_contents($envPath);
        $lines = preg_split('/\r\n|\n|\r/', rtrim($raw, "\r\n")) ?: [];

        $hasAppKey = false;
        foreach ($lines as $idx => $line) {
            foreach ($removeKeys as $rm) {
                if (preg_match('/^' . preg_quote($rm, '/') . '=/', $line)) {
                    unset($lines[$idx]);
                    continue 2;
                }
            }
            if (preg_match('/^APP_KEY=(.*)$/', $line, $m)) {
                $val = trim((string) $m[1]);
                if ($val !== '') {
                    $hasAppKey = true;
                }
            }
        }
        $lines = array_values($lines);

        if (!$hasAppKey) {
            $updates['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
        }

        foreach ($updates as $key => $val) {
            $formatted = preg_match('/[\s#"\'$]/', (string) $val)
                ? '"' . str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], (string) $val) . '"'
                : (string) $val;
            $lineStr = $key . '=' . $formatted;
            $replaced = false;
            foreach ($lines as $idx => $ln) {
                if (preg_match('/^' . preg_quote($key, '/') . '=/', $ln)) {
                    $lines[$idx] = $lineStr;
                    $replaced = true;
                }
            }
            if (!$replaced) {
                $lines[] = $lineStr;
            }
        }

        file_put_contents($envPath, implode("\n", $lines) . "\n");
    }
}
