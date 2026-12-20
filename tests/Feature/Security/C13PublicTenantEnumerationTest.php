<?php

namespace Tests\Feature\Security;

use App\Models\Product;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-18: enumeração de empresas pela API pública.
 *
 * Depois do SEC-01, um visitante continuava a poder percorrer X-Tenant-ID = 1, 2, 3, ... e obter
 * o nome, o slug, o tipo e a moeda de todas as empresas activas, e os seus produtos em promoção.
 * O ID é sequencial; o slug (igual ao subdomínio) já é público e não é sequencial.
 */
class C13PublicTenantEnumerationTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    private const ENDPOINTS = [
        '/api/v1/public/business/info',
        '/api/v1/public/products/featured',
        '/api/v1/public/categories/active',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['is_on_promotion' => true]);
    }

    public function test_c13_scenario_guest_cannot_walk_sequential_tenant_ids(): void
    {
        // O intervalo real de IDs (em MariaDB o auto-incremento não volta a 1 entre testes),
        // para ficar abaixo do limite de 30 pedidos/min e medir só a regra do identificador.
        $minId = (int) Tenant::min('id');
        $maxId = (int) Tenant::max('id');
        $this->assertLessThan(28, $maxId - $minId);
        $found = [];

        for ($id = max(1, $minId - 1); $id <= $maxId + 1; $id++) {
            $response = $this->withHeaders(['X-Tenant-ID' => (string) $id])->getJson('/api/v1/public/business/info');
            if ($response->status() !== 404) {
                $found[$id] = $response->json('name');
            }
        }

        $this->assertSame([], $found, 'A API pública devolveu empresas por ID sequencial.');
    }

    public function test_numeric_id_of_an_active_tenant_returns_the_same_answer_as_an_unknown_tenant(): void
    {
        $active = $this->withHeaders(['X-Tenant-ID' => (string) $this->tenantA->id])->getJson('/api/v1/public/business/info');
        $unknown = $this->withHeaders(['X-Tenant-Slug' => 'empresa-que-nao-existe'])->getJson('/api/v1/public/business/info');

        $active->assertNotFound();
        $this->assertSame($unknown->getContent(), $active->getContent());
    }

    public function test_numeric_id_does_not_expose_products_or_categories(): void
    {
        $headers = ['X-Tenant-ID' => (string) $this->tenantA->id];

        $this->assertSame([], $this->withHeaders($headers)->getJson('/api/v1/public/products/featured')->assertOk()->json('data'));
        $this->assertSame([], $this->withHeaders($headers)->getJson('/api/v1/public/categories/active')->assertOk()->json('data'));
    }

    public function test_numeric_id_takes_no_precedence_over_the_rule_even_with_a_slug_alongside(): void
    {
        // O IdentifyTenant dá prioridade ao X-Tenant-ID; a API pública recusa essa resolução.
        $this->withHeaders(['X-Tenant-ID' => (string) $this->tenantA->id, 'X-Tenant-Slug' => $this->tenantA->slug])
            ->getJson('/api/v1/public/business/info')
            ->assertNotFound();
    }

    public function test_a_numeric_value_in_the_slug_header_is_not_treated_as_an_id(): void
    {
        $this->withHeaders(['X-Tenant-Slug' => (string) $this->tenantA->id])
            ->getJson('/api/v1/public/business/info')
            ->assertNotFound();
    }

    public function test_super_admin_does_not_use_the_numeric_id_on_the_public_api_either(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Owner SEC-18', 'email' => 'owner-sec18@c13.invalid', 'password' => Hash::make('x-Strong-Pass-123!'), 'is_active' => true,
        ]);
        $this->assertTrue($admin->isSuperAdmin());

        $this->actingAs($admin, 'sanctum')
            ->withHeaders(['X-Tenant-ID' => (string) $this->tenantA->id])
            ->getJson('/api/v1/public/business/info')
            ->assertNotFound();
    }

    // ---- Consultas legítimas continuam a funcionar ------------------------------------------

    public function test_guest_can_identify_the_business_by_its_public_slug(): void
    {
        $headers = ['X-Tenant-Slug' => $this->tenantA->slug];

        $this->withHeaders($headers)->getJson('/api/v1/public/business/info')
            ->assertOk()->assertJsonPath('name', 'Empresa A');
        $this->assertSame(
            [$this->productA->id],
            array_column($this->withHeaders($headers)->getJson('/api/v1/public/products/featured')->json('data'), 'id')
        );
    }

    public function test_guest_can_identify_the_business_by_its_subdomain(): void
    {
        $this->tenantA->forceFill(['subdomain' => 'lojaa'])->save();

        $this->getJson('http://lojaa.zbizplus.test/api/v1/public/business/info')
            ->assertOk()->assertJsonPath('slug', $this->tenantA->slug);
    }

    public function test_authenticated_user_still_gets_their_own_business(): void
    {
        $this->actingAs($this->managerA, 'sanctum')
            ->getJson('/api/v1/public/business/info')
            ->assertOk()->assertJsonPath('name', 'Empresa A');
    }

    public function test_the_numeric_id_still_works_for_the_rest_of_the_tenant_resolution(): void
    {
        // A mudança é local à API pública: o IdentifyTenant continua a resolver o X-Tenant-ID
        // (super admin e integrações), apenas marca a origem.
        $this->withHeaders(['X-Tenant-ID' => (string) $this->tenantA->id])->getJson('/api/v1/public/business/info');

        $this->assertSame(TenantContext::RESOLVED_HEADER_ID, app(TenantContext::class)->resolvedBy());
        $this->assertSame($this->tenantA->id, app(TenantContext::class)->getTenantId());
    }

    public function test_resolution_origin_is_reset_between_requests(): void
    {
        $this->withHeaders(['X-Tenant-Slug' => $this->tenantA->slug])->getJson('/api/v1/public/business/info')->assertOk();
        $this->assertSame(TenantContext::RESOLVED_HEADER_SLUG, app(TenantContext::class)->resolvedBy());

        $this->flushHeaders();
        $this->getJson('/api/v1/public/business/info')->assertNotFound();
        $this->assertNull(app(TenantContext::class)->resolvedBy());
    }
}
