<?php

namespace App\Services\Backups;

use App\Support\Sync\SyncCredentials;
use App\Support\Sync\SyncDestination;
use App\Support\Sync\SyncHttp;
use App\Support\Sync\SyncTargetPolicy;
use App\Support\Sync\UnsafeSyncTargetException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envia um ficheiro de backup para o cofre da nuvem (C9.3).
 * Destino e token vêm só da configuração do servidor, validados pela SyncTargetPolicy.
 */
class CloudBackupUploader
{
    public function __construct(private readonly SyncTargetPolicy $policy)
    {
    }

    /** @return array{success: bool, message: string, size_bytes?: int} */
    public function upload(string $filePath, string $filename, ?int $tenantId): array
    {
        try {
            $ingest = $this->policy->resolve(SyncDestination::ingestUrlFor($tenantId));
        } catch (UnsafeSyncTargetException $e) {
            return ['success' => false, 'message' => \App\Support\Errors\PublicError::message($e)];
        }

        $target = $ingest->withPath(SyncDestination::backupUploadPath($ingest->url));
        $token = SyncCredentials::outboundTokenFor($tenantId, $target);
        if ($token === null) {
            return ['success' => false, 'message' => 'Token de sincronização não configurado para este destino.'];
        }

        try {
            $response = SyncHttp::for($target, 120, $token)
                ->attach('backup_file', fopen($filePath, 'r'), $filename)
                ->post($target->url, array_filter(['tenant_id' => $tenantId, 'filename' => $filename]));
        } catch (Throwable $e) {
            Log::warning('Envio de backup para a nuvem falhou', ['tenant_id' => $tenantId, 'host' => $target->host, 'error' => class_basename($e)]);

            return ['success' => false, 'message' => 'Falha de ligação ao servidor da nuvem.'];
        }

        if (SyncHttp::isRedirect($response->status())) {
            return ['success' => false, 'message' => 'O servidor respondeu com um redireccionamento, que não é seguido.'];
        }

        if (!$response->successful()) {
            return ['success' => false, 'message' => 'O servidor da nuvem recusou o backup (HTTP ' . $response->status() . ').'];
        }

        return [
            'success'    => true,
            'message'    => (string) ($response->json('message') ?? 'Backup enviado para o cofre da nuvem.'),
            'size_bytes' => (int) ($response->json('size_bytes') ?? 0),
        ];
    }
}
