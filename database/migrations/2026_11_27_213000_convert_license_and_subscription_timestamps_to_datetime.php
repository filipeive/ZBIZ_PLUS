<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Converte colunas TIMESTAMP para DATETIME no MySQL/MariaDB para suportar
     * validades de licenças/subscrições posteriores a 2038 (evita SQLSTATE[22007] / erro 1292).
     */
    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $columnsByTable = [
            'tenants' => ['trial_ends_at', 'subscription_ends_at', 'license_expires_at'],
            'subscriptions' => [
                'trial_starts_at',
                'trial_ends_at',
                'current_period_starts_at',
                'current_period_ends_at',
                'cancelled_at',
            ],
            'license_keys' => ['starts_at', 'expires_at', 'activated_at', 'revoked_at'],
        ];

        foreach ($columnsByTable as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` DATETIME NULL");
                }
            }
        }
    }

    public function down(): void
    {
        // Sem reversão para TIMESTAMP: datas > 2038 já persistidas falhariam ao converter de volta.
    }
};
