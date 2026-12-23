@extends('layouts.app')

@section('title', __('sale_returns.title'))
@section('page-title', __('sale_returns.title'))

@section('content')
@php
    $saleLabel = $sale->invoice_number ?: ('#' . str_pad($sale->id, 5, '0', STR_PAD_LEFT));
    $hasReturnable = $returnableItems->contains(fn ($i) => $i->available_qty > 0);
@endphp
<div class="mx-auto max-w-5xl space-y-6"
     x-data="{
         rows: @js($returnableItems->map(fn ($i) => [
             'id' => $i->id,
             'price' => $i->unit_price,
             'max' => $i->available_qty,
             'qty' => 0,
         ])->values()),
         get totalRefund() {
             return this.rows.reduce((sum, r) => sum + (Number(r.qty || 0) * Number(r.price || 0)), 0);
         },
         fmt(v) {
             return new Intl.NumberFormat('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(v || 0));
         }
     }">

    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('sales.show', $sale) }}"
               class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>{{ __('sale_returns.back_to_sale') }}</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('sale_returns.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('sale_returns.subtitle', ['sale' => $saleLabel]) }}</p>
        </div>
    </header>

    @if(!$hasReturnable)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm font-medium text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
            {{ __('sale_returns.all_returned') }}
        </div>
    @else
        <form method="POST" action="{{ route('sales.returns.store', $sale) }}" class="space-y-6">
            @csrf

            @if($errors->any())
                <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200">
                    <p class="font-semibold">{{ __('sale_returns.errors_title') }}</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('sale_returns.col_product') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('sale_returns.col_sold') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('sale_returns.col_returned') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('sale_returns.col_available') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('sale_returns.col_unit_price') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('sale_returns.col_return_qty') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('sale_returns.col_restock') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($returnableItems as $idx => $item)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        {{ $item->product_name }}
                                        <input type="hidden" name="items[{{ $idx }}][sale_item_id]" value="{{ $item->id }}">
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-600 dark:text-slate-400">{{ number_format($item->sold_qty, 3, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-600 dark:text-slate-400">{{ number_format($item->returned_qty, 3, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 dark:text-white">{{ number_format($item->available_qty, 3, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($item->unit_price, 2, ',', '.') }} MT</td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="number"
                                               name="items[{{ $idx }}][quantity]"
                                               step="0.001"
                                               min="0"
                                               max="{{ $item->available_qty }}"
                                               x-model="rows[{{ $idx }}].qty"
                                               @disabled($item->available_qty <= 0)
                                               class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs font-bold text-slate-900 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($item->is_service)
                                            <span class="text-xs text-slate-400">{{ __('sale_returns.service_no_stock') }}</span>
                                        @else
                                            <input type="hidden" name="items[{{ $idx }}][restock]" value="0">
                                            <input type="checkbox"
                                                   name="items[{{ $idx }}][restock]"
                                                   value="1"
                                                   checked
                                                   @disabled($item->available_qty <= 0)
                                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-700">
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <label for="refund_method" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('sale_returns.refund_method') }}</label>
                    <select id="refund_method" name="refund_method" required
                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                        <option value="cash">{{ __('sale_returns.method_cash') }}</option>
                        <option value="mpesa">{{ __('sale_returns.method_mpesa') }}</option>
                        <option value="emola">{{ __('sale_returns.method_emola') }}</option>
                        <option value="card">{{ __('sale_returns.method_card') }}</option>
                        <option value="transfer">{{ __('sale_returns.method_transfer') }}</option>
                        <option value="store_credit">{{ __('sale_returns.method_store_credit') }}</option>
                    </select>
                </div>

                <div>
                    <label for="reason" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('sale_returns.reason') }}</label>
                    <input type="text" id="reason" name="reason" required maxlength="500"
                           value="{{ old('reason') }}"
                           placeholder="{{ __('sale_returns.reason_placeholder') }}"
                           class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('sale_returns.notes') }}</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="1000"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('notes') }}</textarea>
                </div>

                <div class="sm:col-span-2 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('sale_returns.total_refund') }}</span>
                        <span class="font-mono text-2xl font-black text-rose-600 dark:text-rose-400" x-text="fmt(totalRefund) + ' MT'"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('sales.show', $sale) }}"
                           class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            {{ __('sale_returns.cancel') }}
                        </a>
                        <button type="submit"
                                :disabled="totalRefund <= 0"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-500 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>{{ __('sale_returns.submit') }}</span>
                        </button>
                    </div>
                </div>
            </section>
        </form>
    @endif
</div>
@endsection
