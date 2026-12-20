<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * C12 §6: em MySQL/Percona 5.7 com explicit_defaults_for_timestamp=OFF (o servidor hospedado),
 * a primeira coluna TIMESTAMP NOT NULL sem DEFAULT recebe implicitamente
 * DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP. Assim, fechar um turno de caixa
 * reescrevia cash_shifts.opened_at, e qualquer UPDATE a temporary_passwords reescrevia expires_at.
 * Fica DEFAULT CURRENT_TIMESTAMP explícito e sem ON UPDATE. Os dados existentes não são alterados.
 */
return new class extends Migration
{
    private const COLUMNS = [
        ['cash_shifts', 'opened_at'],
        ['temporary_passwords', 'expires_at'],
    ];

    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::COLUMNS as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `$table` MODIFY `$column` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
            }
        }
    }

    public function down(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::COLUMNS as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `$table` MODIFY `$column` TIMESTAMP NOT NULL");
            }
        }
    }
};
