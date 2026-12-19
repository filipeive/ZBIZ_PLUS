<?php

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Support\Sync\SyncCredentials;
use App\Support\Sync\SyncDestination;
use App\Support\Sync\SyncHttp;
use App\Support\Sync\SyncTargetPolicy;
use App\Support\Sync\UnsafeSyncTargetException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * "Testar ligação" (C9.3): testa SEMPRE o destino e o token configurados no
 * servidor. `cloud_url` e `sync_token` enviados pelo browser são ignorados.
 */
class SyncConnectionController extends Controller
{
    public function test(Request $request, SyncTargetPolicy $policy): JsonResponse
    {
        $tenant = current_tenant();

        try {
            $target = $policy->resolve(SyncDestination::ingestUrlFor($tenant?->id));
        } catch (UnsafeSyncTargetException $e) {
            return response()->json(['success' => false, 'message' => \App\Support\Errors\PublicError::message($e)], 422);
        }

        $token = SyncCredentials::outboundTokenFor($tenant?->id, $target);
        if ($token === null) {
            return response()->json(['success' => false, 'message' => 'Token de sincronização não configurado.'], 422);
        }

        $start = microtime(true);
        try {
            $response = SyncHttp::for($target, 6, $token)->post($target->url, [
                'tenant_id'   => $tenant?->id,
                'tenant_slug' => $tenant?->slug,
                'dry_run'     => true,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível contactar o servidor da nuvem.',
            ], 502);
        }
        $latency = (int) round((microtime(true) - $start) * 1000);

        if (SyncHttp::isRedirect($response->status())) {
            return response()->json(['success' => false, 'message' => 'O servidor respondeu com um redireccionamento, que não é seguido.', 'latency_ms' => $latency], 502);
        }

        if ($response->successful()) {
            return response()->json([
                'success'    => true,
                'message'    => 'Conexão com a nuvem estabelecida com sucesso.',
                'latency_ms' => $latency,
                'cloud_url'  => $target->url,
            ]);
        }

        $message = $response->status() === 401
            ? 'O servidor da nuvem recusou o token configurado (HTTP 401).'
            : 'O servidor da nuvem respondeu com HTTP ' . $response->status() . '.';

        return response()->json(['success' => false, 'message' => $message, 'latency_ms' => $latency], 502);
    }
}
