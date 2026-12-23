<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\InventoryCountAction;
use App\Models\Branch;
use App\Models\InventoryCount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryCountController extends Controller
{
    public function index()
    {
        $counts = InventoryCount::query()
            ->with(['branch:id,name', 'user:id,name', 'approvedBy:id,name'])
            ->withCount('items')
            ->latest('id')
            ->paginate(20);

        return view('inventory_counts.index', compact('counts'));
    }

    public function create()
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return view('inventory_counts.create', compact('branches'));
    }

    public function store(Request $request, InventoryCountAction $action)
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $validated = $request->validate([
            'branch_id' => [
                'required', 'integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)->where('is_active', true)),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $count = $action->createSnapshot(
            branchId: (int) $validated['branch_id'],
            notes: $validated['notes'] ?? null,
            userId: (int) $request->user()->id,
        );

        return redirect()
            ->route('inventory-counts.show', $count)
            ->with('toast_message', __('inventory_counts.created', ['number' => $count->count_number]))
            ->with('toast_type', 'success');
    }

    public function show(InventoryCount $inventoryCount)
    {
        $inventoryCount->load(['branch:id,name', 'user:id,name', 'approvedBy:id,name', 'items.product:id,name,sku,unit']);

        return view('inventory_counts.show', ['count' => $inventoryCount]);
    }

    public function update(Request $request, InventoryCount $inventoryCount, InventoryCountAction $action)
    {
        $validated = $request->validate([
            'items'                    => ['required', 'array'],
            'items.*.id'               => ['required', 'integer'],
            'items.*.counted_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'items.*.notes'            => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $action->saveCounts($inventoryCount, $validated['items']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('toast_message', $e->getMessage())->with('toast_type', 'warning');
        }

        return back()
            ->with('toast_message', __('inventory_counts.saved'))
            ->with('toast_type', 'success');
    }

    public function apply(Request $request, InventoryCount $inventoryCount, InventoryCountAction $action)
    {
        if ($request->has('items')) {
            $validated = $request->validate([
                'items'                    => ['required', 'array'],
                'items.*.id'               => ['required', 'integer'],
                'items.*.counted_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
                'items.*.notes'            => ['nullable', 'string', 'max:300'],
            ]);
            try {
                $action->saveCounts($inventoryCount, $validated['items']);
            } catch (\InvalidArgumentException $e) {
                return back()->with('toast_message', $e->getMessage())->with('toast_type', 'warning');
            }
        }

        try {
            $adjusted = $action->applyAdjustments($inventoryCount, (int) $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('toast_message', $e->getMessage())->with('toast_type', 'warning');
        }

        return redirect()
            ->route('inventory-counts.show', $inventoryCount)
            ->with('toast_message', __('inventory_counts.applied', ['number' => $inventoryCount->count_number, 'count' => $adjusted]))
            ->with('toast_type', 'success');
    }

    public function cancel(InventoryCount $inventoryCount, InventoryCountAction $action)
    {
        try {
            $action->cancel($inventoryCount);
        } catch (\InvalidArgumentException $e) {
            return back()->with('toast_message', $e->getMessage())->with('toast_type', 'warning');
        }

        return back()
            ->with('toast_message', __('inventory_counts.cancelled_msg', ['number' => $inventoryCount->count_number]))
            ->with('toast_type', 'success');
    }
}
