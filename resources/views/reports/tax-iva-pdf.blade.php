@php
    app()->setLocale('pt');
@endphp
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>{{ __('reports.tax_iva_pdf.doc_title_prefix') }} - {{ $startDate->format('m/Y') }} - {{ $tenant?->name ?? 'ZBIZ' }}</title>
    <style>
        @page {
            margin: 10mm 12mm 12mm 12mm;
            size: a4 portrait;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: 'DejaVu Sans Mono', monospace, Courier; }
        
        .header-box {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
        }
        .company-info {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .doc-badge {
            background-color: #0f172a;
            color: #ffffff;
            padding: 8px 12px;
            border-radius: 4px;
            text-align: right;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #38bdf8;
            margin: 0;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 9px;
            color: #cbd5e1;
            margin-top: 2px;
        }

        .section-title {
            background-color: #f1f5f9;
            border-left: 4px solid #0f172a;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            margin: 10px 0 6px 0;
        }

        .table-data {
            margin-bottom: 8px;
        }
        .table-data th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #0f172a;
        }
        .table-data td {
            padding: 4.5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
        }
        .table-data tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .kpi-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
        }

        .result-box {
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .result-box-payable {
            background-color: #fef2f2;
            border: 1.5px solid #ef4444;
            color: #991b1b;
        }
        .result-box-credit {
            background-color: #ecfdf5;
            border: 1.5px solid #10b981;
            color: #065f46;
        }

        .signature-table {
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .signature-box {
            border-top: 1px solid #475569;
            padding-top: 5px;
            margin: 0 15px;
            text-align: center;
            font-size: 9px;
            color: #334155;
        }

        .footer-note {
            font-size: 8px;
            color: #64748b;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            margin-top: 15px;
        }
    </style>
</head>
<body>

    <!-- CABEÇALHO FISCAL -->
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 58%;">
                    @php
                        $logoFile = $tenant?->logo_path;
                    @endphp
                    @if($logoFile && file_exists($logoFile))
                        <div style="margin-bottom: 6px;">
                            <img src="{{ $logoFile }}" alt="Logo" style="max-height: 45px; max-width: 160px; object-fit: contain;">
                        </div>
                    @endif
                    <div class="company-name">{{ $tenant?->name ?? 'ZBIZ PLUS EMPRESA' }}</div>
                    <div class="company-info">
                        <strong>{{ __('reports.tax_iva_pdf.nuit_label') }}</strong> <span class="font-mono">{{ $tenant?->nuit ?? '999999999' }}</span><br>
                        <strong>{{ __('reports.tax_iva_pdf.address_label') }}</strong> {{ $tenant?->address ?? 'Moçambique' }}<br>
                        <strong>{{ __('reports.tax_iva_pdf.email_tel_label') }}</strong> {{ $tenant?->email ?? '-' }} | {{ $tenant?->phone ?? '-' }}<br>
                        <strong>{{ __('reports.tax_iva_pdf.framework_label') }}</strong> {{ __('reports.tax_iva_pdf.framework_value') }}
                    </div>
                </td>
                <td style="width: 42%;">
                    <div class="doc-badge">
                        <div class="doc-title">{{ __('reports.tax_iva_pdf.doc_badge_title') }}</div>
                        <div class="doc-subtitle">{{ __('reports.tax_iva_pdf.doc_badge_sub') }}</div>
                        <div style="font-size: 11px; font-weight: bold; margin-top: 5px;">
                            {{ __('reports.tax_iva_pdf.month_label') }} <span class="font-mono">{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}/{{ $year }}</span>
                        </div>
                        <div style="font-size: 8.5px; color: #94a3b8; margin-top: 2px;">
                            {{ __('reports.tax_iva_pdf.period_label') }} {{ $startDate->format('d/m/Y') }} {{ __('reports.tax_iva_pdf.date_sep') }} {{ $endDate->format('d/m/Y') }}
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- QUADRO I & II: DEMONSTRAÇÃO DO APURAMENTO FISCAL (CAMPOS DA AT) -->
    <div class="section-title">{{ __('reports.tax_iva_pdf.section1_title') }}</div>
    <table class="kpi-table" style="margin-bottom: 10px;">
        <tr style="background-color: #f8fafc;">
            <th style="width: 50%; text-align: left; padding: 6px 8px; font-size: 9px; text-transform: uppercase;">{{ __('reports.tax_iva_pdf.th_description') }}</th>
            <th style="width: 15%; text-align: center; padding: 6px 8px; font-size: 9px; text-transform: uppercase;">{{ __('reports.tax_iva_pdf.th_field') }}</th>
            <th style="width: 15%; text-align: center; padding: 6px 8px; font-size: 9px; text-transform: uppercase;">{{ __('reports.tax_iva_pdf.th_rate') }}</th>
            <th style="width: 20%; text-align: right; padding: 6px 8px; font-size: 9px; text-transform: uppercase;">{{ __('reports.tax_iva_pdf.th_amount') }}</th>
        </tr>
        <tr>
            <td>{{ __('reports.tax_iva_pdf.row_turnover') }}</td>
            <td class="text-center font-mono">C-00</td>
            <td class="text-center">-</td>
            <td class="text-right font-mono font-bold">{{ number_format($totalGrossRevenue, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('reports.tax_iva_pdf.row_exempt') }}</td>
            <td class="text-center font-mono">C-01</td>
            <td class="text-center font-mono">0%</td>
            <td class="text-right font-mono">{{ number_format($exemptSalesTotal, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('reports.tax_iva_pdf.row_taxable_base') }}</td>
            <td class="text-center font-mono">C-03</td>
            <td class="text-center font-mono">16%</td>
            <td class="text-right font-mono">{{ number_format($taxableBase, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="background-color: #f0fdf4;">
            <td><strong>{{ __('reports.tax_iva_pdf.row_iva_liquidado') }}</strong></td>
            <td class="text-center font-mono font-bold">C-10</td>
            <td class="text-center font-mono font-bold">16%</td>
            <td class="text-right font-mono font-bold" style="color: #15803d;">{{ number_format($ivaLiquidado, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('reports.tax_iva_pdf.row_acquisitions') }}</td>
            <td class="text-center font-mono">C-15</td>
            <td class="text-center">-</td>
            <td class="text-right font-mono">{{ number_format($deductibleExpenseTotal, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="background-color: #faf5ff;">
            <td><strong>{{ __('reports.tax_iva_pdf.row_iva_dedutivel') }}</strong></td>
            <td class="text-center font-mono font-bold">C-20</td>
            <td class="text-center font-mono font-bold">16%</td>
            <td class="text-right font-mono font-bold" style="color: #7e22ce;">{{ number_format($ivaDedutivel, 2, ',', '.') }} MT</td>
        </tr>
    </table>

    <!-- QUADRO III: RESULTADO FISCAL -->
    @if($impostoAPagar > 0)
    <div class="result-box result-box-payable">
        <table style="width: 100%;">
            <tr>
                <td style="width: 70%;">
                    <div style="font-size: 11px; font-weight: bold; text-transform: uppercase;">
                        {{ __('reports.tax_iva_pdf.result_payable_title') }}
                    </div>
                    <div style="font-size: 8.5px; margin-top: 3px;">
                        {{ __('reports.tax_iva_pdf.result_payable_desc') }}
                    </div>
                </td>
                <td style="width: 30%; text-align: right;">
                    <div style="font-size: 16px; font-weight: bold;" class="font-mono">
                        {{ number_format($impostoAPagar, 2, ',', '.') }} MT
                    </div>
                </td>
            </tr>
        </table>
    </div>
    @elseif($creditoAReportar > 0)
    <div class="result-box result-box-credit">
        <table style="width: 100%;">
            <tr>
                <td style="width: 70%;">
                    <div style="font-size: 11px; font-weight: bold; text-transform: uppercase;">
                        {{ __('reports.tax_iva_pdf.result_credit_title') }}
                    </div>
                    <div style="font-size: 8.5px; margin-top: 3px;">
                        {{ __('reports.tax_iva_pdf.result_credit_desc') }}
                    </div>
                </td>
                <td style="width: 30%; text-align: right;">
                    <div style="font-size: 16px; font-weight: bold;" class="font-mono">
                        {{ number_format($creditoAReportar, 2, ',', '.') }} MT
                    </div>
                </td>
            </tr>
        </table>
    </div>
    @else
    <div class="result-box" style="background-color: #f1f5f9; border: 1px solid #94a3b8;">
        <strong>{{ __('reports.tax_iva_pdf.result_zero_title') }}</strong> {{ __('reports.tax_iva_pdf.result_zero_desc') }}
    </div>
    @endif

    <!-- QUADRO IV: RELAÇÃO DE DOCUMENTOS FISCAIS EMITIDOS (AMOSTRA / RESUMO) -->
    <div class="section-title">{{ __('reports.tax_iva_pdf.section2_title') }}</div>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 13%;">{{ __('reports.tax_iva_pdf.th_date') }}</th>
                <th style="width: 15%;">{{ __('reports.tax_iva_pdf.th_document') }}</th>
                <th style="width: 28%;">{{ __('reports.tax_iva_pdf.th_customer_entity') }}</th>
                <th style="width: 12%;">{{ __('reports.tax_iva_pdf.th_nuit') }}</th>
                <th style="width: 10%; text-align: center;">{{ __('reports.tax_iva_pdf.th_regime') }}</th>
                <th style="width: 11%; text-align: right;">{{ __('reports.tax_iva_pdf.th_base') }}</th>
                <th style="width: 11%; text-align: right;">{{ __('reports.tax_iva_pdf.th_iva_mt') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales->take(25) as $sale)
                @php
                    $isExempt = ($sale->tax_regime === 'exempt' || (float)$sale->tax_rate == 0 || (float)$sale->tax_amount == 0);
                    $taxAmount = (float)$sale->tax_amount;
                    $calcBase = $isExempt ? (float)$sale->total_amount : ($sale->prices_include_tax ? max(0, (float)$sale->total_amount - $taxAmount) : max(0, ((float)$sale->subtotal - (float)$sale->discount_amount)));
                @endphp
                <tr>
                    <td class="font-mono">{{ $sale->created_at->format('d/m/Y') }}</td>
                    <td class="font-mono font-bold">{{ $sale->invoice_number ?? ('VD#' . $sale->id) }}</td>
                    <td>{{ Str::limit($sale->customer_name ?? __('reports.tax_iva_pdf.consumer_final'), 24) }}</td>
                    <td class="font-mono">{{ $sale->customer_nuit ?? '-' }}</td>
                    <td class="text-center">{{ $isExempt ? __('reports.tax_iva_pdf.regime_exempt') : '16%' }}</td>
                    <td class="text-right font-mono">{{ number_format($calcBase, 2, ',', '.') }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format($taxAmount, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 10px; color: #64748b;">{{ __('reports.tax_iva_pdf.empty_sales') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($sales->count() > 25)
    <div style="font-size: 8px; color: #64748b; margin-top: -4px; margin-bottom: 10px;">
        {{ __('reports.tax_iva_pdf.sample_note_prefix') }} {{ $sales->count() }} {{ __('reports.tax_iva_pdf.sample_note_suffix') }}
    </div>
    @endif

    <!-- DECLARAÇÃO E ASSINATURAS -->
    <table class="signature-table" style="width: 100%;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="signature-box">
                    <strong>{{ __('reports.tax_iva_pdf.sig_accountant') }}</strong><br>
                    <span style="font-size: 8px; color: #64748b;">{{ __('reports.tax_iva_pdf.sig_accountant_sub') }}</span>
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="signature-box">
                    <strong>{{ __('reports.tax_iva_pdf.sig_management') }}</strong><br>
                    <span style="font-size: 8px; color: #64748b;">{{ __('reports.tax_iva_pdf.sig_management_sub') }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ __('reports.tax_iva_pdf.footer_prefix') }} {{ now()->format('d/m/Y H:i:s') }} {{ __('reports.tax_iva_pdf.footer_suffix') }}
    </div>

</body>
</html>

