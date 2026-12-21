<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\FinancialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class ExpenseController extends Controller
{
    public function __construct(private FinancialService $financialService) {}

    /**
     * Exibir lista de despesas com filtros
     */
    public function index(Request $request)
    {
        return $this->renderExpenseIndex($request, false);
    }

    public function operational(Request $request)
    {
        return $this->renderExpenseIndex($request, true);
    }

    private function renderExpenseIndex(Request $request, bool $operationalOnly)
    {
        $isCashier = auth()->user()?->isCashier() && !auth()->user()?->isManager() && !auth()->user()?->isAdmin();
        $operationalOnly = $operationalOnly || $isCashier;

        // Agora buscamos todas as saídas financeiras confirmadas, unificando despesas e pagamentos de salários
        $query = \App\Models\FinancialTransaction::with(['user', 'account', 'reference'])
            ->outflows()
            ->confirmed()
            ->where('tenant_id', current_tenant_id());

        // Excluir ajustes técnicos da lista de despesas (ajustes não são gastos reais)
        $query->whereNotIn('type', ['cash_adjustment_out']);

        // Filtrar por filial ativa vinculada ao utilizador
        $user = auth()->user();
        $branchId = ($user && !$user->canSwitchBranch() && $user->branch_id)
            ? $user->branch_id
            : (current_branch_id() ?? $user?->branch_id);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        // Somente Admin e Super Admin veem todas as transações. 
        // Gerentes e outros usuários veem apenas o que registraram.
        if (! $user?->isAdmin()) {
            $query->where('user_id', $user?->id);
        }

        if ($request->filled('search')) {
            $query->where('description', 'like', '%'.$request->search.'%');
        }
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        if ($operationalOnly) {
            // No FinancialTransaction, despesas operacionais são identificadas pelo tipo ou pela referência
            $hasProductId = Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'product_id');
            $hasIsOperational = Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'is_operational');

            $query->where(function ($subQuery) use ($hasProductId, $hasIsOperational) {
                $subQuery->whereIn('type', ['expense', 'expense_payment'])
                    ->whereHasMorph('reference', [\App\Models\Expense::class], function ($q) use ($hasProductId, $hasIsOperational) {
                        $q->where(function ($expenseQuery) use ($hasProductId, $hasIsOperational) {
                            if ($hasIsOperational) {
                                $expenseQuery->where('is_operational', true);
                            }
                            if ($hasProductId) {
                                $expenseQuery->orWhereNotNull('product_id');
                            }
                            $expenseQuery->orWhereHas('category', fn ($cat) => $cat->where('is_operational', true));
                        });
                    })
                    ->orWhereIn('type', ['payroll', 'salary_payment']); // Salários são sempre operacionais
            });
        }

        $transactions = $query->latest('transaction_date')->latest('id')->paginate(10);

        // Totais devem respeitar a flag de inclusão nas métricas
        $metricsQuery = (clone $query)->inMetrics();
        $totalExpenses = $metricsQuery->sum('amount');
        $averageExpense = $metricsQuery->avg('amount') ?: 0;
        $highestExpense = $metricsQuery->max('amount') ?: 0;
        $lowestExpense = $metricsQuery->min('amount') ?: 0;

        // Carregar categorias para o offcanvas
        $categories = $operationalOnly
            ? ExpenseCategory::operational()->orderBy('name')->get()
            : ExpenseCategory::orderBy('name')->get();
        $financialAccounts = FinancialAccount::operational()
            ->where('tenant_id', current_tenant_id() ?? $user?->tenant_id)
            ->when($branchId, function ($query, $branchId) {
                $query->where('branch_id', $branchId);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $products = Product::where('tenant_id', current_tenant_id())
            ->whereIn('type', ['product', 'physical'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $transactions->items(),
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'total' => $transactions->total(),
                    'per_page' => $transactions->perPage(),
                    'from' => $transactions->firstItem(),
                    'to' => $transactions->lastItem(),
                ],
            ]);
        }

        $pageMode = $operationalOnly ? 'operational' : 'all';
        $pageTitle = $operationalOnly ? 'Despesas Operacionais' : 'Despesas';
        $pageSubtitle = $operationalOnly
            ? 'Controle de renda, compras operacionais e custos ligados ao funcionamento do negócio'
            : 'Registre e acompanhe todas as despesas da reprografia';

        return view('expenses.index', [
            'expenses' => $transactions, // Passamos como 'expenses' para manter compatibilidade com a variável no Blade
            'totalExpenses' => $totalExpenses,
            'averageExpense' => $averageExpense,
            'highestExpense' => $highestExpense,
            'lowestExpense' => $lowestExpense,
            'categories' => $categories,
            'financialAccounts' => $financialAccounts,
            'products' => $products,
            'pageMode' => $pageMode,
            'pageTitle' => $pageTitle,
            'pageSubtitle' => $pageSubtitle,
        ]);
    }

    /**
     * Exibir formulário de criação
     */
    public function create()
    {
        // Redirecionar para o index que agora usa modais
        return redirect()->route('expenses.index');
    }

    /**
     * Armazenar nova despesa
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $isCashier = $user?->isCashier() && !$user->isManager() && !$user->isAdmin();
        $tenantId = current_tenant_id() ?? $user?->tenant_id;
        $branchId = ($user && !$user->canSwitchBranch() && $user->branch_id)
            ? $user->branch_id
            : (current_branch_id() ?? $user?->branch_id);

        $validated = $request->validate([
            'expense_category_id' => [
                'required',
                Rule::exists('expense_categories', 'id')->where(function ($query) use ($tenantId, $isCashier) {
                    $query->where('tenant_id', $tenantId);
                    if ($isCashier) {
                        $query->where('is_operational', true);
                    }
                }),
            ],
            'financial_account_id' => [
                'required',
                Rule::exists('financial_accounts', 'id')->where(function ($query) use ($tenantId, $branchId) {
                    $query->where('tenant_id', $tenantId)->where('is_active', true);
                    if ($branchId) {
                        $query->where('branch_id', $branchId);
                    }
                }),
            ],
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'receipt_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'product_id' => 'nullable|exists:products,id',
            'quantity' => 'nullable|numeric|min:0.01',
            'receipt_file' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        $productId = $request->filled('product_id') ? $request->product_id : null;
        $quantity = $request->filled('quantity') ? $request->quantity : 1;

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $receiptPath = $request->file('receipt_file')->store('expense-receipts', 'public');
        }

        try {
            $expense = DB::transaction(function () use ($validated, $productId, $quantity, $receiptPath, $branchId, $tenantId) {
                $account = FinancialAccount::find($validated['financial_account_id']);
                $paymentMethod = $this->resolvePaymentMethod($account);

                $expenseData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'user_id' => auth()->id(),
                    'expense_category_id' => $validated['expense_category_id'],
                    'financial_account_id' => $validated['financial_account_id'],
                    'payment_method' => $paymentMethod,
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'expense_date' => $validated['expense_date'],
                    'receipt_number' => $validated['receipt_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'receipt_path' => $receiptPath,
                    'receipt_file_path' => $receiptPath,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                ];

                if ($productId) {
                    $prod = Product::find($productId);
                    $expenseData['product_name'] = $prod?->name;
                    $expenseData['product_quantity'] = $quantity;
                    $expenseData['product_unit_price'] = $prod?->cost_price ?? round($validated['amount'] / ((float) $quantity > 0 ? (float) $quantity : 1), 2);
                }

                $expense = Expense::create($expenseData);

                if ($productId) {
                    $product = Product::findOrFail($productId);
                    $product->increment('stock_quantity', $quantity);

                    StockMovement::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'in',
                        'quantity' => $quantity,
                        'reason' => "Compra - Despesa #$expense->id",
                        'reference_id' => $expense->id,
                        'movement_date' => $validated['expense_date'],
                    ]);
                }

                // This will throw an Exception if balance is insufficient
                $this->financialService->syncExpenseTransaction($expense, true);

                return $expense;
            });
        } catch (\Exception $e) {
            // Clean up uploaded file if transaction failed
            if ($receiptPath) {
                Storage::disk('public')->delete($receiptPath);
            }

            $errorMessage = str_contains($e->getMessage(), 'Saldo insuficiente')
                ? $e->getMessage()
                : 'Erro ao registrar despesa: ' . \App\Support\Errors\PublicError::message($e);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }
            return redirect()->back()->withInput()->with('error', $errorMessage);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Despesa registrada com sucesso!',
                'data' => $expense->load(['user', 'category', 'financialAccount']),
            ]);
        }

        return redirect()->route('expenses.index')->with('success', 'Despesa registrada com sucesso!');
    }

    /**
     * Exibir despesa específica
     */
    public function show(Expense $expense)
    {
        $expense->load(['category', 'user', 'financialAccount']);

        return view('expenses.show', compact('expense'));
    }

    /**
     * Exibir dados detalhados da despesa (API/Modal)
     */
    public function showData(Expense $expense)
    {
        $expense->load(['category', 'user', 'financialAccount']);

        return response()->json([
            'success' => true,
            'data' => $expense
        ]);
    }

    /**
     * Exibir formulário de edição
     */
    public function edit(Expense $expense)
    {
        $this->authorizeExpenseAccess($expense);

        $user = auth()->user();
        $tenantId = current_tenant_id() ?? $user?->tenant_id;
        $branchId = ($user && !$user->canSwitchBranch() && $user->branch_id)
            ? $user->branch_id
            : (current_branch_id() ?? $user?->branch_id);

        $categories = ExpenseCategory::orderBy('name')->get();
        $financialAccounts = FinancialAccount::operational()
            ->where('tenant_id', $tenantId)
            ->when($branchId, function ($query, $branchId) use ($expense) {
                $query->where(function ($sub) use ($branchId, $expense) {
                    $sub->where('branch_id', $branchId)
                        ->orWhere('id', $expense->financial_account_id);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $products = Product::where('tenant_id', $tenantId)
            ->whereIn('type', ['product', 'physical'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('expenses.edit', compact('expense', 'categories', 'financialAccounts', 'products'));
    }

    /**
     * Atualizar despesa
     */
    public function update(Request $request, Expense $expense)
    {
        $this->authorizeExpenseAccess($expense);

        $user = auth()->user();
        $isCashier = $user?->isCashier() && !$user->isManager() && !$user->isAdmin();
        $tenantId = current_tenant_id() ?? $user?->tenant_id;

        $validated = $request->validate([
            'expense_category_id' => [
                'required',
                Rule::exists('expense_categories', 'id')->where(function ($query) use ($tenantId, $isCashier) {
                    $query->where('tenant_id', $tenantId);
                    if ($isCashier) {
                        $query->where('is_operational', true);
                    }
                }),
            ],
            'financial_account_id' => [
                'required',
                Rule::exists('financial_accounts', 'id')->where(function ($query) use ($tenantId) {
                    $query->where('tenant_id', $tenantId)->where('is_active', true);
                }),
            ],
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'receipt_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'product_id' => [
                'nullable',
                Rule::exists('products', 'id')->where(function ($query) use ($tenantId) {
                    $query->where('tenant_id', $tenantId);
                }),
            ],
            'quantity' => 'nullable|numeric|min:0.01',
            'receipt_file' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        $oldReceiptPath = $expense->receipt_file_path ?: $expense->receipt_path;
        $newReceiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $newReceiptPath = $request->file('receipt_file')->store('expense-receipts', 'public');
        }

        try {
            $updatedExpense = DB::transaction(function () use ($validated, $request, $expense, $newReceiptPath, $tenantId) {
                $account = FinancialAccount::where('tenant_id', $tenantId)
                    ->findOrFail($validated['financial_account_id']);
                $paymentMethod = $this->resolvePaymentMethod($account);

                $oldProductId = $expense->product_id;
                $oldQuantity = $expense->quantity ?? 1;
                $newProductId = $request->filled('product_id') ? (int) $validated['product_id'] : null;
                $newQuantity = $request->filled('quantity') ? (float) $validated['quantity'] : 1;

                if ($oldProductId) {
                    $oldProduct = Product::find($oldProductId);
                    if ($oldProduct) {
                        // C12: reverter a entrada da compra não pode deixar o stock negativo.
                        \App\Support\Inventory\StockAvailability::removeFromProduct($oldProduct, (int) $oldQuantity);
                        StockMovement::where('reference_id', $expense->id)
                            ->where('movement_type', 'in')
                            ->delete();
                    }
                }

                $updateData = [
                    'expense_category_id' => $validated['expense_category_id'],
                    'financial_account_id' => $validated['financial_account_id'],
                    'payment_method' => $paymentMethod,
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'expense_date' => $validated['expense_date'],
                    'receipt_number' => $validated['receipt_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'product_id' => $newProductId,
                    'quantity' => $newQuantity,
                ];

                if ($newReceiptPath !== null) {
                    $updateData['receipt_path'] = $newReceiptPath;
                    $updateData['receipt_file_path'] = $newReceiptPath;
                }

                if ($newProductId) {
                    $newProduct = Product::where('tenant_id', $tenantId)->findOrFail($newProductId);
                    $updateData['product_name'] = $newProduct->name;
                    $updateData['product_quantity'] = $newQuantity;
                    $updateData['product_unit_price'] = $newProduct->cost_price ?? round((float) $validated['amount'] / max($newQuantity, 1), 2);
                } else {
                    $updateData['product_name'] = null;
                    $updateData['product_quantity'] = null;
                    $updateData['product_unit_price'] = null;
                }

                $expense->update($updateData);

                if ($newProductId) {
                    $newProduct = Product::where('tenant_id', $tenantId)->findOrFail($newProductId);
                    $newProduct->increment('stock_quantity', $newQuantity);

                    StockMovement::create([
                        'tenant_id' => $expense->tenant_id ?? $tenantId,
                        'branch_id' => $expense->branch_id,
                        'product_id' => $newProduct->id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'in',
                        'quantity' => $newQuantity,
                        'reason' => "Compra - Despesa #$expense->id",
                        'reference_id' => $expense->id,
                        'movement_date' => $validated['expense_date'],
                    ]);
                }

                $freshExpense = $expense->fresh();
                $this->financialService->syncExpenseTransaction($freshExpense, true);

                return $freshExpense;
            });
        } catch (\Exception $e) {
            if ($newReceiptPath) {
                Storage::disk('public')->delete($newReceiptPath);
            }

            $errorMessage = str_contains($e->getMessage(), 'Saldo insuficiente')
                ? $e->getMessage()
                : 'Erro ao atualizar despesa: ' . \App\Support\Errors\PublicError::message($e);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 422);
            }

            return redirect()->back()->withInput()->with('error', $errorMessage);
        }

        if ($newReceiptPath && $oldReceiptPath && $oldReceiptPath !== $newReceiptPath) {
            Storage::disk('public')->delete($oldReceiptPath);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Despesa atualizada com sucesso!',
                'data' => $updatedExpense->load(['user', 'category', 'financialAccount']),
            ]);
        }

        return redirect()->route('expenses.index')->with('success', 'Despesa atualizada com sucesso!');
    }

    /**
     * Garante isolamento por tenant e restringe edição a administradores ou autor da despesa.
     */
    private function authorizeExpenseAccess(Expense $expense): void
    {
        $user = auth()->user();
        $tenantId = current_tenant_id() ?? $user?->tenant_id;

        if ($tenantId && (int) $expense->tenant_id !== (int) $tenantId) {
            abort(403);
        }

        if (!$user?->isAdmin() && (int) $expense->user_id !== (int) $user?->id) {
            abort(403);
        }
    }

    private function resolvePaymentMethod(?FinancialAccount $account): string
    {
        $accountNorm = strtolower(str_replace(['-', '_', ' '], '', ($account?->slug ?? '') . ($account?->name ?? '')));

        return match ($account?->type) {
            'mobile_money' => str_contains($accountNorm, 'emola')
                ? 'emola'
                : (str_contains($accountNorm, 'mpesa') ? 'mpesa' : 'mobile_money'),
            'bank' => 'bank_transfer',
            default => 'cash',
        };
    }

    /**
     * Remover despesa
     */
    public function destroy(Expense $expense, Request $request)
    {
        // $this->authorize('delete', $expense);

        // C12: reverter a entrada da compra não pode deixar o stock negativo; tudo ou nada.
        try {
            DB::transaction(function () use ($expense) {
                if ($expense->product_id) {
                    $product = Product::find($expense->product_id);
                    $quantity = $expense->quantity ?? 1;
                    if ($product) {
                        \App\Support\Inventory\StockAvailability::removeFromProduct($product, (float) $quantity);
                        StockMovement::where('reference_id', $expense->id)
                            ->where('movement_type', 'in')
                            ->delete();
                    }
                }

                $this->financialService->removeTransactionsForReference(Expense::class, $expense->id);
                $expense->delete();
            });
        } catch (\App\Exceptions\InsufficientStockException $e) {
            $message = 'Não é possível excluir a compra: ' . $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Despesa excluída com sucesso!',
            ]);
        }

        return redirect()->route('expenses.index')->with('success', 'Despesa excluída com sucesso!');
    }

    /**
     * Generate printable rent receipt.
     */
    public function rentReceipt(Expense $expense)
    {
        $expense->loadMissing(['category', 'financialAccount']);

        if (!$expense->isRentExpense()) {
            return redirect()->back()->with('error', 'Esta despesa não é uma categoria de renda.');
        }

        $contract = [
            'landlord_name' => Setting::get('rent_contract_landlord_name', 'Filipe Domingos dos Santos'),
            'tenant_name' => Setting::get('rent_contract_tenant_name', 'Minora Nhatambo Paquete'),
            'property_location' => Setting::get('rent_contract_property_location', 'Avenida Eduardo Mondlane'),
            'business_activity' => Setting::get('rent_contract_business_activity', 'Reprografia, Serigrafia & Escritorio'),
        ];

        $pdf = Pdf::loadView('expenses.rent-receipt', compact('expense', 'contract'));
        
        $filename = 'recibo-renda-' . $expense->expense_date->format('m-Y') . '.pdf';
        
        return $pdf->stream($filename);
    }

    /**
     * Upload signed receipt for an expense.
     */
    public function uploadReceipt(Request $request, Expense $expense)
    {
        $request->validate([
            'receipt_file' => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        // Remover arquivo anterior se existir
        if ($expense->receipt_file_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($expense->receipt_file_path);
        }

        $path = $request->file('receipt_file')->store('expense-receipts', 'public');
        $expense->update(['receipt_file_path' => $path]);

        return redirect()->back()->with('success', 'Comprovante/Recibo carregado com sucesso.');
    }
}
