@extends('layouts.app')

@section('title', __('products.report.title'))
@section('page-title', __('products.report.page_title'))

@php
    $theme = tenant_theme();
    $isPharmacy = current_tenant()?->isPharmacy() ?? false;
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/80 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl backdrop-blur-xl">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <i class="fa-solid fa-chart-pie text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black font-heading text-white">{{ __('products.report.heading') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('products.report.subtitle') }}</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('products.index') }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl flex items-center gap-2 transition">
                <i class="fa-solid fa-arrow-left"></i> {{ __('products.report.catalog') }}
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> {{ __('products.report.print') }}
            </button>
        </div>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        
        <!-- Card 1: Total de Artigos -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('products.report.kpi_total') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-white">
                    {{ $reportStats['total_products'] ?? 0 }} <span class="text-xs text-slate-400 font-normal">{{ __('products.report.suffix_products') }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $reportStats['total_services'] ?? 0 }} {{ __('products.report.services_registered') }}
                </div>
            </div>
        </div>

        <!-- Card 2: Valor Total em Estoque -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('products.report.kpi_value') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-emerald-400 font-mono">
                    {{ number_format($reportStats['total_value'] ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ __('products.report.value_sub') }}
                </div>
            </div>
        </div>

        <!-- Card 3: Artigos em Ruptura / Alerta -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('products.report.kpi_low') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-rose-400">
                    {{ $reportStats['low_stock_count'] ?? 0 }} <span class="text-xs text-slate-400 font-normal">{{ __('products.report.suffix_items') }}</span>
                </div>
                <div class="text-xs text-rose-500/80 mt-1 font-semibold">
                    {{ __('products.report.low_sub') }}
                </div>
            </div>
        </div>

        <!-- Card 4: Categorias Ativas -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl relative overflow-hidden group hover:border-slate-700 transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('products.report.kpi_categories') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-violet-500/10 text-violet-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-tags"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-white">
                    {{ $reportStats['active_categories'] ?? 0 }} <span class="text-xs text-slate-400 font-normal">{{ __('products.report.suffix_families') }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $reportStats['inactive_products'] ?? 0 }} {{ __('products.report.items_inactive') }}
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <form method="GET" action="{{ route('products.report') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('products.report.filter_category') }}</label>
                    <select name="category_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('products.index.all_categories') }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('products.report.filter_type') }}</label>
                    <select name="type" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('products.report.all_types') }}</option>
                        <option value="product" {{ request('type') === 'product' ? 'selected' : '' }}>{{ __('products.index.tab_physical') }}</option>
                        <option value="service" {{ request('type') === 'service' ? 'selected' : '' }}>{{ __('products.report.filter_services') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('products.report.filter_stock') }}</label>
                    <select name="stock_status" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('products.report.all_levels') }}</option>
                        <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>{{ __('products.report.stock_low') }}</option>
                        <option value="normal" {{ request('stock_status') === 'normal' ? 'selected' : '' }}>{{ __('products.report.stock_normal') }}</option>
                        <option value="high" {{ request('stock_status') === 'high' ? 'selected' : '' }}>{{ __('products.report.stock_high') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('products.report.filter_status') }}</label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('products.report.all') }}</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('products.report.active') }}</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('products.report.inactive') }}</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-lg transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i> {{ __('products.index.filter') }}
                    </button>
                    @if(request()->hasAny(['category_id', 'type', 'stock_status', 'status', 'period']))
                        <a href="{{ route('products.report') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs flex items-center justify-center" title="{{ __('products.index.clear_filters') }}">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </div>

            </div>
        </form>
    </div>

    <!-- Products Analytical Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h3 class="text-base font-black font-heading text-white">{{ __('products.report.inventory_title') }} ({{ $products->count() }})</h3>
                <p class="text-xs text-slate-400">{{ __('products.report.inventory_sub') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">{{ __('products.index.col_code') }}</th>
                        <th class="pb-3">{{ __('products.report.th_item') }}</th>
                        <th class="pb-3">{{ __('products.index.col_category') }}</th>
                        <th class="pb-3 text-right">{{ __('products.report.th_purchase') }}</th>
                        <th class="pb-3 text-right">{{ __('products.index.sell_price') }}</th>
                        <th class="pb-3 text-right">{{ __('products.report.th_margin') }}</th>
                        <th class="pb-3 text-center">{{ __('products.index.col_stock') }}</th>
                        <th class="pb-3 text-right">{{ __('products.report.th_total') }}</th>
                        <th class="pb-3 text-right">{{ __('products.index.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse($products as $p)
                        @php
                            $margin = ($p->selling_price > 0 && $p->purchase_price > 0) ? round((($p->selling_price - $p->purchase_price) / $p->selling_price) * 100, 1) : 0;
                            $totalVal = $p->type === 'product' ? ($p->selling_price * $p->stock_quantity) : 0;
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 font-mono text-slate-400 text-[11px]">
                                {{ $p->barcode ?? $p->sku ?? ('PRD-' . $p->id) }}
                            </td>
                            <td class="py-3 font-bold text-white">
                                {{ $p->name }}
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $p->category?->name ?? __('products.index.category_fallback') }}
                                </span>
                            </td>
                            <td class="py-3 text-right font-mono text-slate-400">
                                {{ number_format($p->purchase_price, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right font-mono font-bold text-white">
                                {{ number_format($p->selling_price, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right font-mono font-bold {{ $margin > 20 ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ $margin }}%
                            </td>
                            <td class="py-3 text-center">
                                @if($p->type === 'service')
                                    <span class="text-slate-500 text-[10px]">{{ __('products.index.badge_service') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $p->stock_quantity <= $p->min_stock_level ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-slate-800 text-slate-200' }}">
                                        {{ format_qty($p->stock_quantity) }} {{ $p->unit ?? 'un' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 text-right font-mono font-bold text-white">
                                {{ number_format($totalVal, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('products.show', $p->id) }}" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 transition" title="{{ __('products.report.view_record') }}">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-box-open text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('products.report.empty') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection