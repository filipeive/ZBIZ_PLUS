<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockTransfer;
use App\Services\Inventory\StockManagerService;
use App\Exceptions\InsufficientStockException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockTransferController extends Controller
{
    public function index()
    {
        $transfers = StockTransfer::query()
            ->with(['product:id,name,sku', 'fromBranch:id,name', 'toBranch:id,name', 'user:id,name'])
            ->latest('id')
            ->paginate(20);

        return view('stock_transfers.index', compact('transfers'));
    }

    public function create()
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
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

        return view('stock_transfers.create', compact('branches', 'products', 'stockByProductAndBranch'));
    }

    public function store(Request $request, StockManagerService $stockManager)
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $validated = $request->validate([
            'product_id' => [
                'required', 'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->whereIn('type', ['product', 'physical'])),
            ],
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
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999', 'decimal:0,3'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $stockManager->transferStock(
                productId: (int) $validated['product_id'],
                fromBranchId: (int) $validated['from_branch_id'],
                toBranchId: (int) $validated['to_branch_id'],
                quantity: (float) $validated['quantity'],
                notes: $validated['notes'] ?? null,
                userId: (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException | \Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
            return back()->withInput()->withErrors(['transfer' => __('stock_transfers.invalid_selection')]);
        } catch (InsufficientStockException $exception) {
            return back()->withInput()->withErrors(['quantity' => __('stock_transfers.insufficient_stock', [
                'product' => $exception->productName,
                'available' => number_format($exception->available, 3, ',', '.'),
                'requested' => number_format($exception->requested, 3, ',', '.'),
            ])]);
        }

        return redirect()->route('stock-transfers.index')->with('toast_message', __('stock_transfers.created'))
            ->with('toast_type', 'success');
    }
}
