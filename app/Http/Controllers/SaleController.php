<?php

namespace App\Http\Controllers;

use App\Actions\Sales\ApplySaleDiscountAction;
use App\Models\Sale;
use App\Models\Debt;
use App\Models\DebtItem;
use App\Models\Product;
use App\Models\Customer;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Services\DiscountService;
use App\Services\Sales\SalePricingService;
use App\Models\SaleAdjustmentAudit;
use App\Services\FinancialService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class SaleController extends Controller
{
    protected $discountService;
    protected $financialService;
    protected ApplySaleDiscountAction $applySaleDiscountAction;

    public function __construct(
        DiscountService $discountService,
        FinancialService $financialService,
        ApplySaleDiscountAction $applySaleDiscountAction
    ) {
        $this->discountService = $discountService;
        $this->financialService = $financialService;
        $this->applySaleDiscountAction = $applySaleDiscountAction;
    }

    public function index(Request $request)
    {
        $query = Sale::with(['user', 'branch', 'items.product']);

        $user = auth()->user();
        $branchId = current_branch_id();

        // A lista acompanha sempre a filial ativa. Operadores continuam limitados
        // às próprias vendas dentro dessa filial.
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if (! $user?->isAdmin() && ! $user?->isSuperAdmin() && ! $user?->isManager()) {
            $query->where('user_id', $user?->id);
        }
        
        // Filtros existentes mantidos...
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', '%' . $search . '%')
                  ->orWhere('customer_phone', 'like', '%' . $search . '%');
            });
        }
        
        if ($request->filled('date_from')) {
            $query->whereDate('sale_date', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }
        
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Novo filtro: vendas com desconto
        if ($request->filled('has_discount')) {
            if ($request->has_discount === '1') {
                $query->where('discount_amount', '>', 0);
            } elseif ($request->has_discount === '0') {
                $query->where('discount_amount', '=', 0);
            }
        }
        
        $sales = $query->latest('sale_date')->paginate(8);
        
        return view('sales.index', compact('sales'));
    }

    public function create()
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get();
        $customers = Customer::where('tenant_id', $tenantId)->orderBy('name')->get();
        
        return view('sales.create', compact('products', 'customers'));
    }

    public function manualCreate()
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        $branchId = current_branch_id() ?? auth()->user()?->branch_id;

        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get();

        $customers = Customer::where('tenant_id', $tenantId)->orderBy('name')->get();
        
        return view('sales.manual-create', compact('products', 'customers'));
    }
   
    /**
     * Armazenar nova venda
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'payment_method' => 'required|in:cash,card,transfer,credit,mpesa,emola,split',
            'amount_paid' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|string',
            'sale_date' => 'nullable|date',
            'user_id' => 'nullable|exists:users,id',
            'general_discount' => 'nullable|numeric|min:0',
            'general_discount_type' => 'nullable|in:fixed,percentage',
            'general_discount_reason' => 'nullable|string|max:255',
        ]);

        try {
            $items = json_decode($request->items, true);

            $customerName = trim((string) ($validated['customer_name'] ?? ''));

            if (
                $validated['payment_method'] === 'credit' &&
                ($customerName === '' || strcasecmp($customerName, 'Cliente Avulso') === 0)
            ) {
                return redirect()->back()
                    ->with('error', 'Informe o nome real do cliente para registrar uma venda a crédito.')
                    ->withInput();
            }

            if (!$items || !is_array($items) || empty($items)) {
                return redirect()->back()
                    ->with('error', 'Nenhum item foi adicionado ao carrinho.')
                    ->withInput();
            }

            // Validar estrutura dos items
            foreach ($items as $index => $item) {
                if (!isset($item['product_id']) || !isset($item['quantity']) || !isset($item['unit_price'])) {
                    return redirect()->back()
                        ->with('error', "Dados do item #{$index} inválidos.")
                        ->withInput();
                }
                if ($item['quantity'] <= 0) {
                    return redirect()->back()
                        ->with('error', 'Quantidade deve ser maior que zero.')
                        ->withInput();
                }
                if ($item['unit_price'] < 0) {
                    return redirect()->back()
                        ->with('error', 'Preço unitário não pode ser negativo.')
                        ->withInput();
                }
            }

            // Mover dados para variáveis para usar na transação
            $saleDateInput = $validated['sale_date'] ?? null;
            $userIdInput = $validated['user_id'] ?? null;
            $generalDiscountValue = $validated['general_discount'] ?? 0;
            $generalDiscountType = $validated['general_discount_type'] ?? null;
            $generalDiscountReason = $validated['general_discount_reason'] ?? null;

            $sale = null; // Inicializar a variável $sale

            DB::transaction(function () use ($validated, $items, $saleDateInput, $userIdInput, $generalDiscountValue, $generalDiscountType, $generalDiscountReason, &$sale) {
                
                $saleDate = $saleDateInput ? Carbon::parse($saleDateInput) : now();
                $userId = $userIdInput ?? auth()->id();

                $branchId = current_branch_id();
                $tenantId = current_tenant_id();

                // Criar venda com totais ZERADOS inicialmente
                $sale = Sale::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'user_id' => $userId,
                    'customer_name' => ($validated['customer_name'] ?? null) ?: 'Cliente Avulso',
                    'customer_phone' => $validated['customer_phone'] ?? null,
                    'payment_method' => $validated['payment_method'],
                    'amount_paid' => (float)($validated['amount_paid'] ?? 0),
                    'notes' => $validated['notes'] ?? null,
                    'sale_date' => $saleDate,
                    'subtotal' => 0, // Será calculado
                    'discount_amount' => 0, // Será calculado
                    'total_amount' => 0, // Será calculado
                    'discount_type' => $generalDiscountType,
                    'discount_reason' => $generalDiscountReason,
                ]);

                $subtotal = '0.00';
                $totalItemDiscount = '0.00'; // Desconto APENAS de itens
                $createdSaleItems = []; // Array para guardar itens criados
                $lineNets = [];
                $lineQuantities = [];
                $pricing = app(SalePricingService::class);
                $actor = auth()->user();
                $priceOverrides = [];

                // --- ETAPA 1: CRIAR ITENS E CALCULAR DESCONTOS DE ITEM ---
                foreach ($items as $index => $item) {
                    $product = Product::find($item['product_id']);
                    if (!$product) throw new \Exception("Produto não encontrado: {$item['product_id']}");
                    
                    if ($product->type === 'product' && $product->stock_quantity < $item['quantity']) {
                        throw new \Exception("Stock insuficiente para {$product->name}. Disponível: {$product->stock_quantity}");
                    }

                    // C1: preço diferente do autorizado (preço efectivo, promoção incluída) exige
                    // override_price e um motivo.
                    $resolved = $pricing->resolveUnitPrice(
                        $product,
                        $item['unit_price'],
                        $actor,
                        "items.{$index}.unit_price",
                        $item['price_override_reason'] ?? null,
                        "items.{$index}.price_override_reason"
                    );

                    // Cálculos em decimal (bcmath), sem float.
                    $saleUnitPrice = $resolved['price'];
                    $tablePrice = SalePricingService::money($product->selling_price);
                    // Preço de tabela como referência do desconto de item; se o preço praticado
                    // for superior, passa a ser a referência (evita subtotal inferior ao total).
                    $originalUnitPrice = SalePricingService::compare($saleUnitPrice, $tablePrice) > 0 ? $saleUnitPrice : $tablePrice;
                    $quantity = $item['quantity'];
                    $quantityDec = SalePricingService::quantity($quantity);

                    $lineGross = SalePricingService::lineGross($originalUnitPrice, $quantityDec);
                    $lineNet = SalePricingService::lineGross($saleUnitPrice, $quantityDec);
                    // Desconto APENAS a nível de item (preço praticado abaixo do de tabela)
                    $itemDiscountAmount = SalePricingService::sub($lineGross, $lineNet);
                    $hasItemDiscount = SalePricingService::compare($itemDiscountAmount, '0') > 0;

                    $saleItem = SaleItem::create([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'sale_id' => $sale->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $quantity,
                        'original_unit_price' => $originalUnitPrice,
                        'unit_price' => $saleUnitPrice, // Preço com desconto de item
                        'total_price' => $lineNet,
                        'discount_amount' => $itemDiscountAmount, // Guarda desconto de item
                        'discount_percentage' => $hasItemDiscount ? SalePricingService::ratioPercent($itemDiscountAmount, $lineGross) : null,
                        'discount_type' => $hasItemDiscount ? 'item_level' : null,
                        'discount_reason' => $hasItemDiscount ? 'Desconto aplicado no item' : null,
                    ]);

                    // Atualizar stock usando o método centralizado (lida com produtos vinculados)
                    $product->updateStock($quantity, 'out', $userId, 'Venda', $sale->id);
                    
                    $subtotal = SalePricingService::add($subtotal, $lineGross); // Subtotal é sempre baseado no preço original
                    $totalItemDiscount = SalePricingService::add($totalItemDiscount, $itemDiscountAmount);
                    $createdSaleItems[] = $saleItem; // Adicionar ao array
                    $lineNets[] = $lineNet;
                    $lineQuantities[] = $quantityDec;

                    if ($resolved['overridden']) {
                        $priceOverrides[] = [$saleItem, $product, $resolved, $quantity, $item['price_override_reason'] ?? null];
                    }
                }

                // --- ETAPA 2: CALCULAR DESCONTO GERAL ---
                $generalDiscountAmount = '0.00';
                if (SalePricingService::compare(SalePricingService::money($generalDiscountValue), '0') > 0) {
                    $generalDiscountAmount = $generalDiscountType === 'percentage'
                        // Desconto geral é sobre o subtotal
                        ? SalePricingService::percentage($subtotal, $generalDiscountValue)
                        : SalePricingService::money($generalDiscountValue);
                }
                $hasGeneralDiscount = SalePricingService::compare($generalDiscountAmount, '0') > 0;

                // C2: desconto geral exige apply_discount e não pode exceder o que resta do subtotal.
                if ($hasGeneralDiscount) {
                    $pricing->assertCanDiscount($actor, current_tenant(), false, 'general_discount');
                    $pricing->assertSaleDiscount(
                        SalePricingService::sub($subtotal, $totalItemDiscount),
                        $generalDiscountAmount,
                        'general_discount'
                    );
                }

                // Desconto total final
                $totalDiscountAmount = SalePricingService::add($totalItemDiscount, $generalDiscountAmount);

                // --- ETAPA 3: DISTRIBUIR O DESCONTO GERAL PELOS ITENS ---
                // Em cêntimos, proporcional ao valor ainda não descontado de cada linha (nenhuma
                // linha fica negativa); os cêntimos residuais vão para os maiores restos, pelo
                // que a soma das partes é exactamente o desconto geral.
                if ($hasGeneralDiscount) {
                    $shares = SalePricingService::allocate($generalDiscountAmount, $lineNets);

                    foreach ($createdSaleItems as $i => $saleItem) {
                        $share = $shares[$i];
                        if (SalePricingService::compare($share, '0') === 0) {
                            continue;
                        }

                        $newItemTotalDiscount = SalePricingService::add(SalePricingService::money($saleItem->discount_amount), $share);
                        $newTotalPrice = SalePricingService::sub($lineNets[$i], $share);

                        $saleItem->update([
                            'discount_amount' => $newItemTotalDiscount,
                            // Informativo: o valor exacto da linha é total_price.
                            'unit_price' => SalePricingService::divide($newTotalPrice, $lineQuantities[$i]),
                            'total_price' => $newTotalPrice,
                            'discount_percentage' => SalePricingService::ratioPercent(
                                $newItemTotalDiscount,
                                SalePricingService::lineGross(SalePricingService::money($saleItem->original_unit_price), $lineQuantities[$i])
                            ),
                            'discount_type' => SalePricingService::compare(SalePricingService::money($saleItem->discount_amount), '0') > 0 ? 'mixed' : 'general',
                            'discount_reason' => trim(($saleItem->discount_reason ?? '') . ' + Desconto geral')
                        ]);
                    }
                }
                
                // --- ETAPA 4: ATUALIZAR A VENDA PRINCIPAL COM OS TOTAIS FINAIS ---
                $finalTotal = SalePricingService::sub($subtotal, $totalDiscountAmount);
                $isCredit = $validated['payment_method'] === 'credit';
                // C3: valor recebido omitido = pagamento exacto (a pronto) ou sem entrada (crédito);
                // indicado = validado contra o total do servidor, sem elevação silenciosa.
                $settlement = app(\App\Services\Sales\SalePaymentService::class)->settle(
                    $validated['payment_method'],
                    $finalTotal,
                    $validated['amount_paid'] ?? ($isCredit ? '0.00' : $finalTotal)
                );
                $amountPaid = $settlement['amount_paid'];
                $changeAmount = $settlement['change_amount'];
                $invType = $isCredit ? 'invoice' : 'cash_invoice';

                $sale->update([
                    'subtotal' => $subtotal,
                    'discount_amount' => $totalDiscountAmount,
                    'total_amount' => $finalTotal,
                    'amount_paid' => $amountPaid,
                    'change_amount' => $changeAmount,
                    'invoice_type' => $sale->invoice_type ?? $invType,
                    'invoice_number' => $sale->invoice_number ?? Sale::generateNextInvoiceNumber($tenantId, $invType),
                    'discount_percentage' => SalePricingService::ratioPercent($totalDiscountAmount, $subtotal),
                ]);

                if ($validated['payment_method'] === 'credit') {
                    $this->createDebtFromCreditSale($sale);
                }

                $this->financialService->syncSaleTransaction($sale->fresh());

                foreach ($priceOverrides as [$overriddenItem, $overriddenProduct, $resolvedPrice, $overriddenQty, $overrideReason]) {
                    $pricing->audit([
                        'tenant_id'        => $tenantId,
                        'branch_id'        => $branchId,
                        'sale_id'          => $sale->id,
                        'sale_item_id'     => $overriddenItem->id,
                        'product_id'       => $overriddenProduct->id,
                        'user_id'          => auth()->id(),
                        'type'             => SaleAdjustmentAudit::TYPE_PRICE_OVERRIDE,
                        'channel'          => 'manual',
                        'quantity'         => SalePricingService::quantity($overriddenQty),
                        'authorized_value' => $resolvedPrice['authorized'],
                        'applied_value'    => $resolvedPrice['price'],
                        'amount'           => SalePricingService::sub($resolvedPrice['price'], $resolvedPrice['authorized']),
                        'reason'           => $overrideReason,
                    ]);
                }

                if ($hasGeneralDiscount) {
                    $pricing->audit([
                        'tenant_id'        => $tenantId,
                        'branch_id'        => $branchId,
                        'sale_id'          => $sale->id,
                        'user_id'          => auth()->id(),
                        'type'             => SaleAdjustmentAudit::TYPE_SALE_DISCOUNT,
                        'channel'          => 'manual',
                        'authorized_value' => SalePricingService::money($subtotal),
                        'applied_value'    => SalePricingService::money($finalTotal),
                        'amount'           => SalePricingService::money($generalDiscountAmount),
                        'reason'           => $generalDiscountReason,
                    ]);
                }

                // Log detalhado
                if (SalePricingService::compare($totalDiscountAmount, '0') > 0) {
                    Log::info("Venda #{$sale->id} - Descontos aplicados", [
                        'subtotal' => $subtotal,
                        'desconto_total' => $totalDiscountAmount,
                        'total_final' => $finalTotal,
                    ]);
                }
            });
            // Fim da Transação

            $isManualSale = $saleDateInput && $saleDateInput !== now()->format('Y-m-d\TH:i');
            $successMessage = $isManualSale 
                ? 'Venda manual registrada com sucesso.' 
                : 'Venda registrada com sucesso.';

            // Usar o $sale->id que foi definido dentro da transação
            return redirect()->route('sales.show', $sale)
                ->with('success', $successMessage);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                        ->withErrors($e->errors())
                        ->withInput()
                        ->with('error', 'Erro de validação. Verifique os dados informados.');
        } catch (\Exception $e) {
            Log::error('Erro ao criar venda: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'request_data' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->with('error', 'Erro ao processar venda: ' . \App\Support\Errors\PublicError::message($e))
                ->withInput();
        }
    }
    /**
     * Aplicar desconto a uma venda existente
     */
    public function applyDiscount(Request $request, Sale $sale)
    {
        $validated = $request->validate([
            'discount_value'  => 'required|numeric|min:0',
            'discount_type'   => 'required|in:fixed,percentage',
            'discount_reason' => 'nullable|string|max:255',
            'item_id'         => [
                'nullable',
                Rule::exists('sale_items', 'id')->where('sale_id', $sale->id),
            ],
        ]);

        try {
            $message = $this->applySaleDiscountAction->execute(
                sale: $sale,
                discountValue: (float) $validated['discount_value'],
                discountType: $validated['discount_type'],
                discountReason: $validated['discount_reason'] ?? null,
                itemId: !empty($validated['item_id']) ? (int) $validated['item_id'] : null
            );

            return redirect()->back()->with('success', $message);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', \App\Support\Errors\PublicError::message($e));
        } catch (\Exception $e) {
            Log::error('Erro ao aplicar desconto: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao aplicar desconto.');
        }
    }

    /**
     * Remover desconto de uma venda ou item
     */
    public function removeDiscount(Request $request, Sale $sale)
    {
        $validated = $request->validate([
            'item_id' => [
                'nullable',
                Rule::exists('sale_items', 'id')->where('sale_id', $sale->id),
            ],
        ]);

        try {
            $message = $this->applySaleDiscountAction->remove(
                sale: $sale,
                itemId: !empty($validated['item_id']) ? (int) $validated['item_id'] : null
            );

            return redirect()->back()->with('success', $message);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', \App\Support\Errors\PublicError::message($e));
        } catch (\Exception $e) {
            Log::error('Erro ao remover desconto: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erro ao remover desconto.');
        }
    }

    public function show(Sale $sale)
    {
        $sale->load(['user', 'branch', 'customer', 'debt', 'items.product.category']);
        
        $stockMovements = StockMovement::where('tenant_id', $sale->tenant_id)
            ->where(function($q) use ($sale) {
                $q->where('reference_id', $sale->id)
                  ->orWhere('reason', 'like', "%Venda%#{$sale->id}%")
                  ->orWhere('reason', 'like', "%Venda%{$sale->id}%");
            })
            ->with(['product', 'user', 'branch'])
            ->get();

        return view('sales.show', compact('sale', 'stockMovements'));
    }

    public function edit(Sale $sale)
    {
        $sale->load(['items.product']);
        $products = Product::where('is_active', true)
                          ->with('category')
                          ->orderBy('name')
                          ->get();
        
        return view('sales.edit', compact('sale', 'products'));
    }

    public function update(Request $request, Sale $sale)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'payment_method' => 'required|in:cash,card,transfer,credit,mpesa,emola',
            'notes' => 'nullable|string|max:500',
        ]);

        // C3: passar de/para crédito pela edição deixaria a dívida e o razão inconsistentes
        // (a venda pareceria paga com a dívida activa, ou o recebimento desapareceria).
        if ($validated['payment_method'] !== $sale->payment_method
            && ($validated['payment_method'] === 'credit' || $sale->payment_method === 'credit')) {
            return redirect()->back()
                ->withErrors(['payment_method' => 'Não é possível alterar uma venda de/para crédito pela edição. Registe os pagamentos no módulo de dívidas.'])
                ->withInput();
        }

        try {
            DB::transaction(function () use ($sale, $validated) {
                $sale->update($validated);
                $this->financialService->syncSaleTransaction($sale->fresh());
            });

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Venda atualizada com sucesso.');
                
        } catch (\Exception $e) {
            Log::error('Erro ao atualizar venda: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'Erro ao atualizar venda.')
                ->withInput();
        }
    }

    public function destroy(Request $request, Sale $sale)
    {
        // C6.4: eliminação transaccional e idempotente (stock, razão e auditoria consistentes);
        // recusada quando a venda tem dívida, encomenda ou cotação associada.
        try {
            app(\App\Services\Sales\SaleDeletionService::class)->delete(
                $sale->id,
                (int) $sale->tenant_id,
                auth()->id(),
                'web',
                $request->input('reason')
            );

            return redirect()->route('sales.index')
                ->with('success', 'Venda cancelada com sucesso. Stock restaurado.');
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Exception $e) {
            Log::error('Erro ao cancelar venda: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Erro ao cancelar venda.');
        }
    }

    public function quickView(Sale $sale)
    {
        try {
            // Verificar permissões
            if (!userCan('view_sales') && (!userCan('view_own_sales') || $sale->user_id !== auth()->id())) {
                return response()->json(['error' => 'Acesso negado.'], 403);
            }

            // Carregar relações
            $sale->load([
                'user',
                'items.product.category',
                'items' => function ($query) {
                    $query->orderBy('created_at', 'asc');
                }
            ]);

            // Preparar dados com informações de desconto
            $saleData = [
                'id' => $sale->id,
                'customer_name' => $sale->customer_name,
                'customer_phone' => $sale->customer_phone,
                'sale_date' => $sale->sale_date->format('d/m/Y H:i'),
                'payment_method' => $sale->payment_method,
                'subtotal' => $sale->subtotal,
                'discount_amount' => $sale->discount_amount,
                'discount_percentage' => $sale->discount_percentage,
                'discount_type' => $sale->discount_type,
                'discount_reason' => $sale->discount_reason,
                'total_amount' => $sale->total_amount,
                'notes' => $sale->notes,
                'user_name' => $sale->user ? $sale->user->name : 'Sistema',
                'has_discount' => $sale->hasDiscount(),
                'items' => $sale->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_name' => $item->product->name ?? $item->description ?? 'Produto',
                        'category' => $item->product->category->name ?? 'Sem categoria',
                        'type' => $item->product->type ?? 'desconhecido',
                        'quantity' => $item->quantity ?? 0,
                        'original_unit_price' => $item->original_unit_price ?? $item->unit_price,
                        'unit_price' => $item->unit_price ?? 0,
                        'total_price' => $item->total_price ?? (($item->quantity ?? 0) * ($item->unit_price ?? 0)),
                        'discount_amount' => $item->discount_amount ?? 0,
                        'discount_percentage' => $item->discount_percentage,
                        'discount_type' => $item->discount_type,
                        'discount_reason' => $item->discount_reason,
                        'has_discount' => $item->hasDiscount(),
                        'original_total' => $item->getOriginalTotal(),
                        'savings' => $item->getSavings(),
                        'description' => $item->description ?? ''
                    ];
                })->toArray()
            ];

            return response()->json($saleData);

        } catch (\Exception $e) {
            \Log::error('Erro no Quick View da venda ' . ($sale->id ?? 'desconhecida'), [
                'error' => \App\Support\Errors\PublicError::message($e),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'sale_id' => $sale->id ?? null
            ]);

            return response()->json([
                'error' => 'Erro ao carregar detalhes da venda. Tente novamente.'
            ], 500);
        }
    }

    /**
     * Relatório de vendas com análise de descontos
     */
    public function report(Request $request)
    {
        $query = Sale::with(['user', 'items.product']);
        
        // Filtros do relatório
        if ($request->filled('date_from')) {
            $query->whereDate('sale_date', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }
        
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Novo filtro: apenas vendas com desconto
        if ($request->filled('has_discount')) {
            if ($request->has_discount === '1') {
                $query->where('discount_amount', '>', 0);
            } elseif ($request->has_discount === '0') {
                $query->where('discount_amount', '=', 0);
            }
        }

        $sales = $query->orderBy('sale_date', 'desc')->get();
        
        // Estatísticas expandidas com análise de descontos
        $stats = [
            'total_sales' => $sales->count(),
            'total_subtotal' => $sales->sum('subtotal'),
            'total_discount' => $sales->sum('discount_amount'),
            'total_amount' => $sales->sum('total_amount'),
            'avg_sale' => $sales->avg('total_amount'),
            'avg_discount' => $sales->where('discount_amount', '>', 0)->avg('discount_amount'),
            'sales_with_discount' => $sales->where('discount_amount', '>', 0)->count(),
            'discount_percentage_of_sales' => $sales->count() > 0 ? 
                ($sales->where('discount_amount', '>', 0)->count() / $sales->count()) * 100 : 0,
            'payment_methods' => $sales->groupBy('payment_method')->map->count(),
            'discount_impact' => [
                'potential_revenue' => $sales->sum('subtotal'),
                'actual_revenue' => $sales->sum('total_amount'),
                'revenue_lost_to_discounts' => $sales->sum('discount_amount'),
                'discount_percentage' => $sales->sum('subtotal') > 0 ? 
                    ($sales->sum('discount_amount') / $sales->sum('subtotal')) * 100 : 0
            ],
            'daily_sales' => $sales->groupBy(function($sale) {
                return $sale->sale_date->format('Y-m-d');
            })->map(function($daySales) {
                return [
                    'count' => $daySales->count(),
                    'subtotal' => $daySales->sum('subtotal'),
                    'discount' => $daySales->sum('discount_amount'),
                    'amount' => $daySales->sum('total_amount'),
                    'sales_with_discount' => $daySales->where('discount_amount', '>', 0)->count()
                ];
            }),
        ];
        
        return view('sales.report', compact('sales', 'stats'));
    }

    /**
     * Dashboard de vendas com métricas de desconto
     */
    public function dashboard(Request $request)
    {
        $period = $request->get('period', '30');
        $startDate = now()->subDays($period);
        
        $sales = Sale::where('sale_date', '>=', $startDate)
                    ->with(['items.product'])
                    ->get();
        
        $stats = [
            'total_sales' => $sales->count(),
            'total_revenue' => $sales->sum('total_amount'),
            'total_subtotal' => $sales->sum('subtotal'),
            'total_discounts' => $sales->sum('discount_amount'),
            'avg_sale_value' => $sales->avg('total_amount'),
            'avg_discount_value' => $sales->where('discount_amount', '>', 0)->avg('discount_amount'),
            'sales_with_discount_count' => $sales->where('discount_amount', '>', 0)->count(),
            'discount_rate' => $sales->count() > 0 ? 
                ($sales->where('discount_amount', '>', 0)->count() / $sales->count()) * 100 : 0,
            'revenue_impact' => [
                'without_discounts' => $sales->sum('subtotal'),
                'with_discounts' => $sales->sum('total_amount'),
                'discount_impact_percentage' => $sales->sum('subtotal') > 0 ? 
                    ($sales->sum('discount_amount') / $sales->sum('subtotal')) * 100 : 0
            ],
            'best_selling_products' => $this->getBestSellingProducts($startDate),
            'daily_sales' => $this->getDailySales($startDate),
            'payment_methods' => $sales->groupBy('payment_method')->map->count(),
            'discount_analysis' => $this->discountService->getDiscountStats(
                \DateTime::createFromInterface($startDate)
            )
        ];
        
        return view('sales.dashboard', compact('stats', 'period'));
    }

    public function print(Sale $sale)
    {
        $sale->load(['user', 'items.product.category']);
        return view('sales.print', compact('sale'));
    }

    private function createDebtFromCreditSale(Sale $sale): Debt
    {
        $saleDate = $sale->sale_date ? Carbon::parse($sale->sale_date) : now();
        $tenantId = $sale->tenant_id ?? current_tenant_id();
        $branchId = $sale->branch_id ?? current_branch_id();

        $initialPayment = min((float)$sale->total_amount, max(0, (float)$sale->amount_paid));
        $remainingAmount = max(0, (float)$sale->total_amount - $initialPayment);
        $status = ($remainingAmount <= 0.01) ? 'paid' : (($initialPayment > 0) ? 'partially_paid' : 'active');

        $debt = Debt::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'debt_type' => 'product',
            'user_id' => $sale->user_id,
            'customer_id' => $sale->customer_id,
            'customer_name' => $sale->customer_name,
            'customer_phone' => $sale->customer_phone,
            'original_amount' => $sale->total_amount,
            'remaining_amount' => $remainingAmount,
            'paid_amount' => $initialPayment,
            'debt_date' => $saleDate->format('Y-m-d'),
            'due_date' => $saleDate->copy()->addDays(30)->format('Y-m-d'),
            'status' => $status,
            'description' => "Venda a crédito #{$sale->id}",
            'notes' => $sale->notes,
            'sale_id' => $sale->id,
        ]);

        if ($initialPayment > 0) {
            $payment = DebtPayment::create([
                'debt_id'        => $debt->id,
                'user_id'        => $sale->user_id,
                'amount'         => $initialPayment,
                'payment_method' => 'cash',
                'payment_date'   => $saleDate,
                'notes'          => "Entrada inicial da venda a crédito #{$sale->id}",
            ]);

            $this->financialService->syncDebtPaymentTransaction($payment);
        }

        if ($sale->customer) {
            $sale->customer->recalculateDebt();
        }

        foreach ($sale->items as $item) {
            DebtItem::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'debt_id' => $debt->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
            ]);
        }

        return $debt;
    }

    public function searchProducts(Request $request)
    {
        $search = $request->get('q');
        
        $products = Product::where('is_active', true)
                          ->where(function($query) use ($search) {
                              $query->where('name', 'like', "%{$search}%")
                                    ->orWhere('code', 'like', "%{$search}%");
                          })
                          ->with('category')
                          ->limit(10)
                          ->get();
        
        return response()->json($products->map(function($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'price' => $product->selling_price,
                'stock' => $product->stock_quantity,
                'type' => $product->type,
                'category' => $product->category->name ?? 'Sem categoria'
            ];
        }));
    }

    public function duplicate(Sale $sale)
    {
        try {
            $products = Product::where('is_active', true)
                              ->with('category')
                              ->orderBy('name')
                              ->get();
            
            $sale->load(['items.product']);
            
            return view('sales.create', compact('products', 'sale'));
            
        } catch (\Exception $e) {
            return redirect()->route('sales.index')
                ->with('error', 'Erro ao duplicar venda.');
        }
    }

    public function updatePaymentStatus(Request $request, Sale $sale)
    {
        $request->validate([
            'payment_status' => 'required|in:pending,paid,partial,cancelled'
        ]);

        try {
            $sale->update([
                'payment_status' => $request->payment_status
            ]);

            return redirect()->back()
                ->with('success', 'Status de pagamento atualizado com sucesso.');
                
        } catch (\Exception $e) {
            Log::error('Erro ao atualizar status de pagamento: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'Erro ao atualizar status de pagamento.');
        }
    }

    public function export(Request $request)
    {
        return redirect()->back()
            ->with('info', 'Funcionalidade de exportação será implementada em breve.');
    }

    private function getBestSellingProducts($startDate)
    {
        return SaleItem::whereHas('sale', function($query) use ($startDate) {
                    $query->where('sale_date', '>=', $startDate);
                })
                ->with('product')
                ->select('product_id', DB::raw('SUM(quantity) as total_quantity'), 
                        DB::raw('SUM(total_price) as total_revenue'),
                        DB::raw('SUM(discount_amount) as total_discount'))
                ->groupBy('product_id')
                ->orderBy('total_quantity', 'desc')
                ->limit(10)
                ->get();
    }

    private function getDailySales($startDate)
    {
        return Sale::where('sale_date', '>=', $startDate)
                  ->select(
                      DB::raw('DATE(sale_date) as date'),
                      DB::raw('COUNT(*) as sales_count'),
                      DB::raw('SUM(subtotal) as subtotal_amount'),
                      DB::raw('SUM(discount_amount) as discount_amount'),
                      DB::raw('SUM(total_amount) as total_amount')
                  )
                  ->groupBy('date')
                  ->orderBy('date')
                  ->get();
    }

    /**
     * Descarregar Factura / Factura-Recibo Oficial em PDF A4
     */
    public function downloadInvoicePdf(Sale $sale)
    {
        $tenant = auth()->user()?->tenant ?? $sale->tenant;
        abort_unless($sale->tenant_id === $tenant?->id, 403);

        $sale->load(['items.product', 'customer', 'user', 'branch']);

        // Se ainda não tiver invoice_number, atribuir sequencial no ato
        if (empty($sale->invoice_number)) {
            $invoiceType = $sale->payment_method === 'credit' ? 'invoice' : 'cash_invoice';
            $sale->update([
                'invoice_type'   => $invoiceType,
                'invoice_number' => Sale::generateNextInvoiceNumber($tenant->id, $invoiceType),
            ]);
        }

        $pdf = Pdf::loadView('documents.templates.invoice_pdf', compact('sale', 'tenant'))
            ->setPaper('a4', 'portrait');

        $cleanNumber = str_replace('/', '_', $sale->invoice_number ?? ('VD-' . $sale->id));
        return $pdf->download("Factura_{$cleanNumber}.pdf");
    }
}
