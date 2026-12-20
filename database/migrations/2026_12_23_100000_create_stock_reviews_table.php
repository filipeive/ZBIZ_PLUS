<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C12-B: venda POS offline aceite sem stock suficiente (stock negativo desactivado).
 * A venda fica intacta; desconta-se só o stock existente e a falta fica em revisão
 * (pending_stock_review) até um utilizador autorizado a regularizar, com motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('sale_item_id');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete(); // produto cujo stock é movimentado
            $table->unsignedBigInteger('sold_product_id');                    // produto vendido (pode estar vinculado)
            $table->string('offline_id', 100)->nullable();
            $table->string('channel', 30)->default('pos_offline');
            $table->unsignedBigInteger('user_id')->nullable();                // quem registou a venda
            $table->integer('quantity_sold');
            $table->integer('quantity_deducted');
            $table->integer('shortfall_quantity');
            $table->integer('batch_shortfall_quantity')->default(0);
            $table->integer('available_at_sync');
            $table->string('status', 20)->default('pending');                 // pending | resolved
            $table->string('resolution', 40)->nullable();                     // register_missing_entry | accept_divergence
            $table->text('resolution_reason')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolution_in_movement_id')->nullable();
            $table->unsignedBigInteger('resolution_out_movement_id')->nullable();
            $table->timestamps();

            $table->unique('sale_item_id');
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('stock_review_status', 20)->nullable()->after('synced_at');
            $table->index(['tenant_id', 'stock_review_status']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'stock_review_status']);
            $table->dropColumn('stock_review_status');
        });
        Schema::dropIfExists('stock_reviews');
    }
};
