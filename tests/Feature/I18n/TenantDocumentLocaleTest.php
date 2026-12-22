<?php

namespace Tests\Feature\I18n;

use Tests\TestCase;

/**
 * 4.4 (passo 3 — recibos): os documentos impressos do POS saem na língua do tenant,
 * não na da UI do operador. tenant_document_locale() resolve essa língua a partir de
 * tenants.settings['locale'], caindo em config('app.locale'); de propósito ignora a
 * sessão e o utilizador autenticado.
 */
class TenantDocumentLocaleTest extends TestCase
{
    private function tenantWith($settings): object
    {
        return new class($settings) {
            public $settings;
            public function __construct($settings)
            {
                $this->settings = $settings;
            }
        };
    }

    public function test_it_uses_the_tenant_configured_locale(): void
    {
        $this->assertSame('en', tenant_document_locale($this->tenantWith(['locale' => 'en'])));
        $this->assertSame('pt', tenant_document_locale($this->tenantWith(['locale' => 'pt'])));
    }

    public function test_it_falls_back_to_config_default_when_tenant_has_no_locale(): void
    {
        config(['app.locale' => 'pt']);

        $this->assertSame('pt', tenant_document_locale($this->tenantWith(['other' => 'x'])));
        $this->assertSame('pt', tenant_document_locale($this->tenantWith(null)));
        $this->assertSame('pt', tenant_document_locale(null));
    }

    public function test_it_rejects_an_unsupported_locale_and_falls_back(): void
    {
        config(['app.locale' => 'pt']);

        $this->assertSame('pt', tenant_document_locale($this->tenantWith(['locale' => 'xx'])));
        $this->assertSame('pt', tenant_document_locale($this->tenantWith(['locale' => ''])));
    }

    public function test_it_ignores_the_ui_session_and_user_locale(): void
    {
        // O operador escolheu EN na UI, mas o tenant emite documentos em PT.
        session(['app_locale' => 'en']);
        app()->setLocale('en');

        $this->assertSame('pt', tenant_document_locale($this->tenantWith(['locale' => 'pt'])));
    }
}
