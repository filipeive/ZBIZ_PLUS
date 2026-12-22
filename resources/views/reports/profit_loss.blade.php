@extends('layouts.app')

@section('title', __('reports.profit_loss.title'))
@section('page-title', __('reports.profit_loss.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="space-y-6" x-data="{
    metricsCollapsed: localStorage.getItem('profitloss_metrics_collapsed') === 'true',
    toggleMetrics() {
        this.metricsCollapsed = !this.metricsCollapsed;
        localStorage.setItem('profitloss_metrics_collapsed', this.metricsCollapsed);
    }
}">
    
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div>
            <h2 class="text-lg font-black font-heading text-white flex items-center gap-2">
                <i class="fa-solid fa-scale-balanced text-teal-400"></i> {{ __('reports.profit_loss.header') }}
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">{{ __('reports.profit_loss.subtitle') }}</p>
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
        <form method="GET" action="{{ route('reports.profit-loss') }}" class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-4 gap-4 items-end">
            @if(auth()->user()?->isSuperAdmin())
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ __('reports.common.tenant_saas') }}</label>
                <select name="tenant_id" class="w-full px-3.5 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-1 focus:ring-emerald-500 outline-none">
                    <option value="all" {{ request('tenant_id') === 'all' || !request('tenant_id') ? 'selected' : '' }}>{{ __('reports.common.all_tenants') }}</option>
                    @foreach(\App\Models\Tenant::orderBy('name')->get() as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }} (#{{ $t->id }})</option>
                    @endforeach
                </select>
            </div>
            @endif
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
                    <i class="fa-solid fa-filter"></i> {{ __('reports.profit_loss.calculate') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Collapsible KPI Section -->
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                <i class="fa-solid fa-chart-pie text-slate-500"></i> {{ __('reports.profit_loss.synthesis') }}
            </span>
            <button @click="toggleMetrics()" type="button" class="text-xs font-bold text-slate-400 hover:text-white transition flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60">
                <i class="fa-solid" :class="metricsCollapsed ? 'fa-eye' : 'fa-eye-slash'"></i>
                <span x-text="metricsCollapsed ? '{{ __('reports.common.show_metrics') }}' : '{{ __('reports.common.hide_metrics') }}'"></span>
            </button>
        </div>

        <!-- 1-Line Compact Summary Bar (When Collapsed) -->
        <div x-show="metricsCollapsed" x-cloak class="bg-slate-900/90 border border-slate-800 rounded-2xl px-5 py-3 shadow-lg flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.profit_loss.revenues_label') }}</span>
                <span class="font-black text-white font-mono">{{ number_format($salesRevenue, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.profit_loss.cmv_label') }}</span>
                <span class="font-black text-amber-400 font-mono">({{ number_format($costOfGoodsSold, 2, ',', '.') }}) MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.profit_loss.gross_profit_label') }}</span>
                <span class="font-black text-emerald-400 font-mono">{{ number_format($grossProfit, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.profit_loss.operating_profit_label') }}</span>
                <span class="font-black font-mono {{ $operatingProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">{{ number_format($operatingProfit, 2, ',', '.') }} MT</span>
            </div>
            <div class="hidden sm:block text-slate-700">|</div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400">{{ __('reports.profit_loss.margin_label') }}</span>
                <span class="font-black text-teal-400 font-mono">{{ number_format($operatingMargin, 1) }}%</span>
            </div>
        </div>

        <!-- 5 KPI Summary Cards (When Expanded) -->
        <div x-show="!metricsCollapsed" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.profit_loss.gross_revenues') }}</span>
                <div class="text-2xl font-black font-heading text-white font-mono mt-2">{{ number_format($salesRevenue, 2, ',', '.') }} MT</div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.profit_loss.total_billing') }}</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.profit_loss.cost_goods') }}</span>
                <div class="text-2xl font-black font-heading text-amber-400 font-mono mt-2">({{ number_format($costOfGoodsSold, 2, ',', '.') }}) MT</div>
                <div class="text-xs text-slate-500 mt-1">{{ __('reports.profit_loss.acquisition_cost') }}</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.profit_loss.gross_profit') }}</span>
                <div class="text-2xl font-black font-heading {{ $grossProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} font-mono mt-2">
                    {{ number_format($grossProfit, 2, ',', '.') }} MT
                </div>
                <div class="text-xs text-emerald-400/80 mt-1 font-semibold">{{ __('reports.profit_loss.gross_margin') }} {{ number_format($grossMargin, 1) }}%</div>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-lg backdrop-blur-xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('reports.profit_loss.operating_profit') }}</span>
                <div class="text-2xl font-black font-heading {{ $operatingProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} font-mono mt-2">
                    {{ number_format($operatingProfit, 2, ',', '.') }} MT
                </div>
                <div class="text-xs {{ $operatingProfit >= 0 ? 'text-emerald-400/80' : 'text-rose-400/80' }} mt-1 font-semibold">
                    {{ __('reports.profit_loss.net_margin') }} {{ number_format($operatingMargin, 1) }}%
                </div>
            </div>

            <div class="bg-slate-900/90 border border-teal-500/30 rounded-3xl p-5 shadow-lg backdrop-blur-xl bg-gradient-to-br from-slate-900 via-slate-900 to-teal-950/40">
                <span class="text-xs font-bold uppercase tracking-wider text-teal-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-chart-pie"></i> {{ __('reports.profit_loss.roi_return') }}
                </span>
                <div class="text-2xl font-black font-heading {{ $roi >= 20 ? 'text-teal-300' : ($roi >= 0 ? 'text-amber-400' : 'text-rose-400') }} font-mono mt-2">
                    {{ number_format($roi, 1) }}%
                </div>
                <div class="text-xs text-slate-400 mt-1">
                    {{ __('reports.profit_loss.roi_cmv') }} <span class="font-bold text-white">{{ number_format($cogsRoi, 1) }}%</span>
                </div>
            </div>
        </div>
    </div>

    <!-- DRE Chart & Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- DRE Structure Waterfall / Bar Chart -->
        <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
                <div>
                    <h3 class="text-sm font-black font-heading text-white">{{ __('reports.profit_loss.composition_title') }}</h3>
                    <p class="text-xs text-slate-400">{{ __('reports.profit_loss.composition_sub') }}</p>
                </div>
            </div>
            <div class="h-64 sm:h-72 w-full">
                <canvas id="dreBreakdownChart"></canvas>
            </div>
        </div>

        <!-- Margin Guage / Donut -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-4">
                    <h3 class="text-sm font-black font-heading text-white">{{ __('reports.profit_loss.costs_distribution') }}</h3>
                </div>
                <div class="h-52 w-full relative flex items-center justify-center">
                    <canvas id="costsDoughnutChart"></canvas>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-800 text-[11px] text-slate-400 text-center">
                {{ __('reports.profit_loss.proportion') }}
            </div>
        </div>

    </div>

    <!-- Indicadores & Análise de ROI / Retorno sobre Investimento -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl">
        <div class="border-b border-slate-800 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-calculator text-teal-400"></i> {{ __('reports.profit_loss.roi_analysis') }}
                </h3>
                <p class="text-xs text-slate-400">{{ __('reports.profit_loss.roi_analysis_sub') }}</p>
            </div>
            <span class="px-3 py-1 text-xs font-bold rounded-xl {{ $roi >= 30 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($roi >= 15 ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-rose-500/10 text-rose-400 border border-rose-500/30') }}">
                {{ $roi >= 30 ? __('reports.profit_loss.roi_excellent') : ($roi >= 15 ? __('reports.profit_loss.roi_moderate') : __('reports.profit_loss.roi_attention')) }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800/80">
                <span class="text-xs font-bold text-slate-400 uppercase">{{ __('reports.profit_loss.total_investment') }}</span>
                <div class="text-xl font-black font-mono text-white mt-2">{{ number_format($totalInvestment, 2, ',', '.') }} MT</div>
                <p class="text-[11px] text-slate-500 mt-1">{{ __('reports.profit_loss.total_investment_desc') }}</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800/80">
                <span class="text-xs font-bold text-slate-400 uppercase">{{ __('reports.profit_loss.roi_global') }}</span>
                <div class="text-xl font-black font-mono {{ $roi >= 0 ? 'text-teal-400' : 'text-rose-400' }} mt-2">{{ number_format($roi, 1) }}%</div>
                <p class="text-[11px] text-slate-500 mt-1">{{ __('reports.profit_loss.roi_global_formula') }}</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800/80">
                <span class="text-xs font-bold text-slate-400 uppercase">{{ __('reports.profit_loss.roi_cogs') }}</span>
                <div class="text-xl font-black font-mono text-emerald-400 mt-2">{{ number_format($cogsRoi, 1) }}%</div>
                <p class="text-[11px] text-slate-500 mt-1">{{ __('reports.profit_loss.roi_cogs_formula') }}</p>
            </div>
        </div>

        <!-- Performance Guidance -->
        <div class="space-y-2 text-xs">
            @if($roi >= 30)
                <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-base"></i>
                    <div>
                        <span class="font-bold">{{ __('reports.profit_loss.perf_excellent_title') }}</span> {{ __('reports.profit_loss.perf_excellent_desc') }}
                    </div>
                </div>
            @elseif($roi >= 15)
                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-300 flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                    <div>
                        <span class="font-bold">{{ __('reports.profit_loss.perf_moderate_title') }}</span> {{ __('reports.profit_loss.perf_moderate_desc') }}
                    </div>
                </div>
            @else
                <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 flex items-center gap-3">
                    <i class="fa-solid fa-circle-xmark text-base"></i>
                    <div>
                        <span class="font-bold">{{ __('reports.profit_loss.perf_attention_title') }}</span> {{ __('reports.profit_loss.perf_attention_desc') }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- DRE Structured Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl">
        <div class="border-b border-slate-800 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-black font-heading text-white">{{ __('reports.profit_loss.structured_statement') }}</h3>
                <p class="text-xs text-slate-400">{{ __('reports.profit_loss.competence') }} {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} {{ __('reports.profit_loss.until') }} {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</p>
            </div>
        </div>

        <div class="space-y-4 text-xs font-medium">
            
            <!-- Linha 1: Receitas -->
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-xs">+</span>
                    <span class="text-white font-bold">{{ __('reports.profit_loss.line1_revenue') }}</span>
                </div>
                <span class="text-sm font-black font-mono text-emerald-400">{{ number_format($salesRevenue, 2, ',', '.') }} MT</span>
            </div>

            <!-- Linha 2: Custos CMV -->
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center font-bold text-xs">-</span>
                    <span class="text-slate-300">{{ __('reports.profit_loss.line2_cmv') }}</span>
                </div>
                <span class="text-sm font-bold font-mono text-amber-400">({{ number_format($costOfGoodsSold, 2, ',', '.') }}) MT</span>
            </div>

            <!-- Linha 3: Subtotal Lucro Bruto -->
            <div class="p-4 rounded-2xl bg-slate-800/50 border border-slate-700/60 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-sky-500/10 text-sky-400 flex items-center justify-center font-bold text-xs">=</span>
                    <span class="text-white font-black text-sm">{{ __('reports.profit_loss.line3_gross') }}</span>
                </div>
                <span class="text-base font-black font-mono {{ $grossProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ number_format($grossProfit, 2, ',', '.') }} MT
                </span>
            </div>

            <!-- Linha 4: Despesas Operacionais -->
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center font-bold text-xs">-</span>
                    <span class="text-slate-300">{{ __('reports.profit_loss.line4_expenses') }}</span>
                </div>
                <span class="text-sm font-bold font-mono text-rose-400">({{ number_format($totalOperatingExpenses, 2, ',', '.') }}) MT</span>
            </div>

            <!-- Linha 5: Resultado Líquido Final -->
            <div class="p-5 rounded-2xl bg-slate-900 border-2 {{ $operatingProfit >= 0 ? 'border-emerald-500/50' : 'border-rose-500/50' }} flex items-center justify-between">
                <div>
                    <div class="text-xs uppercase font-bold text-slate-400">{{ __('reports.profit_loss.line5_net') }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">{{ __('reports.profit_loss.net_margin_real') }} {{ number_format($operatingMargin, 1) }}% | {{ __('reports.profit_loss.roi_short') }} {{ number_format($roi, 1) }}%</div>
                </div>
                <span class="text-xl sm:text-2xl font-black font-mono {{ $operatingProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ number_format($operatingProfit, 2, ',', '.') }} MT
                </span>
            </div>

        </div>
    </div>

    @if(isset($productProfitability) && $productProfitability->count() > 0)
    <!-- Tabela de Lucratividade & ROI por Produto -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl backdrop-blur-xl">
        <div class="border-b border-slate-800 pb-4 mb-6">
            <h3 class="text-base font-black font-heading text-white">{{ __('reports.profit_loss.product_profitability') }}</h3>
            <p class="text-xs text-slate-400">{{ __('reports.profit_loss.product_profitability_sub') }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left text-slate-300">
                <thead class="text-[11px] uppercase bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">{{ __('reports.common.product') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('reports.common.qty_sold') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.profit_loss.th_billing') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.profit_loss.th_total_cost') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.profit_loss.th_gross_profit') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.profit_loss.th_roi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @foreach($productProfitability->take(15) as $prod)
                        @php
                            $prodCost = $prod->cost ?? 0;
                            $prodProfit = $prod->profit ?? 0;
                            $prodRoi = $prodCost > 0 ? (($prodProfit / $prodCost) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4 font-bold text-white">{{ $prod->name }}</td>
                            <td class="py-3 px-4 text-center font-mono text-slate-300">{{ number_format($prod->quantity_sold, 0) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-slate-200">{{ number_format($prod->revenue, 2, ',', '.') }} MT</td>
                            <td class="py-3 px-4 text-right font-mono text-amber-400">{{ number_format($prodCost, 2, ',', '.') }} MT</td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $prodProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ number_format($prodProfit, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-teal-400">
                                {{ number_format($prodRoi, 1) }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const revenue = {{ $salesRevenue }};
    const cogs = {{ $costOfGoodsSold }};
    const expenses = {{ $totalOperatingExpenses }};
    const profit = {{ $operatingProfit }};

    // 1. DRE Structure Bar Chart
    const dreCtx = document.getElementById('dreBreakdownChart');
    if (dreCtx) {
        new Chart(dreCtx, {
            type: 'bar',
            data: {
                labels: ['{{ __('reports.profit_loss.chart_revenue_gross') }}', '{{ __('reports.profit_loss.chart_cost_cmv') }}', '{{ __('reports.profit_loss.gross_profit') }}', '{{ __('reports.common.expenses') }}', '{{ __('reports.profit_loss.chart_net_profit') }}'],
                datasets: [{
                    label: '{{ __('reports.profit_loss.chart_amount') }}',
                    data: [revenue, cogs, {{ $grossProfit }}, expenses, profit],
                    backgroundColor: [
                        'rgba(14, 165, 233, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(20, 184, 166, 0.8)',
                        'rgba(244, 63, 94, 0.8)',
                        profit >= 0 ? 'rgba(16, 185, 129, 0.8)' : 'rgba(239, 68, 68, 0.8)'
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#94a3b8', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    }
                }
            }
        });
    }

    // 2. Costs Doughnut Chart
    const costsCtx = document.getElementById('costsDoughnutChart');
    if (costsCtx && revenue > 0) {
        new Chart(costsCtx, {
            type: 'doughnut',
            data: {
                labels: ['{{ __('reports.profit_loss.cmv_short') }}', '{{ __('reports.common.expenses') }}', '{{ __('reports.profit_loss.chart_net_profit') }}'],
                datasets: [{
                    data: [cogs, expenses, Math.max(0, profit)],
                    backgroundColor: ['#f59e0b', '#f43f5e', '#10b981'],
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
