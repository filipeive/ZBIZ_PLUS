<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C9.4 — registo de propriedade dos backups (aditiva).
 *
 * Não altera nem apaga ficheiros existentes: os backups antigos são
 * registados ("adoptados") pelo BackupService na primeira listagem.
 * Compatível com MySQL/Percona 5.7 (índices ≤ 767 bytes em utf8mb4) e MariaDB 10.x.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('backup_records')) {
            return;
        }

        Schema::create('backup_records', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            // platform = dump de toda a base de dados (só super admin); tenant = dados de uma empresa.
            $table->string('scope', 20);
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('filename', 191)->unique();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->char('sha256', 64)->nullable();
            $table->string('source', 20)->default('web'); // web | cli | legacy
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'tenant_id'], 'backup_records_scope_tenant_index');
        });
    }

    public function down(): void
    {
        // Remove apenas o registo de propriedade; os ficheiros de backup ficam intactos.
        Schema::dropIfExists('backup_records');
    }
};
