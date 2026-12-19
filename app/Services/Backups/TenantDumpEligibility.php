<?php

namespace App\Services\Backups;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * C11.8 (C10-E4): um dump completo da base de dados só pode ser tratado como backup de UMA
 * empresa se a base de dados não contiver dados de mais ninguém.
 *
 * Verifica todas as tabelas com coluna `tenant_id`: qualquer linha de outro tenant ou sem
 * tenant (ex.: contas da plataforma, chaves de licença por atribuir, auditoria global) torna
 * o dump um backup de plataforma. Não se gera uma exportação parcial: ou o dump completo é
 * comprovadamente só desta empresa, ou é da plataforma.
 */
class TenantDumpEligibility
{
    /** Metadados de ficheiros de backup: não são dados de outra empresa. */
    private const IGNORED_TABLES = ['backup_records', 'migrations'];

    /**
     * Tabelas em que linhas com tenant_id NULL são dados de referência globais, criados pelas
     * migrações históricas em todas as instalações (contas-modelo "Caixa Principal", "Conta
     * Bancaria"... com saldo 0, invisíveis aos tenants). Linhas de OUTRO tenant continuam a
     * tornar o dump um backup de plataforma.
     */
    private const NULL_TENANT_REFERENCE_TABLES = ['financial_accounts'];

    /**
     * @return array<string, int> tabela => número de linhas que não pertencem ao tenant (vazio = elegível)
     */
    public function foreignRows(Tenant $tenant): array
    {
        $found = [];
        foreach ($this->tablesWithTenantColumn() as $table) {
            $allowNull = in_array($table, self::NULL_TENANT_REFERENCE_TABLES, true);
            $count = DB::table($table)
                ->where(fn ($q) => $allowNull
                    ? $q->whereNotNull('tenant_id')->where('tenant_id', '<>', $tenant->id)
                    : $q->whereNull('tenant_id')->orWhere('tenant_id', '<>', $tenant->id))
                ->count();
            if ($count > 0) {
                $found[$table] = $count;
            }
        }

        return $found;
    }

    public function isEligible(Tenant $tenant): bool
    {
        return $this->foreignRows($tenant) === [];
    }

    /** @return list<string> */
    private function tablesWithTenantColumn(): array
    {
        $tables = [];
        foreach (Schema::getTables() as $t) {
            $name = (string) ($t['name'] ?? '');
            if ($name === '' || str_starts_with($name, 'sqlite_') || in_array($name, self::IGNORED_TABLES, true)) {
                continue;
            }
            if (Schema::hasColumn($name, 'tenant_id')) {
                $tables[] = $name;
            }
        }
        sort($tables);

        return $tables;
    }
}
