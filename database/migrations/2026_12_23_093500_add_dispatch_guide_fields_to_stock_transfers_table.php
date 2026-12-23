<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_transfers')) {
            return;
        }

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfers', 'guide_number')) {
                $table->string('guide_number', 40)->nullable()->after('tenant_id');
                $table->index(['tenant_id', 'guide_number']);
            }
            if (!Schema::hasColumn('stock_transfers', 'received_by')) {
                $table->foreignId('received_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_transfers', 'received_at')) {
                $table->timestamp('received_at')->nullable()->after('received_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->after('received_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_transfers', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'cancellation_reason')) {
                $table->string('cancellation_reason', 500)->nullable()->after('cancelled_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('stock_transfers')) {
            return;
        }

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('stock_transfers', 'cancellation_reason')) {
                $table->dropColumn('cancellation_reason');
            }
            if (Schema::hasColumn('stock_transfers', 'cancelled_at')) {
                $table->dropColumn('cancelled_at');
            }
            if (Schema::hasColumn('stock_transfers', 'cancelled_by')) {
                $table->dropConstrainedForeignId('cancelled_by');
            }
            if (Schema::hasColumn('stock_transfers', 'received_at')) {
                $table->dropColumn('received_at');
            }
            if (Schema::hasColumn('stock_transfers', 'received_by')) {
                $table->dropConstrainedForeignId('received_by');
            }
            if (Schema::hasColumn('stock_transfers', 'guide_number')) {
                $table->dropIndex(['tenant_id', 'guide_number']);
                $table->dropColumn('guide_number');
            }
        });
    }
};
