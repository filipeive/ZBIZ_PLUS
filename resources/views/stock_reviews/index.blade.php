@extends('layouts.app')

@section('title', __('stock_reviews.page_title'))
@section('page-title', __('stock_reviews.page_heading'))

@php
    $canResolve = \App\Helpers\PermissionHelper::userCan('adjust_stock');
@endphp

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="__('stock_reviews.header_title')"
        :subtitle="__('stock_reviews.header_subtitle')"
        icon="fa-solid fa-triangle-exclamation"
        :badge="current_branch() ? current_branch()->name : null"
    />

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.stat-card :title="__('stock_reviews.stat_pending_title')" :value="number_format($pendingCount, 0, ',', '.')" :subtitle="__('stock_reviews.stat_pending_subtitle')" icon="fa-solid fa-hourglass-half" color="amber" />
        <x-ui.stat-card :title="__('stock_reviews.stat_units_title')" :value="number_format($pendingUnits, 0, ',', '.') . ' un'" :subtitle="__('stock_reviews.stat_units_subtitle')" icon="fa-solid fa-box-open" color="rose" />
    </div>

    <div class="flex flex-wrap gap-2 text-xs font-bold">
        @foreach(['pending' => __('stock_reviews.filter_pending'), 'resolved' => __('stock_reviews.filter_resolved'), 'all' => __('stock_reviews.filter_all')] as $key => $label)
            <a href="{{ route('stock-reviews.index', ['status' => $key]) }}"
               class="px-3 py-2 rounded-xl border {{ $status === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($reviews->isEmpty())
        <x-ui.empty-state icon="fa-solid fa-circle-check" :title="__('stock_reviews.empty_title')" :description="__('stock_reviews.empty_description')" />
    @else
        <div class="overflow-x-auto rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">{{ __('stock_reviews.col_sale') }}</th>
                        <th class="px-4 py-3">{{ __('stock_reviews.col_product') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('stock_reviews.col_sold') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('stock_reviews.col_deducted') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('stock_reviews.col_shortfall') }}</th>
                        <th class="px-4 py-3">{{ __('stock_reviews.col_status') }}</th>
                        <th class="px-4 py-3">{{ __('stock_reviews.col_resolution') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($reviews as $review)
                    <tr class="align-top" data-stock-review="{{ $review->id }}">
                        <td class="px-4 py-3 font-mono text-xs">{{ $review->id }}</td>
                        <td class="px-4 py-3">
                            @if($review->sale)
                                <a class="font-semibold text-sky-700 hover:underline" href="{{ route('sales.show', $review->sale_id) }}">{{ __('stock_reviews.sale_label') }} #{{ $review->sale_id }}</a>
                                <div class="text-xs text-slate-500">{{ optional($review->sale->sale_date)->format('d/m/Y H:i') }} · {{ $review->seller?->name }}</div>
                            @else
                                <span class="text-slate-400">{{ __('stock_reviews.sale_label') }} #{{ $review->sale_id }} {{ __('stock_reviews.sale_deleted') }}</span>
                            @endif
                            <div class="text-[11px] text-slate-400">Offline {{ $review->offline_id }}</div>
                        </td>
                        <td class="px-4 py-3">
                            {{ $review->product?->name }}
                            @if($review->sold_product_id !== $review->product_id)
                                <div class="text-xs text-slate-500">{{ __('stock_reviews.sold_as') }} {{ $review->soldProduct?->name }}</div>
                            @endif
                            @if($review->batch_shortfall_quantity > 0)
                                <div class="text-xs text-amber-700">{{ __('stock_reviews.batch_shortfall') }} {{ $review->batch_shortfall_quantity }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">{{ $review->quantity_sold }}</td>
                        <td class="px-4 py-3 text-right">{{ $review->quantity_deducted }}</td>
                        <td class="px-4 py-3 text-right font-bold text-rose-700">{{ $review->shortfall_quantity }}</td>
                        <td class="px-4 py-3">
                            @if($review->isPending())
                                <span class="inline-flex px-2 py-1 rounded-lg bg-amber-100 text-amber-800 text-xs font-bold">{{ __('stock_reviews.badge_pending') }}</span>
                            @else
                                <span class="inline-flex px-2 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold">{{ __('stock_reviews.badge_resolved') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 w-72">
                            @if($review->isPending())
                                @if($canResolve)
                                    <form method="POST" action="{{ route('stock-reviews.resolve', $review) }}" class="space-y-2">
                                        @csrf
                                        <select name="resolution" required class="w-full rounded-xl border-slate-200 text-xs">
                                            @foreach($resolutions as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <textarea name="reason" required minlength="5" maxlength="500" rows="2" placeholder="{{ __('stock_reviews.reason_placeholder') }}" class="w-full rounded-xl border-slate-200 text-xs"></textarea>
                                        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">{{ __('stock_reviews.btn_resolve') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-500">{{ __('stock_reviews.requires_permission') }}</span>
                                @endif
                            @else
                                <div class="text-xs">
                                    <div class="font-semibold">{{ $resolutions[$review->resolution] ?? $review->resolution }}</div>
                                    <div class="text-slate-600">“{{ $review->resolution_reason }}”</div>
                                    <div class="text-slate-400">{{ $review->resolver?->name }} · {{ optional($review->resolved_at)->format('d/m/Y H:i') }}</div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
