<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C6.3: chave de idempotência dos pagamentos de dívidas. Migração apenas aditiva:
 * coluna nula (registos antigos ficam com NULL) e índice único por dívida.
 * Vários NULL são permitidos pelo índice único em MySQL/MariaDB e SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('debt_payments') || Schema::hasColumn('debt_payments', 'idempotency_key')) {
            return;
        }

        Schema::table('debt_payments', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable()->after('notes');
            $table->unique(['debt_id', 'idempotency_key'], 'debt_payments_debt_idempotency_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('debt_payments') || !Schema::hasColumn('debt_payments', 'idempotency_key')) {
            return;
        }

        Schema::table('debt_payments', function (Blueprint $table) {
            $table->dropUnique('debt_payments_debt_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
