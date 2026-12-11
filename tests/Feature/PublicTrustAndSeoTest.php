<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicTrustAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_institutional_and_legal_pages_render_in_portuguese_with_company_identity(): void
    {
        foreach (['/', '/sobre', '/termos', '/privacidade', '/contacto'] as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);

            $html = $response->getContent();
            $this->assertStringContainsString('FDS MULTISERVICES - Soluções de Negócios, Lda', $html, "Página {$uri} deve exibir razão social");
            $this->assertStringContainsString('Av. Eduardo Mondlane, ao lado da Bana Shop', $html, "Página {$uri} deve exibir endereço físico");
            $this->assertStringContainsString('FDS Multiservices, Lda. Todos os direitos reservados.', $html, "Página {$uri} deve exibir copyright");
            $this->assertStringContainsString('application/ld+json', $html, "Página {$uri} deve conter JSON-LD Schema.org");
        }

        $this->get('/sobre')
            ->assertSee('Informática')
            ->assertSee('Gráfica')
            ->assertSee('Reprografia')
            ->assertSee('Entrar no Sistema ZBizPlus');

        $this->get('/termos')
            ->assertSee('República de Moçambique')
            ->assertSee('Quelimane');

        $this->get('/privacidade')
            ->assertSee('não vende, não aluga e não comercializa');
    }

    public function test_public_html_protects_contacts_against_plain_text_scraping(): void
    {
        foreach (['/', '/login', '/register', '/sobre', '/termos', '/privacidade', '/contacto'] as $uri) {
            $html = $this->get($uri)->assertStatus(200)->getContent();

            $this->assertStringNotContainsString('href="mailto:', $html, "HTML bruto de {$uri} não deve expor mailto: direto");
            $this->assertStringNotContainsString('href="https://wa.me/', $html, "HTML bruto de {$uri} não deve expor wa.me direto");
            $this->assertStringContainsString('data-zb-protected="1"', $html, "Página {$uri} deve renderizar contactos protegidos");
        }
    }

    public function test_schema_org_json_ld_contains_verified_local_business_data(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertMatchesRegularExpression('/<script type="application\/ld\+json">(.+?)<\/script>/s', $html);
        preg_match('/<script type="application\/ld\+json">(.+?)<\/script>/s', $html, $matches);
        $decoded = json_decode($matches[1], true);

        $this->assertIsArray($decoded);
        $this->assertSame('https://schema.org', $decoded['@context']);
        $org = $decoded['@graph'][0] ?? [];
        $this->assertSame(['Organization', 'LocalBusiness'], $org['@type'] ?? []);
        $this->assertSame('FDS MULTISERVICES - Soluções de Negócios, Lda', $org['name'] ?? null);
        $this->assertSame('+258 86 21 34 230', $org['telephone'] ?? null);
        $this->assertSame('support@zbizplus.online', $org['email'] ?? null);
        $this->assertSame('Quelimane', $org['address']['addressLocality'] ?? null);
        $this->assertSame('MZ', $org['address']['addressCountry'] ?? null);
    }

    public function test_contact_form_validates_blocks_honeypot_and_applies_rate_limit(): void
    {
        RateLimiter::clear('public-contact-test');

        // Submissão válida
        $this->post('/contacto', [
            'name' => 'Carlos Mucavele',
            'email' => 'carlos@cliente.co.mz',
            'phone' => '+258841234567',
            'subject' => 'Solicitação de demonstração',
            'message' => 'Gostaria de instalar o sistema ZBizPlus na minha loja em Quelimane.',
            'website_url' => '',
            '_form_ts' => time() - 10,
        ])->assertRedirect(route('public.contact'))
          ->assertSessionHas('success');

        // Submissão com honeypot preenchido (bot) — descartada sem erros de validação mesmo com campos curtos
        $this->post('/contacto', [
            'name' => 'Bot',
            'email' => 'not-an-email',
            'subject' => 'x',
            'message' => 'x',
            'website_url' => 'https://spam-bot.example',
        ])->assertRedirect(route('public.contact'))
          ->assertSessionHas('success');

        // Submissão repetida deve atingir throttle (5 por minuto)
        for ($i = 0; $i < 3; $i++) {
            $this->post('/contacto', [
                'name' => 'Teste Throttle',
                'email' => 'teste@cliente.co.mz',
                'subject' => 'Teste',
                'message' => 'Mensagem suficientemente longa para passar na validação.',
                'website_url' => '',
            ]);
        }

        $this->post('/contacto', [
            'name' => 'Teste Throttle Excedido',
            'email' => 'teste@cliente.co.mz',
            'subject' => 'Teste',
            'message' => 'Mensagem suficientemente longa para passar na validação.',
            'website_url' => '',
        ])->assertStatus(429);
    }

    public function test_robots_txt_and_sitemap_xml_expose_seo_directives(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /owner', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /api', $robots);
        $this->assertStringContainsString('Disallow: /storage', $robots);
        $this->assertStringContainsString('Sitemap: https://zbizplus.online/sitemap.xml', $robots);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $xml = $sitemap->getContent();
        foreach (['/sobre', '/termos', '/privacidade', '/contacto'] as $path) {
            $this->assertStringContainsString($path . '</loc>', $xml);
        }
    }

    public function test_security_headers_middleware_applies_required_http_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));

        // Em pedido HTTPS externo, Strict-Transport-Security deve estar presente
        $httpsResponse = $this->get('https://zbizplus.online/');
        $httpsResponse->assertStatus(200)
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_all_public_pages_include_canonical_link_tag(): void
    {
        foreach (['/', '/sobre', '/termos', '/privacidade', '/contacto', '/login', '/register'] as $uri) {
            $html = $this->get($uri)->assertStatus(200)->getContent();
            $this->assertMatchesRegularExpression('/<link\s+rel="canonical"\s+href="[^"]+">/i', $html, "Página {$uri} deve conter tag canonical");
        }
    }

    public function test_force_canonical_url_redirects_www_and_http_to_https_non_www(): void
    {
        config(['app.url' => 'https://zbizplus.online']);

        $this->get('http://zbizplus.online/sobre?ref=gsc')
            ->assertStatus(301)
            ->assertHeader('Location', 'https://zbizplus.online/sobre?ref=gsc');

        $this->get('http://www.zbizplus.online/sobre')
            ->assertStatus(301)
            ->assertHeader('Location', 'https://zbizplus.online/sobre');

        $this->get('https://www.zbizplus.online/')
            ->assertStatus(301)
            ->assertHeader('Location', 'https://zbizplus.online/');

        $canonicalPage = $this->get('https://zbizplus.online/sobre');
        $canonicalPage->assertStatus(200);
        $this->assertStringContainsString(
            '<link rel="canonical" href="https://zbizplus.online/sobre">',
            $canonicalPage->getContent()
        );

        $acmeResponse = $this->get('http://zbizplus.online/.well-known/acme-challenge/test');
        $this->assertNotEquals(301, $acmeResponse->getStatusCode());
    }

    public function test_sitemap_xml_strips_www_and_forces_https(): void
    {
        config(['app.url' => 'http://www.zbizplus.online']);

        $sitemap = $this->get('https://zbizplus.online/sitemap.xml');
        $sitemap->assertStatus(200);
        $xml = $sitemap->getContent();

        $this->assertStringContainsString('<loc>https://zbizplus.online/</loc>', $xml);
        $this->assertStringContainsString('<loc>https://zbizplus.online/sobre</loc>', $xml);
        $this->assertStringNotContainsString('www.zbizplus.online', $xml);
        $this->assertStringNotContainsString('http://zbizplus.online', $xml);
    }
}
