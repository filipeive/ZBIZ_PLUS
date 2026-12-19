<?php

namespace App\Services\Backups;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * C11 §9 (P3): exportação SQL só com os dados de uma empresa.
 *
 * Numa base de dados com várias empresas ou com dados da plataforma (super admin,
 * SMS e actividade da plataforma), o dump completo é da plataforma. O backup do
 * tenant é esta exportação filtrada: estrutura de todas as tabelas e apenas as
 * linhas da empresa. Fail-closed: uma tabela sem tenant_id que não esteja
 * classificada aqui faz falhar a exportação, em vez de a omitir ou copiar.
 */
class TenantScopedDumper
{
    /** Dados de referência sem informação de empresas: copiados por inteiro. */
    public const GLOBAL_TABLES = ['plans', 'roles', 'permissions', 'role_has_permissions', 'migrations'];

    /** Segredos, dados operacionais ou da plataforma: só a estrutura. */
    public const STRUCTURE_ONLY_TABLES = [
        'backup_records', 'cache', 'cache_locks', 'failed_jobs', 'jobs', 'job_batches',
        'landing_sections', 'password_reset_tokens', 'personal_access_tokens', 'sessions',
        'temporary_passwords',
    ];

    /** Tabelas-filho sem tenant_id: coluna => tabela-pai (com tenant_id). */
    public const CHILD_TABLES = [
        'debt_payments'   => ['debt_id', 'debts'],
        'salary_payments' => ['user_id', 'users'],
    ];

    /** Tabelas polimórficas de papéis/permissões: só as linhas dos utilizadores da empresa. */
    public const MORPH_USER_TABLES = ['model_has_roles', 'model_has_permissions'];

    /** Linhas com tenant_id NULL que são referência global (ver TenantDumpEligibility). */
    public const NULL_TENANT_REFERENCE_TABLES = ['financial_accounts'];

    public function dump(Tenant $tenant, string $path): void
    {
        $tables = $this->tables();
        $plan = [];
        foreach ($tables as $table) {
            $plan[$table] = $this->classify($table);
        }

        $driver = DB::connection()->getDriverName();
        $handle = fopen($path, 'w');
        if ($handle === false) {
            throw new RuntimeException('Não foi possível escrever o ficheiro de backup.');
        }

        try {
            fwrite($handle, sprintf(
                "-- ZBIZ+ backup da empresa %s (id %d), %s\n-- Exportação filtrada: só dados desta empresa; sem dados da plataforma nem de outras empresas.\n",
                str_replace(["\n", "\r"], ' ', (string) $tenant->slug), $tenant->id, date('Y-m-d H:i:s')
            ));
            fwrite($handle, $driver === 'sqlite' ? "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n" : "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($plan as $table => $mode) {
                fwrite($handle, $this->createStatement($table, $driver) . "\n");
                $query = $this->rowsQuery($table, $mode, $tenant);
                if ($query === null) {
                    fwrite($handle, "\n");
                    continue;
                }
                foreach ($query->cursor() as $row) {
                    fwrite($handle, $this->insertStatement($table, (array) $row) . "\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, $driver === 'sqlite' ? "COMMIT;\nPRAGMA foreign_keys=ON;\n" : "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
        @chmod($path, 0600);
    }

    /** @return string modo de exportação da tabela; lança excepção se a tabela não estiver classificada */
    public function classify(string $table): string
    {
        if ($table === 'tenants') {
            return 'tenant_row';
        }
        if (Schema::hasColumn($table, 'tenant_id')) {
            return in_array($table, self::NULL_TENANT_REFERENCE_TABLES, true) ? 'tenant_or_null' : 'tenant';
        }
        if (in_array($table, self::GLOBAL_TABLES, true)) {
            return 'all';
        }
        if (in_array($table, self::STRUCTURE_ONLY_TABLES, true)) {
            return 'none';
        }
        if (isset(self::CHILD_TABLES[$table])) {
            return 'child';
        }
        if (in_array($table, self::MORPH_USER_TABLES, true)) {
            return 'morph_user';
        }

        throw new RuntimeException("Tabela não classificada para o backup da empresa: {$table}.");
    }

    /** @return list<string> */
    public function tables(): array
    {
        $tables = [];
        foreach (Schema::getTables() as $t) {
            $name = (string) ($t['name'] ?? '');
            if ($name !== '' && !str_starts_with($name, 'sqlite_')) {
                $tables[] = $name;
            }
        }
        sort($tables);

        return $tables;
    }

    private function rowsQuery(string $table, string $mode, Tenant $tenant): ?\Illuminate\Database\Query\Builder
    {
        $q = DB::table($table);

        return match ($mode) {
            'tenant_row'     => $q->where('id', $tenant->id),
            'tenant'         => $q->where('tenant_id', $tenant->id),
            'tenant_or_null' => $q->where(fn ($w) => $w->where('tenant_id', $tenant->id)->orWhereNull('tenant_id')),
            'all'            => $q,
            'child'          => $q->whereIn(self::CHILD_TABLES[$table][0], DB::table(self::CHILD_TABLES[$table][1])->select('id')->where('tenant_id', $tenant->id)),
            'morph_user'     => $q->where('model_type', \App\Models\User::class)
                ->whereIn('model_id', DB::table('users')->select('id')->where('tenant_id', $tenant->id)),
            default          => null,
        };
    }

    private function createStatement(string $table, string $driver): string
    {
        if ($driver === 'sqlite') {
            $sql = (string) DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');

            return 'DROP TABLE IF EXISTS "' . $table . "\";\n" . $sql . ';';
        }

        $row = (array) (DB::select('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')[0] ?? []);

        return 'DROP TABLE IF EXISTS `' . $table . "`;\n" . ($row['Create Table'] ?? '') . ';';
    }

    private function insertStatement(string $table, array $row): string
    {
        $pdo = DB::connection()->getPdo();
        $q = DB::connection()->getDriverName() === 'sqlite' ? '"' : '`';
        $cols = implode(', ', array_map(fn ($c) => $q . $c . $q, array_keys($row)));
        $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), array_values($row)));

        return "INSERT INTO {$q}{$table}{$q} ({$cols}) VALUES ({$vals});";
    }
}
