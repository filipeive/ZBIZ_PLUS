@extends('layouts.app')

@section('title', __('products.kardex.title', ['name' => $product->name]))
@section('page-title', __('products.kardex.page_title'))

@php
    $theme = tenant_theme();
    $isPharmacy = current_tenant()?->isPharmacy() ?? false;
@endphp

@section('content')
<div class="max-w-full mx-auto space-y-5"
     x-data="{
         showStats: localStorage.getItem('zb_kardex_stats_open') !== 'false',
         toggleStats() {
             this.showStats = !this.showStats;
             localStorage.setItem('zb_kardex_stats_open', this.showStats);
         }
     }">

    {{-- Page Header --}}
    <x-ui.page-header
        :title="__('products.kardex.header_title', ['name' => $product->name])"
        subtitle="{{ __('products.kardex.subtitle') }}"
        icon="fa-solid fa-timeline"
        :badge="$product->category?->name ?? __('products.index.category_fallback')"
    >
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-800 transition shadow-sm">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ __('products.report.catalog') }}</span>
        </a>

        <a href="{{ route('products.show', $product->id) }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-800 transition shadow-sm">
            <i class="fa-solid fa-eye text-sky-500"></i>
            <span>{{ __('products.kardex.datasheet') }}</span>
        </a>

        <button type="button"
                @click="toggleStats()"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition shadow-sm"
                :title="showStats ? '{{ __('products.index.hide_metrics_title') }}' : '{{ __('products.index.show_metrics_title') }}'">
            <i class="fa-solid text-sky-500" :class="showStats ? 'fa-eye-slash' : 'fa-chart-simple'"></i>
            <span x-text="showStats ? '{{ __('products.index.hide_metrics') }}' : '{{ __('products.index.show_metrics') }}'"></span>
            <i class="fa-solid fa-chevron-up text-[10px] text-slate-400 transition-transform duration-200" :class="!showStats && 'rotate-180'"></i>
        </button>

        <button type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-2 px-3.5 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-800 transition shadow-sm">
            <i class="fa-solid fa-print text-amber-500"></i>
            <span>{{ __('products.kardex.print') }}</span>
        </button>

        @if(auth()->user()->isAdmin() || auth()->user()->isManager() || auth()->user()->isStockManager())
            <a href="{{ route('products.edit', $product->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-sm shadow-emerald-500/20 transition">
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
         class="grid grid-cols-2 md:grid-cols-5 gap-4">
        
        <x-ui.stat-card
            :title="__('products.kardex.stat_initial')"
            :value="$initialBalance . ' ' . ($product->unit ?? 'un')"
            :subtitle="$dateFrom ? __('products.kardex.before') . ' ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : __('products.kardex.ops_start')"
            icon="fa-solid fa-clock-rotate-left"
            color="slate"
        />

        <x-ui.stat-card
            :title="__('products.kardex.stat_in')"
            :value="'+' . $totalIn . ' ' . ($product->unit ?? 'un')"
            :subtitle="__('products.kardex.in_sub')"
            icon="fa-solid fa-arrow-down"
            color="emerald"
        />

        <x-ui.stat-card
            :title="__('products.kardex.stat_out')"
            :value="'-' . $totalOut . ' ' . ($product->unit ?? 'un')"
            :subtitle="__('products.kardex.out_sub')"
            icon="fa-solid fa-arrow-up"
            color="rose"
        />

        <x-ui.stat-card
            :title="__('products.kardex.stat_adjust')"
            :value="($totalAdjustments > 0 ? '+' : '') . $totalAdjustments . ' ' . ($product->unit ?? 'un')"
            :subtitle="__('products.kardex.adjust_sub')"
            icon="fa-solid fa-arrows-rotate"
            :color="$totalAdjustments < 0 ? 'rose' : ($totalAdjustments > 0 ? 'emerald' : 'amber')"
        />

        <x-ui.stat-card
            :title="__('products.kardex.stat_period')"
            :value="$runningBalance . ' ' . ($product->unit ?? 'un')"
            :subtitle="__('products.kardex.current_stock_prefix') . ' ' . $currentStock . ' ' . ($product->unit ?? 'un')"
            icon="fa-solid fa-calculator"
            color="sky"
        />
    </div>

    {{-- Compact 1-Line Summary Bar when Collapsed --}}
    <div x-show="!showStats" x-cloak
         class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-clock-rotate-left text-slate-400"></i>
                {{ __('products.kardex.sum_initial') }} <strong class="font-mono font-bold text-slate-900 dark:text-white">{{ $initialBalance }}</strong>
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-arrow-down text-emerald-500"></i>
                {{ __('products.kardex.sum_in') }} <strong class="font-mono font-bold text-emerald-600 dark:text-emerald-400">+{{ $totalIn }}</strong>
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-arrow-up text-rose-500"></i>
                {{ __('products.kardex.sum_out') }} <strong class="font-mono font-bold text-rose-600 dark:text-rose-400">-{{ $totalOut }}</strong>
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <i class="fa-solid fa-calculator text-sky-500"></i>
                {{ __('products.kardex.sum_balance') }} <strong class="font-mono font-bold text-sky-600 dark:text-sky-400">{{ $runningBalance }} {{ $product->unit ?? 'un' }}</strong>
            </span>
        </div>
        <button type="button" @click="toggleStats()" class="text-[11px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
            {{ __('products.index.expand_metrics') }}
        </button>
    </div>

    {{-- Product Meta & Filter Bar --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-xl text-sky-600 dark:text-sky-400 overflow-hidden shrink-0">
                    @if($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        <i class="{{ $product->display_icon }}"></i>
                    @endif
                </div>
                <div>
                    <h2 class="text-lg font-black font-heading text-slate-900 dark:text-white">{{ $product->name }}</h2>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-3">
                        <span>{{ __('products.kardex.code_label') }} <strong class="text-slate-800 dark:text-slate-200 font-mono">{{ $product->barcode ?? __('products.kardex.no_code') }}</strong></span>
                        <span>{{ __('products.show.sku_label') }} <strong class="text-slate-800 dark:text-slate-200 font-mono">{{ $product->sku ?? ('PRD-' . $product->id) }}</strong></span>
                        <span>{{ __('products.kardex.sell_price_label') }} <strong class="text-emerald-600 dark:text-emerald-400 font-mono">{{ number_format($product->selling_price, 2, ',', '.') }} MT</strong></span>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800 rounded-xl p-3.5 text-center md:text-right min-w-[190px]">
                <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">{{ __('products.kardex.physical_stock') }}</span>
                <span class="text-2xl font-black font-mono text-slate-900 dark:text-white block mt-0.5">
                    {{ $currentStock }} <span class="text-xs text-slate-400 font-sans">{{ $product->unit ?? 'un' }}</span>
                </span>
                <span class="text-[10px] text-slate-500 block mt-0.5">
                    {{ __('products.kardex.min_level') }} {{ $product->min_stock_level ?? 0 }} un
                </span>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('products.stock-history', $product->id) }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">{{ __('products.kardex.period_quick') }}</label>
                    <select name="period" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="30_days" @selected($periodPreset === '30_days')>{{ __('products.kardex.period_30') }}</option>
                        <option value="this_month" @selected($periodPreset === 'this_month')>{{ __('products.kardex.period_month') }}</option>
                        <option value="this_year" @selected($periodPreset === 'this_year')>{{ __('products.kardex.period_year') }}</option>
                        <option value="all" @selected($periodPreset === 'all')>{{ __('products.kardex.period_all') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">{{ __('products.kardex.date_from') }}</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">{{ __('products.kardex.date_to') }}</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                @if($branches->count() > 1)
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">{{ __('products.kardex.branch') }}</label>
                        <select name="branch_id" class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 {{ $theme['ring'] }} outline-none">
                            <option value="">{{ __('products.kardex.all_branches') }}</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected($selectedBranchId == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">{{ __('products.kardex.movement_type') }}</label>
                        <select name="movement_type" class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 {{ $theme['ring'] }} outline-none">
                            <option value="">{{ __('products.report.all_types') }}</option>
                            <option value="in" @selected(request('movement_type') === 'in')>{{ __('products.kardex.stat_in') }}</option>
                            <option value="out" @selected(request('movement_type') === 'out')>{{ __('products.kardex.stat_out') }}</option>
                            <option value="adjustment" @selected(request('movement_type') === 'adjustment')>{{ __('products.kardex.type_adjust') }}</option>
                        </select>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 h-10 px-4 rounded-xl bg-slate-900 dark:bg-sky-600 hover:bg-slate-800 dark:hover:bg-sky-500 text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-filter"></i>
                        <span>{{ __('products.index.filter') }}</span>
                    </button>
                    <a href="{{ route('products.stock-history', $product->id) }}" class="h-10 px-3.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs font-bold transition flex items-center justify-center" title="{{ __('products.index.clear_filters') }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>

            </div>
        </form>

    </div>

    {{-- Lotes Farmacêuticos (FEFO) se existirem --}}
    @if($batches->count() > 0)
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check text-emerald-500"></i>
                        <span>{{ __('products.kardex.batches_title') }}</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('products.kardex.batches_sub') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-500/20">
                    {{ $batches->count() }} {{ $batches->count() === 1 ? __('products.kardex.batch_singular') : __('products.kardex.batch_plural') }}
                </span>
            </div>

            <x-ui.table>
                <thead>
                    <tr class="bg-slate-50/80 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                        <th class="p-3.5">{{ __('products.kardex.th_batch') }}</th>
                        <th class="p-3.5">{{ __('products.kardex.th_manufacture') }}</th>
                        <th class="p-3.5">{{ __('products.kardex.th_expiry') }}</th>
                        <th class="p-3.5 text-center">{{ __('products.kardex.th_fefo') }}</th>
                        <th class="p-3.5 text-right">{{ __('products.kardex.th_qty_stock') }}</th>
                        <th class="p-3.5 text-right">{{ __('products.kardex.th_cost') }}</th>
                        @if($branches->count() > 1)
                            <th class="p-3.5">{{ __('products.kardex.th_branch') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @foreach($batches as $batch)
                        @php
                            $expiry = $batch->expiry_date ? \Carbon\Carbon::parse($batch->expiry_date)->startOfDay() : null;
                            $today = now()->startOfDay();
                            $daysLeft = $expiry ? (int) $today->diffInDays($expiry, false) : 999;
                            $isExpired = $expiry ? $daysLeft < 0 : false;
                            $isToday = $expiry ? $daysLeft === 0 : false;
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="p-3.5 font-mono font-bold text-slate-900 dark:text-white">
                                {{ $batch->batch_number }}
                                @if($batch->notes)
                                    <span class="block text-[10px] font-normal text-slate-400">{{ $batch->notes }}</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-slate-500 dark:text-slate-400 font-mono">
                                {{ $batch->manufacture_date ? $batch->manufacture_date->format('d/m/Y') : __('products.show.nd') }}
                            </td>
                            <td class="p-3.5 font-mono font-bold {{ $isExpired ? 'text-rose-600 dark:text-rose-400' : ($isToday ? 'text-rose-600 dark:text-rose-400' : ($daysLeft <= 30 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-slate-200')) }}">
                                {{ $batch->expiry_date ? $batch->expiry_date->format('d/m/Y') : __('products.show.nd') }}
                            </td>
                            <td class="p-3.5 text-center">
                                @if($isExpired)
                                    <x-ui.badge variant="danger" size="sm">
                                        <i class="fa-solid fa-triangle-exclamation"></i> {{ __('products.kardex.expired') }}
                                    </x-ui.badge>
                                @elseif($isToday)
                                    <x-ui.badge variant="danger" size="sm">
                                        <i class="fa-solid fa-triangle-exclamation"></i> {{ __('products.kardex.expires_today') }}
                                    </x-ui.badge>
                                @elseif($daysLeft <= 30)
                                    <x-ui.badge variant="warning" size="sm">
                                        <i class="fa-solid fa-clock"></i> {{ __('products.kardex.expires_in') }} {{ $daysLeft }}d
                                    </x-ui.badge>
                                @elseif($daysLeft <= 90)
                                    <x-ui.badge variant="info" size="sm">
                                        <i class="fa-solid fa-circle-check"></i> {{ $daysLeft }} {{ __('products.show.days') }}
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="success" size="sm">
                                        <i class="fa-solid fa-check"></i> {{ __('products.kardex.valid') }}
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="p-3.5 text-right font-mono font-black text-sm {{ $batch->quantity <= 0 ? 'text-slate-400' : 'text-slate-900 dark:text-white' }}">
                                {{ format_qty($batch->quantity) }} <span class="text-xs text-slate-400 font-normal">{{ $product->unit ?? 'un' }}</span>
                            </td>
                            <td class="p-3.5 text-right font-mono text-slate-700 dark:text-slate-300">
                                {{ number_format($batch->cost_price, 2, ',', '.') }} MT
                            </td>
                            @if($branches->count() > 1)
                                <td class="p-3.5 text-slate-500">
                                    {{ $batch->branch?->name ?? __('products.index.category_fallback') }}
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        </div>
    @endif

    {{-- Extrato Cronológico do Kardex --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-timeline text-amber-500"></i>
                    <span>{{ __('products.kardex.extract_title') }}</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('products.kardex.extract_sub') }}</p>
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400">
                {{ __('products.kardex.total_records') }} <strong class="text-slate-900 dark:text-white">{{ count($movementsWithBalance) }}</strong>
            </span>
        </div>

        <x-ui.table>
            <thead>
                <tr class="bg-slate-50/80 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] tracking-wider font-bold">
                    <th class="p-3.5">{{ __('products.show.th_datetime') }}</th>
                    <th class="p-3.5">{{ __('products.kardex.movement_type') }}</th>
                    <th class="p-3.5 text-right">{{ __('products.kardex.th_qty_moved') }}</th>
                    <th class="p-3.5 text-right">{{ __('products.kardex.th_balance') }}</th>
                    <th class="p-3.5">{{ __('products.kardex.th_reason') }}</th>
                    <th class="p-3.5">{{ __('products.show.th_operator') }}</th>
                    @if($branches->count() > 1)
                        <th class="p-3.5">{{ __('products.kardex.th_branch') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                @if($dateFrom)
                    <tr class="bg-slate-50/50 dark:bg-slate-950/40 font-semibold text-slate-500 text-xs">
                        <td class="p-3.5 font-mono text-[11px]">{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} 00:00</td>
                        <td class="p-3.5">
                            <x-ui.badge variant="neutral" size="sm">{{ __('products.kardex.prev_balance') }}</x-ui.badge>
                        </td>
                        <td class="p-3.5 text-right font-mono text-slate-400">—</td>
                        <td class="p-3.5 text-right font-mono font-bold text-slate-900 dark:text-white">{{ $initialBalance }} {{ $product->unit ?? 'un' }}</td>
                        <td class="p-3.5 italic text-slate-400" colspan="{{ $branches->count() > 1 ? 3 : 2 }}">{{ __('products.kardex.prev_position') }}</td>
                    </tr>
                @endif

                @forelse($movementsWithBalance as $item)
                    @php
                        $m = $item['movement'];
                        $running = $item['running_balance'];
                        $isEntry = $m->movement_type === 'in';
                        $isExit  = $m->movement_type === 'out';
                        $badgeVariant = $isEntry ? 'success' : ($isExit ? 'danger' : 'warning');
                        $typeLabel    = $isEntry ? __('products.kardex.type_entry') : ($isExit ? __('products.kardex.type_exit') : __('products.kardex.type_adjustment'));
                        $typeIcon     = $isEntry ? 'fa-arrow-down' : ($isExit ? 'fa-arrow-up' : 'fa-arrows-rotate');
                    @endphp
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                        <td class="p-3.5 font-mono text-slate-600 dark:text-slate-300 text-xs">
                            {{ $m->movement_date ? $m->movement_date->format('d/m/Y') : ($m->created_at ? $m->created_at->format('d/m/Y') : __('products.show.nd')) }}
                            <span class="text-slate-400 block text-[10px]">{{ $m->created_at ? $m->created_at->format('H:i') : '' }}</span>
                        </td>
                        <td class="p-3.5">
                            <x-ui.badge :variant="$badgeVariant" size="sm">
                                <i class="fa-solid {{ $typeIcon }} text-[9px]"></i>
                                <span>{{ $typeLabel }}</span>
                            </x-ui.badge>
                        </td>
                        <td class="p-3.5 text-right font-mono font-black text-sm {{ $isExit ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                            {{ $isExit ? '-' : '+' }}{{ abs($m->quantity) }}
                        </td>
                        <td class="p-3.5 text-right font-mono font-black text-sm text-sky-600 dark:text-sky-400">
                            {{ $running }} <span class="text-[10px] text-slate-400 font-normal">{{ $product->unit ?? 'un' }}</span>
                        </td>
                        <td class="p-3.5 text-slate-700 dark:text-slate-300">
                            {{ $m->reason ?? __('products.show.mov_regular') }}
                            @if($m->reference_id)
                                <span class="text-slate-400 text-[10px] block font-mono">{{ __('products.kardex.ref') }} #{{ $m->reference_id }}</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-slate-600 dark:text-slate-400">
                            {{ $m->user?->name ?? __('products.show.system') }}
                        </td>
                        @if($branches->count() > 1)
                            <td class="p-3.5 text-slate-500">
                                {{ $m->branch?->name ?? __('products.kardex.branch_main') }}
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $branches->count() > 1 ? 7 : 6 }}" class="py-12 text-center text-slate-500">
                            <i class="fa-solid fa-boxes-stacked text-3xl mb-2 text-slate-400"></i>
                            <p class="text-sm font-medium">{{ __('products.kardex.empty') }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>

</div>
@endsection
