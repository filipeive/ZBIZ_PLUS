<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleAdjustmentAudit;
use App\Services\Sales\SalePricingService;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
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

        $sales = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 20));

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
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.price_override_reason' => 'nullable|string|max:255',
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

            $sale->update(['subtotal' => $subtotal, 'total_amount' => $subtotal]);

            return response()->json(['message' => 'Venda registada.', 'data' => $sale->load('items.product')], 201);
        });
    }

    public function update(Request $request, Sale $sale): JsonResponse
    {
        $data = $request->validate([
            'notes'          => 'nullable|string',
            'payment_method' => 'sometimes|string',
        ]);
        $sale->update($data);
        return response()->json(['message' => 'Venda atualizada.', 'data' => $sale]);
    }

    public function updatePaymentStatus(Request $request, Sale $sale): JsonResponse
    {
        $request->validate(['payment_method' => 'required|string']);
        $sale->update(['payment_method' => $request->payment_method]);
        return response()->json(['message' => 'Método de pagamento atualizado.', 'data' => $sale]);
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
        });

        return response()->json(['message' => 'Desconto aplicado.', 'data' => $sale->fresh()]);
    }

    public function removeDiscount(Sale $sale): JsonResponse
    {
        $sale->update(['discount_amount' => 0, 'discount_percentage' => null, 'total_amount' => $sale->subtotal]);
        return response()->json(['message' => 'Desconto removido.']);
    }

    public function createDebt(Request $request, Sale $sale): JsonResponse
    {
        return response()->json(['message' => 'Dívida criada a partir da venda.', 'sale_id' => $sale->id]);
    }

    public function destroy(Sale $sale): JsonResponse
    {
        $sale->delete();
        return response()->json(['message' => 'Venda eliminada.']);
    }
}
