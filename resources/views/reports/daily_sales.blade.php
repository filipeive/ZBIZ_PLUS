@extends('layouts.app')

@section('title', __('reports.daily_sales.title'))
@section('page-title', __('reports.daily_sales.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6" x-data="{
    metricsCollapsed: localStorage.getItem('dailysales_metrics_collapsed') === 'true',
    toggleMetrics() {
        this.metricsCollapsed = !this.metricsCollapsed;
        localStorage.setItem('dailysales_metrics_collapsed', this.metricsCollapsed);
    }
}">
    
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-calendar-day text-emerald-400"></i> {{ __('reports.daily_sales.page_title') }}
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">{{ __('reports.daily_sales.subtitle') }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs rounded-xl flex items-center gap-1.5 transition shadow-sm" title="{{ __('reports.common.reports_center') }}">
                <i class="fa-solid fa-arrow-left"></i> <span class="hidden sm:inline">{{ __('reports.common.reports_center') }}</span>
            </a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition flex items-center gap-1.5 shadow-sm" title="{{ __('reports.common.print_title') }}">
                <i class="fa-solid fa-print"></i> <span class="hidden sm:inline">{{ __('reports.common.print_pdf') }}</span>
            </button>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <form method="GET" action="{{ route('reports.daily-sales') }}" class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.date_from') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full px-3.5 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.date_to') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full px-3.5 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-lg transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter"></i> {{ __('reports.common.filter_period') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Collapsible KPI Section -->
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                <i class="fa-solid fa-chart-pie text-slate-500"></i> {{ __('reports.common.metrics_period') }}
            </span>
            <button @click="toggleMetrics()" type="button" class="text-xs font-bold text-slate-400 hover:text-white transition flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60">
                <i class="fa-solid" :class="metricsCollapsed ? 'fa-eye' : 'fa-eye-slash'"></i>
                <span x-text="metricsCollapsed ? '{{ __('reports.common.show_metrics') }}' : '{{ __('reports.common.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (When Collapsed) -->
        <div x-show="metricsCollapsed" x-cloak class="bg-slate-900/90 border border-slate-800 rounded-2xl px-5 py-3 shadow-lg flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.daily_sales.days_with_sales_label') }}</span>
                <span class="font-black text-white font-mono">{{ $sales->count() }}</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.daily_sales.total_billed_label') }}</span>
                <span class="font-black text-emerald-400 font-mono">{{ number_format($sales->sum('total'), 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.daily_sales.daily_avg_label') }}</span>
                <span class="font-black text-amber-400 font-mono">{{ $sales->count() > 0 ? number_format($sales->avg('total'), 2, ',', '.') : '0,00' }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.daily_sales.peak_label') }}</span>
                <span class="font-black text-sky-400 font-mono">{{ $sales->count() > 0 ? number_format($sales->max('total'), 2, ',', '.') : '0,00' }} MT</span>
            </div>
        </div>

        <!-- 4 Summary KPI Cards (When Expanded) -->
        <div x-show="!metricsCollapsed" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.daily_sales.days_with_sales') }}</span>
                <div class="text-2xl font-black font-heading text-white mt-2">{{ $sales->count() }} <span class="text-xs font-normal text-slate-400">{{ __('reports.daily_sales.days') }}</span></div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.daily_sales.in_filtered_period') }}</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.daily_sales.total_billed') }}</span>
                <div class="text-2xl font-black font-heading text-emerald-400 font-mono mt-2">{{ number_format($sales->sum('total'), 2, ',', '.') }} <span class="text-xs font-normal text-slate-400">MT</span></div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.daily_sales.gross_revenue_total') }}</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.daily_sales.avg_per_day') }}</span>
                <div class="text-2xl font-black font-heading text-amber-400 font-mono mt-2">{{ $sales->count() > 0 ? number_format($sales->avg('total'), 2, ',', '.') : '0,00' }} <span class="text-xs font-normal text-slate-400">MT</span></div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.daily_sales.daily_average') }}</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.daily_sales.best_day_peak') }}</span>
                <div class="text-2xl font-black font-heading text-sky-400 font-mono mt-2">{{ $sales->count() > 0 ? number_format($sales->max('total'), 2, ',', '.') : '0,00' }} <span class="text-xs font-normal text-slate-400">MT</span></div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.daily_sales.highest_daily') }}</div>
            </div>
        </div>
    </div>

    <!-- Interactive Evolution Chart -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h3 class="text-sm font-black font-heading text-white">{{ __('reports.daily_sales.chart_title') }}</h3>
                <p class="text-xs text-slate-400">{{ __('reports.daily_sales.chart_subtitle') }}</p>
            </div>
        </div>
        <div class="h-64 sm:h-72 w-full">
            <canvas id="dailySalesChart"></canvas>
        </div>
    </div>

    <!-- Daily Sales Data Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h3 class="text-base font-black font-heading text-white">{{ __('reports.daily_sales.listing') }} ({{ $sales->count() }})</h3>
                <p class="text-xs text-slate-400">{{ __('reports.daily_sales.listing_subtitle') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3">{{ __('reports.common.date') }}</th>
                        <th class="pb-3">{{ __('reports.daily_sales.weekday') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.daily_sales.total_billed') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3.5 font-mono font-bold text-white">
                                {{ \Carbon\Carbon::parse($sale->date)->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 text-slate-300">
                                {{ ucfirst(\Carbon\Carbon::parse($sale->date)->locale('pt_BR')->dayName) }}
                            </td>
                            <td class="py-3.5 text-right font-black text-emerald-400 font-mono text-sm">
                                {{ number_format($sale->total, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('sales.index', ['date' => $sale->date]) }}" class="inline-flex items-center px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-lg text-xs font-bold transition">
                                    <i class="fa-solid fa-eye text-xs mr-1"></i> {{ __('reports.daily_sales.view_invoices') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-calendar-day text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('reports.daily_sales.empty') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const rawSales = @json($sales);
    const chartCtx = document.getElementById('dailySalesChart');
    
    if (chartCtx && rawSales.length > 0) {
        // Ordenar cronologicamente para o gráfico
        const sortedSales = [...rawSales].sort((a, b) => new Date(a.date) - new Date(b.date));
        
        new Chart(chartCtx, {
            type: 'line',
            data: {
                labels: sortedSales.map(s => {
                    const parts = s.date.split('-');
                    return parts[2] + '/' + parts[1];
                }),
                datasets: [{
                    label: '{{ __('reports.daily_sales.chart_label') }}',
                    data: sortedSales.map(s => parseFloat(s.total)),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#10b981',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#94a3b8', font: { size: 11, family: 'Inter' } }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    }
                }
            }
        });
    }
});
</script>
@endpush
@endsection