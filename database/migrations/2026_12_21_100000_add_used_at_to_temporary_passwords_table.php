<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** S9: o modelo TemporaryPassword regista quando a senha temporária foi usada. Aditiva e idempotente. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('temporary_passwords') || Schema::hasColumn('temporary_passwords', 'used_at')) {
            return;
        }

        Schema::table('temporary_passwords', function (Blueprint $table) {
            $table->timestamp('used_at')->nullable()->after('is_used');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('temporary_passwords') && Schema::hasColumn('temporary_passwords', 'used_at')) {
            Schema::table('temporary_passwords', function (Blueprint $table) {
                $table->dropColumn('used_at');
            });
        }
    }
};
