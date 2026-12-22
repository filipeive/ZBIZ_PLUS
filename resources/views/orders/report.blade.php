@extends('layouts.app')

@section('title', __('orders.report.meta_title'))
@section('page-title', __('orders.report.meta_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/80 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl backdrop-blur-xl">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-400">
                    <i class="fa-solid fa-clipboard-list text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black font-heading text-white">{{ __('orders.report.header') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('orders.report.subtitle') }}</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('orders.index') }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl flex items-center gap-2 transition">
                <i class="fa-solid fa-arrow-left"></i> {{ __('orders.report.orders_link') }}
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> {{ __('orders.report.print_pdf') }}
            </button>
        </div>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        
        <!-- Card 1: Total Pedidos -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('orders.report.kpi_total') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-white">
                    {{ $reportStats['total_orders'] ?? 0 }} <span class="text-xs text-slate-400 font-normal">{{ __('orders.report.orders_word') }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $reportStats['by_status']['completed'] ?? 0 }} {{ __('orders.report.completed_word') }}
                </div>
            </div>
        </div>

        <!-- Card 2: Valor Total Estimado -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('orders.report.kpi_volume') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-emerald-400 font-mono">
                    {{ number_format($reportStats['total_amount'] ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ number_format($reportStats['total_advance'] ?? 0, 2, ',', '.') }} MT {{ __('orders.report.advanced_word') }}
                </div>
            </div>
        </div>

        <!-- Card 3: Saldo a Receber -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('orders.report.kpi_pending') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-amber-400 font-mono">
                    {{ number_format($reportStats['total_pending'] ?? 0, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ __('orders.report.receivable_on_delivery') }}
                </div>
            </div>
        </div>

        <!-- Card 4: Pedidos Atrasados / Alertas -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('orders.report.kpi_overdue') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl sm:text-3xl font-black font-heading text-rose-400">
                    {{ $reportStats['overdue_count'] ?? 0 }} <span class="text-xs text-slate-400 font-normal">{{ __('orders.report.orders_word') }}</span>
                </div>
                <div class="text-xs text-rose-500/80 mt-1 font-semibold">
                    {{ __('orders.report.needs_attention') }}
                </div>
            </div>
        </div>

    </div>

    <!-- Filters Section -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <form method="GET" action="{{ route('orders.report') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('orders.report.filter_status') }}</label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('orders.report.all_statuses') }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('orders.report.st_pending') }}</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>{{ __('orders.report.st_in_progress') }}</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>{{ __('orders.report.st_completed') }}</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>{{ __('orders.report.st_delivered') }}</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('orders.report.st_cancelled') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('orders.edit.priority_label') }}</label>
                    <select name="priority" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                        <option value="">{{ __('orders.report.all_priorities') }}</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_low') }}</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_medium') }}</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_high') }}</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>{{ __('sales.create.modals.prio_urgent') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('orders.report.filter_customer') }}</label>
                    <input type="text" name="customer" value="{{ request('customer') }}" placeholder="{{ __('orders.report.customer_ph') }}"
                           class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('orders.report.date_from') }}</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full px-4 py-2 {{ $theme['btn'] }} text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i> {{ __('orders.report.filter_btn') }}
                    </button>
                    @if(request()->hasAny(['status', 'priority', 'customer', 'date_from', 'date_to']))
                        <a href="{{ route('orders.report') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs flex items-center justify-center" title="{{ __('orders.report.clear_title') }}">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </div>

            </div>
        </form>
    </div>

    <!-- Orders Analytical Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h3 class="text-base font-black font-heading text-white">{{ __('orders.report.listing') }} ({{ $orders->count() }})</h3>
                <p class="text-xs text-slate-400">{{ __('orders.report.listing_subtitle') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">{{ __('orders.report.th_order_num') }}</th>
                        <th class="pb-3">{{ __('orders.report.th_customer') }}</th>
                        <th class="pb-3">{{ __('orders.report.th_date') }}</th>
                        <th class="pb-3">{{ __('orders.report.th_deadline') }}</th>
                        <th class="pb-3 text-center">{{ __('orders.report.th_status') }}</th>
                        <th class="pb-3 text-right">{{ __('orders.complete.total_estimated') }}</th>
                        <th class="pb-3 text-right">{{ __('orders.report.th_advance') }}</th>
                        <th class="pb-3 text-right">{{ __('orders.report.th_balance') }}</th>
                        <th class="pb-3 text-right">{{ __('orders.index.th_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse($orders as $ord)
                        @php
                            $pending = $ord->estimated_amount - $ord->advance_payment;
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 font-mono text-slate-400">
                                #{{ str_pad($ord->id, 5, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="py-3 font-bold text-white">
                                {{ $ord->customer_name ?? $ord->customer?->name ?? __('orders.report.customer_fallback') }}
                            </td>
                            <td class="py-3 text-slate-400 font-mono">
                                {{ $ord->created_at ? $ord->created_at->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 font-mono text-slate-300">
                                {{ $ord->delivery_date ? \Carbon\Carbon::parse($ord->delivery_date)->format('d/m/Y') : __('orders.show.immediate') }}
                            </td>
                            <td class="py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $ord->status === 'completed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($ord->status === 'in_progress' ? 'bg-sky-500/10 text-sky-400 border border-sky-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/30') }}">
                                    {{ $ord->status === 'completed' ? __('orders.report.st_completed') : ($ord->status === 'in_progress' ? __('orders.report.st_producing') : __('orders.report.st_pending')) }}
                                </span>
                            </td>
                            <td class="py-3 text-right font-mono font-bold text-white">
                                {{ number_format($ord->estimated_amount, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right font-mono text-emerald-400">
                                {{ number_format($ord->advance_payment, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right font-mono font-bold {{ $pending > 0 ? 'text-amber-400' : 'text-slate-500' }}">
                                {{ number_format($pending, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('orders.show', $ord->id) }}" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 transition" title="{{ __('orders.report.view_details_title') }}">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-clipboard-list text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('orders.report.no_orders') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection