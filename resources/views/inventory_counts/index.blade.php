@extends('layouts.app')

@section('title', __('inventory_counts.title'))
@section('page-title', __('inventory_counts.title'))
@section('title-icon', 'fa-clipboard-check')

@section('content')
<div class="mx-auto max-w-7xl space-y-6"
     x-data="{
         viewMode: localStorage.getItem('zb_inv_view') || (window.innerWidth < 1024 ? 'grid' : 'table'),
         setView(m) { this.viewMode = m; localStorage.setItem('zb_inv_view', m); }
     }">

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[.16em] text-slate-500 dark:text-slate-400">{{ __('nav.sections.catalog_stock') }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('inventory_counts.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('inventory_counts.subtitle') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-700 dark:bg-slate-900">
                <button type="button" @click="setView('grid')"
                        :class="viewMode === 'grid' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span>{{ __('inventory_counts.view_cards') }}</span>
                </button>
                <button type="button" @click="setView('table')"
                        :class="viewMode === 'table' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-table-list" aria-hidden="true"></i>
                    <span>{{ __('inventory_counts.view_table') }}</span>
                </button>
            </div>

            <a href="{{ route('inventory-counts.create') }}"
               class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>{{ __('inventory_counts.new') }}</span>
            </a>
        </div>
    </header>

    @if($counts->isEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                <i class="fa-solid fa-clipboard-check text-xl" aria-hidden="true"></i>
            </span>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('inventory_counts.empty_title') }}</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-600 dark:text-slate-400">{{ __('inventory_counts.empty_body') }}</p>
            <a href="{{ route('inventory-counts.create') }}"
               class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>{{ __('inventory_counts.create_first') }}
            </a>
        </section>
    @else
        {{-- Grid / Cards View --}}
        <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($counts as $c)
                @php
                    $badgeClass = match($c->status) {
                        'draft'   => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/30',
                        'applied' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30',
                        default   => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30',
                    };
                    $statusLabel = match($c->status) {
                        'draft'   => __('inventory_counts.status_draft'),
                        'applied' => __('inventory_counts.status_applied'),
                        default   => __('inventory_counts.status_cancelled'),
                    };
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('inventory-counts.show', $c) }}" class="font-mono text-sm font-bold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                {{ $c->count_number }}
                            </a>
                            <p class="text-[11px] text-slate-500">{{ $c->count_date?->format('d/m/Y') }}</p>
                        </div>
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="mt-3 text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $c->branch?->name ?? '—' }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('inventory_counts.items') }}: {{ $c->items_count }}</p>
                    <a href="{{ route('inventory-counts.show', $c) }}"
                       class="mt-4 inline-flex w-full items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ __('inventory_counts.open') }}
                    </a>
                </article>
            @endforeach
        </div>

        {{-- Table View --}}
        <section x-show="viewMode === 'table'" x-cloak class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('inventory_counts.count_number') }}</th>
                            <th class="px-5 py-3">{{ __('inventory_counts.branch') }}</th>
                            <th class="px-5 py-3">{{ __('inventory_counts.date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('inventory_counts.items') }}</th>
                            <th class="px-5 py-3">{{ __('inventory_counts.status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('inventory_counts.open') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($counts as $c)
                            @php
                                $badgeClass = match($c->status) {
                                    'draft'   => 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300',
                                    'applied' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300',
                                    default   => 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300',
                                };
                                $statusLabel = match($c->status) {
                                    'draft'   => __('inventory_counts.status_draft'),
                                    'applied' => __('inventory_counts.status_applied'),
                                    default   => __('inventory_counts.status_cancelled'),
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-4 font-mono font-bold text-slate-900 dark:text-white">{{ $c->count_number }}</td>
                                <td class="px-5 py-4 text-slate-700 dark:text-slate-300">{{ $c->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $c->count_date?->format('d/m/Y') }}</td>
                                <td class="px-5 py-4 text-right font-mono text-slate-900 dark:text-white">{{ $c->items_count }}</td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('inventory-counts.show', $c) }}"
                                       class="inline-flex rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        {{ __('inventory_counts.open') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if($counts->hasPages())
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                {{ $counts->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
