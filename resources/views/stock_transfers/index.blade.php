@extends('layouts.app')

@section('title', __('stock_transfers.title'))
@section('page-title', __('stock_transfers.title'))
@section('title-icon', 'fa-right-left')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('stock-movements.index') }}">{{ __('nav.items.stock_movements') }}</a></li>
    <li class="breadcrumb-item active">{{ __('stock_transfers.title') }}</li>
@endsection

@section('content')
<div class="mx-auto max-w-7xl space-y-6"
     x-data="{
         viewMode: localStorage.getItem('zb_transfers_view') || (window.innerWidth < 1024 ? 'grid' : 'table'),
         setView(mode) {
             this.viewMode = mode;
             localStorage.setItem('zb_transfers_view', mode);
         }
     }">

    {{-- Header --}}
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[.16em] text-slate-500 dark:text-slate-400">{{ __('nav.sections.catalog_stock') }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('stock_transfers.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.subtitle') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-700 dark:bg-slate-900">
                <button type="button" @click="setView('grid')"
                        :class="viewMode === 'grid' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span>{{ __('stock_transfers.view_cards') }}</span>
                </button>
                <button type="button" @click="setView('table')"
                        :class="viewMode === 'table' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-table-list" aria-hidden="true"></i>
                    <span>{{ __('stock_transfers.view_table') }}</span>
                </button>
            </div>

            <a href="{{ route('stock-transfers.create') }}"
               class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>{{ __('stock_transfers.new') }}</span>
            </a>
        </div>
    </header>

    {{-- Status Filter Pills --}}
    <div class="flex flex-wrap items-center gap-2">
        @php
            $tabs = [
                'all'       => ['label' => __('stock_transfers.status_all'), 'count' => ($counts['pending'] + $counts['completed'] + $counts['cancelled'])],
                'pending'   => ['label' => __('stock_transfers.stat_pending'), 'count' => $counts['pending']],
                'completed' => ['label' => __('stock_transfers.stat_completed'), 'count' => $counts['completed']],
                'cancelled' => ['label' => __('stock_transfers.stat_cancelled'), 'count' => $counts['cancelled']],
            ];
        @endphp
        @foreach($tabs as $key => $tab)
            <a href="{{ route('stock-transfers.index', $key === 'all' ? [] : ['status' => $key]) }}"
               class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $statusFilter === $key ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $statusFilter === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    @if($guides->isEmpty())
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                    <i class="fa-solid fa-right-left text-xl" aria-hidden="true"></i>
                </span>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('stock_transfers.empty_title') }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.empty_body') }}</p>
                <a href="{{ route('stock-transfers.create') }}"
                   class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>{{ __('stock_transfers.create_first') }}
                </a>
            </div>
        </section>
    @else
        {{-- Grid / Cards View (ideal para telemóvel e tablet) --}}
        <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($guides as $guide)
                @php
                    $badgeClass = match($guide->status) {
                        'pending'   => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/30',
                        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30',
                        default     => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30',
                    };
                    $statusLabel = match($guide->status) {
                        'pending'   => __('stock_transfers.status_pending'),
                        'completed' => __('stock_transfers.status_completed'),
                        default     => __('stock_transfers.status_cancelled'),
                    };
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/50">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('stock-transfers.show', $guide->route_key) }}" class="font-mono text-sm font-bold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                    {{ $guide->guide_number }}
                                </a>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $guide->transfer_date?->format('d/m/Y') }}
                                </p>
                            </div>
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-700 dark:bg-slate-950/60 dark:text-slate-300">
                            <span class="truncate font-semibold">{{ $guide->from_branch?->name ?? '—' }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-slate-400 shrink-0" aria-hidden="true"></i>
                            <span class="truncate font-semibold">{{ $guide->to_branch?->name ?? '—' }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ __('stock_transfers.products') }}</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ __('stock_transfers.items_count', ['count' => $guide->items_count]) }}</span>
                            </div>
                            <div class="text-right">
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ __('stock_transfers.total_qty') }}</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ number_format($guide->total_qty, 3, ',', '.') }}</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('stock_transfers.user') }}: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $guide->user?->name ?? '—' }}</span>
                        </p>
                    </div>

                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <a href="{{ route('stock-transfers.show', $guide->route_key) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                            <span>{{ __('stock_transfers.view_guide') }}</span>
                        </a>

                        @if($guide->status === 'pending' && !$guide->is_legacy)
                            <form method="POST" action="{{ route('stock-transfers.confirm', $guide->route_key) }}" data-confirm="{{ __('stock_transfers.confirm_receipt_prompt') }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500 cursor-pointer">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>{{ __('stock_transfers.confirm_receipt') }}</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Table View (ideal para desktop) --}}
        <section x-show="viewMode === 'table'" x-cloak class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.guide_number') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.date') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.route_label') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.products') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('stock_transfers.total_qty') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.user') }}</th>
                            <th scope="col" class="px-5 py-3">{{ __('stock_transfers.status') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('stock_transfers.view_guide') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($guides as $guide)
                            @php
                                $badgeClass = match($guide->status) {
                                    'pending'   => 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300',
                                    'completed' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300',
                                    default     => 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300',
                                };
                                $statusLabel = match($guide->status) {
                                    'pending'   => __('stock_transfers.status_pending'),
                                    'completed' => __('stock_transfers.status_completed'),
                                    default     => __('stock_transfers.status_cancelled'),
                                };
                            @endphp
                            <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-5 py-4 font-mono text-sm font-bold text-slate-900 dark:text-white">
                                    <a href="{{ route('stock-transfers.show', $guide->route_key) }}" class="hover:text-indigo-600 dark:hover:text-indigo-300">
                                        {{ $guide->guide_number }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $guide->transfer_date?->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 dark:text-slate-300">
                                    {{ $guide->from_branch?->name ?? '—' }}
                                    <i class="fa-solid fa-arrow-right mx-1.5 text-[10px] text-slate-400" aria-hidden="true"></i>
                                    {{ $guide->to_branch?->name ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 dark:text-slate-300">
                                    {{ __('stock_transfers.items_count', ['count' => $guide->items_count]) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ number_format($guide->total_qty, 3, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $guide->user?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('stock-transfers.show', $guide->route_key) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                            {{ __('stock_transfers.view_guide') }}
                                        </a>
                                        @if($guide->status === 'pending' && !$guide->is_legacy)
                                            <form method="POST" action="{{ route('stock-transfers.confirm', $guide->route_key) }}" data-confirm="{{ __('stock_transfers.confirm_receipt_prompt') }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500 cursor-pointer">
                                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                    <span>{{ __('stock_transfers.confirm_receipt') }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if($guides->hasPages())
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                {{ $guides->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
