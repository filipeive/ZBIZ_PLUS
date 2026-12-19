<?php

namespace App\Http\Controllers\Backups;

use App\Http\Controllers\Controller;
use App\Models\BackupRecord;
use App\Services\Backups\BackupService;
use App\Services\Backups\CloudBackupUploader;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Backups com autorização no servidor (C9.4). Os backups são identificados por
 * uuid e cada operação verifica a propriedade no BackupService.
 */
class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backups)
    {
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $record = $this->backups->create($request->user(), 'web');
        } catch (AuthorizationException $e) {
            $this->backups->audit($request->user(), 'backup_access_denied', null, 'Criação de backup recusada');
            return $this->back('error', \App\Support\Errors\PublicError::message($e), 403);
        } catch (Throwable $e) {
            Log::error('Erro ao gerar backup', ['error' => class_basename($e)]);
            return $this->back('error', 'Erro ao gerar o backup.');
        }

        return $this->back('success', 'Backup criado: ' . $record->filename);
    }

    public function download(Request $request, string $backup): BinaryFileResponse
    {
        $record = $this->backups->findForUser($request->user(), $backup, 'download');
        $this->backups->audit($request->user(), 'backup_downloaded', $record, 'Backup descarregado: ' . $record->filename);

        return response()->download($this->backups->pathFor($record), $record->filename);
    }

    public function destroy(Request $request, string $backup): RedirectResponse
    {
        $record = $this->backups->findForUser($request->user(), $backup, 'delete');
        $this->backups->delete($request->user(), $record);

        return $this->back('success', 'Ficheiro de backup eliminado.');
    }

    public function push(Request $request, string $backup, CloudBackupUploader $uploader): RedirectResponse
    {
        $record = $this->backups->findForUser($request->user(), $backup, 'cloud_push');

        return $this->pushRecord($request, $record, $uploader);
    }

    public function createAndPush(Request $request, CloudBackupUploader $uploader): RedirectResponse
    {
        try {
            $record = $this->backups->create($request->user(), 'web');
        } catch (AuthorizationException $e) {
            $this->backups->audit($request->user(), 'backup_access_denied', null, 'Criação de backup recusada');
            return $this->back('error', \App\Support\Errors\PublicError::message($e), 403);
        } catch (Throwable $e) {
            Log::error('Erro ao gerar backup', ['error' => class_basename($e)]);
            return $this->back('error', 'Erro ao gerar o backup.');
        }

        return $this->pushRecord($request, $record, $uploader);
    }

    private function pushRecord(Request $request, BackupRecord $record, CloudBackupUploader $uploader): RedirectResponse
    {
        // O cofre da nuvem é por empresa: um dump de plataforma (todas as empresas) nunca é enviado.
        if (!$record->isTenantOwned()) {
            return $this->back('error', 'Backups de plataforma não são enviados para o cofre de uma empresa.');
        }

        $result = $uploader->upload($this->backups->pathFor($record), $record->filename, (int) $record->tenant_id);
        $this->backups->audit($request->user(), $result['success'] ? 'backup_pushed' : 'backup_push_failed', $record, 'Envio para a nuvem: ' . $record->filename);

        return $this->back($result['success'] ? 'success' : 'error', $result['message']);
    }

    private function back(string $type, string $message, int $status = 302): RedirectResponse
    {
        if ($status === 403 && request()->expectsJson()) {
            abort(403, $message);
        }

        return redirect()->route('admin.settings', ['tab' => 'backups'])->with($type, $message);
    }
}
