<?php

if (! function_exists('tenant_document_locale')) {
    /**
     * 4.4: idioma em que os documentos impressos (recibos, talões) de um tenant
     * são emitidos. Segue o idioma por omissão do tenant (`tenants.settings['locale']`),
     * independentemente da escolha de UI do operador (sessão / `users.locale`); cai em
     * `config('app.locale')` quando o tenant não define um idioma suportado.
     *
     * Espelha a cauda da precedência do middleware SetLocale, mas de propósito NÃO
     * considera a sessão nem o utilizador: um recibo fiscal sai sempre na língua do
     * negócio, não na de quem está no caixa.
     */
    function tenant_document_locale($tenant): string
    {
        $supported = array_keys((array) config('app.supported_locales', []));
        $fallback = (string) config('app.locale', 'pt');

        $settings = is_object($tenant) ? ($tenant->settings ?? null) : null;
        $candidate = is_array($settings) ? ($settings['locale'] ?? null) : null;

        if (is_string($candidate) && $candidate !== '' && in_array($candidate, $supported, true)) {
            return $candidate;
        }

        return $fallback;
    }
}
