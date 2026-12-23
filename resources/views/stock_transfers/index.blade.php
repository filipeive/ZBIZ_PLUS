@extends('layouts.app')

@section('title', __('stock_transfers.title'))
@section('page-title', __('stock_transfers.title'))
@section('title-icon', 'fa-right-left')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('stock-movements.index') }}">{{ __('nav.items.stock_movements') }}</a></li>
    <li class="breadcrumb-item active">{{ __('stock_transfers.title') }}</li>
@endsection

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[.16em] text-slate-500">{{ __('nav.sections.catalog_stock') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('stock_transfers.title') }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.subtitle') }}</p>
            </div>
            <a href="{{ route('stock-transfers.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                {{ __('stock_transfers.new') }}
            </a>
        </header>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @if($transfers->isEmpty())
                <div class="flex flex-col items-center px-6 py-16 text-center">
                    <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                        <i class="fa-solid fa-right-left text-xl" aria-hidden="true"></i>
                    </span>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('stock_transfers.empty_title') }}</h2>
                    <p class="mt-1 max-w-md text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.empty_body') }}</p>
                    <a href="{{ route('stock-transfers.create') }}" class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>{{ __('stock_transfers.create_first') }}
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-800">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.date') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.product') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.from_branch') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.to_branch') }}</th>
                                <th scope="col" class="px-5 py-3 text-right">{{ __('stock_transfers.quantity') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.user') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('stock_transfers.status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($transfers as $transfer)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $transfer->transfer_date?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $transfer->product?->name ?? '—' }}</p>
                                        @if($transfer->product?->sku)<p class="mt-0.5 text-xs text-slate-500">{{ $transfer->product->sku }}</p>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 dark:text-slate-300">{{ $transfer->fromBranch?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 dark:text-slate-300">{{ $transfer->toBranch?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ number_format((float) $transfer->quantity, 3, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $transfer->user?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4"><span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">{{ __('stock_transfers.completed') }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($transfers->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-800">{{ $transfers->links() }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
