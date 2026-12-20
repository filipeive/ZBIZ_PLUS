<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-01: api/v1/public/* sem autenticação nem limite.
 *
 * Na auditoria, um visitante anónimo com X-Tenant-ID de qualquer empresa obtinha o telefone,
 * o e-mail e a morada da empresa, e os produtos em promoção com preço de custo, stock e
 * fornecedor; o utilizador de um tenant obtinha os dados de outro mudando o cabeçalho.
 */
class C13PublicApiExposureTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    private const PRODUCT_KEYS = [
        'id', 'name', 'description', 'type', 'unit', 'selling_price', 'promotional_price', 'is_on_promotion',
        'promotion_discount_percent', 'promotion_ends_at', 'image_url', 'category',
    ];
    private const CATEGORY_KEYS = ['id', 'name', 'description', 'color', 'icon'];
    private const BUSINESS_KEYS = ['name', 'slug', 'business_type', 'currency'];

    private const PRIVATE_PRODUCT_KEYS = [
        'purchase_price', 'stock_quantity', 'min_stock_level', 'supplier_id', 'supplier', 'barcode', 'sku',
        'tenant_id', 'linked_product_id', 'original_name', 'tax_rate', 'is_tax_exempt', 'deleted_at',
    ];

    private Category $categoryA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();

        foreach (['A' => $this->tenantA, 'B' => $this->tenantB] as $s => $tenant) {
            $tenant->forceFill([
                'phone' => "+25884000000{$s}", 'email' => "dono-{$s}@privado.test",
                'address' => "Rua Privada {$s}", 'nuit' => "40000000{$s}",
            ])->save();
        }

        $supplier = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'name' => 'Fornecedor Secreto Lda', 'is_active' => true,
        ]);
        $this->categoryA = Category::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Mercearia', 'is_active' => true,
        ]);

        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update([
            'is_on_promotion' => true, 'promotional_price' => 90, 'supplier_id' => $supplier->id,
            'category_id' => $this->categoryA->id, 'purchase_price' => 37.77, 'stock_quantity' => 4321,
            'min_stock_level' => 17, 'sku' => 'SKU-INTERNO-A', 'barcode' => '6009880000001',
        ]);
        Product::withoutGlobalScopes()->whereKey($this->productB->id)->update(['is_on_promotion' => true]);
        Category::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'name' => 'Categoria B', 'is_active' => true]);
    }

    private function guest(string $uri, array $headers): TestResponse
    {
        return $this->withHeaders($headers)->getJson($uri);
    }

    /** C13 SEC-18: um visitante identifica a empresa pelo slug público, nunca pelo ID numérico. */
    private function asTenant(Tenant $tenant): array
    {
        return ['X-Tenant-Slug' => $tenant->slug];
    }

    // ---- Exposição de dados -----------------------------------------------------------------

    public function test_c13_scenario_guest_does_not_get_cost_stock_or_supplier_of_featured_products(): void
    {
        $response = $this->guest('/api/v1/public/products/featured', $this->asTenant($this->tenantA))->assertOk();
        $product = $response->json('data.0');

        $this->assertSame($this->productA->id, $product['id']);
        $this->assertSame(self::PRODUCT_KEYS, array_keys($product));
        foreach (self::PRIVATE_PRODUCT_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $product);
        }

        $raw = $response->getContent();
        foreach (['37.77', '4321', 'Fornecedor Secreto', 'SKU-INTERNO-A', '6009880000001'] as $secret) {
            $this->assertStringNotContainsString($secret, $raw);
        }
    }

    public function test_nested_category_only_has_public_fields(): void
    {
        $category = $this->guest('/api/v1/public/products/featured', $this->asTenant($this->tenantA))->json('data.0.category');

        $this->assertSame(self::CATEGORY_KEYS, array_keys($category));
        $this->assertSame('Mercearia', $category['name']);
    }

    public function test_featured_product_keeps_the_public_storefront_fields(): void
    {
        $product = $this->guest('/api/v1/public/products/featured', $this->asTenant($this->tenantA))->json('data.0');

        $this->assertSame($this->productA->name, $product['name']);
        $this->assertEquals(90, $product['promotional_price']);
        $this->assertTrue($product['is_on_promotion']);
    }

    public function test_c13_scenario_guest_does_not_get_private_business_contacts(): void
    {
        $response = $this->guest('/api/v1/public/business/info', $this->asTenant($this->tenantA))->assertOk();

        $this->assertSame(self::BUSINESS_KEYS, array_keys($response->json()));
        $this->assertSame('Empresa A', $response->json('name'));
        foreach (['+25884000000A', 'dono-A@privado.test', 'Rua Privada A', '40000000A'] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_business_can_still_be_identified_by_slug(): void
    {
        $this->guest('/api/v1/public/business/info', ['X-Tenant-Slug' => $this->tenantA->slug])
            ->assertOk()
            ->assertJsonPath('slug', $this->tenantA->slug);
    }

    public function test_active_categories_only_have_public_fields(): void
    {
        $data = $this->guest('/api/v1/public/categories/active', $this->asTenant($this->tenantA))->assertOk()->json('data');

        $this->assertSame(['Mercearia'], array_column($data, 'name'));
        $this->assertSame(self::CATEGORY_KEYS, array_keys($data[0]));
    }

    // ---- Isolamento ---------------------------------------------------------------------------

    public function test_authenticated_user_cannot_read_another_tenant_by_changing_the_header(): void
    {
        $this->actingAs($this->managerB, 'sanctum');
        $headers = $this->asTenant($this->tenantA) + ['X-Tenant-ID' => (string) $this->tenantA->id];

        $this->assertSame('Empresa B', $this->guest('/api/v1/public/business/info', $headers)->json('name'));
        $this->assertSame([$this->productB->id], array_column($this->guest('/api/v1/public/products/featured', $headers)->json('data'), 'id'));
        $this->assertSame(['Categoria B'], array_column($this->guest('/api/v1/public/categories/active', $headers)->json('data'), 'name'));
    }

    public function test_a_guest_never_receives_products_of_a_tenant_other_than_the_requested_one(): void
    {
        $ids = array_column($this->guest('/api/v1/public/products/featured', $this->asTenant($this->tenantB))->json('data'), 'id');

        $this->assertSame([$this->productB->id], $ids);
    }

    public function test_query_parameters_do_not_select_the_tenant(): void
    {
        $this->getJson("/api/v1/public/business/info?tenant_id={$this->tenantA->id}&tenant={$this->tenantA->slug}")->assertNotFound();
        $this->assertSame([], $this->getJson("/api/v1/public/products/featured?tenant_id={$this->tenantA->id}")->json('data'));

        $ids = array_column($this->guest("/api/v1/public/products/featured?tenant_id={$this->tenantA->id}", $this->asTenant($this->tenantB))->json('data'), 'id');
        $this->assertSame([$this->productB->id], $ids);
    }

    /** @return array<string, array{string}> */
    public static function nonPublicStatuses(): array
    {
        return ['pendente' => ['pending'], 'suspensa' => ['suspended'], 'cancelada' => ['cancelled'], 'expirada' => ['expired']];
    }

    /** @dataProvider nonPublicStatuses */
    public function test_tenants_that_are_not_operating_are_not_public(string $status): void
    {
        $this->tenantA->forceFill(['status' => $status])->save();
        $headers = $this->asTenant($this->tenantA);

        $this->guest('/api/v1/public/business/info', $headers)->assertNotFound()->assertExactJson(['message' => 'Negócio não encontrado.']);
        $this->assertSame([], $this->guest('/api/v1/public/products/featured', $headers)->json('data'));
        $this->assertSame([], $this->guest('/api/v1/public/categories/active', $headers)->json('data'));
    }

    public function test_tenant_with_suspended_licence_is_not_public(): void
    {
        $this->tenantA->forceFill(['license_status' => 'suspended'])->save();

        $this->guest('/api/v1/public/business/info', $this->asTenant($this->tenantA))->assertNotFound();
    }

    public function test_unknown_and_non_public_tenants_get_the_same_answer(): void
    {
        $unknown = $this->guest('/api/v1/public/business/info', ['X-Tenant-Slug' => 'empresa-que-nao-existe']);
        $this->tenantB->forceFill(['status' => 'suspended'])->save();
        $suspended = $this->guest('/api/v1/public/business/info', $this->asTenant($this->tenantB));

        $this->assertSame($unknown->status(), $suspended->status());
        $this->assertSame($unknown->getContent(), $suspended->getContent());
    }

    // ---- Limite de pedidos --------------------------------------------------------------------

    public function test_requests_within_the_limit_succeed_and_the_next_one_gets_429(): void
    {
        $headers = $this->asTenant($this->tenantA);
        for ($i = 0; $i < 30; $i++) {
            $this->guest('/api/v1/public/business/info', $headers)->assertOk();
        }

        $this->guest('/api/v1/public/business/info', $headers)->assertStatus(429);
    }

    public function test_the_limit_is_shared_by_the_three_public_endpoints(): void
    {
        $headers = $this->asTenant($this->tenantA);
        foreach (['/api/v1/public/business/info', '/api/v1/public/products/featured', '/api/v1/public/categories/active'] as $uri) {
            for ($i = 0; $i < 10; $i++) {
                $this->guest($uri, $headers)->assertOk();
            }
        }

        foreach (['/api/v1/public/business/info', '/api/v1/public/products/featured', '/api/v1/public/categories/active'] as $uri) {
            $this->guest($uri, $headers)->assertStatus(429);
        }
    }

    public function test_the_limit_is_per_ip_and_x_forwarded_for_does_not_reset_it(): void
    {
        $headers = $this->asTenant($this->tenantA);
        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->guest('/api/v1/public/business/info', $headers);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->guest('/api/v1/public/business/info', $headers + ['X-Forwarded-For' => '203.0.113.' . random_int(1, 254)])
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.8'])
            ->guest('/api/v1/public/business/info', $headers)
            ->assertOk();
    }

    public function test_every_public_route_is_rate_limited(): void
    {
        $unlimited = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/public/'))
            ->reject(fn ($route) => in_array('throttle:public-api', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->uri())->values()->all();

        $this->assertSame([], $unlimited);
    }
}
