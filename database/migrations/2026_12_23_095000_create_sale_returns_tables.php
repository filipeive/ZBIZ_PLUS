<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_returns')) {
            Schema::create('sale_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('return_number', 40);
                $table->string('refund_method', 30)->default('cash'); // cash, mpesa, emola, card, transfer, store_credit
                $table->decimal('total_refund', 14, 2)->default(0);
                $table->string('reason', 500);
                $table->text('notes')->nullable();
                $table->date('return_date');
                $table->timestamps();

                $table->unique(['tenant_id', 'return_number']);
                $table->index(['tenant_id', 'sale_id']);
                $table->index(['tenant_id', 'return_date']);
            });
        }

        if (!Schema::hasTable('sale_return_items')) {
            Schema::create('sale_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_return_id')->constrained('sale_returns')->cascadeOnDelete();
                $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->decimal('quantity', 14, 3);
                $table->decimal('unit_price', 14, 2);
                $table->decimal('total_amount', 14, 2);
                $table->boolean('restock')->default(true);
                $table->timestamps();

                $table->index(['sale_item_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};
