<?php

namespace Tests\Feature\I18n;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_renders_in_portuguese_by_default_with_flag_dropdown(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="pt"', false)
            ->assertSee('aria-haspopup="listbox"', false)
            ->assertSee(route('locale.update'), false)
            ->assertSee('Experimente grátis')
            ->assertSee('Planos e Preços');
    }

    public function test_welcome_renders_in_english_when_session_locale_is_en(): void
    {
        $this->withSession(['app_locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Start free trial')
            ->assertSee('Plans &amp; Pricing', false)
            ->assertSee('The simple management system to sell, control stock and close the register.')
            ->assertSee('Frequently asked questions');
    }

    public function test_switching_locale_from_welcome_updates_session_and_redirects_back(): void
    {
        $this->from('/')
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect('/')
            ->assertSessionHas('app_locale', 'en');
    }
}
