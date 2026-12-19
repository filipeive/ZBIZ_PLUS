<?php

namespace App\Support\Sync;

use App\Models\Setting;

/** URL de ingest configurado no servidor para um tenant (definição gravada ou CLOUD_SYNC_URL). */
final class SyncDestination
{
    public static function ingestUrlFor(?int $tenantId): string
    {
        $url = $tenantId
            ? Setting::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('key', 'cloud_sync_url')->value('value')
            : null;

        return is_string($url) && trim($url) !== '' ? trim($url) : (string) config('services.sync.cloud_url');
    }

    public static function backupUploadPath(string $ingestUrl): string
    {
        $path = (string) parse_url($ingestUrl, PHP_URL_PATH);

        return str_contains($path, '/api/sync/ingest')
            ? str_replace('/api/sync/ingest', '/api/sync/backup-upload', $path)
            : rtrim($path, '/') . '/api/sync/backup-upload';
    }
}
