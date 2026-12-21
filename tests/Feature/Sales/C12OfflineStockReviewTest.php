<?php

namespace Tests\Feature\Sales;

use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\StockReview;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C12-B (pending_stock_review): uma venda POS offline sem stock suficiente, com o stock negativo
 * desactivado, é sempre registada; desconta-se só o stock existente e a falta fica em revisão até um
 * utilizador autorizado a regularizar com motivo. A venda e os movimentos originais nunca mudam.
 */
class C12OfflineStockReviewTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
        $this->adminA = $this->makeTenantUser($this->tenantA, $this->branchA, Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']), 'admin.a@c12b.test', $this->cashA);
    }

    private function syncOffline(User $user, int $qty, string $offlineId, $product = null)
    {
        $this->actingAs($user);
        $this->useTenant($user->tenant_id === $this->tenantB->id ? $this->tenantB : $this->tenantA, $user->tenant_id === $this->tenantB->id ? $this->branchB : $this->branchA);

        return $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posSale($product ?? $this->productA, 100.00, $qty, ['offline_id' => $offlineId]),
        ]]);
    }

    private function movements($product = null)
    {
        return StockMovement::withoutGlobalScopes()->where('product_id', ($product ?? $this->productA)->id);
    }

    private function globalStock($product = null): int
    {
        return (int) \App\Models\Product::withoutGlobalScopes()->whereKey(($product ?? $this->productA)->id)->value('stock_quantity');
    }

    private function snapshot(Sale $sale): array
    {
        return [
            'sale'  => array_map(fn ($v) => (string) $v, Sale::withoutGlobalScopes()->whereKey($sale->id)->first()->only(['total_amount', 'subtotal', 'amount_paid', 'payment_method', 'offline_id', 'sale_date'])),
            'items' => SaleItem::withoutGlobalScopes()->where('sale_id', $sale->id)->orderBy('id')->get(['id', 'product_id', 'quantity', 'unit_price', 'total_price'])->toArray(),
            'moves' => $this->movements()->orderBy('id')->get(['id', 'movement_type', 'quantity', 'reason', 'reference_id'])->toArray(),
            'tx'    => $this->activeSaleTransactions($sale)->orderBy('id')->get(['id', 'amount', 'type'])->toArray(),
        ];
    }

    // ------------------------------------------------------------------ registo

    public function test_offline_sale_without_enough_stock_is_recorded_and_flagged_without_negative_stock(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-1')
            ->assertOk()->assertJsonPath('results.0.synced', true);

        $sale = $this->salesOf($this->tenantA)->where('offline_id', 'off-c12b-1')->firstOrFail();
        $this->assertSame('pending', $sale->stock_review_status);
        $this->assertSame(60, (int) SaleItem::withoutGlobalScopes()->where('sale_id', $sale->id)->value('quantity'));
        $this->assertSame('6000.00', number_format((float) $sale->total_amount, 2, '.', ''));

        // Stock nunca abaixo de zero: desconta-se só o existente (global e filial).
        $this->assertSame(0, $this->globalStock());
        $this->assertSame(0.0, $this->productStock($this->productA));
        $this->assertSame([['out', 50]], $this->movements()->get(['movement_type', 'quantity'])->map(fn ($m) => [$m->movement_type, (int) $m->quantity])->all());

        $review = StockReview::withoutGlobalScopes()->firstOrFail();
        $this->assertSame([60, 50, 10, 50, 'pending', $sale->id, $this->tenantA->id],
            [(int) $review->quantity_sold, (int) $review->quantity_deducted, (int) $review->shortfall_quantity, (int) $review->available_at_sync, $review->status, $review->sale_id, $review->tenant_id]);

        // A receita é real: uma única transacção financeira com o valor total.
        $this->assertSame(1, $this->activeSaleTransactions($sale)->count());
        $this->assertSame('6000.00', number_format((float) $this->activeSaleTransactions($sale)->sum('amount'), 2, '.', ''));
    }

    public function test_offline_sale_within_stock_creates_no_review(): void
    {
        $this->syncOffline($this->cashierA, 50, 'off-c12b-ok')->assertOk()->assertJsonPath('results.0.synced', true);

        $this->assertSame(0, StockReview::withoutGlobalScopes()->count());
        $this->assertNull($this->salesOf($this->tenantA)->value('stock_review_status'));
        $this->assertSame(0, $this->globalStock());
    }

    public function test_when_the_tenant_allows_negative_stock_there_is_no_review(): void
    {
        $this->tenantA->forceFill(['settings' => array_merge((array) $this->tenantA->settings, ['allow_negative_stock' => '1'])])->saveQuietly();

        $this->syncOffline($this->cashierA, 60, 'off-c12b-neg')->assertOk();

        $this->assertSame(-10, $this->globalStock());
        $this->assertSame(0, StockReview::withoutGlobalScopes()->count());
    }

    public function test_online_pos_sale_is_still_refused_without_stock(): void
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 60))->assertStatus(422);

        $this->assertSame(0, StockReview::withoutGlobalScopes()->count());
        $this->assertSame(50, $this->globalStock());
    }

    // ------------------------------------------------------------------ sincronização repetida

    public function test_repeated_syncs_of_the_same_offline_sale_do_not_duplicate_anything(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-rep')->assertOk();
        $sale = $this->salesOf($this->tenantA)->firstOrFail();
        $before = $this->snapshot($sale);

        foreach (range(1, 3) as $_) {
            $this->syncOffline($this->cashierA, 60, 'off-c12b-rep')->assertOk()->assertJsonPath('results.0.synced', true)->assertJsonPath('results.0.sale_id', $sale->id);
        }

        $this->assertSame(1, $this->salesOf($this->tenantA)->count());
        $this->assertSame(1, StockReview::withoutGlobalScopes()->count());
        $this->assertSame($before, $this->snapshot($sale));
    }

    public function test_two_devices_selling_the_last_units_offline(): void
    {
        // Dois dispositivos venderam 40 cada, offline, com 50 em stock.
        $this->syncOffline($this->cashierA, 40, 'off-c12b-dev1')->assertOk();
        $this->syncOffline($this->managerA, 40, 'off-c12b-dev2')->assertOk();

        $this->assertSame(0, $this->globalStock());
        $this->assertSame(50, (int) $this->movements()->where('movement_type', 'out')->sum('quantity'));
        $reviews = StockReview::withoutGlobalScopes()->get();
        $this->assertCount(1, $reviews);
        $this->assertSame([40, 10, 30], [(int) $reviews[0]->quantity_sold, (int) $reviews[0]->quantity_deducted, (int) $reviews[0]->shortfall_quantity]);
        $this->assertSame(1, $this->salesOf($this->tenantA)->whereNull('stock_review_status')->count());
    }

    // ------------------------------------------------------------------ regularização

    public function test_authorized_user_registers_the_missing_entry_without_touching_history(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-fix')->assertOk();
        $sale = $this->salesOf($this->tenantA)->firstOrFail();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();
        $original = $this->snapshot($sale);

        $this->actingAs($this->managerA)->post("/stock-reviews/{$review->id}/resolve", [
            'resolution' => StockReview::RESOLUTION_MISSING_ENTRY, 'reason' => 'Compra de 10 un. não registada (guia 123)',
        ])->assertRedirect()->assertSessionHas('success');

        $review->refresh();
        $this->assertSame(['resolved', StockReview::RESOLUTION_MISSING_ENTRY, $this->managerA->id], [$review->status, $review->resolution, $review->resolved_by]);
        $this->assertSame('Compra de 10 un. não registada (guia 123)', $review->resolution_reason);
        $this->assertNotNull($review->resolved_at);
        $this->assertSame('resolved', Sale::withoutGlobalScopes()->whereKey($sale->id)->value('stock_review_status'));

        // Histórico original intacto; acrescentam-se entrada e saída da falta (stock líquido inalterado).
        $now = $this->snapshot($sale);
        $this->assertSame($original['sale'], $now['sale']);
        $this->assertSame($original['items'], $now['items']);
        $this->assertSame($original['tx'], $now['tx']);
        $this->assertSame($original['moves'], array_slice($now['moves'], 0, count($original['moves'])));
        $added = array_slice($now['moves'], count($original['moves']));
        $this->assertSame([['in', 10], ['out', 10]], array_map(fn ($m) => [$m['movement_type'], (int) $m['quantity']], $added));
        $this->assertSame([$review->resolution_in_movement_id, $review->resolution_out_movement_id], array_column($added, 'id'));
        $this->assertSame(60, (int) $this->movements()->where('movement_type', 'out')->where('reference_id', $sale->id)->sum('quantity'));
        $this->assertSame(0, $this->globalStock());
        $this->assertSame(1, UserActivity::withoutGlobalScopes()->where('action', 'stock_review_resolved')->where('model_id', $review->id)->count());
    }

    public function test_accepting_the_divergence_adds_no_movement(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-acc')->assertOk();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();
        $moves = $this->movements()->count();

        $this->actingAs($this->adminA)->post("/stock-reviews/{$review->id}/resolve", [
            'resolution' => StockReview::RESOLUTION_ACCEPT, 'reason' => 'Acerto feito na contagem física de 20/12',
        ])->assertSessionHas('success');

        $this->assertSame('resolved', $review->fresh()->status);
        $this->assertSame($moves, $this->movements()->count());
        $this->assertSame(0, $this->globalStock());
    }

    public function test_reason_is_mandatory(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-noreason')->assertOk();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->managerA)->post("/stock-reviews/{$review->id}/resolve", ['resolution' => StockReview::RESOLUTION_MISSING_ENTRY, 'reason' => ' '])
            ->assertSessionHasErrors('reason');
        $this->actingAs($this->managerA)->post("/stock-reviews/{$review->id}/resolve", ['resolution' => 'apagar_venda', 'reason' => 'Motivo válido'])
            ->assertSessionHasErrors('resolution');

        $this->assertSame('pending', $review->fresh()->status);
        $this->assertSame(1, $this->movements()->count());
    }

    public function test_cashier_cannot_resolve(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-cashier')->assertOk();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();

        $response = $this->actingAs($this->cashierA)->post("/stock-reviews/{$review->id}/resolve", ['resolution' => StockReview::RESOLUTION_MISSING_ENTRY, 'reason' => 'Tentativa do caixa']);
        $this->assertContains($response->getStatusCode(), [302, 403]);
        $this->assertSame('pending', $review->fresh()->status);
        $this->assertSame(1, $this->movements()->count());
    }

    public function test_resolving_twice_is_refused_and_does_not_duplicate_movements(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-twice')->assertOk();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();
        $payload = ['resolution' => StockReview::RESOLUTION_MISSING_ENTRY, 'reason' => 'Compra não registada'];

        $this->actingAs($this->managerA)->post("/stock-reviews/{$review->id}/resolve", $payload)->assertSessionHas('success');
        $this->actingAs($this->managerA)->postJson("/stock-reviews/{$review->id}/resolve", $payload)->assertStatus(409);
        $this->actingAs($this->adminA)->post("/stock-reviews/{$review->id}/resolve", ['resolution' => StockReview::RESOLUTION_ACCEPT, 'reason' => 'Outra decisão'])->assertSessionHas('error');

        $this->assertSame(3, $this->movements()->count()); // 50 out + 10 in + 10 out
        $this->assertSame(StockReview::RESOLUTION_MISSING_ENTRY, $review->fresh()->resolution);
        $this->assertSame(1, UserActivity::withoutGlobalScopes()->where('action', 'stock_review_resolved')->count());
    }

    // ------------------------------------------------------------------ isolamento

    public function test_reviews_are_isolated_between_tenants(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-iso-a')->assertOk();
        $reviewA = StockReview::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->managerB);
        $this->useTenant($this->tenantB, $this->branchB);
        $this->get('/stock-reviews?status=all')->assertOk()->assertDontSee('data-stock-review="' . $reviewA->id . '"', false);
        $this->post("/stock-reviews/{$reviewA->id}/resolve", ['resolution' => StockReview::RESOLUTION_ACCEPT, 'reason' => 'Tentativa de outra empresa'])->assertNotFound();

        $this->assertSame('pending', $reviewA->fresh()->status);
        $this->assertSame(1, $this->movements()->count());

        // E a mesma venda offline (mesmo offline_id) noutra empresa é independente.
        $this->syncOffline($this->cashierB, 60, 'off-c12b-iso-a', $this->productB)->assertOk();
        $this->assertSame(1, StockReview::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->count());
        $this->assertSame(0, $this->globalStock($this->productB));
    }

    // ------------------------------------------------------------------ interface e relatórios

    public function test_management_ui_and_reports_show_the_divergence(): void
    {
        // A venda normal vem primeiro: a seguinte esgota o stock e fica em revisão.
        $this->syncOffline($this->cashierA, 1, 'off-c12b-ui-normal')->assertOk();
        $this->syncOffline($this->cashierA, 60, 'off-c12b-ui')->assertOk();
        $sale = $this->salesOf($this->tenantA)->where('offline_id', 'off-c12b-ui')->firstOrFail();
        $normal = $this->salesOf($this->tenantA)->where('offline_id', 'off-c12b-ui-normal')->firstOrFail();
        $this->actingAs($this->managerA);

        $this->get('/stock-reviews')->assertOk()->assertSee('Revisões de Stock')->assertSee('Venda #' . $sale->id)->assertSee('Regularizar');
        $this->get('/dashboard')->assertSee('Revisões de Stock');
        $this->get("/sales/{$sale->id}")->assertOk()->assertSee('regularização de stock pendente');
        $index = $this->get('/sales?stock_review=pending')->assertOk();
        $this->assertSame([$sale->id], $index->viewData('sales')->pluck('id')->all());
        $this->assertNull($normal->fresh()->stock_review_status);
        $this->get('/reports/sales-specialized?date_from=' . now()->subDay()->toDateString() . '&date_to=' . now()->addDay()->toDateString())
            ->assertOk()->assertSee('Vendas offline sem stock suficiente');

        // O operador de caixa (view_stock_movements) vê a divergência, mas não tem o formulário de regularização.
        $this->actingAs($this->cashierA);
        $this->get('/stock-reviews')->assertOk()->assertSee('Venda #' . $sale->id)->assertDontSee('Regularizar</button>', false);
    }

    public function test_sale_with_pending_review_cannot_be_deleted_but_can_after_regularization(): void
    {
        $this->syncOffline($this->cashierA, 60, 'off-c12b-del')->assertOk();
        $sale = $this->salesOf($this->tenantA)->firstOrFail();
        $review = StockReview::withoutGlobalScopes()->firstOrFail();

        $refused = app(\App\Services\Sales\SaleDeletionService::class);
        try {
            $refused->delete($sale->id, $this->tenantA->id, $this->adminA->id, 'web', 'teste');
            $this->fail('Eliminação com revisão pendente devia ser recusada.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('revisão de stock pendente', $e->getMessage());
        }

        app(\App\Services\Inventory\StockReviewService::class)->resolve($review, StockReview::RESOLUTION_MISSING_ENTRY, 'Compra não registada', $this->adminA);
        $this->assertSame('deleted', $refused->delete($sale->id, $this->tenantA->id, $this->adminA->id, 'web', 'venda anulada'));

        // Repõe as 60 unidades vendidas; a entrada regularizada (10) mantém-se: stock 0 + 60 = 60.
        $this->assertSame(60, $this->globalStock());
        $this->assertSame(0, $this->activeSaleTransactions($sale)->count());
    }
}
