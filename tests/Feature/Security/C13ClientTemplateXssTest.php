<?php

namespace Tests\Feature\Security;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-14 (achado durante a correcção de SEC-03): o nome do produto é lido de data-name
 * (o browser descodifica as entidades) e volta a ser escrito em innerHTML nos ecrãs de venda,
 * encomendas e dívidas. Um produto chamado "<img src=x onerror=…>" executava código em quem
 * o adicionasse ao carrinho.
 *
 * Não há testes de browser no projecto; os testes verificam (1) que nenhum template JS escreve
 * nomes em HTML sem escapeHtml() e (2) que as páginas reais incluem o escape e o nome codificado.
 */
class C13ClientTemplateXssTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    private const PAYLOAD = '<img src=x onerror=alert(document.domain)>';

    /** @return list<string> */
    private static function unescapedTextInterpolations(string $source): array
    {
        // ${...} logo a seguir a uma etiqueta HTML ("…>${item.name}") com um campo de texto.
        preg_match_all('/>\s*\$\{(?!escapeHtml\()([^}]*(?:name|Name|description|customer|notes|reason|title)[^}]*)\}/', $source, $m);

        return $m[1];
    }

    public function test_no_js_template_writes_user_text_into_html_without_escaping(): void
    {
        $offenders = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            foreach (self::unescapedTextInterpolations($file->getContents()) as $expr) {
                $offenders[] = $file->getRelativePathname() . ': ${' . $expr . '}';
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_the_guard_recognises_the_audited_pattern(): void
    {
        $this->assertSame(['item.name'], self::unescapedTextInterpolations('<td class="p-3">${item.name}</td>'));
        $this->assertSame([], self::unescapedTextInterpolations('<td class="p-3">${escapeHtml(item.name)}</td>'));
    }

    public function test_every_view_that_calls_escape_html_defines_it(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $source = $file->getContents();
            if (str_contains($source, 'escapeHtml(')) {
                $this->assertStringContainsString('function escapeHtml(', $source, $file->getRelativePathname());
            }
        }
    }

    /** @return array<string, array{string}> */
    public static function pagesThatAddProductsToACart(): array
    {
        return [
            'venda (sales/create)'    => ['/sales/create'],
            'encomenda (orders/create)' => ['/orders/create'],
        ];
    }

    /** @dataProvider pagesThatAddProductsToACart */
    public function test_product_with_html_name_is_escaped_on_the_page(string $url): void
    {
        $this->setUpTwoTenants();
        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['name' => 'Arroz ' . self::PAYLOAD]);

        $response = $this->actingAs($this->managerA)->get($url);
        if ($response->status() === 403) {
            $this->markTestSkipped("{$url}: o papel de teste não tem acesso a este ecrã.");
        }

        $html = $response->assertOk()->getContent();

        $this->assertStringContainsString('function escapeHtml(', $html);
        $this->assertStringNotContainsString(self::PAYLOAD, $html);
        $this->assertStringContainsString('Arroz &lt;img src=x onerror=alert(document.domain)&gt;', $html);
    }
}
