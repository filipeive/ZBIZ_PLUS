<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.4: a auditoria de alterações de preço só cobria vendas (`sale_id`). Para cobrir também
 * cotações, encomendas e dívidas, acrescenta um alvo genérico (`source_type`, `source_id`),
 * mantendo `sale_id`/`sale_item_id` para as vendas. Aditiva e `hasColumn`-segura.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sale_adjustment_audits')) {
            return;
        }

        Schema::table('sale_adjustment_audits', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_adjustment_audits', 'source_type')) {
                $table->string('source_type', 30)->nullable()->after('sale_item_id');
            }
            if (! Schema::hasColumn('sale_adjustment_audits', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
        });

        Schema::table('sale_adjustment_audits', function (Blueprint $table) {
            $table->index(['source_type', 'source_id'], 'saa_source_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('sale_adjustment_audits')) {
            return;
        }

        Schema::table('sale_adjustment_audits', function (Blueprint $table) {
            $table->dropIndex('saa_source_idx');
            $table->dropColumn(['source_type', 'source_id']);
        });
    }
};
