<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class BackupCloudPushCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'zbiz:backup-cloud-push 
                            {filename? : Ficheiro específico de backup para enviar}
                            {--tenant= : (Obsoleto desde C9.4) o tenant é o dono registado do backup}
                            {--create : Criar um novo backup antes de enviar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gera e envia cópia de segurança (backup SQL) do sistema para a Nuvem ZBIZ+';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $backups = app(\App\Services\Backups\BackupService::class);

        // C9.4: criação e localização pelo BackupService (registo de propriedade; password nunca na linha de comandos).
        $filename = $this->argument('filename');
        if ($this->option('create') || !$filename) {
            $this->info('📦 A gerar novo dump de base de dados para o backup...');
            $record = $backups->create(null, 'cli');
            $this->info("✅ Novo ficheiro criado: {$record->filename} (" . round($record->size_bytes / 1024, 1) . " KB)");
        } else {
            $backups->adoptLegacyFiles();
            $record = \App\Models\BackupRecord::query()->where('filename', basename($filename))->first();
            if (!$record || !File::isFile($backups->pathFor($record))) {
                $this->error("Ficheiro de backup {$filename} não encontrado.");
                return 1;
            }
        }

        // O cofre da nuvem é por empresa: um dump de plataforma (todas as empresas) nunca é enviado.
        if ($record->isPlatform() || !$record->tenant_id) {
            $this->error('Backup de plataforma (todas as empresas): não é enviado para o cofre de uma empresa.');
            return 1;
        }
        $tenant = Tenant::find($record->tenant_id);
        $filename = $record->filename;
        $filePath = $backups->pathFor($record);

        // Enviar para a nuvem (C9.3: destino e token só da configuração, validados pela política)
        $this->info("☁️ A preparar envio do backup para a Nuvem ZBIZ+...");
        $this->line("• Ficheiro: <comment>{$filename}</comment>");
        $this->line("• Tenant ID: <comment>" . ($tenant?->id ?? '-') . "</comment>");

        $result = app(\App\Services\Backups\CloudBackupUploader::class)->upload($filePath, $filename, $tenant?->id);

        if ($result['success']) {
            $this->info("🎉 SUCESSO: " . $result['message']);
            if (!empty($result['size_bytes'])) {
                $this->line("• Bytes Gravados na Nuvem: " . number_format($result['size_bytes']) . " bytes");
            }
            return 0;
        }

        $this->error("❌ " . $result['message']);
        return 1;
    }
}

