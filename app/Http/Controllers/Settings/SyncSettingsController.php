<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\UserActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Configuração das credenciais de sincronização do tenant (C9.2).
 * Separada das definições gerais: exige `manage_integrations`.
 * O token nunca é devolvido; campo vazio mantém o valor actual.
 */
class SyncSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $tenant = current_tenant();
        abort_unless($tenant, 422, 'Nenhuma empresa activa.');

        $validated = $request->validate([
            'cloud_sync_url'         => ['nullable', 'string', 'max:255', 'url'],
            'cloud_sync_token'       => ['nullable', 'string', 'min:16', 'max:255'],
            'clear_cloud_sync_token' => ['nullable', 'boolean'],
        ]);

        $changes = [];
        if ($request->has('cloud_sync_url')) {
            $url = trim((string) ($validated['cloud_sync_url'] ?? ''));
            if ($url !== '') {
                try {
                    app(\App\Support\Sync\SyncTargetPolicy::class)->assertStructurallyAllowed($url);
                } catch (\App\Support\Sync\UnsafeSyncTargetException $e) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['cloud_sync_url' => \App\Support\Errors\PublicError::message($e)]);
                }
            }
            $changes['cloud_sync_url'] = $url;
        }
        if ($request->boolean('clear_cloud_sync_token')) {
            $changes['cloud_sync_token'] = '';
        } elseif (filled($validated['cloud_sync_token'] ?? null)) {
            $changes['cloud_sync_token'] = trim($validated['cloud_sync_token']);
        }

        if ($changes !== []) {
            // C11.2: caminho autorizado (rota com manage_integrations) para gravar segredos.
            \App\Support\Settings\SensitiveSettings::allowWrites(fn () => DB::transaction(function () use ($tenant, $changes) {
                $settings = $tenant->settings ?? [];
                foreach ($changes as $key => $value) {
                    $settings[$key] = $value;
                    Setting::withoutGlobalScopes()->updateOrCreate(
                        ['tenant_id' => $tenant->id, 'key' => $key],
                        ['value' => $value]
                    );
                }
                $tenant->forceFill(['settings' => $settings])->save();
            }));

            // Auditoria só com os nomes das chaves alteradas, nunca os valores.
            UserActivity::create([
                'user_id'     => $request->user()->id,
                'action'      => 'integration_settings_updated',
                'model_type'  => get_class($tenant),
                'model_id'    => $tenant->id,
                'description' => 'Credenciais de sincronização alteradas: ' . implode(', ', array_keys($changes)),
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        }

        return redirect()->route('admin.settings', ['tab' => 'sync'])
            ->with('success', $changes === [] ? 'Nenhuma alteração.' : 'Parâmetros de nuvem actualizados.');
    }
}
