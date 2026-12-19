<?php

namespace App\Console\Commands;

use App\Models\BackupRecord;
use App\Models\Tenant;
use App\Services\Backups\BackupService;
use Illuminate\Console\Command;

/**
 * C11.8 (C10-F08): classificação explícita, pela plataforma, de backups antigos sem prova de
 * propriedade. Só corre na consola do servidor (acesso de operador). Não altera ficheiros.
 */
class BackupClassifyCommand extends Command
{
    protected $signature = 'zbiz:backups:classify
                            {uuid? : uuid do registo do backup (omitir para listar os não classificados)}
                            {--tenant= : classificar como backup desta empresa}
                            {--platform : classificar como backup da plataforma}
                            {--note= : justificação (obrigatória), ex.: verificação manual do conteúdo}
                            {--attest : confirmo que verifiquei que o ficheiro só contém dados desta empresa}';

    protected $description = 'Lista ou classifica backups antigos (legacy) sem dono comprovado';

    public function handle(BackupService $backups): int
    {
        $backups->adoptLegacyFiles();

        $uuid = (string) $this->argument('uuid');
        if ($uuid === '') {
            $rows = BackupRecord::query()->whereIn('source', [BackupRecord::SOURCE_LEGACY])->orderBy('id')->get()
                ->map(fn ($r) => [$r->uuid, $r->filename, $r->scope, $r->tenant_id ?? '-', $r->size_bytes, substr((string) $r->sha256, 0, 16)]);
            if ($rows->isEmpty()) {
                $this->info('Não há backups antigos por classificar.');

                return self::SUCCESS;
            }
            $this->table(['uuid', 'ficheiro', 'âmbito actual', 'tenant', 'bytes', 'sha256 (início)'], $rows->all());
            $this->line('Os registos "legacy" só são visíveis para a plataforma até serem classificados.');

            return self::SUCCESS;
        }

        $record = BackupRecord::query()->where('uuid', $uuid)->first();
        if (!$record) {
            $this->error('Backup não encontrado.');

            return self::FAILURE;
        }

        $tenantOpt = $this->option('tenant');
        $platform = (bool) $this->option('platform');
        $note = trim((string) $this->option('note'));
        if (($tenantOpt === null) === !$platform) {
            $this->error('Indique exactamente uma opção: --tenant=ID ou --platform.');

            return self::FAILURE;
        }
        if ($note === '') {
            $this->error('A justificação (--note) é obrigatória.');

            return self::FAILURE;
        }

        $tenant = null;
        if ($tenantOpt !== null) {
            $tenant = Tenant::withoutGlobalScopes()->find((int) $tenantOpt);
            if (!$tenant) {
                $this->error('Empresa inexistente.');

                return self::FAILURE;
            }
            if (!$this->option('attest')) {
                $this->error('Para atribuir a uma empresa é obrigatório --attest (o ficheiro só contém dados dessa empresa).');

                return self::FAILURE;
            }
        }

        $target = $tenant ? "empresa {$tenant->id} ({$tenant->name})" : 'plataforma';
        if ($this->input->isInteractive() && !$this->confirm("Classificar {$record->filename} como backup da {$target}?", false)) {
            $this->line('Cancelado. Nada foi alterado.');

            return self::FAILURE;
        }

        try {
            $backups->classifyLegacy($record, $tenant ? BackupRecord::SCOPE_TENANT : BackupRecord::SCOPE_PLATFORM, $tenant, $note);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup {$record->filename} classificado como backup da {$target}. O ficheiro não foi alterado.");

        return self::SUCCESS;
    }
}
