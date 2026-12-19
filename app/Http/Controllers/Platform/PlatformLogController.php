<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\UserActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * C11.5 (C10-F10): log técnico global da aplicação (storage/logs/laravel.log).
 *
 * Contém dados de todos os tenants e da infraestrutura, por isso é exclusivo da
 * plataforma (middleware `owner`: super admin fora do modo suporte). Os logs de
 * cada tenant são o registo de actividade (`/users/activity`), filtrado por tenant.
 *
 * Substitui AdminController::getLogs/clearLogs (preservado, sem rotas) e implementa
 * a rota de exportação que apontava para um método inexistente.
 */
class PlatformLogController extends Controller
{
    private const DEFAULT_LINES = 100;
    private const MAX_LINES = 1000;
    /** Só o fim do ficheiro é lido, para não carregar logs grandes em memória. */
    private const TAIL_BYTES = 2 * 1024 * 1024;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lines' => 'nullable|integer|min:1|max:' . self::MAX_LINES,
            'q'     => 'nullable|string|max:100',
        ]);
        $limit = (int) ($validated['lines'] ?? self::DEFAULT_LINES);
        $search = isset($validated['q']) ? trim((string) $validated['q']) : '';

        $path = $this->logPath();
        if (!is_file($path)) {
            $this->audit($request, 'platform_log_viewed', 'Log da plataforma consultado (ficheiro inexistente).');

            return response()->json(['success' => false, 'message' => 'Arquivo de log não encontrado.'], 404);
        }

        $lines = $this->tail($path);
        if ($search !== '') {
            $lines = array_values(array_filter($lines, fn ($l) => mb_stripos($l, $search) !== false));
        }
        $lines = array_slice($lines, -$limit);

        // A descrição regista o tamanho do termo pesquisado, não o termo (pode conter dados pessoais).
        $this->audit($request, 'platform_log_viewed', sprintf(
            'Log da plataforma consultado: %d linha(s)%s.',
            count($lines),
            $search !== '' ? ', com pesquisa (' . mb_strlen($search) . ' caracteres)' : ''
        ));

        return response()->json([
            'success' => true,
            'logs'    => implode('', $lines),
            'lines'   => count($lines),
        ]);
    }

    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $path = $this->logPath();
        if (!is_file($path)) {
            return response()->json(['success' => false, 'message' => 'Arquivo de log não encontrado.'], 404);
        }

        $this->audit($request, 'platform_log_exported', 'Log da plataforma exportado (' . filesize($path) . ' bytes).');

        return response()->download($path, 'laravel-' . now()->format('Ymd-His') . '.log', [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * "Limpar" arquiva o ficheiro actual em vez de o apagar: o histórico é preservado
     * e o novo laravel.log começa vazio.
     */
    public function clear(Request $request): JsonResponse
    {
        $path = $this->logPath();
        if (!is_file($path) || filesize($path) === 0) {
            $this->audit($request, 'platform_log_archived', 'Arquivo do log da plataforma pedido: nada a arquivar.');

            return response()->json(['success' => true, 'message' => 'Não havia registos para arquivar.']);
        }

        $archive = dirname($path) . '/laravel-archived-' . now()->format('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.log';
        if (!@rename($path, $archive)) {
            return response()->json(['success' => false, 'message' => 'Não foi possível arquivar o log.'], 500);
        }
        @touch($path);

        $this->audit($request, 'platform_log_archived', 'Log da plataforma arquivado em ' . basename($archive) . '.');

        return response()->json([
            'success' => true,
            'message' => 'Log arquivado e reiniciado.',
            'archive' => basename($archive),
        ]);
    }

    private function logPath(): string
    {
        return storage_path('logs/laravel.log');
    }

    /** @return list<string> */
    private function tail(string $path): array
    {
        $size = filesize($path);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }
        try {
            $offset = max(0, $size - self::TAIL_BYTES);
            fseek($handle, $offset);
            $chunk = (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        $lines = preg_split('/(?<=\n)/', $chunk, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($offset > 0 && $lines !== []) {
            array_shift($lines); // primeira linha possivelmente cortada
        }

        return $lines;
    }

    private function audit(Request $request, string $action, string $description): void
    {
        UserActivity::create([
            'tenant_id'   => null,
            'user_id'     => $request->user()?->id,
            'action'      => $action,
            'description' => $description,
            'ip_address'  => $request->ip(),
            'user_agent'  => substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
