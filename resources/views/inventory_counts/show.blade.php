@extends('layouts.app')

@section('title', $count->count_number)
@section('page-title', __('inventory_counts.title') . ' · ' . $count->count_number)

@section('content')
@php
    $isDraft = $count->status === 'draft';
    $badgeClass = match($count->status) {
        'draft'   => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/30',
        'applied' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30',
        default   => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30',
    };
    $statusLabel = match($count->status) {
        'draft'   => __('inventory_counts.status_draft'),
        'applied' => __('inventory_counts.status_applied'),
        default   => __('inventory_counts.status_cancelled'),
    };
@endphp
<div class="mx-auto max-w-6xl space-y-6" x-data="{ filter: '' }">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('inventory-counts.index') }}"
               class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>{{ __('inventory_counts.back') }}
            </a>
            <div class="mt-2 flex items-center gap-3 flex-wrap">
                <h1 class="font-mono text-2xl font-bold text-slate-900 dark:text-white">{{ $count->count_number }}</h1>
                <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-bold {{ $badgeClass }}">{{ $statusLabel }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ $count->branch?->name ?? '—' }} · {{ $count->count_date?->format('d/m/Y') }}
                @if($count->approvedBy)
                    · {{ __('inventory_counts.approved_by') }}: {{ $count->approvedBy->name }}
                @endif
            </p>
        </div>

        @if($isDraft)
            <form method="POST" action="{{ route('inventory-counts.cancel', $count) }}" data-confirm="{{ __('inventory_counts.cancel_prompt') }}">
                @csrf
                <button type="submit"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300 cursor-pointer">
                    <i class="fa-solid fa-ban" aria-hidden="true"></i>{{ __('inventory_counts.cancel_btn') }}
                </button>
            </form>
        @endif
    </header>

    <div class="relative max-w-md">
        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
        <input type="text" x-model="filter" placeholder="{{ __('inventory_counts.search_placeholder') }}"
               class="min-h-10 w-full rounded-xl border border-slate-300 bg-white pl-9 pr-3 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
    </div>

    <form method="POST" action="{{ route('inventory-counts.update', $count) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('inventory_counts.col_product') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('inventory_counts.col_system') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('inventory_counts.col_counted') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('inventory_counts.col_diff') }}</th>
                            <th class="px-4 py-3">{{ __('inventory_counts.col_notes') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($count->items as $idx => $item)
                            @php
                                $searchKey = strtolower(($item->product?->name ?? '') . ' ' . ($item->product?->sku ?? ''));
                                $diff = (float) $item->difference;
                                $diffClass = $diff < 0 ? 'text-rose-600 dark:text-rose-400' : ($diff > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400');
                            @endphp
                            <tr x-show="!filter || @js($searchKey).includes(filter.toLowerCase())">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $item->product?->name ?? '—' }}</p>
                                    @if($item->product?->sku)
                                        <p class="font-mono text-[11px] text-slate-500">{{ $item->product->sku }}</p>
                                    @endif
                                    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    {{ number_format((float) $item->system_quantity, 3, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($isDraft)
                                        <input type="number" step="0.001" min="0"
                                               name="items[{{ $idx }}][counted_quantity]"
                                               value="{{ old("items.{$idx}.counted_quantity", $item->counted_quantity !== null ? (float) $item->counted_quantity : '') }}"
                                               class="w-28 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    @else
                                        <span class="font-mono font-bold text-slate-900 dark:text-white">
                                            {{ $item->counted_quantity !== null ? number_format((float) $item->counted_quantity, 3, ',', '.') : '—' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold {{ $diffClass }}">
                                    @if($item->counted_quantity !== null)
                                        {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 3, ',', '.') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($isDraft)
                                        <input type="text" maxlength="300"
                                               name="items[{{ $idx }}][notes]"
                                               value="{{ old("items.{$idx}.notes", $item->notes) }}"
                                               class="w-full min-w-36 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    @else
                                        <span class="text-xs text-slate-600 dark:text-slate-400">{{ $item->notes ?: '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if($isDraft)
            <div class="flex flex-wrap items-center justify-end gap-3">
                <button type="submit"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span>{{ __('inventory_counts.save_draft') }}</span>
                </button>
                <button type="submit"
                        formaction="{{ route('inventory-counts.apply', $count) }}"
                        formmethod="POST"
                        data-confirm="{{ __('inventory_counts.apply_prompt') }}"
                        onclick="this.form.querySelector('input[name=_method]')?.remove();"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 cursor-pointer">
                    <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                    <span>{{ __('inventory_counts.apply_btn') }}</span>
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
