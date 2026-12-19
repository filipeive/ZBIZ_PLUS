<?php

namespace Tests\Feature\Sales;

use App\Actions\Sales\CreateSaleFromPosAction;
use App\Models\OfflineSyncAttempt;
use App\Models\Product;
use App\Models\SaleAdjustmentAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * Workstream C4: vendas offline com preço desactualizado.
 *  - HTTP 422 e nada gravado; a venda continua na fila local (contrato: resultado por offline_id);
 *  - revisão e nova submissão só por utilizador com override_price, com motivo;
 *  - rastreabilidade de rejeições, revisões e aceitações (offline_sync_attempts + auditoria).
 */
class OfflineSaleReviewTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
    }

    /** Venda feita offline quando o produto custava 90; entretanto o preço passou a 100. */
    private function staleSale(string $offlineId, array $extra = []): array
    {
        return $this->posSale($this->productA, 90.00, 1, array_merge(['offline_id' => $offlineId, 'amount_paid' => 90], $extra));
    }

    public function test_stale_price_returns_422_with_review_flags_and_nothing_is_saved(): void
    {
        $this->actingAs($this->cashierA);

        $response = $this->postJson('/pos/sync-offline', ['sales' => [
            $this->staleSale('off-1'),
            $this->posSale($this->productA, 100.00, 1, ['offline_id' => 'off-2']),
        ]]);

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $results = collect($response->json('results'))->keyBy('offline_id');

        $this->assertFalse($results['off-1']['synced']);
        $this->assertSame(422, $results['off-1']['status']);
        $this->assertTrue($results['off-1']['requires_review']);
        $this->assertTrue($results['off-1']['requires_authorization']);
        $this->assertArrayHasKey('items.0.unit_price', $results['off-1']['errors']);
        $this->assertStringContainsString('preço autorizado (100.00 MT)', $results['off-1']['error']);

        // A outra venda do lote é gravada normalmente (o cliente remove-a da fila).
        $this->assertTrue($results['off-2']['synced']);

        $this->assertSame(1, $this->salesOf($this->tenantA)->count());
        $this->assertSame(49.0, $this->productStock($this->productA));
        $this->assertSame('100.00', $this->balance($this->cashA));

        $rejected = OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-1')->sole();
        $this->assertSame('rejected', $rejected->status);
        $this->assertSame(422, (int) $rejected->http_status);
        $this->assertSame($this->cashierA->id, (int) $rejected->user_id);
        $this->assertArrayHasKey('items.0.unit_price', $rejected->errors);
        $this->assertSame('accepted', OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-2')->sole()->status);
    }

    public function test_old_price_is_never_accepted_silently_on_retry(): void
    {
        $this->actingAs($this->cashierA);

        foreach (range(1, 2) as $attempt) {
            $this->postJson('/pos/sync-offline', ['sales' => [$this->staleSale('off-retry')]])->assertStatus(422);
        }

        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
        $this->assertSame(2, OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-retry')->where('status', 'rejected')->count());
    }

    public function test_cashier_cannot_review_offline_sale(): void
    {
        $this->actingAs($this->cashierA);

        $response = $this->postJson('/pos/sync-offline', ['sales' => [
            $this->staleSale('off-cx', ['offline_review' => true, 'offline_review_reason' => 'Vendido ao preço antigo']),
        ]]);

        $response->assertStatus(422);
        $errors = $response->json('results.0.errors');
        $this->assertTrue(isset($errors['offline_review']) || isset($errors['items.0.unit_price']));
        $this->assertSame(0, $this->salesOf($this->tenantA)->count());

        // Mesmo com o preço actual, um caixa não pode marcar a venda como revista.
        $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posSale($this->productA, 100.00, 1, ['offline_id' => 'off-cx2', 'offline_review' => true, 'offline_review_reason' => 'x']),
        ]])->assertStatus(422)->assertJsonPath('results.0.errors.offline_review.0', 'A revisão de vendas offline rejeitadas requer um utilizador com permissão para autorizar preços (override_price).');
    }

    public function test_review_requires_reason(): void
    {
        $this->actingAs($this->managerA);

        $sale = $this->staleSale('off-noreason', ['offline_review' => true]);
        $sale['items'][0]['price_override_reason'] = 'Preço antigo';

        $this->postJson('/pos/sync-offline', ['sales' => [$sale]])
            ->assertStatus(422)
            ->assertJsonPath('results.0.errors.offline_review_reason.0', 'Indique o motivo da revisão da venda offline.');

        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
    }

    public function test_authorised_review_accepts_original_offline_price_with_full_traceability(): void
    {
        // 1. Caixa tenta sincronizar: rejeitada.
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sync-offline', ['sales' => [$this->staleSale('off-rev')]])->assertStatus(422);

        // 2. Gerente revê no mesmo dispositivo e reenvia com motivo, mantendo o preço praticado.
        $this->actingAs($this->managerA);
        $sale = $this->staleSale('off-rev', ['offline_review' => true, 'offline_review_reason' => 'Preço em vigor no momento da venda']);
        $sale['items'][0]['price_override_reason'] = 'Preço em vigor no momento da venda';

        $response = $this->postJson('/pos/sync-offline', ['sales' => [$sale]]);
        $response->assertOk()->assertJsonPath('results.0.synced', true)->assertJsonPath('success', true);

        $created = $this->salesOf($this->tenantA)->sole();
        $this->assertEquals(90.00, (float) $created->total_amount);
        $this->assertSame('off-rev', $created->offline_id);
        $this->assertSame('90.00', $this->balance($this->cashA));

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->sole();
        $this->assertSame('pos_offline', $audit->channel);
        $this->assertSame($this->managerA->id, (int) $audit->user_id);
        $this->assertEquals('100.00', $audit->authorized_value);
        $this->assertEquals('90.00', $audit->applied_value);
        $this->assertSame('Preço em vigor no momento da venda', $audit->reason);

        $attempts = OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-rev')->orderBy('id')->get();
        $this->assertSame(['rejected', 'accepted'], $attempts->pluck('status')->all());
        $this->assertSame($this->cashierA->id, (int) $attempts[0]->user_id);
        $this->assertSame($this->managerA->id, (int) $attempts[1]->user_id);
        $this->assertTrue($attempts[1]->reviewed);
        $this->assertSame('Preço em vigor no momento da venda', $attempts[1]->review_reason);
        $this->assertSame($created->id, (int) $attempts[1]->sale_id);

        // 3. Reenvio repetido (resposta perdida): idempotente.
        $this->postJson('/pos/sync-offline', ['sales' => [$sale]])->assertOk()->assertJsonPath('results.0.sale_id', $created->id);
        $this->assertSame(1, $this->salesOf($this->tenantA)->count());
        $this->assertSame('90.00', $this->balance($this->cashA));
    }

    public function test_transient_failure_keeps_sale_queued_without_review_flag(): void
    {
        $this->actingAs($this->cashierA);

        $this->app->instance(CreateSaleFromPosAction::class, new class extends CreateSaleFromPosAction {
            public function __construct() {}
            public function execute(array $validated, int $tenantId, ?int $branchId, ?int $userId, bool $pricesIncludeTax = true, string $channel = 'pos'): \App\Models\Sale
            {
                throw new \RuntimeException('Base de dados indisponível');
            }
        });

        $response = $this->postJson('/pos/sync-offline', ['sales' => [$this->posSale($this->productA, 100.00, 1, ['offline_id' => 'off-tmp'])]]);

        $response->assertOk()->assertJsonPath('results.0.synced', false)->assertJsonPath('results.0.requires_review', false);
        $this->assertStringNotContainsString('Base de dados', $response->json('results.0.error'));
        $this->assertSame('failed', OfflineSyncAttempt::withoutGlobalScopes()->where('offline_id', 'off-tmp')->sole()->status);
    }

    public function test_offline_attempts_are_isolated_per_tenant(): void
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sync-offline', ['sales' => [$this->staleSale('off-a')]])->assertStatus(422);

        $this->useTenant($this->tenantB, $this->branchB);
        $this->actingAs($this->cashierB);
        $stale = $this->posSale($this->productB, 90.00, 1, ['offline_id' => 'off-a', 'amount_paid' => 90]);
        $this->postJson('/pos/sync-offline', ['sales' => [$stale]])->assertStatus(422);

        $this->assertSame(1, OfflineSyncAttempt::count(), 'Tenant B só vê as suas tentativas');
        $this->assertSame(1, OfflineSyncAttempt::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->count());
    }

    public function test_pos_page_offers_review_without_any_discard_action(): void
    {
        $this->actingAs($this->managerA);
        $html = $this->get(route('pos.index'))->assertOk()->getContent();

        $this->assertStringContainsString('reviewOfflineSale', $html);
        $this->assertStringContainsString('Vendas offline por rever', $html);
        $this->assertStringContainsString('canOverridePrice: true', $html);
        // A fila nunca é esvaziada às cegas.
        $this->assertStringNotContainsString('this.offlineQueue = [];', $html);

        $this->actingAs($this->cashierA);
        $this->assertStringContainsString('canOverridePrice: false', $this->get(route('pos.index'))->getContent());
    }
}
