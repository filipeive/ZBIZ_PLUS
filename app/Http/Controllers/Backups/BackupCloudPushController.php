<?php

namespace App\Http\Controllers\Backups;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Controller;
use App\Services\Backups\CloudBackupUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Envio de backups para a nuvem pela interface (C9.3): destino e token só
 * da configuração do servidor, validados pela política de destinos.
 */
class BackupCloudPushController extends Controller
{
    public function push(string $filename, CloudBackupUploader $uploader): RedirectResponse
    {
        $filename = basename($filename);
        $path = storage_path('app/backups/' . $filename);

        if ($filename === '' || !File::isFile($path)) {
            return $this->back('error', 'Ficheiro de backup não encontrado.');
        }

        $result = $uploader->upload($path, $filename, current_tenant()?->id);

        return $this->back($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function createAndPush(Request $request, CloudBackupUploader $uploader): RedirectResponse
    {
        $before = $this->backupFiles();
        app(AdminController::class)->createBackup($request);
        $created = array_values(array_diff($this->backupFiles(), $before));

        if ($created === []) {
            return $this->back('error', 'Falha ao localizar o ficheiro de backup gerado.');
        }

        return $this->push($created[0], $uploader);
    }

    private function backupFiles(): array
    {
        $dir = storage_path('app/backups');

        return File::isDirectory($dir) ? array_map(fn ($f) => $f->getFilename(), File::files($dir)) : [];
    }

    private function back(string $type, string $message): RedirectResponse
    {
        return redirect()->route('admin.settings', ['tab' => 'backups'])->with($type, $message);
    }
}
