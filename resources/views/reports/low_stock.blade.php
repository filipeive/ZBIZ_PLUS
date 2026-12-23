@extends('layouts.app')

@section('page-title', __('reports.low_stock.page_title'))
@section('title-icon', 'fa-triangle-exclamation')

@section('content')
<div class="space-y-6">

    {{-- ─── Page Header ─── --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 dark:text-white tracking-tight">{{ __('reports.low_stock.page_title') }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('reports.low_stock.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if(\App\Helpers\PermissionHelper::userCan('view_reports'))
            <a href="{{ route('reports.index') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 transition">
                <i class="fa-solid fa-arrow-left text-[11px]"></i> {{ __('reports.common.reports') }}
            </a>
            @endif
            <button onclick="window.print()"
                    class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 transition">
                <i class="fa-solid fa-print text-[11px]"></i> {{ __('reports.common.print') }}
            </button>
            @if(\App\Helpers\PermissionHelper::userCan('create_products'))
            <a href="{{ route('products.create') }}"
               class="flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
                <i class="fa-solid fa-plus text-[11px]"></i> {{ __('reports.low_stock.new_product') }}
            </a>
            @endif
        </div>
    </div>

    {{-- ─── KPI Summary Cards ─── --}}
    @php
        $outOfStock   = $products->where('stock_quantity', '<=', 0)->count();
        $lowStock     = $products->where('stock_quantity', '>', 0)->count();
        $expiredNow   = $expiringBatches->filter(fn($b) => \Carbon\Carbon::parse($b->expiry_date)->isPast())->count();
        $expiringSoon = $expiringBatches->filter(fn($b) => !$b->expiry_date || !\Carbon\Carbon::parse($b->expiry_date)->isPast())->count();
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-ban text-lg"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-800 dark:text-white">{{ $outOfStock }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-0.5">{{ __('reports.low_stock.esgotados') }}</div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-800 dark:text-white">{{ $lowStock }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-0.5">{{ __('reports.low_stock.low_stock') }}</div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-red-100 dark:bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-skull-crossbones text-lg"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-800 dark:text-white">{{ $expiredNow }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-0.5">{{ __('reports.low_stock.expired_lots_kpi') }}</div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-orange-100 dark:bg-orange-500/10 text-orange-600 dark:text-orange-400 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-hourglass-half text-lg"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-800 dark:text-white">{{ $expiringSoon }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-0.5">{{ __('reports.low_stock.expiring_90d') }}</div>
            </div>
        </div>
    </div>

    {{-- ─── Tabs ─── --}}
    <div x-data="{ tab: 'stock' }">
        <div class="flex gap-1 border-b border-slate-200 dark:border-slate-800 mb-6">
            <button @click="tab = 'stock'"
                    :class="tab === 'stock' ? 'border-b-2 border-emerald-600 text-emerald-700 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm transition">
                <i class="fa-solid fa-box-open text-xs"></i>
                {{ __('reports.low_stock.low_stock') }}
                @if($products->count() > 0)
                <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400 text-[10px] font-black">{{ $products->count() }}</span>
                @endif
            </button>
            <button @click="tab = 'expiry'"
                    :class="tab === 'expiry' ? 'border-b-2 border-rose-600 text-rose-700 dark:text-rose-400 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm transition">
                <i class="fa-solid fa-calendar-xmark text-xs"></i>
                {{ __('reports.low_stock.tab_expiring') }}
                @if($expiringBatches->count() > 0)
                <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-400 text-[10px] font-black">{{ $expiringBatches->count() }}</span>
                @endif
            </button>
        </div>

        {{-- ──────── TAB: STOCK BAIXO ──────── --}}
        <div x-show="tab === 'stock'" x-cloak>
            @if($products->isEmpty())
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-16 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-100 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-circle-check text-3xl"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-700 dark:text-white mb-1">{{ __('reports.low_stock.all_ok') }}</h3>
                    <p class="text-sm text-slate-400">{{ __('reports.low_stock.no_low_stock') }}</p>
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700 dark:text-white">{{ __('reports.low_stock.products_critical', ['count' => $products->count()]) }}</span>
                        <a href="{{ route('products.index', ['stock_status' => 'low']) }}" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold hover:underline">{{ __('reports.low_stock.view_all') }}</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/50 text-[11px] uppercase text-slate-400 dark:text-slate-500 tracking-wider font-bold">
                                    <th class="px-5 py-3 text-left">{{ __('reports.common.product') }}</th>
                                    <th class="px-4 py-3 text-left">{{ __('reports.common.category') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.stock_current') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.minimum') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.status') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('reports.common.value_inventory') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($products as $product)
                                @php
                                    $isOut = $product->stock_quantity <= 0;
                                    $deficit = max(0, $product->min_stock_level - $product->stock_quantity);
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-slate-800 dark:text-white text-xs">{{ $product->name }}</div>
                                        @if($product->barcode)
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $product->barcode }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $product->category?->name ?? '—' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold {{ $isOut ? 'bg-rose-100 dark:bg-rose-500/10 text-rose-700 dark:text-rose-400' : 'bg-amber-100 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400' }}">
                                            {{ format_qty($product->stock_quantity) }} {{ $product->unit }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $product->min_stock_level }} {{ $product->unit }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        @if($isOut)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-600 text-white">
                                                <i class="fa-solid fa-circle-xmark text-[9px]"></i> {{ __('reports.low_stock.out_of_stock_badge') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-amber-100 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400">
                                                <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> {{ __('reports.low_stock.low_badge') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ number_format($product->stock_quantity * ($product->purchase_price ?? 0), 2, ',', '.') }} MT
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('products.show', $product) }}"
                                               class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-blue-100 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 flex items-center justify-center transition"
                                               title="{{ __('reports.common.view_details') }}">
                                                <i class="fa-solid fa-eye text-[10px]"></i>
                                            </a>
                                            @if(\App\Helpers\PermissionHelper::userCan('edit_products'))
                                            <a href="{{ route('products.edit', $product) }}"
                                               class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-amber-100 dark:hover:bg-amber-500/10 hover:text-amber-600 dark:hover:text-amber-400 flex items-center justify-center transition"
                                               title="{{ __('reports.common.edit') }}">
                                                <i class="fa-solid fa-pen text-[10px]"></i>
                                            </a>
                                            @endif
                                            @if(\App\Helpers\PermissionHelper::userCan('create_stock_movements') || \App\Helpers\PermissionHelper::userCan('adjust_stock'))
                                            <a href="{{ route('stock-movements.create', ['product_id' => $product->id]) }}"
                                               class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-200 dark:hover:bg-emerald-500/20 flex items-center justify-center transition"
                                               title="{{ __('reports.low_stock.stock_entry') }}">
                                                <i class="fa-solid fa-plus text-[10px]"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Deficit Alert --}}
                @php $totalDeficit = $products->sum(fn($p) => max(0, $p->min_stock_level - $p->stock_quantity)); @endphp
                @if($totalDeficit > 0)
                <div class="mt-4 p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20 flex items-start gap-3">
                    <i class="fa-solid fa-lightbulb text-amber-500 mt-0.5 flex-shrink-0"></i>
                    <div class="text-xs text-amber-700 dark:text-amber-300">
                        <strong>{{ __('reports.low_stock.recommended_action') }}</strong> {{ __('reports.low_stock.deficit_prefix') }} <strong>{{ number_format($totalDeficit) }} {{ __('reports.common.units') }}</strong> {{ __('reports.low_stock.deficit_suffix') }}
                        @if(\App\Helpers\PermissionHelper::userCan('create_orders'))
                        <a href="{{ route('orders.create') }}" class="ml-2 font-bold underline">{{ __('reports.low_stock.create_order') }}</a>
                        @endif
                    </div>
                </div>
                @endif
            @endif
        </div>

        {{-- ──────── TAB: PRESTES A EXPIRAR ──────── --}}
        <div x-show="tab === 'expiry'" x-cloak>
            @if($expiringBatches->isEmpty())
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-16 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-100 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-circle-check text-3xl"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-700 dark:text-white mb-1">{{ __('reports.low_stock.no_expiry_alerts') }}</h3>
                    <p class="text-sm text-slate-400">{{ __('reports.low_stock.no_lots_expiring') }}</p>
                </div>
            @else
                {{-- Urgency banner for expired --}}
                @if($expiredNow > 0)
                <div class="mb-4 p-4 rounded-2xl bg-rose-50 dark:bg-rose-500/5 border border-rose-300 dark:border-rose-500/30 flex items-start gap-3">
                    <i class="fa-solid fa-skull-crossbones text-rose-600 dark:text-rose-400 text-base mt-0.5 flex-shrink-0"></i>
                    <div>
                        <div class="text-sm font-black text-rose-700 dark:text-rose-300">{{ __('reports.low_stock.expired_lots', ['count' => $expiredNow]) }}</div>
                        <div class="text-xs text-rose-500 dark:text-rose-400 mt-0.5">{{ __('reports.low_stock.expired_warning') }}</div>
                    </div>
                </div>
                @endif

                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700 dark:text-white">{{ __('reports.low_stock.lots_to_monitor', ['count' => $expiringBatches->count()]) }}</span>
                        <div class="flex items-center gap-3 text-[11px]">
                            <span class="flex items-center gap-1 text-rose-600 dark:text-rose-400"><span class="w-2 h-2 rounded-full bg-rose-500"></span>{{ __('reports.low_stock.expired') }}</span>
                            <span class="flex items-center gap-1 text-orange-600 dark:text-orange-400"><span class="w-2 h-2 rounded-full bg-orange-500"></span>{{ __('reports.low_stock.under_30d') }}</span>
                            <span class="flex items-center gap-1 text-amber-600 dark:text-amber-400"><span class="w-2 h-2 rounded-full bg-amber-500"></span>{{ __('reports.low_stock.under_90d') }}</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/50 text-[11px] uppercase text-slate-400 dark:text-slate-500 tracking-wider font-bold">
                                    <th class="px-5 py-3 text-left">{{ __('reports.common.product') }}</th>
                                    <th class="px-4 py-3 text-left">{{ __('reports.low_stock.batch_ref') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.quantity') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.low_stock.expiry_date') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.low_stock.urgency') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('reports.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($expiringBatches as $batch)
                                @php
                                    $expiry = \Carbon\Carbon::parse($batch->expiry_date)->startOfDay();
                                    $today = now()->startOfDay();
                                    $daysLeft = (int) $today->diffInDays($expiry, false);
                                    $isExpired = $daysLeft < 0;
                                    $isToday = $daysLeft === 0;
                                    $isUrgent  = !$isExpired && $daysLeft <= 30;
                                    $isSoon    = !$isExpired && !$isUrgent && $daysLeft <= 90;
                                    $rowClass  = $isExpired ? 'bg-rose-50/50 dark:bg-rose-500/5' : ($isUrgent ? 'bg-orange-50/50 dark:bg-orange-500/5' : '');
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition {{ $rowClass }}">
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-slate-800 dark:text-white text-xs">{{ $batch->product?->name ?? '—' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $batch->product?->category?->name ?? '' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $batch->batch_number ?? 'S/N' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ format_qty($batch->quantity) }} {{ $product->unit ?? 'un' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="text-xs font-mono {{ $isExpired ? 'text-rose-600 dark:text-rose-400 font-black' : ($isToday ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-slate-600 dark:text-slate-300') }}">
                                            {{ $expiry->format('d/m/Y') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        @if($isExpired)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-600 text-white">
                                                <i class="fa-solid fa-skull-crossbones text-[9px]"></i> {{ __('reports.low_stock.expired') }}
                                            </span>
                                        @elseif($isToday)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-500/30">
                                                <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> {{ __('reports.low_stock.expires_today') }}
                                            </span>
                                        @elseif($isUrgent)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-orange-100 dark:bg-orange-500/10 text-orange-700 dark:text-orange-400">
                                                <i class="fa-solid fa-fire text-[9px]"></i> {{ $daysLeft }}{{ __('reports.low_stock.days_left') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400">
                                                <i class="fa-solid fa-hourglass-half text-[9px]"></i> {{ $daysLeft }}{{ __('reports.low_stock.days_left') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('products.show', $batch->product_id) }}"
                                               class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-blue-100 hover:text-blue-600 flex items-center justify-center transition"
                                               title="{{ __('reports.low_stock.view_product') }}">
                                                <i class="fa-solid fa-eye text-[10px]"></i>
                                            </a>
                                            @if($isExpired && (\App\Helpers\PermissionHelper::userCan('create_stock_movements') || \App\Helpers\PermissionHelper::userCan('manage_stock') || \App\Helpers\PermissionHelper::userCan('adjust_stock')))
                                            <a href="{{ route('stock-movements.create', ['product_id' => $batch->product_id, 'type' => 'out', 'reason' => 'expired']) }}"
                                               class="w-7 h-7 rounded-lg bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-200 flex items-center justify-center transition"
                                               title="{{ __('reports.low_stock.register_expiry_out') }}">
                                                <i class="fa-solid fa-trash-arrow-up text-[10px]"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection