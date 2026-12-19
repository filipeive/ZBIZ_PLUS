<?php

namespace App\Http\Controllers\Sync;

use App\Console\Commands\SyncPushCommand;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * C11.7 (C10-F04): "Sincronizar agora". Substitui AdminController::syncPush (preservado,
 * sem rota), que mostrava sucesso só pelo exit code e expunha o início do output do comando.
 * A mensagem reflecte o resultado real registado pelo comando para este tenant.
 */
class SyncPushController extends Controller
{
    public function push(Request $request): RedirectResponse
    {
        $back = redirect()->route('admin.settings', ['tab' => 'sync']);
        $tenant = current_tenant();
        if (!$tenant) {
            return $back->with('error', 'Nenhum tenant identificado para sincronização.');
        }

        $key = SyncPushCommand::outcomeCacheKey($tenant->id);
        Cache::forget($key);

        try {
            $exit = Artisan::call('zbiz:sync-push', ['--tenant' => $tenant->id]);
        } catch (\Throwable $e) {
            Log::warning('[SyncPush] Execução manual falhou.', ['tenant_id' => $tenant->id, 'error' => class_basename($e)]);

            return $back->with('error', 'Não foi possível executar a sincronização. Nenhum registo foi marcado como sincronizado.');
        }

        $outcome = Cache::get($key);
        if (!is_array($outcome)) {
            // Nada foi enviado (destino/credencial em falta, modo manual, offline adiado...).
            return $exit === 0
                ? $back->with('warning', 'Sincronização não enviada: verifique a ligação e as credenciais de integração.')
                : $back->with('error', 'Sincronização não enviada: destino ou credencial de sincronização inválidos ou em falta.');
        }

        $counts = sprintf(
            'Vendas %d/%d e movimentos %d/%d confirmados pela nuvem.',
            $outcome['confirmed_sales'], $outcome['sent_sales'],
            $outcome['confirmed_movements'], $outcome['sent_movements']
        );

        return match ($outcome['status']) {
            'success' => $back->with('success', 'Sincronização concluída. ' . $counts),
            'partial' => $back->with('warning', 'Sincronização PARCIAL. ' . $counts . " {$outcome['pending']} registo(s) continuam pendentes e serão reenviados."),
            default => $back->with('error', 'Sincronização falhou (' . $outcome['label'] . '). ' . $counts . ' Os registos continuam pendentes.'),
        };
    }
}
