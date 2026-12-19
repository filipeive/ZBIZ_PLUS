<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoria de alterações de preço e descontos em vendas (Workstream C).
 * Migração aditiva: só cria a tabela se não existir; não altera tabelas existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sale_adjustment_audits')) {
            return;
        }

        Schema::create('sale_adjustment_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('sale_id')->nullable()->index();
            $table->unsignedBigInteger('sale_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            // price_override | line_discount | sale_discount
            $table->string('type', 30);
            // pos | pos_offline | api | manual | post_sale
            $table->string('channel', 20);
            $table->decimal('quantity', 12, 3)->nullable();
            $table->decimal('authorized_value', 12, 2)->nullable();
            $table->decimal('applied_value', 12, 2)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        // Tabela nova e exclusiva desta funcionalidade.
        Schema::dropIfExists('sale_adjustment_audits');
    }
};
