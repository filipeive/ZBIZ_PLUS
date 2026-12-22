@extends('layouts.app')

@section('title', __('reports.tax_iva.title'))
@section('page-title', __('reports.tax_iva.page_title'))

@php
    $theme = tenant_theme();
    $months = [
        1 => __('reports.tax_iva.month_1'), 2 => __('reports.tax_iva.month_2'), 3 => __('reports.tax_iva.month_3'), 4 => __('reports.tax_iva.month_4'),
        5 => __('reports.tax_iva.month_5'), 6 => __('reports.tax_iva.month_6'), 7 => __('reports.tax_iva.month_7'), 8 => __('reports.tax_iva.month_8'),
        9 => __('reports.tax_iva.month_9'), 10 => __('reports.tax_iva.month_10'), 11 => __('reports.tax_iva.month_11'), 12 => __('reports.tax_iva.month_12')
    ];
@endphp

@section('content')
<div class="space-y-6">
    
    <!-- Barra Superior de Ações -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500/20 to-teal-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-xl font-black">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-black font-heading text-white">{{ __('reports.tax_iva.declaration_header') }}</h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        {{ __('reports.tax_iva.civa_badge') }}
                    </span>
                </div>
                <p class="text-xs text-slate-400">
                    {{ __('reports.tax_iva.declaration_sub') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.index') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs rounded-xl border border-slate-700/80 transition flex items-center gap-1.5 shadow-sm" title="{{ __('reports.common.reports_center') }}">
                <i class="fa-solid fa-arrow-left"></i> <span class="hidden sm:inline">{{ __('reports.common.reports') }}</span>
            </a>

            <a href="{{ route('reports.tax-iva.pdf', ['month' => $month, 'year' => $year, 'branch_id' => $branchId]) }}" 
               class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center gap-1.5" title="{{ __('reports.tax_iva.pdf_download_title') }}">
                <i class="fa-solid fa-file-pdf"></i> <span class="hidden sm:inline">{{ __('reports.tax_iva.pdf_label') }}</span><span class="sm:hidden">{{ __('reports.tax_iva.pdf_short') }}</span>
            </a>

            <button type="button" onclick="window.print()" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs rounded-xl border border-slate-700 transition flex items-center gap-1.5 shadow-sm" title="{{ __('reports.tax_iva.print_report_title') }}">
                <i class="fa-solid fa-print"></i> <span class="hidden sm:inline">{{ __('reports.common.print') }}</span>
            </button>
        </div>
    </div>

    <!-- Filtros de Período Fiscal -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <form method="GET" action="{{ route('reports.tax-iva') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ __('reports.tax_iva.month_ref') }}</label>
                <select name="month" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-bold">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $month == $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ __('reports.tax_iva.fiscal_year') }}</label>
                <select name="year" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none font-bold">
                    @for($y = date('Y'); $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            @if(isset($branches) && $branches->count() > 1)
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ __('reports.tax_iva.branch_label') }}</label>
                <select name="branch_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    <option value="">{{ __('reports.tax_iva.all_branches') }}</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="flex items-center gap-2">
                <button type="submit" class="w-full px-4 py-2.5 {{ $theme['btn'] }} text-xs font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-calculator"></i> {{ __('reports.tax_iva.calculate_period') }}
                </button>
            </div>

            <div class="text-right sm:col-span-2 lg:col-span-1">
                <span class="text-[11px] text-slate-400">{{ __('reports.tax_iva.period') }}</span>
                <p class="text-xs font-mono font-bold text-slate-200">{{ $startDate->format('d/m/Y') }} {{ __('reports.tax_iva.date_sep') }} {{ $endDate->format('d/m/Y') }}</p>
            </div>
        </form>
    </div>

    <!-- CARDS DE APURAMENTO FISCAL (CAMPOS DO MODELO A - AT) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        
        <!-- Total Faturado Bruto -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('reports.tax_iva.total_turnover') }}</span>
                <i class="fa-solid fa-receipt text-slate-500"></i>
            </div>
            <div class="text-2xl font-black font-mono text-white mb-1">
                {{ number_format($totalGrossRevenue, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-slate-500">
                {{ __('reports.tax_iva.total_billed_period') }} ({{ $totalSalesCount }} {{ trans_choice('reports.tax_iva.invoices_sales', $totalSalesCount) }})
            </p>
        </div>

        <!-- Operações Isentas (Artigo 9º do CIVA) -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400">{{ __('reports.tax_iva.exempt_sales') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">{{ __('reports.tax_iva.rate_0') }}</span>
            </div>
            <div class="text-2xl font-black font-mono text-amber-300 mb-1">
                {{ number_format($exemptSalesTotal, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-slate-500">
                {{ __('reports.tax_iva.exempt_goods') }} ({{ $exemptSalesCount }} {{ trans_choice('reports.tax_iva.operations', $exemptSalesCount) }})
            </p>
        </div>

        <!-- Base Tributável a 16% -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-blue-400">{{ __('reports.tax_iva.taxable_base') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20">{{ __('reports.tax_iva.rate_general') }}</span>
            </div>
            <div class="text-2xl font-black font-mono text-blue-300 mb-1">
                {{ number_format($taxableBase, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-slate-500">
                {{ __('reports.tax_iva.taxable_net') }} ({{ $taxableSalesCount }} {{ trans_choice('reports.tax_iva.operations', $taxableSalesCount) }})
            </p>
        </div>

        <!-- IVA Liquidado (Output Tax) -->
        <div class="bg-slate-900/80 border border-emerald-500/30 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden bg-gradient-to-br from-emerald-950/20 to-slate-900">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">{{ __('reports.tax_iva.iva_liquidado') }}</span>
                <i class="fa-solid fa-arrow-down-long text-emerald-400"></i>
            </div>
            <div class="text-3xl font-black font-mono text-emerald-400 mb-1">
                {{ number_format($ivaLiquidado, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-emerald-500/80">
                {{ __('reports.tax_iva.iva_liquidado_desc') }}
            </p>
        </div>

        <!-- IVA Dedutível (Input Tax) -->
        <div class="bg-slate-900/80 border border-purple-500/30 rounded-3xl p-5 shadow-xl backdrop-blur-xl relative overflow-hidden bg-gradient-to-br from-purple-950/20 to-slate-900">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-400">{{ __('reports.tax_iva.iva_dedutivel') }}</span>
                <i class="fa-solid fa-arrow-up-long text-purple-400"></i>
            </div>
            <div class="text-3xl font-black font-mono text-purple-400 mb-1">
                {{ number_format($ivaDedutivel, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-purple-400/80">
                {{ __('reports.tax_iva.iva_dedutivel_desc') }}
            </p>
        </div>

        <!-- RESULTADO FISCAL: IMPOSTO A PAGAR OU CRÉDITO -->
        @if($impostoAPagar > 0)
        <div class="bg-gradient-to-br from-rose-950/40 via-slate-900 to-slate-900 border-2 border-rose-500/50 rounded-3xl p-5 shadow-2xl relative overflow-hidden">
            <div class="flex items-center justify-between text-rose-300 mb-2">
                <span class="text-xs font-black uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-building-columns text-rose-400"></i> {{ __('reports.tax_iva.balance_payable') }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-500 text-white">{{ __('reports.tax_iva.payable_badge') }}</span>
            </div>
            <div class="text-3xl font-black font-mono text-rose-400 mb-1">
                {{ number_format($impostoAPagar, 2, ',', '.') }} <span class="text-xs text-rose-300 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-rose-300/80">
                {{ __('reports.tax_iva.payable_desc') }}
            </p>
        </div>
        @elseif($creditoAReportar > 0)
        <div class="bg-gradient-to-br from-emerald-950/40 via-slate-900 to-slate-900 border-2 border-emerald-500/50 rounded-3xl p-5 shadow-2xl relative overflow-hidden">
            <div class="flex items-center justify-between text-emerald-300 mb-2">
                <span class="text-xs font-black uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-scale-balanced text-emerald-400"></i> {{ __('reports.tax_iva.credit_report') }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-600 text-white">{{ __('reports.tax_iva.credit_badge') }}</span>
            </div>
            <div class="text-3xl font-black font-mono text-emerald-400 mb-1">
                {{ number_format($creditoAReportar, 2, ',', '.') }} <span class="text-xs text-emerald-300 font-normal">MT</span>
            </div>
            <p class="text-[11px] text-emerald-300/80">
                {{ __('reports.tax_iva.credit_desc') }}
            </p>
        </div>
        @else
        <div class="bg-slate-900/80 border border-slate-700 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-xs font-black uppercase tracking-wider">{{ __('reports.tax_iva.balance_zero') }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-700 text-slate-200">{{ __('reports.tax_iva.balanced_badge') }}</span>
            </div>
            <div class="text-3xl font-black font-mono text-slate-300 mb-1">0,00 MT</div>
            <p class="text-[11px] text-slate-500">{{ __('reports.tax_iva.balance_zero_desc') }}</p>
        </div>
        @endif

    </div>

    <!-- BANNER DE ENQUADRAMENTO FISCAL EM MOÇAMBIQUE -->
    <div class="p-4 bg-slate-900/60 border border-slate-800 rounded-2xl flex items-start gap-3">
        <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center font-bold flex-shrink-0 mt-0.5">
            <i class="fa-solid fa-scale-balanced"></i>
        </span>
        <div class="text-xs text-slate-400 leading-relaxed">
            <strong class="text-slate-200">{{ __('reports.tax_iva.legal_title') }}</strong>
            {{ __('reports.tax_iva.legal_p1') }} <strong>16%</strong>.
            {{ __('reports.tax_iva.legal_p2') }} <strong>{{ __('reports.tax_iva.legal_exemption') }}</strong>.
            {{ __('reports.tax_iva.legal_p3') }}
        </div>
    </div>

    <!-- TABELA 1: DETALHE DE VENDAS E FATURAS EMITIDAS NO PERÍODO -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice text-emerald-400"></i> {{ __('reports.tax_iva.table1_title') }}
                </h3>
                <p class="text-xs text-slate-400">{{ __('reports.tax_iva.table1_sub') }}</p>
            </div>
            <span class="text-xs font-mono font-bold text-slate-400 bg-slate-800 px-3 py-1 rounded-xl">
                {{ $sales->count() }} {{ __('reports.tax_iva.records') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/60 text-slate-400 uppercase tracking-wider text-[10px] font-bold border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">{{ __('reports.tax_iva.th_datetime') }}</th>
                        <th class="py-3 px-4">{{ __('reports.tax_iva.th_document') }}</th>
                        <th class="py-3 px-4">{{ __('reports.tax_iva.th_customer_nuit') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('reports.tax_iva.th_regime') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.tax_iva.th_taxable_base') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('reports.tax_iva.th_rate') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.tax_iva.th_iva_liquidado') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.tax_iva.th_total_invoice') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('reports.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @forelse($sales as $sale)
                        @php
                            $isExempt = ($sale->tax_regime === 'exempt' || (float)$sale->tax_rate == 0 || (float)$sale->tax_amount == 0);
                            $taxAmount = (float)$sale->tax_amount;
                            if ($isExempt) {
                                $calcBase = (float)$sale->total_amount;
                            } else {
                                $calcBase = $sale->prices_include_tax ? max(0, (float)$sale->total_amount - $taxAmount) : max(0, ((float)$sale->subtotal - (float)$sale->discount_amount));
                            }
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 px-4 font-mono text-slate-400 whitespace-nowrap">
                                {{ $sale->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-3 px-4 font-bold text-white whitespace-nowrap">
                                <span class="font-mono">{{ $sale->invoice_number ?? ('VD #' . $sale->id) }}</span>
                                <span class="block text-[10px] text-slate-500 font-normal uppercase">{{ $sale->invoice_type ?? 'VD' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-200">{{ $sale->customer_name ?? __('reports.tax_iva.consumer_final') }}</div>
                                <div class="text-[10px] font-mono text-slate-400">
                                    {{ $sale->customer_nuit ? __('reports.tax_iva.nuit_prefix') . ' ' . $sale->customer_nuit : __('reports.tax_iva.no_nuit') }}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($isExempt)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        {{ __('reports.tax_iva.regime_exempt') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        {{ __('reports.tax_iva.regime_taxed') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-300">
                                {{ number_format($calcBase, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-slate-400">
                                {{ $isExempt ? '0%' : number_format((float)$sale->tax_rate, 0) . '%' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $taxAmount > 0 ? 'text-emerald-400' : 'text-slate-500' }}">
                                {{ number_format($taxAmount, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-white">
                                {{ number_format((float)$sale->total_amount, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="{{ route('sales.show', $sale->id) }}" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg transition inline-flex items-center" title="{{ __('reports.tax_iva.view_sale') }}">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                                <a href="{{ route('sales.print', $sale->id) }}" target="_blank" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg transition inline-flex items-center ml-1" title="{{ __('reports.tax_iva.receipt_talao') }}">
                                    <i class="fa-solid fa-print text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-500">
                                <i class="fa-solid fa-circle-info text-2xl mb-2"></i>
                                <p>{{ __('reports.tax_iva.empty_sales') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($sales->count() > 0)
                <tfoot class="bg-slate-950/80 font-bold border-t border-slate-800 text-slate-200">
                    <tr>
                        <td colspan="4" class="py-3 px-4 text-right uppercase text-[10px] tracking-wider text-slate-400">{{ __('reports.tax_iva.totals_period') }}</td>
                        <td class="py-3 px-4 text-right font-mono text-blue-400">{{ number_format($taxableBase, 2, ',', '.') }} MT</td>
                        <td class="py-3 px-4"></td>
                        <td class="py-3 px-4 text-right font-mono text-emerald-400">{{ number_format($ivaLiquidado, 2, ',', '.') }} MT</td>
                        <td class="py-3 px-4 text-right font-mono text-white">{{ number_format($totalGrossRevenue, 2, ',', '.') }} MT</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- TABELA 2: AQUISIÇÕES E DESPESAS COM IVA DEDUTÍVEL -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-black font-heading text-white flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-purple-400"></i> {{ __('reports.tax_iva.table2_title') }}
                </h3>
                <p class="text-xs text-slate-400">{{ __('reports.tax_iva.table2_sub') }}</p>
            </div>
            <span class="text-xs font-mono font-bold text-slate-400 bg-slate-800 px-3 py-1 rounded-xl">
                {{ $expenses->count() }} {{ __('reports.tax_iva.records') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/60 text-slate-400 uppercase tracking-wider text-[10px] font-bold border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">{{ __('reports.common.date') }}</th>
                        <th class="py-3 px-4">{{ __('reports.tax_iva.th_expense_desc') }}</th>
                        <th class="py-3 px-4">{{ __('reports.common.category') }}</th>
                        <th class="py-3 px-4">{{ __('reports.tax_iva.th_receipt') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.tax_iva.th_gross_value') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('reports.tax_iva.th_iva_deductible') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($expenses as $expense)
                        @php
                            $isDocumented = !empty($expense->receipt_number) || !empty($expense->receipt_file_path);
                            $gross = (float)$expense->amount;
                            $expIva = $isDocumented ? round($gross - ($gross / 1.16), 2) : 0;
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 px-4 font-mono text-slate-400 whitespace-nowrap">
                                {{ $expense->expense_date->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-4 font-medium text-slate-200">
                                {{ $expense->description }}
                            </td>
                            <td class="py-3 px-4 text-slate-400">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-800 text-[11px]">
                                    {{ $expense->category?->name ?? __('reports.common.general') }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono">
                                @if($expense->receipt_number)
                                    <span class="text-emerald-400 font-bold"><i class="fa-solid fa-file-lines mr-1"></i>{{ $expense->receipt_number }}</span>
                                @elseif($expense->receipt_file_path)
                                    <a href="{{ $expense->receipt_file_url }}" target="_blank" class="text-blue-400 hover:underline">
                                        <i class="fa-solid fa-paperclip mr-1"></i> {{ __('reports.tax_iva.attachment') }}
                                    </a>
                                @else
                                    <span class="text-slate-500 italic">{{ __('reports.tax_iva.no_receipt') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-300">
                                {{ number_format($gross, 2, ',', '.') }} MT
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $expIva > 0 ? 'text-purple-400' : 'text-slate-500' }}">
                                {{ number_format($expIva, 2, ',', '.') }} MT
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-2xl mb-2"></i>
                                <p>{{ __('reports.tax_iva.empty_expenses') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($expenses->count() > 0)
                <tfoot class="bg-slate-950/80 font-bold border-t border-slate-800 text-slate-200">
                    <tr>
                        <td colspan="4" class="py-3 px-4 text-right uppercase text-[10px] tracking-wider text-slate-400">{{ __('reports.tax_iva.total_expenses_period') }}</td>
                        <td class="py-3 px-4 text-right font-mono text-white">{{ number_format($totalExpenses, 2, ',', '.') }} MT</td>
                        <td class="py-3 px-4 text-right font-mono text-purple-400">{{ number_format($ivaDedutivel, 2, ',', '.') }} MT</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

</div>
@endsection

