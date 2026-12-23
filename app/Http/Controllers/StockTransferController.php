<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\TransferStockBetweenBranchesAction;
use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');
        $allowedStatuses = ['pending', 'completed', 'cancelled'];

        $query = StockTransfer::query()
            ->with(['product:id,name,sku', 'fromBranch:id,name', 'toBranch:id,name', 'user:id,name', 'receivedBy:id,name'])
            ->latest('id');

        if (in_array($statusFilter, $allowedStatuses, true)) {
            $query->where('status', $statusFilter);
        }

        $allRows = $query->get();

        // Agrupar por guide_number (linhas antigas sem guide_number usam fallback LEGACY-{id})
        $grouped = $allRows
            ->groupBy(fn (StockTransfer $row) => $row->guide_number ?: 'LEGACY-' . $row->id)
            ->map(function ($items, $key) {
                $first = $items->first();
                $statuses = $items->pluck('status')->unique();
                $status = $statuses->contains('pending')
                    ? 'pending'
                    : ($statuses->contains('completed') ? 'completed' : 'cancelled');

                return (object) [
                    'guide_number' => $first->guide_number ?: ('#' . $first->id),
                    'route_key'    => $first->guide_number ?: ('LEGACY-' . $first->id),
                    'is_legacy'    => empty($first->guide_number),
                    'transfer_date' => $first->transfer_date,
                    'created_at'   => $first->created_at,
                    'from_branch'  => $first->fromBranch,
                    'to_branch'    => $first->toBranch,
                    'user'         => $first->user,
                    'received_by'  => $first->receivedBy,
                    'received_at'  => $first->received_at,
                    'status'       => $status,
                    'items_count'  => $items->count(),
                    'total_qty'    => (float) $items->sum('quantity'),
                    'items'        => $items,
                    'notes'        => $first->notes,
                ];
            })
            ->values();

        $perPage = 15;
        $page = max(1, (int) $request->query('page', 1));
        $guides = new LengthAwarePaginator(
            $grouped->forPage($page, $perPage)->values(),
            $grouped->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $statsQuery = StockTransfer::query();
        $counts = [
            'pending'   => (clone $statsQuery)->where('status', 'pending')->selectRaw('COUNT(DISTINCT COALESCE(guide_number, id)) as total')->value('total') ?? 0,
            'completed' => (clone $statsQuery)->where('status', 'completed')->selectRaw('COUNT(DISTINCT COALESCE(guide_number, id)) as total')->value('total') ?? 0,
            'cancelled' => (clone $statsQuery)->where('status', 'cancelled')->selectRaw('COUNT(DISTINCT COALESCE(guide_number, id)) as total')->value('total') ?? 0,
        ];

        return view('stock_transfers.index', compact('guides', 'statusFilter', 'counts'));
    }

    public function create()
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $currentBranchId = current_branch_id() ?? auth()->user()?->branch_id;

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $products = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereIn('type', ['product', 'physical'])
            ->whereHas('productBranches', fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->where('stock_quantity', '>', 0))
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit']);

        $stockByProductAndBranch = ProductBranch::query()
            ->where('tenant_id', $tenantId)
            ->where('stock_quantity', '>', 0)
            ->get(['product_id', 'branch_id', 'stock_quantity'])
            ->mapWithKeys(fn (ProductBranch $stock) => [
                $stock->product_id . ':' . $stock->branch_id => (float) $stock->stock_quantity,
            ]);

        $productsPayload = $products->map(fn (Product $p) => [
            'id'   => $p->id,
            'name' => $p->name,
            'sku'  => $p->sku ?? '',
            'unit' => $p->unit ?? 'un',
        ])->values();

        return view('stock_transfers.create', compact(
            'branches',
            'products',
            'productsPayload',
            'stockByProductAndBranch',
            'currentBranchId'
        ));
    }

    public function store(Request $request, TransferStockBetweenBranchesAction $action)
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;

        // Permitir tanto o novo formato items[] (JSON ou array) como o formato clássico product_id + quantity
        $rawItems = $request->input('items_json');
        if (is_string($rawItems) && trim($rawItems) !== '') {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        } elseif (!$request->has('items') && $request->filled('product_id')) {
            $request->merge([
                'items' => [[
                    'product_id' => $request->input('product_id'),
                    'quantity'   => $request->input('quantity'),
                ]],
            ]);
        }

        $validated = $request->validate([
            'from_branch_id' => [
                'required', 'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)),
                'different:to_branch_id',
            ],
            'to_branch_id' => [
                'required', 'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->whereIn('type', ['product', 'physical'])),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999', 'decimal:0,3'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $action->dispatchGuide(
                items: $validated['items'],
                fromBranchId: (int) $validated['from_branch_id'],
                toBranchId: (int) $validated['to_branch_id'],
                notes: $validated['notes'] ?? null,
                userId: (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException | \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return back()->withInput()->withErrors(['transfer' => __('stock_transfers.invalid_selection')]);
        } catch (InsufficientStockException $exception) {
            return back()->withInput()->withErrors(['items' => __('stock_transfers.insufficient_stock', [
                'product'   => $exception->productName,
                'available' => number_format($exception->available, 3, ',', '.'),
                'requested' => number_format($exception->requested, 3, ',', '.'),
            ])]);
        }

        return redirect()
            ->route('stock-transfers.show', $result['guide_number'])
            ->with('toast_message', __('stock_transfers.dispatched', ['guide' => $result['guide_number']]))
            ->with('toast_type', 'success');
    }

    public function show(string $guideNumber)
    {
        $items = $this->resolveGuideItems($guideNumber);
        abort_if($items->isEmpty(), 404);

        $first = $items->first();
        $statuses = $items->pluck('status')->unique();
        $status = $statuses->contains('pending')
            ? 'pending'
            : ($statuses->contains('completed') ? 'completed' : 'cancelled');

        return view('stock_transfers.show', [
            'guideNumber' => $first->guide_number ?: ('#' . $first->id),
            'routeKey'    => $first->guide_number ?: ('LEGACY-' . $first->id),
            'items'       => $items,
            'first'       => $first,
            'status'      => $status,
            'totalQty'    => (float) $items->sum('quantity'),
        ]);
    }

    public function confirm(Request $request, string $guideNumber, TransferStockBetweenBranchesAction $action)
    {
        try {
            $action->confirmReceipt($guideNumber, (int) $request->user()->id);
        } catch (\InvalidArgumentException $exception) {
            return back()->with('toast_message', $exception->getMessage())->with('toast_type', 'warning');
        }

        return back()
            ->with('toast_message', __('stock_transfers.confirmed', ['guide' => $guideNumber]))
            ->with('toast_type', 'success');
    }

    public function cancel(Request $request, string $guideNumber, TransferStockBetweenBranchesAction $action)
    {
        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->cancelGuide($guideNumber, $validated['cancellation_reason'] ?? null, (int) $request->user()->id);
        } catch (\InvalidArgumentException $exception) {
            return back()->with('toast_message', $exception->getMessage())->with('toast_type', 'warning');
        }

        return back()
            ->with('toast_message', __('stock_transfers.cancelled_msg', ['guide' => $guideNumber]))
            ->with('toast_type', 'success');
    }

    private function resolveGuideItems(string $guideNumber)
    {
        $query = StockTransfer::query()
            ->with(['product:id,name,sku,unit', 'fromBranch:id,name,code', 'toBranch:id,name,code', 'user:id,name', 'receivedBy:id,name', 'cancelledBy:id,name'])
            ->orderBy('id');

        if (str_starts_with($guideNumber, 'LEGACY-')) {
            $id = (int) substr($guideNumber, 7);
            return $query->where('id', $id)->get();
        }

        return $query->where('guide_number', $guideNumber)->get();
    }
}
