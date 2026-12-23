<?php

namespace App\Http\Controllers;

use App\Actions\Sales\CreateSaleReturnAction;
use App\Models\Sale;
use App\Models\SaleReturnItem;
use Illuminate\Http\Request;

class SaleReturnController extends Controller
{
    public function create(Sale $sale)
    {
        $sale->load(['items.product', 'branch:id,name', 'customer:id,name', 'returns.items']);

        $returnedByItem = SaleReturnItem::query()
            ->whereIn('sale_item_id', $sale->items->pluck('id'))
            ->selectRaw('sale_item_id, SUM(quantity) as returned_qty')
            ->groupBy('sale_item_id')
            ->pluck('returned_qty', 'sale_item_id');

        $returnableItems = $sale->items->map(function ($item) use ($returnedByItem) {
            $sold = (float) $item->quantity;
            $returned = (float) ($returnedByItem->get($item->id) ?? 0);
            $available = max(0, round($sold - $returned, 3));
            $unitEffective = $sold > 0 ? round((float) $item->total_price / $sold, 2) : (float) $item->unit_price;

            return (object) [
                'id'             => $item->id,
                'product_id'     => $item->product_id,
                'product_name'   => $item->product_name ?? $item->product?->name ?? 'Artigo',
                'is_service'     => ($item->product?->type === 'service'),
                'sold_qty'       => $sold,
                'returned_qty'   => $returned,
                'available_qty'  => $available,
                'unit_price'     => $unitEffective,
            ];
        });

        return view('sales.returns.create', compact('sale', 'returnableItems'));
    }

    public function store(Request $request, Sale $sale, CreateSaleReturnAction $action)
    {
        $validated = $request->validate([
            'refund_method'      => ['required', 'string', 'in:cash,mpesa,emola,card,transfer,store_credit'],
            'reason'             => ['required', 'string', 'max:500'],
            'notes'              => ['nullable', 'string', 'max:1000'],
            'items'              => ['required', 'array'],
            'items.*.sale_item_id' => ['required', 'integer'],
            'items.*.quantity'   => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'items.*.restock'    => ['nullable', 'boolean'],
        ]);

        try {
            $saleReturn = $action->execute(
                sale: $sale,
                items: $validated['items'],
                refundMethod: $validated['refund_method'],
                reason: $validated['reason'],
                notes: $validated['notes'] ?? null,
                userId: (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['return' => $exception->getMessage()]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('toast_message', __('sale_returns.created', ['number' => $saleReturn->return_number]))
            ->with('toast_type', 'success');
    }
}
