@extends('layouts.app')

@section('title', __('stock_transfers.guide_number') . ' ' . $guideNumber)
@section('page-title', __('stock_transfers.guide_heading'))
@section('title-icon', 'fa-file-lines')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('stock-transfers.index') }}">{{ __('stock_transfers.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $guideNumber }}</li>
@endsection

@section('content')
@php
    $badgeClass = match($status) {
        'pending'   => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/30',
        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30',
        default     => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30',
    };
    $statusLabel = match($status) {
        'pending'   => __('stock_transfers.status_pending'),
        'completed' => __('stock_transfers.status_completed'),
        default     => __('stock_transfers.status_cancelled'),
    };
    $isLegacy = empty($first->guide_number);
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    {{-- Action Bar --}}
    <div class="print:hidden flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('stock-transfers.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>{{ __('stock_transfers.back') }}
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 cursor-pointer">
                <i class="fa-solid fa-print" aria-hidden="true"></i>{{ __('stock_transfers.print_guide') }}
            </button>

            @if($status === 'pending' && !$isLegacy)
                <form method="POST" action="{{ route('stock-transfers.cancel', $routeKey) }}" data-confirm="{{ __('stock_transfers.cancel_guide_prompt') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20 cursor-pointer">
                        <i class="fa-solid fa-ban" aria-hidden="true"></i>{{ __('stock_transfers.cancel_guide') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('stock-transfers.confirm', $routeKey) }}" data-confirm="{{ __('stock_transfers.confirm_receipt_prompt') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-500 cursor-pointer">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ __('stock_transfers.confirm_receipt') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Printable Guide Sheet --}}
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900 print:border-0 print:shadow-none print:p-0">
        <div class="flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-start sm:justify-between dark:border-slate-800">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">{{ __('stock_transfers.guide_heading') }}</p>
                <h1 class="mt-1 font-mono text-2xl font-black text-slate-900 dark:text-white">{{ $guideNumber }}</h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('stock_transfers.date') }}: {{ $first->transfer_date?->format('d/m/Y') }}
                </p>
            </div>
            <span class="inline-flex self-start rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                {{ $statusLabel }}
            </span>
        </div>

        <div class="my-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('stock_transfers.from_branch') }}</span>
                <p class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $first->fromBranch?->name ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('stock_transfers.user') }}: {{ $first->user?->name ?? '—' }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('stock_transfers.to_branch') }}</span>
                <p class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $first->toBranch?->name ?? '—' }}</p>
                @if($first->receivedBy)
                    <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-400">
                        {{ __('stock_transfers.received_by') }}: {{ $first->receivedBy->name }}
                        ({{ $first->received_at?->format('d/m/Y H:i') }})
                    </p>
                @elseif($first->cancelledBy)
                    <p class="mt-1 text-xs text-rose-700 dark:text-rose-400">
                        {{ __('stock_transfers.cancelled_by') }}: {{ $first->cancelledBy->name }}
                        ({{ $first->cancelled_at?->format('d/m/Y H:i') }})
                    </p>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('stock_transfers.product') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('stock_transfers.quantity') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($items as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $item->product?->name ?? '—' }}</p>
                                @if($item->product?->sku)
                                    <p class="font-mono text-xs text-slate-500">{{ $item->product->sku }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-sm font-bold text-slate-900 dark:text-white">
                                {{ number_format((float) $item->quantity, 3, ',', '.') }} {{ $item->product?->unit ?? '' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-950/60">
                    <tr>
                        <th scope="row" class="px-4 py-3 text-xs font-bold uppercase text-slate-600 dark:text-slate-400">{{ __('stock_transfers.total_qty') }}</th>
                        <td class="px-4 py-3 text-right font-mono text-sm font-black text-slate-900 dark:text-white">{{ number_format($totalQty, 3, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($first->notes)
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-300">
                <strong class="block text-[10px] uppercase tracking-wider text-slate-400">{{ __('stock_transfers.notes') }}</strong>
                <p class="mt-1">{{ $first->notes }}</p>
            </div>
        @endif

        {{-- Signature lines for print --}}
        <div class="mt-10 grid grid-cols-1 gap-8 pt-6 sm:grid-cols-2">
            <div class="border-t border-slate-300 pt-2 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                {{ __('stock_transfers.signature_origin') }}
            </div>
            <div class="border-t border-slate-300 pt-2 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                {{ __('stock_transfers.signature_dest') }}
            </div>
        </div>
    </article>
</div>
@endsection
