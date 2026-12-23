@extends('layouts.app')

@section('title', __('products.show.title', ['name' => $product->name]))
@section('page-title', __('products.show.page_title'))

@php
    $theme = tenant_theme();
    $isPharmacy = current_tenant()?->isPharmacy() ?? false;
    $margin = ($product->selling_price > 0 && $product->purchase_price > 0)
        ? round((($product->selling_price - $product->purchase_price) / $product->selling_price) * 100, 1)
        : 0;
@endphp

@section('content')
<div class="max-w-full mx-auto space-y-5"
     x-data="{
         showStats: localStorage.getItem('zb_products_show_stats_open') !== 'false',
         toggleStats() {
             this.showStats = !this.showStats;
             localStorage.setItem('zb_products_show_stats_open', this.showStats);
         }
     }">

    {{-- Top Page Header --}}
    <x-ui.page-header
        :title="$product->name"
        :subtitle="__('products.show.sku_label') . ' ' . ($product->sku ?? ('PRD-' . $product->id)) . ' • ' . __('products.show.barcode_label') . ' ' . ($product->barcode ?? __('products.show.nd'))"
        :icon="$product->display_icon"
        :badge="$product->category?->name ?? __('products.index.category_fallback')"
    >
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-800 transition shadow-sm">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ __('products.create.back_catalog') }}</span>
        </a>

        <button type="button"
                @click="toggleStats()"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition shadow-sm">
            <i class="fa-solid text-sky-500" :class="showStats ? 'fa-eye-slash' : 'fa-chart-simple'"></i>
            <span x-text="showStats ? '{{ __('products.index.hide_metrics') }}' : '{{ __('products.index.show_metrics') }}'"></span>
            <i class="fa-solid fa-chevron-up text-[10px] text-slate-400 transition-transform duration-200" :class="!showStats && 'rotate-180'"></i>
        </button>

        <a href="{{ route('products.stock-history', $product->id) }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-amber-500/10 hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 font-bold text-xs rounded-xl border border-amber-500/30 transition">
            <i class="fa-solid fa-timeline text-amber-500"></i>
            <span>{{ __('products.show.kardex') }}</span>
        </a>

        @if(auth()->user()->isStockManager() || auth()->user()->isManager() || auth()->user()->isAdmin())
            <a href="{{ route('products.edit', $product->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition shadow-sm shadow-emerald-500/20">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>{{ __('products.index.edit_product_title') }}</span>
            </a>
        @endif
    </x-ui.page-header>

    {{-- Collapsible KPI Stat Cards --}}
    <div x-show="showStats"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card
            :title="__('products.show.stat_sell')"
            :value="number_format($product->selling_price, 2, ',', '.') . ' MT'"
            :subtitle="__('products.show.cost_label') . ' ' . number_format($product->purchase_price, 2, ',', '.') . ' MT'"
            icon="fa-solid fa-tag"
            color="emerald"
        />
        <x-ui.stat-card
            :title="__('products.show.stat_margin')"
            :value="$margin . '%'"
            :subtitle="__('products.show.margin_sub')"
            icon="fa-solid fa-chart-line"
            color="sky"
        />
        <x-ui.stat-card
            :title="__('products.show.stat_stock')"
            :value="$product->type === 'service' ? __('products.index.badge_service') : (format_qty($product->stock_quantity) . ' ' . ($product->unit ?? 'un'))"
            :subtitle="__('products.show.reorder_label') . ' ' . ($product->min_stock_level ?? 0) . ' un'"
            icon="fa-solid fa-boxes-stacked"
            :color="$product->type !== 'service' && $product->stock_quantity <= $product->min_stock_level ? 'rose' : 'teal'"
        />
        <x-ui.stat-card
            :title="__('products.show.stat_status')"
            :value="$product->is_active ? __('products.show.active') : __('products.show.inactive')"
            :subtitle="$product->type === 'service' ? __('products.show.status_service') : __('products.show.status_physical')"
            icon="fa-solid fa-circle-check"
            :color="$product->is_active ? 'emerald' : 'amber'"
        />
    </div>

    {{-- Compact 1-Line Summary Bar when Collapsed --}}
    <div x-show="!showStats" x-cloak
         class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-tag text-emerald-500"></i>
                {{ __('products.show.sum_sell') }} <strong class="font-mono font-bold text-slate-900 dark:text-white">{{ number_format($product->selling_price, 2, ',', '.') }} MT</strong>
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-chart-line text-sky-500"></i>
                {{ __('products.show.sum_margin') }} <strong class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $margin }}%</strong>
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-boxes-stacked text-teal-500"></i>
                {{ __('products.show.sum_stock') }} <strong class="font-mono font-bold text-slate-900 dark:text-white">{{ format_qty($product->stock_quantity) }} {{ $product->unit ?? 'un' }}</strong>
            </span>
        </div>
        <button type="button" @click="toggleStats()" class="text-[11px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
            {{ __('products.index.expand_metrics') }}
        </button>
    </div>

    {{-- Product Details Card --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-7 shadow-sm space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-2xl text-sky-600 dark:text-sky-400 overflow-hidden shrink-0">
                    @if($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        <i class="{{ $product->display_icon }}"></i>
                    @endif
                </div>
                <div>
                    <h2 class="text-xl font-black font-heading text-slate-900 dark:text-white">{{ $product->name }}</h2>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-3">
                        <span>{{ __('products.show.barcode_label') }} <strong class="text-slate-900 dark:text-white font-mono">{{ $product->barcode ?? __('products.show.nd') }}</strong></span>
                        <span>{{ __('products.show.sku_label') }} <strong class="text-slate-900 dark:text-white font-mono">{{ $product->sku ?? ('PRD-' . $product->id) }}</strong></span>
                        <span>{{ __('products.show.type_label') }} <strong class="text-slate-700 dark:text-slate-300">{{ $product->type === 'service' ? __('products.index.badge_service') : __('products.show.type_physical') }}</strong></span>
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($product->description))
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 text-xs">
                <div class="text-slate-500 dark:text-slate-400 font-bold uppercase text-[10px] mb-1">{{ __('products.show.description') }}</div>
                <p class="text-slate-700 dark:text-slate-300 leading-relaxed">{{ $product->description }}</p>
            </div>
        @endif

        @if($isPharmacy || $product->batches()->count() > 0)
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-calendar-check text-emerald-500"></i> {{ __('products.show.batches_title') }}
                </h3>
                <x-ui.table>
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                            <th class="p-3">{{ __('products.show.th_batch') }}</th>
                            <th class="p-3">{{ __('products.show.th_expiry') }}</th>
                            <th class="p-3 text-center">{{ __('products.show.th_days_left') }}</th>
                            <th class="p-3 text-right">{{ __('products.show.th_batch_qty') }}</th>
                            <th class="p-3 text-center">{{ __('products.show.th_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($product->batches()->orderBy('expiry_date', 'asc')->get() as $b)
                            @php
                                $days = $b->days_until_expiry;
                                $isExp = $b->isExpired();
                            @endphp
                            <tr>
                                <td class="p-3 font-mono font-bold text-slate-900 dark:text-white">{{ $b->batch_number }}</td>
                                <td class="p-3 font-mono text-slate-600 dark:text-slate-300">{{ $b->expiry_date ? $b->expiry_date->format('d/m/Y') : __('products.show.nd') }}</td>
                                <td class="p-3 text-center font-mono">
                                    <x-ui.badge :variant="$isExp ? 'danger' : ($days <= 60 ? 'warning' : 'success')" size="sm">
                                        {{ $isExp ? __('products.show.expired') : $days . ' ' . __('products.show.days') }}
                                    </x-ui.badge>
                                </td>
                                <td class="p-3 text-right font-bold text-slate-900 dark:text-white font-mono">{{ format_qty($b->quantity) }} {{ $product->unit ?? 'un' }}</td>
                                <td class="p-3 text-center">
                                    <x-ui.badge :variant="$b->status === 'active' ? 'success' : 'neutral'" size="sm">
                                        {{ $b->status === 'active' ? __('products.show.active') : __('products.show.depleted') }}
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-slate-500">{{ __('products.show.empty_batches') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        @endif

        @if($product->stockMovements()->count() > 0)
            <div class="pt-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-sky-500"></i> {{ __('products.show.movements_title') }}
                </h3>
                <x-ui.table>
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                            <th class="p-3">{{ __('products.show.th_datetime') }}</th>
                            <th class="p-3">{{ __('products.show.th_type') }}</th>
                            <th class="p-3 text-right">{{ __('products.show.th_quantity') }}</th>
                            <th class="p-3">{{ __('products.show.th_reason') }}</th>
                            <th class="p-3">{{ __('products.show.th_operator') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @foreach($product->stockMovements()->latest()->take(5)->get() as $mov)
                            <tr>
                                <td class="p-3 font-mono text-slate-500 dark:text-slate-400 text-[11px]">{{ $mov->created_at ? $mov->created_at->format('d/m/Y H:i') : __('products.show.nd') }}</td>
                                <td class="p-3">
                                    @if($mov->movement_type === 'in')
                                        <x-ui.badge variant="success" size="sm"><i class="fa-solid fa-arrow-down"></i> {{ __('products.show.mov_in') }}</x-ui.badge>
                                    @elseif($mov->movement_type === 'out')
                                        <x-ui.badge variant="danger" size="sm"><i class="fa-solid fa-arrow-up"></i> {{ __('products.show.mov_out') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning" size="sm"><i class="fa-solid fa-arrows-rotate"></i> {{ __('products.show.mov_adjust') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="p-3 text-right font-mono font-bold {{ $mov->movement_type === 'out' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $mov->movement_type === 'out' ? '-' : '+' }}{{ abs($mov->quantity) }}
                                </td>
                                <td class="p-3 text-slate-700 dark:text-slate-300">{{ $mov->reason ?? __('products.show.mov_regular') }}</td>
                                <td class="p-3 text-slate-500 dark:text-slate-400">{{ $mov->user?->name ?? __('products.show.system') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            </div>
        @endif

    </div>

</div>
@endsection
