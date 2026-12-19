<?php

namespace Tests\Feature\Security;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Teste de arquitectura (Workstream A): todo o modelo cuja tabela tem `tenant_id`
 * usa o trait BelongsToTenant, ou está numa lista de excepções justificadas.
 * Um novo modelo multi-tenant sem trait faz este teste falhar.
 */
class TenantModelArchitectureTest extends TestCase
{
    use RefreshDatabase;

    /** Modelo => justificação. Cada entrada tem de continuar a ser necessária. */
    private const EXCEPTIONS = [
        \App\Models\User::class => 'Autenticação e recuperação de sessão consultam utilizadores sem tenant; controllers filtram com ensureSameTenant/where tenant_id.',
        \App\Models\Branch::class => 'IdentifyTenant resolve filiais com where tenant_id explícito; a consola do dono lista filiais de todos os tenants.',
        \App\Models\SaleItem::class => 'Linha filha: acedida através da venda (com scope). Linhas antigas podem ter tenant_id nulo e ficariam ocultas.',
        \App\Models\OrderItem::class => 'Linha filha: acedida através do pedido (com scope). tenant_id pode ser nulo em dados antigos.',
        \App\Models\DebtItem::class => 'Linha filha: acedida através da dívida (com scope). tenant_id pode ser nulo em dados antigos.',
        \App\Models\Notification::class => 'Inclui notificações de plataforma (tenant_id nulo); consultas filtram por user_id/tenant_id explícitos.',
        \App\Models\Setting::class => 'Inclui definições globais (tenant_id nulo) partilhadas por todos os tenants.',
        \App\Models\UserActivity::class => 'Registos de login/logout são criados sem tenant_id; leitura filtrada por utilizador do tenant.',
        \App\Models\LicenseKey::class => 'Dados de plataforma geridos pelo dono e validados pela sincronização autenticada por licença.',
        \App\Models\LicenseAuditLog::class => 'Auditoria de licenças da plataforma, só acessível na consola do dono.',
        \App\Models\BackupRecord::class => 'Inclui backups de plataforma (tenant_id nulo); toda a leitura e escrita passa pela autorização explícita do BackupService.',
    ];

    public function test_every_tenant_owned_model_uses_the_tenant_scope_or_is_a_justified_exception(): void
    {
        $missing = [];
        $usedExceptions = [];

        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');

            if (!class_exists($class) || !is_subclass_of($class, Model::class) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $table = (new $class)->getTable();

            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            if (in_array(BelongsToTenant::class, class_uses_recursive($class), true)) {
                continue;
            }

            if (array_key_exists($class, self::EXCEPTIONS)) {
                $usedExceptions[] = $class;
                continue;
            }

            $missing[] = "{$class} ({$table})";
        }

        $this->assertSame([], $missing, 'Modelos com tenant_id sem BelongsToTenant nem excepção justificada: '.implode(', ', $missing));

        $stale = array_diff(array_keys(self::EXCEPTIONS), $usedExceptions);
        $this->assertSame([], array_values($stale), 'Excepções que já não são necessárias: '.implode(', ', $stale));
    }
}
