@extends('layouts.app')

@section('title', __('reports.abc.title'))
@section('page-title', __('reports.abc.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6" x-data="{
    metricsCollapsed: localStorage.getItem('abcanalysis_metrics_collapsed') === 'true',
    toggleMetrics() {
        this.metricsCollapsed = !this.metricsCollapsed;
        localStorage.setItem('abcanalysis_metrics_collapsed', this.metricsCollapsed);
    }
}">
    
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-ranking-star text-amber-400"></i> {{ __('reports.abc.header') }}
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">{{ __('reports.abc.subtitle') }}</p>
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
        <form method="GET" action="{{ route('reports.abc-analysis') }}" class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-4 gap-4 items-end">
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
                    <i class="fa-solid fa-filter"></i> {{ __('reports.abc.analyze') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Collapsible KPI Section -->
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                <i class="fa-solid fa-chart-pie text-slate-500"></i> {{ __('reports.abc.synthesis') }}
            </span>
            <button @click="toggleMetrics()" type="button" class="text-xs font-bold text-slate-400 hover:text-white transition flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60">
                <i class="fa-solid" :class="metricsCollapsed ? 'fa-eye' : 'fa-eye-slash'"></i>
                <span x-text="metricsCollapsed ? '{{ __('reports.common.show_metrics') }}' : '{{ __('reports.common.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (When Collapsed) -->
        <div x-show="metricsCollapsed" x-cloak class="bg-slate-900/90 border border-slate-800 rounded-2xl px-5 py-3 shadow-lg flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-emerald-400 font-bold">{{ __('reports.abc.class_a') }}:</span>
                <span class="text-white font-mono">{{ $abcStats['A']->count() }} {{ __('reports.common.items') }}</span>
                <span class="text-emerald-400 font-mono font-bold">({{ number_format($abcStats['A']->sum('total_revenue'), 0, ',', '.') }} MT)</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-amber-400 font-bold">{{ __('reports.abc.class_b') }}:</span>
                <span class="text-white font-mono">{{ $abcStats['B']->count() }} {{ __('reports.common.items') }}</span>
                <span class="text-amber-400 font-mono font-bold">({{ number_format($abcStats['B']->sum('total_revenue'), 0, ',', '.') }} MT)</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400 font-bold">{{ __('reports.abc.class_c') }}:</span>
                <span class="text-white font-mono">{{ $abcStats['C']->count() }} {{ __('reports.common.items') }}</span>
                <span class="text-slate-300 font-mono font-bold">({{ number_format($abcStats['C']->sum('total_revenue'), 0, ',', '.') }} MT)</span>
            </div>
        </div>

        <!-- 3 Classes ABC Summary Cards (When Expanded) -->
        <div x-show="!metricsCollapsed" class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <!-- Classe A -->
            <div class="bg-slate-900/90 border border-emerald-500/30 rounded-3xl p-6 shadow-xl backdrop-blur-xl relative overflow-hidden">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                            {{ __('reports.abc.class_a_premium') }}
                        </span>
                        <h3 class="text-base font-black text-white mt-2">{{ __('reports.abc.revenue_80') }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-star"></i>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.qty_articles') }}</div>
                        <div class="text-xl font-black text-white mt-0.5">{{ $abcStats['A']->count() }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.billing') }}</div>
                        <div class="text-xl font-black text-emerald-400 font-mono mt-0.5">{{ number_format($abcStats['A']->sum('total_revenue'), 0, ',', '.') }} MT</div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-4 leading-relaxed bg-slate-950/60 p-3 rounded-xl border border-slate-800/80">
                    <strong>{{ __('reports.abc.strategy_label') }}</strong> {{ __('reports.abc.strategy_a') }}
                </p>
            </div>

            <!-- Classe B -->
            <div class="bg-slate-900/90 border border-amber-500/30 rounded-3xl p-6 shadow-xl backdrop-blur-xl relative overflow-hidden">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-500/20 text-amber-400 border border-amber-500/30">
                            {{ __('reports.abc.class_b_intermediate') }}
                        </span>
                        <h3 class="text-base font-black text-white mt-2">{{ __('reports.abc.revenue_15') }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-medal"></i>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.qty_articles') }}</div>
                        <div class="text-xl font-black text-white mt-0.5">{{ $abcStats['B']->count() }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.billing') }}</div>
                        <div class="text-xl font-black text-amber-400 font-mono mt-0.5">{{ number_format($abcStats['B']->sum('total_revenue'), 0, ',', '.') }} MT</div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-4 leading-relaxed bg-slate-950/60 p-3 rounded-xl border border-slate-800/80">
                    <strong>{{ __('reports.abc.strategy_label') }}</strong> {{ __('reports.abc.strategy_b') }}
                </p>
            </div>

            <!-- Classe C -->
            <div class="bg-slate-900/90 border border-slate-700 rounded-3xl p-6 shadow-xl backdrop-blur-xl relative overflow-hidden">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-800 text-slate-400 border border-slate-700">
                            {{ __('reports.abc.class_c_longtail') }}
                        </span>
                        <h3 class="text-base font-black text-white mt-2">{{ __('reports.abc.revenue_5') }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-2xl bg-slate-800 text-slate-400 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.qty_articles') }}</div>
                        <div class="text-xl font-black text-white mt-0.5">{{ $abcStats['C']->count() }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500 text-[10px] uppercase font-bold">{{ __('reports.abc.billing') }}</div>
                        <div class="text-xl font-black text-slate-300 font-mono mt-0.5">{{ number_format($abcStats['C']->sum('total_revenue'), 0, ',', '.') }} MT</div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-4 leading-relaxed bg-slate-950/60 p-3 rounded-xl border border-slate-800/80">
                    <strong>{{ __('reports.abc.strategy_label') }}</strong> {{ __('reports.abc.strategy_c') }}
                </p>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Top 10 Products Horizontal Bar Chart -->
        <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
                <div>
                    <h3 class="text-sm font-black font-heading text-white">{{ __('reports.abc.top_articles') }}</h3>
                    <p class="text-xs text-slate-400">{{ __('reports.abc.top_articles_sub') }}</p>
                </div>
            </div>
            <div class="h-64 sm:h-72 w-full">
                <canvas id="abcTopProductsChart"></canvas>
            </div>
        </div>

        <!-- ABC Doughnut Distribution -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
                    <h3 class="text-sm font-black font-heading text-white">{{ __('reports.abc.distribution') }}</h3>
                </div>
                <div class="h-52 w-full relative flex items-center justify-center">
                    <canvas id="abcClassesDoughnutChart"></canvas>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-800 text-[11px] text-slate-400 text-center">
                {{ __('reports.abc.distribution_sub') }}
            </div>
        </div>

    </div>

    <!-- ABC Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
            <div>
                <h3 class="text-base font-black font-heading text-white">{{ __('reports.abc.ranking') }} ({{ $abcProducts->count() }})</h3>
                <p class="text-xs text-slate-400">{{ __('reports.abc.ranking_sub') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase text-[10px] tracking-wider">
                        <th class="pb-3 text-center">{{ __('reports.abc.position') }}</th>
                        <th class="pb-3">{{ __('reports.common.article') }}</th>
                        <th class="pb-3">{{ __('reports.common.category') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.abc.class_col') }}</th>
                        <th class="pb-3 text-center">{{ __('reports.common.qty_sold') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.abc.billing_total') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.abc.pct_revenue') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.abc.pct_cumulative') }}</th>
                        <th class="pb-3 text-right">{{ __('reports.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse($abcProducts as $idx => $p)
                        @php
                            $clsColor = $p->abc_classification === 'A' ? 'emerald' : ($p->abc_classification === 'B' ? 'amber' : 'slate');
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 text-center font-mono font-bold text-slate-400">
                                {{ $idx + 1 }}º
                            </td>
                            <td class="py-3 font-bold text-white">
                                {{ $p->name }}
                            </td>
                            <td class="py-3 text-slate-300">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-800 border border-slate-700">
                                    {{ $p->category_name ?? __('reports.common.general') }}
                                </span>
                            </td>
                            <td class="py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-{{ $clsColor }}-500/20 text-{{ $clsColor }}-400 border border-{{ $clsColor }}-500/30">
                                    {{ __('reports.abc.class_col') }} {{ $p->abc_classification }}
                                </span>
                            </td>
                            <td class="py-3 text-center font-mono font-bold text-white">
                                {{ format_qty($p->total_quantity) }} un
                            </td>
                            <td class="py-3 text-right font-mono font-bold text-white">
                                {{ number_format($p->total_revenue, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 text-right font-mono text-slate-300">
                                {{ number_format($p->revenue_percentage, 1) }}%
                            </td>
                            <td class="py-3 text-right font-mono font-bold text-{{ $clsColor }}-400">
                                {{ number_format($p->cumulative_percentage, 1) }}%
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('products.show', $p->id) }}" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 transition" title="{{ __('reports.common.view_record') }}">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-ranking-star text-3xl mb-2 text-slate-600"></i>
                                <p>{{ __('reports.abc.empty') }}</p>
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
    const abcProducts = @json($abcProducts);
    const revA = {{ $abcStats['A']->sum('total_revenue') }};
    const revB = {{ $abcStats['B']->sum('total_revenue') }};
    const revC = {{ $abcStats['C']->sum('total_revenue') }};

    // 1. Top 10 Horizontal Bar Chart
    const barCtx = document.getElementById('abcTopProductsChart');
    if (barCtx && abcProducts.length > 0) {
        const top10 = abcProducts.slice(0, 10);
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: top10.map(p => p.name.length > 20 ? p.name.substr(0, 20) + '...' : p.name),
                datasets: [{
                    label: '{{ __('reports.abc.chart_billing') }}',
                    data: top10.map(p => parseFloat(p.total_revenue)),
                    backgroundColor: top10.map(p => p.abc_classification === 'A' ? 'rgba(16, 185, 129, 0.8)' : (p.abc_classification === 'B' ? 'rgba(245, 158, 11, 0.8)' : 'rgba(148, 163, 184, 0.8)')),
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#94a3b8', font: { size: 10 } }
                    }
                }
            }
        });
    }

    // 2. ABC Doughnut Distribution
    const doughnutCtx = document.getElementById('abcClassesDoughnutChart');
    if (doughnutCtx) {
        const hasData = (revA + revB + revC) > 0;
        new Chart(doughnutCtx, {
            type: 'doughnut',
            data: {
                labels: ['{{ __('reports.abc.class_a') }}', '{{ __('reports.abc.class_b') }}', '{{ __('reports.abc.class_c') }}'],
                datasets: [{
                    data: hasData ? [revA, revB, revC] : [1, 0, 0],
                    backgroundColor: ['#10b981', '#f59e0b', '#64748b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#94a3b8', font: { size: 10 } }
                    }
                },
                cutout: '70%'
            }
        });
    }
});
</script>
@endpush
@endsection