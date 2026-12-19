<?php

namespace Tests\Feature\Security;

use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserActivity;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\OperationalMultiBranchSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** C11.1 — credenciais iniciais: sem palavras-passe por omissão, nunca impressas, nunca repostas. */
#[Group('c11-remediation')]
class C11SuperAdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG = 'C11-Fict!ciaSegura#2026';
    private const OTHER_STRONG = 'Outra-Fict!cia#Forte-77';
    private const WEAK = 'curta1A!';
    private const ENV_KEYS = ['SUPERADMIN_PASSWORD', 'SUPERADMIN_EMAIL', 'SUPERADMIN_NAME', 'SUPERADMIN_PHONE', 'ZBIZ_ALLOW_DEMO_SEEDERS'];

    private array $savedEnv = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::ENV_KEYS as $k) {
            $this->savedEnv[$k] = [getenv($k), $_ENV[$k] ?? null, $_SERVER[$k] ?? null];
            $this->setEnv($k, null);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $k => [$g, $e, $s]) {
            $this->setEnv($k, null);
            if ($g !== false) {
                putenv("{$k}={$g}");
            }
            if ($e !== null) {
                $_ENV[$k] = $e;
            }
            if ($s !== null) {
                $_SERVER[$k] = $s;
            }
        }
        $this->app->detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    private function superAdmins()
    {
        return User::withoutGlobalScopes()->whereHas('role', fn ($q) => $q->where('name', 'super_admin'));
    }

    private function makeSuperAdmin(string $email = 'owner@c11.invalid', string $password = self::STRONG): User
    {
        return User::withoutGlobalScopes()->create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Owner C11', 'email' => $email, 'password' => Hash::make($password), 'is_active' => true,
        ]);
    }

    // ------------------------------------------------------------- seeders

    public function test_database_seeder_no_longer_creates_a_super_admin(): void
    {
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->expectsOutputToContain('zbiz:super-admin:create')
            ->assertExitCode(0);

        $this->assertSame(0, $this->superAdmins()->count());
        $this->assertTrue(Role::where('name', 'super_admin')->exists());
        $this->assertGreaterThan(0, Plan::count());
    }

    public function test_reseeding_never_resets_an_existing_super_admin_password(): void
    {
        $owner = $this->makeSuperAdmin();
        $hash = $owner->password;
        $this->setEnv('SUPERADMIN_EMAIL', 'owner@c11.invalid');
        $this->setEnv('SUPERADMIN_PASSWORD', self::OTHER_STRONG);

        $this->seed(DatabaseSeeder::class);
        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertSame(1, $this->superAdmins()->count());
    }

    public function test_super_admin_seeder_fails_safely_without_explicit_credentials(): void
    {
        try {
            (new SuperAdminSeeder())->run();
            $this->fail('deveria falhar sem SUPERADMIN_PASSWORD');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('zbiz:super-admin:create', $e->getMessage());
        }
        $this->assertSame(0, $this->superAdmins()->count());
    }

    public function test_super_admin_seeder_rejects_weak_password_without_revealing_it(): void
    {
        $this->setEnv('SUPERADMIN_EMAIL', 'owner@c11.invalid');
        $this->setEnv('SUPERADMIN_PASSWORD', self::WEAK);

        try {
            (new SuperAdminSeeder())->run();
            $this->fail('deveria recusar palavra-passe fraca');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringNotContainsString(self::WEAK, $e->getMessage());
        }
        $this->assertSame(0, $this->superAdmins()->count());
    }

    public function test_super_admin_seeder_creates_platform_account_with_explicit_strong_password(): void
    {
        $this->setEnv('SUPERADMIN_EMAIL', 'Owner@C11.invalid');
        $this->setEnv('SUPERADMIN_PASSWORD', self::STRONG);

        $this->artisan('db:seed', ['--class' => SuperAdminSeeder::class, '--force' => true])
            ->doesntExpectOutputToContain(self::STRONG)
            ->assertExitCode(0);

        $owner = $this->superAdmins()->firstOrFail();
        $this->assertSame('owner@c11.invalid', $owner->email);
        $this->assertNull($owner->tenant_id);
        $this->assertTrue(Hash::check(self::STRONG, $owner->password));
    }

    public function test_default_password_literal_was_removed_from_seeders(): void
    {
        $source = file_get_contents(database_path('seeders/SuperAdminSeeder.php'));
        $this->assertDoesNotMatchRegularExpression("/env\\('SUPERADMIN_PASSWORD',\\s*'/", $source);
        $this->assertStringNotContainsString('Palavra-passe: {', $source);
    }

    // ------------------------------------------------------------- comandos

    public function test_create_command_with_hidden_prompt_never_prints_password(): void
    {
        Log::spy();

        $this->artisan('zbiz:super-admin:create', ['--email' => 'owner@c11.invalid', '--name' => 'Owner'])
            ->expectsQuestion('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)', self::STRONG)
            ->expectsQuestion('Confirme a palavra-passe', self::STRONG)
            ->expectsOutputToContain('a palavra-passe não é apresentada')
            ->doesntExpectOutputToContain(self::STRONG)
            ->assertExitCode(0);

        $owner = $this->superAdmins()->firstOrFail();
        $this->assertTrue(Hash::check(self::STRONG, $owner->password));
        $this->assertTrue(UserActivity::where('action', 'super_admin_created')->exists());
        $this->assertFalse(UserActivity::where('description', 'like', '%' . self::STRONG . '%')->exists());
        Log::shouldNotHaveReceived('info', [\Mockery::on(fn ($m) => str_contains((string) $m, self::STRONG))]);
    }

    public function test_create_command_fails_without_password_in_non_interactive_mode(): void
    {
        $this->artisan('zbiz:super-admin:create', ['--email' => 'owner@c11.invalid', '--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertSame(0, $this->superAdmins()->count());
    }

    public function test_create_command_rejects_mismatch_weak_and_existing_email(): void
    {
        $this->artisan('zbiz:super-admin:create', ['--email' => 'owner@c11.invalid'])
            ->expectsQuestion('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)', self::STRONG)
            ->expectsQuestion('Confirme a palavra-passe', self::OTHER_STRONG)
            ->assertExitCode(1);

        $this->artisan('zbiz:super-admin:create', ['--email' => 'owner@c11.invalid'])
            ->expectsQuestion('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)', self::WEAK)
            ->expectsQuestion('Confirme a palavra-passe', self::WEAK)
            ->doesntExpectOutputToContain(self::WEAK)
            ->assertExitCode(1);

        $this->assertSame(0, $this->superAdmins()->count());

        $existing = $this->makeSuperAdmin();
        $hash = $existing->password;
        $this->setEnv('SUPERADMIN_PASSWORD', self::OTHER_STRONG);
        $this->artisan('zbiz:super-admin:create', ['--email' => 'owner@c11.invalid', '--no-interaction' => true])
            ->expectsOutputToContain('reset-password')
            ->assertExitCode(1);
        $this->assertSame($hash, $existing->fresh()->password);
    }

    public function test_password_policy_rejects_predictable_passwords(): void
    {
        foreach (['', self::WEAK, 'semmaiusculas#2026x', 'SEMMINUSCULAS#2026X', 'SemNumeros#Fortes', 'SemSimbolos2026Abc',
                     'Zbiz-Plus#2026-Abc', 'Minha-Password#2026', 'Com Espaco#2026Ab'] as $candidate) {
            $this->assertFalse(\App\Support\Auth\PrivilegedPasswordPolicy::passes($candidate), "aceitou: {$candidate}");
        }
        $this->assertFalse(\App\Support\Auth\PrivilegedPasswordPolicy::passes('Owner-c11#2026Xy', 'owner@c11.invalid'));
        $this->assertTrue(\App\Support\Auth\PrivilegedPasswordPolicy::passes(self::STRONG, 'owner@c11.invalid'));
    }

    public function test_reset_command_recovers_access_and_revokes_tokens_and_sessions(): void
    {
        $owner = $this->makeSuperAdmin();
        $owner->createToken('c11-a');
        $owner->createToken('c11-b');
        $remember = $owner->fresh()->remember_token;

        $this->artisan('zbiz:super-admin:reset-password', ['--email' => 'owner@c11.invalid'])
            ->expectsConfirmation('Definir nova palavra-passe para owner@c11.invalid e terminar todas as sessões e tokens desta conta?', 'yes')
            ->expectsQuestion('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)', self::OTHER_STRONG)
            ->expectsQuestion('Confirme a palavra-passe', self::OTHER_STRONG)
            ->doesntExpectOutputToContain(self::OTHER_STRONG)
            ->assertExitCode(0);

        $fresh = $owner->fresh();
        $this->assertTrue(Hash::check(self::OTHER_STRONG, $fresh->password));
        $this->assertFalse(Hash::check(self::STRONG, $fresh->password));
        $this->assertSame(0, $fresh->tokens()->count());
        $this->assertNotSame($remember, $fresh->remember_token);
        $this->assertTrue(UserActivity::where('action', 'super_admin_password_reset')->exists());
    }

    public function test_reset_command_refuses_unknown_non_super_admin_and_weak_password(): void
    {
        $this->artisan('zbiz:super-admin:reset-password', ['--email' => 'ninguem@c11.invalid', '--no-interaction' => true])->assertExitCode(1);

        $tenant = Tenant::create(['name' => 'T C11', 'slug' => 't-c11', 'business_type' => 'retail', 'status' => 'active']);
        $admin = User::create([
            'tenant_id' => $tenant->id, 'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin', 'email' => 'admin@c11.invalid', 'password' => Hash::make(self::STRONG), 'is_active' => true,
        ]);
        $this->artisan('zbiz:super-admin:reset-password', ['--email' => 'admin@c11.invalid', '--no-interaction' => true])->assertExitCode(1);

        $owner = $this->makeSuperAdmin();
        $hash = $owner->password;
        $this->artisan('zbiz:super-admin:reset-password', ['--email' => 'owner@c11.invalid'])
            ->expectsConfirmation('Definir nova palavra-passe para owner@c11.invalid e terminar todas as sessões e tokens desta conta?', 'yes')
            ->expectsQuestion('Palavra-passe (mín. 12 caracteres, maiúsculas, minúsculas, números e símbolos)', self::WEAK)
            ->expectsQuestion('Confirme a palavra-passe', self::WEAK)
            ->assertExitCode(1);
        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertTrue(Hash::check(self::STRONG, $admin->fresh()->password));
    }

    // ------------------------------------------------------------- demo e instalação

    public function test_demo_seeders_are_blocked_outside_local_and_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        foreach ([OperationalMultiBranchSeeder::class, DemoUserSeeder::class] as $seeder) {
            try {
                (new $seeder())->run();
                $this->fail("{$seeder} não foi bloqueado em produção");
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('ZBIZ_ALLOW_DEMO_SEEDERS', $e->getMessage());
            }
        }
        $this->assertSame(0, User::withoutGlobalScopes()->count());
    }

    public function test_demo_server_override_never_creates_demo_platform_account(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->setEnv('ZBIZ_ALLOW_DEMO_SEEDERS', 'true');

        ob_start();
        try {
            (new OperationalMultiBranchSeeder())->run();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(0, $this->superAdmins()->count());
        $this->assertGreaterThan(0, User::withoutGlobalScopes()->count());
    }

    public function test_offline_setup_requires_explicit_strong_admin_password_before_creating_company(): void
    {
        $env = tempnam(sys_get_temp_dir(), 'c11env');
        try {
            $this->artisan('zbiz:offline-setup', [
                '--db' => 'sqlite', '--env-path' => $env, '--no-migrate' => true,
                '--license-key' => 'ZBIZ-FICT-C11-0000', '--no-interaction' => true,
            ])->assertExitCode(1);

            $this->artisan('zbiz:offline-setup', [
                '--db' => 'sqlite', '--env-path' => $env, '--no-migrate' => true,
                '--license-key' => 'ZBIZ-FICT-C11-0000', '--admin-password' => self::WEAK, '--no-interaction' => true,
            ])->doesntExpectOutputToContain(self::WEAK)->assertExitCode(1);

            $this->assertSame(0, Tenant::withoutGlobalScopes()->count());
            $this->assertSame(0, User::withoutGlobalScopes()->count());
        } finally {
            @unlink($env);
        }
    }

    public function test_new_tenant_command_has_no_default_password(): void
    {
        $this->seed(\Database\Seeders\PlanSeeder::class);

        $this->artisan('zbiz:new-tenant', [
            '--name' => 'Empresa C11', '--type' => 'retail', '--admin-name' => 'Admin', '--email' => 'admin@empresa-c11.invalid', '--nuit' => '400000001', '--phone' => '840000000',
            '--no-interaction' => true,
        ])->assertExitCode(1);

        $this->artisan('zbiz:new-tenant', [
            '--name' => 'Empresa C11', '--type' => 'retail', '--admin-name' => 'Admin', '--email' => 'admin@empresa-c11.invalid', '--nuit' => '400000001', '--phone' => '840000000',
            '--password' => self::WEAK, '--no-interaction' => true,
        ])->doesntExpectOutputToContain(self::WEAK)->assertExitCode(1);

        $this->assertSame(0, Tenant::withoutGlobalScopes()->count());
    }

    public function test_new_tenant_command_creates_company_with_explicit_strong_password(): void
    {
        $this->seed(\Database\Seeders\PlanSeeder::class);

        $this->artisan('zbiz:new-tenant', [
            '--name' => 'Empresa C11', '--type' => 'retail', '--admin-name' => 'Admin', '--email' => 'admin@empresa-c11.invalid',
            '--nuit' => '400000001', '--phone' => '840000000', '--password' => self::STRONG, '--no-interaction' => true,
        ])->doesntExpectOutputToContain(self::STRONG)->assertExitCode(0);

        $admin = User::withoutGlobalScopes()->where('email', 'admin@empresa-c11.invalid')->firstOrFail();
        $this->assertTrue(Hash::check(self::STRONG, $admin->password));
        $this->assertNotNull($admin->tenant_id);
    }

    public function test_offline_setup_accepts_strong_password_and_proceeds_to_license_check(): void
    {
        $env = tempnam(sys_get_temp_dir(), 'c11env');
        try {
            $this->artisan('zbiz:offline-setup', [
                '--db' => 'sqlite', '--env-path' => $env, '--no-migrate' => true,
                '--license-key' => 'ZBIZ-FICT-C11-0000', '--admin-password' => self::STRONG, '--no-interaction' => true,
            ])->expectsOutputToContain('Falha ao ativar a licença')
              ->doesntExpectOutputToContain(self::STRONG)
              ->assertExitCode(1);
        } finally {
            @unlink($env);
        }
    }
}
