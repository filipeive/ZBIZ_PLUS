<?php

namespace App\Http\Controllers;

use App\Models\StockReview;
use App\Services\Inventory\StockReviewService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * C12-B: vendas offline com divergência de stock (pending_stock_review).
 * Consulta: view_stock_movements. Regularização: adjust_stock, com motivo obrigatório.
 * O tenant é garantido pelo âmbito global de StockReview (outro tenant → 404).
 */
class StockReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->get('status'), ['pending', 'resolved', 'all'], true) ? $request->get('status') : 'pending';

        $reviews = StockReview::query()
            ->with(['sale:id,invoice_number,sale_date,total_amount', 'product:id,name,sku', 'soldProduct:id,name', 'seller:id,name', 'resolver:id,name'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when(current_branch_id(), fn ($q, $b) => $q->where(fn ($w) => $w->where('branch_id', $b)->orWhereNull('branch_id')))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $pendingCount = StockReview::query()->where('status', StockReview::STATUS_PENDING)->count();
        $pendingUnits = (int) StockReview::query()->where('status', StockReview::STATUS_PENDING)->sum('shortfall_quantity');

        return view('stock_reviews.index', [
            'reviews'      => $reviews,
            'status'       => $status,
            'pendingCount' => $pendingCount,
            'pendingUnits' => $pendingUnits,
            'resolutions'  => StockReview::RESOLUTIONS,
        ]);
    }

    public function resolve(Request $request, StockReview $stockReview, StockReviewService $service)
    {
        $data = $request->validate([
            'resolution' => ['required', Rule::in(array_keys(StockReview::RESOLUTIONS))],
            'reason'     => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Indique o motivo da regularização.',
            'reason.min'      => 'O motivo deve ter pelo menos 5 caracteres.',
        ]);

        try {
            $service->resolve($stockReview, $data['resolution'], $data['reason'], $request->user(), $request->ip());
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Revisão de stock regularizada.', 'review' => $stockReview->fresh()]);
        }

        return back()->with('success', "Revisão de stock #{$stockReview->id} regularizada.");
    }
}
