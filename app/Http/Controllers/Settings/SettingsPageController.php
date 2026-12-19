<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\AdminController;
use App\Support\Settings\SecretSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Página e leitura JSON das definições sem segredos (C9.2).
 *
 * Reutiliza o AdminController e filtra o resultado no servidor: os segredos
 * nunca chegam à view nem ao JSON; só o estado configurado/não configurado.
 */
class SettingsPageController extends AdminController
{
    public function settingsView(Request $request)
    {
        $view = parent::settingsView($request);
        $data = $view->getData();
        $tenant = $data['tenant'] ?? null;

        $license = $data['activeLicenseKey'] ?? null;

        return $view->with([
            'settings'             => SecretSettings::redact($data['settings'] ?? collect()),
            'secretStatus'         => SecretSettings::status($tenant),
            'canManageIntegrations' => (bool) $request->user()?->hasPermission('manage_integrations'),
            // Só o sufixo identifica a licença; o serial completo é uma credencial.
            'activeLicenseSuffix'  => $license?->key_code ? substr($license->key_code, -4) : null,
            'activeLicenseKey'     => null,
        ]);
    }

    public function getSettings()
    {
        $response = parent::getSettings();
        $payload = $response instanceof JsonResponse ? $response->getData(true) : [];
        $payload = SecretSettings::redact(is_array($payload) ? $payload : []);

        return response()->json($payload + SecretSettings::status(current_tenant()));
    }
}
