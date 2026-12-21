<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 4.4 (passo 2): troca de idioma. Guarda a escolha na sessão (vale já neste browser,
 * mesmo para convidados) e, se houver utilizador autenticado, persiste em `users.locale`.
 * O idioma de negócio (dados) nunca é afectado — só a interface.
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $supported = array_keys((array) config('app.supported_locales', []));

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($supported)],
        ]);

        $locale = $validated['locale'];

        $request->session()->put('app_locale', $locale);

        $user = $request->user();
        if ($user) {
            $user->forceFill(['locale' => $locale])->save();
        }

        app()->setLocale($locale);

        return back();
    }
}
