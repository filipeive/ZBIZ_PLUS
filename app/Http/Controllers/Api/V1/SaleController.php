<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\BoundedPagination;
use App\Http\Controllers\Controller;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FinancialService;
use App\Services\Sales\SalePaymentService;
use App\Models\SaleAdjustmentAudit;
use App\Services\Sales\SalePricingService;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    use BoundedPagination;

    /** Meios de pagamento aceites pela API (inalterado). */
    private const PAYMENT_METHODS = ['cash', 'mpesa', 'emola', 'visa', 'transfer', 'credit'];

    private function tenantId(Request $request): ?int
    {
        return $request->user()?->tenant_id;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Sale::where('tenant_id', $this->tenantId($request))
            ->with(['user', 'items.product']);

        if ($request->filled('from')) {
            $query->where('sale_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('sale_date', '<=', $request->to);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $sales = $query->orderBy('created_at', 'desc')->paginate($this->perPage($request));

        return response()->json($sales);
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        abort_unless((int) $sale->tenant_id === (int) $this->tenantId($request), 404);
        return response()->json(['data' => $sale->load(['user', 'items.product', 'customer'])]);
    }

    public function items(Request $request, Sale $sale): JsonResponse
    {
        abort_unless((int) $sale->tenant_id === (int) $this->tenantId($request), 404);
        return response()->json(['data' => $sale->items()->with('product')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantId($request);
        $data = $request->validate([
            'customer_name'   => 'nullable|string|max:255',
            'customer_phone'  => 'nullable|string|max:20',
            'customer_id'     => [
                'nullable',
                \Illuminate\Validation\Rule::exists('customers', 'id')->where('tenant_id', $tenantId),
            ],
            'payment_method'  => 'required|in:cash,mpesa,emola,visa,transfer,credit',
            'notes'           => 'nullable|string',
            'items'           => 'required|array|min:1',
            'items.*.product_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('products', 'id')->where('tenant_id', $tenantId),
            ],
            'items.*.quantity'   => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.price_override_reason' => 'nullable|string|max:255',
            // C3: opcional; omitido = pagamento exacto (a pronto) ou sem entrada (crédito).
            'amount_paid'     => 'nullable|numeric|min:0',
        ]);

        // C1: o servidor é a autoridade do preço. Validar antes de abrir a transacção,
        // para que um preço não autorizado devolva 422 sem efeitos.
        $pricing = app(SalePricingService::class);
        $resolvedPrices = [];
        foreach ($data['items'] as $index => $itemData) {
            $product = Product::where('tenant_id', $tenantId)->findOrFail($itemData['product_id']);
            $resolvedPrices[$index] = $pricing->resolveUnitPrice(
                $product,
                $itemData['unit_price'] ?? null,
                $request->user(),
                "items.{$index}.unit_price",
                $itemData['price_override_reason'] ?? null,
                "items.{$index}.price_override_reason"
            );
        }

        return DB::transaction(function () use ($data, $request, $pricing, $resolvedPrices) {
            $tenantId = $this->tenantId($request);
            $branchId = $request->user()?->branch_id;
            $subtotal  = 0;

            $sale = Sale::create([
                'tenant_id'      => $tenantId,
                'branch_id'      => $branchId,
                'user_id'        => $request->user()?->id,
                'customer_id'    => $data['customer_id'] ?? null,
                'customer_name'  => $data['customer_name'] ?? 'Cliente Avulso',
                'customer_phone' => $data['customer_phone'] ?? null,
                'payment_method' => $data['payment_method'],
                'notes'          => $data['notes'] ?? null,
                'sale_date'      => now()->toDateString(),
                'subtotal'       => 0,
                'discount_amount'=> 0,
                'total_amount'   => 0,
            ]);

            foreach ($data['items'] as $index => $itemData) {
                $product = Product::where('tenant_id', $tenantId)->findOrFail($itemData['product_id']);
                $resolved = $resolvedPrices[$index];
                $unitPrice = (float) $resolved['price'];
                $totalDec = SalePricingService::lineGross($resolved['price'], SalePricingService::quantity($itemData['quantity']));
                $total = (float) $totalDec;
                $subtotal = (float) SalePricingService::add(SalePricingService::money($subtotal), $totalDec);

                $saleItem = SaleItem::create([
                    'sale_id'              => $sale->id,
                    'tenant_id'            => $tenantId,
                    'branch_id'            => $branchId,
                    'product_id'           => $product->id,
                    'quantity'             => $itemData['quantity'],
                    'original_unit_price'  => $unitPrice,
                    'unit_price'           => $unitPrice,
                    'total_price'          => $total,
                    'discount_amount'      => 0,
                ]);

                if ($resolved['overridden']) {
                    $pricing->audit([
                        'tenant_id'        => $tenantId,
                        'branch_id'        => $branchId,
                        'sale_id'          => $sale->id,
                        'sale_item_id'     => $saleItem->id,
                        'product_id'       => $product->id,
                        'user_id'          => $request->user()?->id,
                        'type'             => SaleAdjustmentAudit::TYPE_PRICE_OVERRIDE,
                        'channel'          => 'api',
                        'quantity'         => SalePricingService::quantity($itemData['quantity']),
                        'authorized_value' => $resolved['authorized'],
                        'applied_value'    => $resolved['price'],
                        'amount'           => SalePricingService::sub($resolved['price'], $resolved['authorized']),
                        'reason'           => $itemData['price_override_reason'] ?? null,
                    ]);
                }

                if ($product->isPhysical()) {
                    $product->updateStock(
                        $itemData['quantity'],
                        'out',
                        $request->user()?->id,
                        'Venda #' . $sale->id,
                        $sale->id
                    );
                }
            }

            // C3: valor pago validado contra o total do servidor (422 e rollback se insuficiente).
            $total = SalePricingService::money($subtotal);
            $isCredit = $data['payment_method'] === 'credit';
            $settlement = app(SalePaymentService::class)->settle(
                $data['payment_method'],
                $total,
                $data['amount_paid'] ?? ($isCredit ? '0.00' : $total)
            );

            $sale->update([
                'subtotal'      => $total,
                'total_amount'  => $total,
                'amount_paid'   => $settlement['amount_paid'],
                'change_amount' => $settlement['change_amount'],
            ]);

            // Consistência financeira (igual aos outros canais): a pronto → recebimento no
            // razão; a crédito → dívida (e entrada, se houver). Antes a API não lançava nada.
            if ($isCredit) {
                $this->createCreditDebt($sale->fresh(), $settlement['amount_paid'], $request->user()?->id);
            } else {
                app(FinancialService::class)->syncSaleTransaction($sale->fresh());
            }

            return response()->json(['message' => 'Venda registada.', 'data' => $sale->load('items.product')], 201);
        });
    }

    public function update(Request $request, Sale $sale): JsonResponse
    {
        $data = $request->validate([
            'notes'          => 'nullable|string',
            'payment_method' => 'sometimes|string|in:' . implode(',', self::PAYMENT_METHODS),
        ]);

        $this->changePaymentMethod($sale, $data);

        return response()->json(['message' => 'Venda atualizada.', 'data' => $sale->fresh()]);
    }

    public function updatePaymentStatus(Request $request, Sale $sale): JsonResponse
    {
        $data = $request->validate(['payment_method' => 'required|string|in:' . implode(',', self::PAYMENT_METHODS)]);

        $this->changePaymentMethod($sale, $data);

        return response()->json(['message' => 'Método de pagamento atualizado.', 'data' => $sale->fresh()]);
    }

    /**
     * C3: o cliente não pode declarar uma venda paga. Passar de/para crédito exige o fluxo de
     * dívidas (a dívida e o razão ficariam inconsistentes); entre meios a pronto o
     * recebimento é relançado na conta correcta.
     */
    private function changePaymentMethod(Sale $sale, array $data): void
    {
        $newMethod = $data['payment_method'] ?? $sale->payment_method;

        if ($newMethod !== $sale->payment_method && ($newMethod === 'credit' || $sale->payment_method === 'credit')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_method' => 'Não é possível alterar uma venda de/para crédito por esta via. Registe os pagamentos no módulo de dívidas.',
            ]);
        }

        DB::transaction(function () use ($sale, $data, $newMethod) {
            $methodChanged = $newMethod !== $sale->payment_method;
            $sale->update($data);

            if ($methodChanged) {
                app(FinancialService::class)->syncSaleTransaction($sale->fresh());
            }
        });
    }

    /** Dívida da venda a crédito criada pela API, com a mesma regra do POS. */
    private function createCreditDebt(Sale $sale, string $initialPayment, ?int $userId): void
    {
        $remaining = SalePricingService::sub(SalePricingService::money($sale->total_amount), $initialPayment);
        $hasEntry = SalePricingService::compare($initialPayment, '0') > 0;
        $status = SalePricingService::compare($remaining, '0') <= 0 ? 'paid' : ($hasEntry ? 'partially_paid' : 'active');

        $debt = Debt::create([
            'tenant_id'        => $sale->tenant_id,
            'branch_id'        => $sale->branch_id,
            'user_id'          => $userId,
            'customer_id'      => $sale->customer_id,
            'customer_name'    => $sale->customer_name,
            'sale_id'          => $sale->id,
            'original_amount'  => $sale->total_amount,
            'remaining_amount' => $remaining,
            'debt_date'        => now()->toDateString(),
            'due_date'         => now()->addDays(30)->toDateString(),
            'status'           => $status,
            'description'      => "Venda a crédito API #{$sale->id}",
        ]);

        if ($hasEntry) {
            $payment = DebtPayment::create([
                'debt_id'        => $debt->id,
                'user_id'        => $userId,
                'amount'         => $initialPayment,
                'payment_method' => 'cash',
                'payment_date'   => now(),
                'notes'          => "Entrada inicial da venda a crédito API #{$sale->id}",
            ]);

            app(FinancialService::class)->syncDebtPaymentTransaction($payment);
        }

        $sale->customer?->recalculateDebt();
    }

    public function applyDiscount(Request $request, Sale $sale): JsonResponse
    {
        $request->validate([
            'discount_amount'     => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_reason'     => 'nullable|string|max:255',
        ]);

        // C2: o desconto é calculado com aritmética decimal e nunca excede o subtotal
        // (antes era limitado em silêncio com max(0, ...)). Permissão apply_discount na rota.
        $subtotal = SalePricingService::money($sale->subtotal);
        $discount = $request->filled('discount_amount')
            ? SalePricingService::money($request->input('discount_amount'))
            : SalePricingService::money(bcdiv(bcmul($subtotal, SalePricingService::money($request->input('discount_percentage', 0)), 6), '100', 6));

        app(SalePricingService::class)->assertSaleDiscount($subtotal, $discount, 'discount_amount');
        $this->assertDiscountableSale($sale);

        $totalBefore = SalePricingService::money($sale->total_amount);
        $total = SalePricingService::sub($subtotal, $discount);

        DB::transaction(function () use ($sale, $request, $discount, $total, $totalBefore) {
            $sale->update([
                'discount_amount'     => $discount,
                'discount_percentage' => $request->discount_percentage,
                'total_amount'        => $total,
            ]);

            app(SalePricingService::class)->audit([
                'tenant_id'        => $sale->tenant_id,
                'branch_id'        => $sale->branch_id,
                'sale_id'          => $sale->id,
                'user_id'          => $request->user()?->id,
                'type'             => SaleAdjustmentAudit::TYPE_SALE_DISCOUNT,
                'channel'          => 'api',
                'authorized_value' => $totalBefore,
                'applied_value'    => $total,
                'amount'           => $discount,
                'reason'           => $request->input('discount_reason'),
            ]);

            // C3: o razão acompanha o novo total (como no desconto pós-venda web).
            app(FinancialService::class)->syncSaleTransaction($sale->fresh());
        });

        return response()->json(['message' => 'Desconto aplicado.', 'data' => $sale->fresh()]);
    }

    public function removeDiscount(Request $request, Sale $sale): JsonResponse
    {
        $this->assertDiscountableSale($sale);

        DB::transaction(function () use ($sale, $request) {
            $totalBefore = SalePricingService::money($sale->total_amount);
            $removed = SalePricingService::money($sale->discount_amount);
            $sale->update(['discount_amount' => 0, 'discount_percentage' => null, 'total_amount' => $sale->subtotal]);

            app(SalePricingService::class)->audit([
                'tenant_id'        => $sale->tenant_id,
                'branch_id'        => $sale->branch_id,
                'sale_id'          => $sale->id,
                'user_id'          => $request->user()?->id,
                'type'             => SaleAdjustmentAudit::TYPE_SALE_DISCOUNT,
                'channel'          => 'api',
                'authorized_value' => $totalBefore,
                'applied_value'    => SalePricingService::money($sale->total_amount),
                'amount'           => '-' . $removed,
                'reason'           => 'Remoção do desconto',
            ]);

            app(FinancialService::class)->syncSaleTransaction($sale->fresh());
        });

        return response()->json(['message' => 'Desconto removido.']);
    }

    /**
     * Venda a crédito: o desconto alteraria o total sem acertar a dívida; recusar.
     */
    private function assertDiscountableSale(Sale $sale): void
    {
        if ($sale->payment_method === 'credit') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'discount_amount' => 'Venda a crédito: o desconto pós-venda alteraria o total sem acertar a dívida. Ajuste através do módulo de dívidas.',
            ]);
        }
    }

    public function createDebt(Request $request, Sale $sale): JsonResponse
    {
        return response()->json(['message' => 'Dívida criada a partir da venda.', 'sale_id' => $sale->id]);
    }

    public function destroy(Request $request, Sale $sale): JsonResponse
    {
        // C6.4: mesmo serviço da web — repõe o stock, estorna o razão, audita; recusa (422)
        // vendas com dívida, encomenda ou cotação associada. Repetições não repetem efeitos.
        $status = app(\App\Services\Sales\SaleDeletionService::class)->delete(
            $sale->id,
            (int) $sale->tenant_id,
            $request->user()?->id,
            'api',
            $request->input('reason')
        );

        return response()->json([
            'message'  => $status === 'deleted' ? 'Venda eliminada.' : 'A venda já tinha sido eliminada.',
            'replayed' => $status !== 'deleted',
        ]);
    }
}
