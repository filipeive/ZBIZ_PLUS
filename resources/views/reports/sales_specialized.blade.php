@extends('layouts.app')

@section('title', __('reports.sales_specialized.title'))
@section('page-title', __('reports.sales_specialized.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-chart-line {{ $theme['text_accent'] }}"></i> {{ __('reports.sales_specialized.header') }}
            </h2>
            <p class="text-xs text-slate-400">{{ __('reports.sales_specialized.subtitle') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('reports.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs rounded-xl border border-slate-700/80 transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> {{ __('reports.common.reports_center') }}
            </a>
            
            <button type="button" onclick="exportToExcel()" class="px-3.5 py-2 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 font-bold text-xs rounded-xl border border-emerald-500/30 transition flex items-center gap-1.5" title="{{ __('reports.sales_specialized.export_excel_title') }}">
                <i class="fa-solid fa-file-excel"></i> {{ __('reports.sales_specialized.excel') }}
            </button>

            <button type="button" onclick="exportToPDF()" class="px-3.5 py-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-bold text-xs rounded-xl border border-rose-500/30 transition flex items-center gap-1.5" title="{{ __('reports.sales_specialized.export_pdf_title') }}">
                <i class="fa-solid fa-file-pdf"></i> {{ __('reports.sales_specialized.pdf') }}
            </button>

            <button type="button" onclick="window.print()" class="px-4 py-2 {{ $theme['btn'] }} text-xs rounded-xl hover:scale-105 active:scale-95 transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> {{ __('reports.common.print') }}
            </button>
        </div>
    </div>

    @if(!empty($periodWarning))
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-xs font-medium text-amber-200 flex items-start gap-2.5" role="status">
            <i class="fa-solid fa-triangle-exclamation text-amber-400 mt-0.5 shrink-0"></i>
            <span>{{ $periodWarning }}</span>
        </div>
    @endif

    <!-- Filtros Avançados -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                <i class="fa-solid fa-filter {{ $theme['text_accent'] }}"></i> {{ __('reports.sales_specialized.filters_criteria') }}
            </h3>
        </div>

        <form method="GET" action="{{ route('reports.sales-specialized') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            @if(auth()->user()?->isSuperAdmin())
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.tenant_saas') }}</label>
                <select name="tenant_id" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    <option value="all" {{ request('tenant_id') === 'all' || !request('tenant_id') ? 'selected' : '' }}>{{ __('reports.common.all_tenants') }}</option>
                    @foreach(\App\Models\Tenant::orderBy('name')->get() as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }} (#{{ $t->id }})</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" 
                       class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" 
                       class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.sales_specialized.payment_method') }}</label>
                <select name="payment_method" class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    <option value="all" {{ $paymentMethod == 'all' ? 'selected' : '' }}>{{ __('reports.sales_specialized.all_methods') }}</option>
                    <option value="cash" {{ $paymentMethod == 'cash' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_cash') }}</option>
                    <option value="mpesa" {{ $paymentMethod == 'mpesa' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_mpesa') }}</option>
                    <option value="emola" {{ $paymentMethod == 'emola' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_emola') }}</option>
                    <option value="card" {{ $paymentMethod == 'card' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_card') }}</option>
                    <option value="transfer" {{ $paymentMethod == 'transfer' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_transfer') }}</option>
                    <option value="credit" {{ $paymentMethod == 'credit' ? 'selected' : '' }}>{{ __('reports.sales_specialized.pm_credit') }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.sales_specialized.search_article') }}</label>
                <input type="text" name="product_search" value="{{ $productSearch ?? '' }}" placeholder="{{ __('reports.sales_specialized.search_article_ph') }}"
                       class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-600 focus:ring-2 {{ $theme['ring'] }} outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.customer') }}</label>
                <input type="text" name="customer_id" value="{{ $customerId }}" placeholder="{{ __('reports.sales_specialized.customer_ph') }}"
                       class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-600 focus:ring-2 {{ $theme['ring'] }} outline-none">
            </div>

            <div class="sm:col-span-2 lg:col-span-6 flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-800">
                <!-- Quick Period Presets -->
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-[11px] font-bold uppercase text-slate-500 mr-1">{{ __('reports.sales_specialized.period') }}</span>
                    <a href="{{ route('reports.sales-specialized', array_merge(request()->all(), ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] border border-slate-700">{{ __('reports.sales_specialized.preset_today') }}</a>
                    <a href="{{ route('reports.sales-specialized', array_merge(request()->all(), ['date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->endOfWeek()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] border border-slate-700">{{ __('reports.sales_specialized.preset_week') }}</a>
                    <a href="{{ route('reports.sales-specialized', array_merge(request()->all(), ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->endOfMonth()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] border border-slate-700">{{ __('reports.sales_specialized.preset_month') }}</a>
                    <a href="{{ route('reports.sales-specialized', array_merge(request()->all(), ['date_from' => now()->subMonth()->startOfMonth()->toDateString(), 'date_to' => now()->subMonth()->endOfMonth()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] border border-slate-700">{{ __('reports.sales_specialized.preset_last_month') }}</a>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="px-5 py-2 {{ $theme['btn'] }} text-xs rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-filter"></i> {{ __('reports.sales_specialized.apply_filters') }}
                    </button>
                    @if(request()->hasAny(['date_from', 'date_to', 'payment_method', 'product_search', 'customer_id', 'tenant_id']))
                        <a href="{{ route('reports.sales-specialized') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-xl text-xs font-bold transition">
                            {{ __('reports.sales_specialized.clear') }}
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- C12-B: vendas offline registadas sem stock suficiente (pending_stock_review) --}}
    @if(isset($stockReviewSummary) && ($stockReviewSummary['pending']['count'] + $stockReviewSummary['resolved']['count']) > 0)
        <div class="rounded-3xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-300" data-stock-review-summary>
            <div class="font-bold"><i class="fa-solid fa-triangle-exclamation"></i> {{ __('reports.sales_specialized.offline_warning') }}</div>
            <div class="mt-1">
                {{ __('reports.sales_specialized.pending_regularization') }} <strong>{{ $stockReviewSummary['pending']['count'] }}</strong>
                ({{ number_format($stockReviewSummary['pending']['total'], 2, ',', '.') }} MT) ·
                {{ __('reports.sales_specialized.regularized') }} <strong>{{ $stockReviewSummary['resolved']['count'] }}</strong>
                ({{ number_format($stockReviewSummary['resolved']['total'], 2, ',', '.') }} MT).
                {{ __('reports.sales_specialized.included_in_totals') }}
                <a href="{{ route('sales.index', ['stock_review' => 'pending']) }}" class="underline font-semibold">{{ __('reports.sales_specialized.view_sales') }}</a>
            </div>
        </div>
    @endif

    <!-- 6 KPIs Principais -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        
        <!-- Total de Vendas -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.sales_specialized.total_sales') }}</span>
                <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading text-white mt-3 font-mono">{{ $totalSales }}</div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.transactions_done') }}</div>
        </div>

        <!-- Receita Total -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.common.total_revenue') }}</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading text-emerald-400 mt-3 font-mono">{{ number_format($totalRevenue, 2, ',', '.') }} <span class="text-[10px] text-slate-500">MT</span></div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.gross_billing') }}</div>
        </div>

        <!-- Custo Total (CMV) -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.sales_specialized.total_cost_cmv') }}</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading text-amber-400 mt-3 font-mono">{{ number_format($totalCost, 2, ',', '.') }} <span class="text-[10px] text-slate-500">MT</span></div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.acquisition_cost') }}</div>
        </div>

        <!-- Lucro Real -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.sales_specialized.operating_profit') }}</span>
                <div class="w-8 h-8 rounded-xl {{ $totalProfit >= 0 ? 'bg-teal-500/10 text-teal-400' : 'bg-rose-500/10 text-rose-400' }} flex items-center justify-center text-xs">
                    <i class="fa-solid {{ $totalProfit >= 0 ? 'fa-scale-balanced' : 'fa-triangle-exclamation' }}"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading {{ $totalProfit >= 0 ? 'text-teal-400' : 'text-rose-400' }} mt-3 font-mono">{{ number_format($totalProfit, 2, ',', '.') }} <span class="text-[10px] text-slate-500">MT</span></div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.revenue_minus_costs') }}</div>
        </div>

        <!-- Ticket Médio -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.sales_specialized.avg_ticket') }}</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading text-indigo-400 mt-3 font-mono">{{ number_format($averageTicket, 2, ',', '.') }} <span class="text-[10px] text-slate-500">MT</span></div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.per_customer_order') }}</div>
        </div>

        <!-- Margem Média -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('reports.sales_specialized.avg_margin') }}</span>
                <div class="w-8 h-8 rounded-xl {{ $averageMargin >= 25 ? 'bg-emerald-500/10 text-emerald-400' : ($averageMargin >= 15 ? 'bg-amber-500/10 text-amber-400' : 'bg-rose-500/10 text-rose-400') }} flex items-center justify-center text-xs">
                    <i class="fa-solid fa-percent"></i>
                </div>
            </div>
            <div class="text-xl font-black font-heading {{ $averageMargin >= 25 ? 'text-emerald-400' : ($averageMargin >= 15 ? 'text-amber-400' : 'text-rose-400') }} mt-3 font-mono">{{ number_format($averageMargin, 1) }}%</div>
            <div class="text-[10px] text-slate-500 mt-1">{{ __('reports.sales_specialized.gross_profitability') }}</div>
        </div>

    </div>

    <!-- Gráficos de Análise (2 Colunas) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Evolução Diária (2 Cols) -->
        <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-800">
                <div>
                    <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                        <i class="fa-solid fa-chart-area {{ $theme['text_accent'] }}"></i> {{ __('reports.sales_specialized.daily_evolution') }}
                    </h3>
                    <p class="text-xs text-slate-400">{{ __('reports.sales_specialized.daily_evolution_sub') }}</p>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 bg-slate-800 text-slate-300 rounded-lg">
                    {{ count($salesByDay) }} {{ __('reports.sales_specialized.active_days') }}
                </span>
            </div>
            <div class="h-64 sm:h-72 w-full">
                <canvas id="salesEvolutionChart"></canvas>
            </div>
        </div>

        <!-- Métodos de Pagamento (1 Col) -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-800">
                <div>
                    <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-amber-400"></i> {{ __('reports.sales_specialized.payment_means') }}
                    </h3>
                    <p class="text-xs text-slate-400">{{ __('reports.sales_specialized.revenue_by_channel') }}</p>
                </div>
            </div>
            <div class="h-64 sm:h-72 w-full flex items-center justify-center">
                <canvas id="paymentMethodChart"></canvas>
            </div>
        </div>

    </div>

    <!-- Top Performers (Vendedores & Produtos) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Top Vendedores -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-800">
                <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-tie text-emerald-400"></i> {{ __('reports.sales_specialized.top_sellers') }}
                </h3>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('reports.sales_specialized.performance') }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                            <th class="pb-2.5">{{ __('reports.sales_specialized.seller') }}</th>
                            <th class="pb-2.5 text-center">{{ __('reports.common.sales') }}</th>
                            <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.th_revenue_mt') }}</th>
                            <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.th_profit_mt') }}</th>
                            <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.avg_ticket') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-mono">
                        @forelse($topSellers as $seller)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 font-sans font-bold text-white">
                                    {{ $seller['seller'] ?? 'N/A' }}
                                </td>
                                <td class="py-3 text-center text-slate-300">{{ $seller['sales_count'] }}</td>
                                <td class="py-3 text-right text-emerald-400 font-bold">{{ number_format($seller['total_revenue'], 2, ',', '.') }}</td>
                                <td class="py-3 text-right {{ $seller['total_profit'] >= 0 ? 'text-teal-400' : 'text-rose-400' }}">
                                    {{ number_format($seller['total_profit'], 2, ',', '.') }}
                                </td>
                                <td class="py-3 text-right text-slate-400">{{ number_format($seller['avg_ticket'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 font-sans">
                                    {{ __('reports.sales_specialized.empty_sellers') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Produtos Vendidos -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-800">
                <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-box text-sky-400"></i> {{ __('reports.sales_specialized.top_products') }}
                </h3>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('reports.sales_specialized.top10_items') }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                            <th class="pb-2.5">{{ __('reports.sales_specialized.article_service') }}</th>
                            <th class="pb-2.5 text-center">{{ __('reports.common.qty') }}</th>
                            <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.th_revenue_mt') }}</th>
                            <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.estimated_profit') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-mono">
                        @forelse($topProducts as $product)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 font-sans font-bold text-white truncate max-w-[200px]" title="{{ $product['name'] }}">
                                    {{ $product['name'] ?? __('reports.sales_specialized.product_fallback') }}
                                </td>
                                <td class="py-3 text-center text-slate-300 font-bold">{{ $product['quantity'] }}</td>
                                <td class="py-3 text-right text-emerald-400 font-bold">{{ number_format($product['revenue'], 2, ',', '.') }}</td>
                                <td class="py-3 text-right {{ $product['profit'] >= 0 ? 'text-teal-400' : 'text-rose-400' }}">
                                    {{ number_format($product['profit'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-500 font-sans">
                                    {{ __('reports.sales_specialized.empty_products') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
    <!-- Relatório Detalhado de Unidades Vendidas por Produto (ex: Paracetamol) -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-black font-heading text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-emerald-600 dark:text-emerald-400"></i> {{ __('reports.sales_specialized.units_report') }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('reports.sales_specialized.units_report_sub') }}</p>
            </div>
            <span class="text-xs font-bold px-3 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 rounded-xl border border-emerald-200 dark:border-emerald-500/30">
                {{ __('reports.sales_specialized.total_prefix') }} {{ count($allProductSales ?? []) }} {{ __('reports.sales_specialized.articles_sold_suffix') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">{{ __('reports.common.article') }}</th>
                        <th class="pb-3">{{ __('reports.common.category') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.sales_specialized.units_sold') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.unit_price_mt') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.total_billing_mt') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.gross_profit_mt') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.sales_specialized.margin_pct') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-mono">
                    @forelse($allProductSales ?? [] as $item)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                            <td class="py-3 font-sans font-bold text-slate-900 dark:text-white">
                                <i class="fa-solid fa-pills mr-1.5 text-emerald-500"></i>{{ $item['name'] }}
                            </td>
                            <td class="py-3 font-sans text-slate-500 dark:text-slate-400">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px]">
                                    {{ $item['category'] }}
                                </span>
                            </td>
                            <td class="py-3 text-center">
                                <span class="px-3 py-1 rounded-xl font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                    {{ number_format($item['quantity'], 0) }} un
                                </span>
                            </td>
                            <td class="py-3 text-right text-slate-600 dark:text-slate-300">
                                {{ number_format($item['unit_price'], 2, ',', '.') }}
                            </td>
                            <td class="py-3 text-right text-slate-900 dark:text-white font-bold">
                                {{ number_format($item['revenue'], 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right {{ $item['profit'] >= 0 ? 'text-teal-600 dark:text-teal-400 font-bold' : 'text-rose-600 dark:text-rose-400 font-bold' }}">
                                {{ number_format($item['profit'], 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-center font-sans font-bold">
                                <span class="px-2 py-0.5 rounded text-[10px] {{ $item['margin'] >= 20 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ number_format($item['margin'], 1, ',', '.') }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400 font-sans">
                                {{ __('reports.sales_specialized.empty_units') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Análise por Método de Pagamento -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-800">
            <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-wallet text-violet-400"></i> {{ __('reports.sales_specialized.settlement_performance') }}
            </h3>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('reports.sales_specialized.volume_share') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-2.5">{{ __('reports.sales_specialized.payment_method_col') }}</th>
                        <th class="pb-2.5 text-center">{{ __('reports.sales_specialized.transactions') }}</th>
                        <th class="pb-2.5 text-center">{{ __('reports.sales_specialized.pct_total') }}</th>
                        <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.total_value_mt') }}</th>
                        <th class="pb-2.5 text-right">{{ __('reports.sales_specialized.avg_ticket_mt') }}</th>
                        <th class="pb-2.5 text-center">{{ __('reports.sales_specialized.classification') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($salesByMethod as $method => $data)
                        @php
                            $methodLabels = [
                                'cash'     => ['label' => __('reports.sales_specialized.pm_cash'), 'color' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'],
                                'mpesa'    => ['label' => __('reports.sales_specialized.pm_mpesa'), 'color' => 'bg-rose-500/10 text-rose-400 border-rose-500/30'],
                                'emola'    => ['label' => __('reports.sales_specialized.pm_emola'), 'color' => 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
                                'card'     => ['label' => __('reports.sales_specialized.pm_card'), 'color' => 'bg-sky-500/10 text-sky-400 border-sky-500/30'],
                                'transfer' => ['label' => __('reports.sales_specialized.pm_transfer'), 'color' => 'bg-indigo-500/10 text-indigo-400 border-indigo-500/30'],
                                'credit'   => ['label' => __('reports.sales_specialized.pm_credit'), 'color' => 'bg-purple-500/10 text-purple-400 border-purple-500/30'],
                            ];
                            $cfg = $methodLabels[$method] ?? ['label' => ucfirst($method), 'color' => 'bg-slate-800 text-slate-300 border-slate-700'];
                            $percentage = $totalSales > 0 ? ($data['count'] / $totalSales) * 100 : 0;
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 font-bold text-white">
                                <span class="px-2.5 py-1 rounded-xl text-xs border {{ $cfg['color'] }}">
                                    {{ $cfg['label'] }}
                                </span>
                            </td>
                            <td class="py-3 text-center font-mono font-bold text-white">{{ $data['count'] }}</td>
                            <td class="py-3 text-center font-mono">
                                <span class="text-xs text-slate-300">{{ number_format($percentage, 1) }}%</span>
                                <div class="w-24 bg-slate-800 h-1.5 rounded-full mx-auto mt-1 overflow-hidden">
                                    <div class="bg-emerald-500 h-full" style="width: {{ $percentage }}%"></div>
                                </div>
                            </td>
                            <td class="py-3 text-right font-mono font-black text-emerald-400 text-sm">
                                {{ number_format($data['total'], 2, ',', '.') }}
                            </td>
                            <td class="py-3 text-right font-mono text-slate-300">
                                {{ number_format($data['avg_ticket'], 2, ',', '.') }}
                            </td>
                            <td class="py-3 text-center">
                                @if($data['avg_ticket'] >= ($averageTicket * 1.2))
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">{{ __('reports.sales_specialized.class_excellent') }}</span>
                                @elseif($data['avg_ticket'] >= $averageTicket)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/30">{{ __('reports.sales_specialized.class_good') }}</span>
                                @elseif($data['avg_ticket'] >= ($averageTicket * 0.8))
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">{{ __('reports.sales_specialized.class_medium') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">{{ __('reports.sales_specialized.class_low') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                {{ __('reports.sales_specialized.empty_methods') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabela Detalhada de Vendas -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-800">
            <div>
                <h3 class="text-base font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-emerald-400"></i> {{ __('reports.sales_specialized.detailed_extract') }}
                </h3>
                <p class="text-xs text-slate-400">{{ __('reports.sales_specialized.listing_prefix') }} {{ $sales->count() }} {{ __('reports.sales_specialized.listing_suffix') }}</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="exportToExcel()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-bold border border-slate-700 transition flex items-center gap-1">
                    <i class="fa-solid fa-file-excel text-emerald-400"></i> {{ __('reports.sales_specialized.excel') }}
                </button>
                <button type="button" onclick="exportToPDF()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-bold border border-slate-700 transition flex items-center gap-1">
                    <i class="fa-solid fa-file-pdf text-rose-400"></i> {{ __('reports.sales_specialized.pdf') }}
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">ID</th>
                        <th class="pb-3">{{ __('reports.common.date') }}</th>
                        <th class="pb-3">{{ __('reports.common.customer') }}</th>
                        <th class="pb-3">{{ __('reports.sales_specialized.th_operator') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.sales_specialized.th_items') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.th_total_mt') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.th_cost_mt') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.sales_specialized.th_profit_mt') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.sales_specialized.th_margin') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.sales_specialized.th_payment') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3.5 font-bold text-white">#{{ $sale->id }}</td>
                            <td class="py-3.5 text-slate-400">
                                {{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="py-3.5 font-sans">
                                <div class="font-bold text-white">{{ $sale->customer_name ?? __('reports.sales_specialized.customer_walkin') }}</div>
                                @if($sale->customer_phone)
                                    <div class="text-[10px] text-slate-500 font-mono">{{ $sale->customer_phone }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 font-sans text-slate-300">
                                {{ $sale->user?->name ?? __('reports.sales_specialized.system') }}
                            </td>
                            <td class="py-3.5 text-center">
                                <span class="px-2 py-0.5 bg-slate-800 border border-slate-700 rounded-lg text-slate-300 text-[10px] font-bold">
                                    {{ $sale->items->count() }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right font-black text-emerald-400 text-sm">
                                {{ number_format($sale->total_amount, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 text-right text-amber-400">
                                {{ number_format($sale->cost, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 text-right font-bold {{ $sale->profit >= 0 ? 'text-teal-400' : 'text-rose-400' }}">
                                {{ number_format($sale->profit, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sale->margin >= 25 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($sale->margin >= 15 ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : ($sale->margin >= 0 ? 'bg-sky-500/10 text-sky-400 border border-sky-500/30' : 'bg-rose-500/10 text-rose-400 border border-rose-500/30')) }}">
                                    {{ number_format($sale->margin, 1) }}%
                                </span>
                            </td>
                            <td class="py-3.5 text-center font-sans">
                                @php
                                    $pLabels = [
                                        'cash'     => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                        'mpesa'    => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                        'emola'    => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                        'card'     => 'bg-sky-500/10 text-sky-400 border-sky-500/30',
                                        'credit'   => 'bg-purple-500/10 text-purple-400 border-purple-500/30',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold border {{ $pLabels[$sale->payment_method] ?? 'bg-slate-800 text-slate-300 border-slate-700' }}">
                                    {{ strtoupper($sale->payment_method) }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right font-sans">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('sales.show', $sale->id) }}" class="w-7 h-7 rounded-lg bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 flex items-center justify-center transition" title="{{ __('reports.common.view_details') }}">
                                        <i class="fa-solid fa-eye text-xs"></i>
                                    </a>
                                    <a href="{{ route('sales.print', $sale->id) }}" target="_blank" class="w-7 h-7 rounded-lg bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 flex items-center justify-center transition" title="{{ __('reports.sales_specialized.print_receipt') }}">
                                        <i class="fa-solid fa-print text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center text-slate-500 font-sans">
                                <i class="fa-solid fa-cart-shopping text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('reports.sales_specialized.empty_sales') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t-2 border-slate-800 font-mono">
                    <tr class="font-bold text-white bg-slate-950/40">
                        <td colspan="5" class="py-3 font-sans uppercase text-[11px] text-slate-400">{{ __('reports.sales_specialized.consolidated_totals') }}</td>
                        <td class="py-3 text-right text-emerald-400 text-sm font-black">{{ number_format($totalRevenue, 2, ',', '.') }} MT</td>
                        <td class="py-3 text-right text-amber-400">{{ number_format($totalCost, 2, ',', '.') }} MT</td>
                        <td class="py-3 text-right text-teal-400 font-black">{{ number_format($totalProfit, 2, ',', '.') }} MT</td>
                        <td class="py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-500/10 text-teal-400 border border-teal-500/30">
                                {{ number_format($averageMargin, 1) }}%
                            </span>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Gráfico de Evolução Diária
    const evolutionEl = document.getElementById('salesEvolutionChart');
    if (evolutionEl) {
        const salesByDay = @json($salesByDay->values());
        const labels = salesByDay.map(d => {
            const parts = d.date.split('-');
            return `${parts[2]}/${parts[1]}`;
        });
        const revenueData = salesByDay.map(d => d.total);
        const profitData = salesByDay.map(d => d.profit);
        const countData = salesByDay.map(d => d.count);

        new Chart(evolutionEl, {
            type: 'line',
            data: {
                labels: labels.length ? labels : ['{{ __('reports.sales_specialized.chart_no_data') }}'],
                datasets: [
                    {
                        label: '{{ __('reports.sales_specialized.th_revenue_mt') }}',
                        data: revenueData.length ? revenueData : [0],
                        borderColor: '{{ $theme["hex"] }}',
                        backgroundColor: '{{ $theme["glow"] }}',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#0f172a',
                        pointBorderColor: '{{ $theme["hex"] }}',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        yAxisID: 'y'
                    },
                    {
                        label: '{{ __('reports.sales_specialized.th_profit_mt') }}',
                        data: profitData.length ? profitData : [0],
                        borderColor: '#14b8a6',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.35,
                        pointBackgroundColor: '#0f172a',
                        pointBorderColor: '#14b8a6',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        yAxisID: 'y'
                    },
                    {
                        label: '{{ __('reports.sales_specialized.chart_qty_sales') }}',
                        data: countData.length ? countData : [0],
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        borderWidth: 1.5,
                        borderDash: [4, 4],
                        tension: 0.35,
                        pointRadius: 2,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: { color: '#94a3b8', font: { size: 10, weight: 'bold' }, boxWidth: 10, boxHeight: 10 }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#94a3b8', font: { size: 10 } }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10 },
                            callback: (val) => val.toLocaleString('pt-MZ') + ' MT'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: '#f59e0b',
                            font: { size: 10 },
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // 2. Gráfico de Métodos de Pagamento
    const paymentEl = document.getElementById('paymentMethodChart');
    if (paymentEl) {
        const salesByMethod = @json($salesByMethod);
        const methodNames = {
            'cash': '{{ __('reports.sales_specialized.js_pm_cash') }}', 'mpesa': '{{ __('reports.sales_specialized.pm_mpesa') }}', 'emola': '{{ __('reports.sales_specialized.pm_emola') }}',
            'card': '{{ __('reports.sales_specialized.pm_card') }}', 'transfer': '{{ __('reports.sales_specialized.pm_transfer') }}', 'credit': '{{ __('reports.sales_specialized.js_pm_credit') }}'
        };
        const methodColors = {
            'cash': '#10b981', 'mpesa': '#f43f5e', 'emola': '#f59e0b',
            'card': '#0ea5e9', 'transfer': '#6366f1', 'credit': '#a855f7'
        };

        const labels = Object.keys(salesByMethod).map(m => methodNames[m] || m);
        const data = Object.values(salesByMethod).map(d => d.total);
        const bgColors = Object.keys(salesByMethod).map(m => methodColors[m] || '#64748b');

        new Chart(paymentEl, {
            type: 'doughnut',
            data: {
                labels: labels.length ? labels : ['{{ __('reports.sales_specialized.chart_no_data') }}'],
                datasets: [{
                    data: data.length ? data : [1],
                    backgroundColor: bgColors.length ? bgColors : ['#334155'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#94a3b8', font: { size: 10, weight: 'bold' }, boxWidth: 10, padding: 12 }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f8fafc',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${Number(ctx.raw).toLocaleString('pt-MZ', { minimumFractionDigits: 2 })} MT`
                        }
                    }
                }
            }
        });
    }
});

function exportToExcel() {
    window.location.href = '{{ route("reports.export") }}?' + new URLSearchParams({
        date_from: '{{ $dateFrom }}',
        date_to: '{{ $dateTo }}',
        report_type: 'sales',
        format: 'excel'
    });
}

function exportToPDF() {
    window.open('{{ route("reports.export") }}?' + new URLSearchParams({
        date_from: '{{ $dateFrom }}',
        date_to: '{{ $dateTo }}',
        report_type: 'sales',
        format: 'pdf'
    }), '_blank');
}
</script>
@endpush
