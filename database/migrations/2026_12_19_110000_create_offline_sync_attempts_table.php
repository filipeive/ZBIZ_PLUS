<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Workstream C4: rastreabilidade das tentativas de sincronização de vendas offline
 * (rejeições, revisões autorizadas e novas submissões). Migração apenas aditiva.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('offline_sync_attempts')) {
            return;
        }

        Schema::create('offline_sync_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('offline_id', 120)->nullable();
            $table->string('status', 20); // accepted | rejected | failed
            $table->unsignedSmallInteger('http_status');
            $table->boolean('reviewed')->default(false);
            $table->string('review_reason', 255)->nullable();
            $table->json('errors')->nullable();
            $table->unsignedBigInteger('sale_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'offline_id']);
            $table->index(['tenant_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sync_attempts');
    }
};
