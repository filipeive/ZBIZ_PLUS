<?php

namespace Tests\Feature\Security;

use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C11.5 — o log técnico global (laravel.log) é exclusivo da plataforma; os logs do tenant
 * (registo de actividade) continuam isolados por tenant. Usa um storage temporário:
 * o log real do projecto nunca é lido nem alterado.
 */
#[Group('c11-remediation')]
class C11PlatformLogsTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const LOG = "[2026-12-01 10:00:00] local.INFO: venda tenant A nuit 400000001\n"
        . "[2026-12-01 10:01:00] local.ERROR: falha tenant B cliente@b.invalid\n"
        . "[2026-12-01 10:02:00] local.INFO: rotina plataforma\n";

    private string $storage;
    private User $cashierA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir() . '/c11-logs-' . bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->storage . '/logs');
        file_put_contents($this->storage . '/logs/laravel.log', self::LOG);
        $this->app->useStoragePath($this->storage);
        $this->assertStringStartsWith($this->storage, storage_path('logs/laravel.log'));

        $this->buildSecurityTenants();
        $this->cashierA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa A', 'email' => 'caixa.a@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function logFile(): string
    {
        return $this->storage . '/logs/laravel.log';
    }

    public function test_tenant_users_are_refused_for_view_export_search_and_clear(): void
    {
        // O gerente recebe view_logs explicitamente (fixture fora do HTTP).
        $settings = $this->tenantA->fresh()->settings;
        $settings['role_permissions']['manager'][] = 'view_logs';
        $this->tenantA->forceFill(['settings' => $settings])->save();
        Cache::flush();
        $this->assertTrue($this->managerA->fresh()->hasPermission('view_logs'));
        $this->assertTrue($this->adminA->hasPermission('view_logs'));

        foreach ([$this->adminA, $this->managerA->fresh(), $this->cashierA, $this->adminB] as $user) {
            $this->app['auth']->forgetGuards();
            $this->actAsTenantUser($user)->getJson('/admin/logs')->assertForbidden();
            $this->actAsTenantUser($user)->getJson('/admin/logs?q=tenant')->assertForbidden();
            $this->actAsTenantUser($user)->get('/admin/logs/export')->assertForbidden();
            $this->actAsTenantUser($user)->deleteJson('/admin/logs/clear')->assertForbidden();
        }

        $this->assertSame(self::LOG, file_get_contents($this->logFile()));
        $this->assertSame(['laravel.log'], array_map('basename', File::files($this->storage . '/logs')));
    }

    public function test_super_admin_in_support_mode_is_refused(): void
    {
        $support = [
            'is_support_mode' => true,
            'support_owner_id' => $this->superAdmin->id,
            'current_tenant_id' => $this->tenantA->id,
            'current_branch_id' => $this->branchA->id,
        ];
        // Controlo: a sessão de suporte é válida (a consola global também fica bloqueada).
        $this->actingAs($this->superAdmin)->withSession($support)->get('/owner/tenants')->assertForbidden();
        $this->actingAs($this->superAdmin)->withSession($support)->getJson('/admin/logs')->assertForbidden();
        $this->actingAs($this->superAdmin)->withSession($support)->deleteJson('/admin/logs/clear')->assertForbidden();

        $this->assertSame(self::LOG, file_get_contents($this->logFile()));
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/admin/logs')->assertRedirect();
        $this->delete('/admin/logs/clear')->assertRedirect();
        $this->assertSame(self::LOG, file_get_contents($this->logFile()));
    }

    public function test_platform_owner_can_view_search_and_limit(): void
    {
        $this->actingAs($this->superAdmin)->getJson('/admin/logs')->assertOk()
            ->assertJsonPath('lines', 3)->assertJsonPath('logs', self::LOG);

        $res = $this->actingAs($this->superAdmin)->getJson('/admin/logs?q=TENANT B')->assertOk()->assertJsonPath('lines', 1);
        $this->assertStringContainsString('falha tenant B', $res->json('logs'));

        $this->actingAs($this->superAdmin)->getJson('/admin/logs?lines=1')->assertOk()
            ->assertJsonPath('lines', 1)->assertJsonPath('logs', "[2026-12-01 10:02:00] local.INFO: rotina plataforma\n");
        $this->actingAs($this->superAdmin)->getJson('/admin/logs?lines=5000')->assertStatus(422);

        $audits = UserActivity::where('action', 'platform_log_viewed')->pluck('description')->implode(' | ');
        $this->assertStringNotContainsString('TENANT B', $audits, 'o termo pesquisado não é auditado');
        $this->assertNull(UserActivity::where('action', 'platform_log_viewed')->value('tenant_id'));
    }

    public function test_platform_owner_can_export(): void
    {
        $res = $this->actingAs($this->superAdmin)->get('/admin/logs/export')->assertOk();
        $this->assertStringContainsString('attachment', (string) $res->headers->get('content-disposition'));
        $this->assertSame(self::LOG, file_get_contents($res->getFile()->getPathname()));
        $this->assertTrue(UserActivity::where('action', 'platform_log_exported')->where('user_id', $this->superAdmin->id)->exists());
    }

    public function test_clear_archives_instead_of_deleting(): void
    {
        $res = $this->actingAs($this->superAdmin)->deleteJson('/admin/logs/clear')->assertOk();

        $archive = $this->storage . '/logs/' . $res->json('archive');
        $this->assertFileExists($archive);
        $this->assertSame(self::LOG, file_get_contents($archive), 'o histórico é preservado');
        $this->assertSame('', file_get_contents($this->logFile()));
        $this->assertTrue(UserActivity::where('action', 'platform_log_archived')->where('user_id', $this->superAdmin->id)->exists());

        $this->actingAs($this->superAdmin)->deleteJson('/admin/logs/clear')->assertOk();
        $this->assertCount(2, File::files($this->storage . '/logs'), 'um log vazio não gera novo arquivo');
    }

    public function test_tenant_activity_log_stays_isolated(): void
    {
        UserActivity::create(['tenant_id' => $this->tenantA->id, 'user_id' => $this->adminA->id, 'action' => 'update', 'description' => 'actividade-exclusiva-A']);
        UserActivity::create(['tenant_id' => $this->tenantB->id, 'user_id' => $this->adminB->id, 'action' => 'update', 'description' => 'actividade-exclusiva-B']);
        UserActivity::create(['tenant_id' => null, 'user_id' => $this->superAdmin->id, 'action' => 'platform_log_viewed', 'description' => 'actividade-plataforma']);

        $this->actAsTenantUser($this->adminA)->get('/users/activity')->assertOk()
            ->assertSee('actividade-exclusiva-A')->assertDontSee('actividade-exclusiva-B')->assertDontSee('actividade-plataforma');
        $this->app['auth']->forgetGuards();
        $this->actAsTenantUser($this->adminB)->get('/users/activity')->assertOk()
            ->assertSee('actividade-exclusiva-B')->assertDontSee('actividade-exclusiva-A');
        $this->app['auth']->forgetGuards();
        $denied = $this->actAsTenantUser($this->cashierA)->get('/users/activity');
        $this->assertContains($denied->status(), [302, 403]);
        $this->assertStringNotContainsString('actividade-exclusiva', (string) $denied->getContent());
    }
}
