@php(app()->setLocale(tenant_document_locale($shift->tenant)))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('pos_receipt.shift.page_title', ['id' => $shift->id]) }}</title>
    <style>
        @page {
            margin: 0;
            size: 80mm auto;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.25;
            width: 78mm;
            margin: 0 auto;
            padding: 5px;
            color: #000;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-double { border-top: 2px solid #000; margin: 6px 0; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 2px 0; }
        @media print {
            .no-print { display: none !important; }
        }
        .btn-print {
            padding: 8px 16px;
            background: #0f172a;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 8px;
            width: 100%;
            font-weight: bold;
            font-size: 12px;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border: 1px solid #000;
            font-weight: bold;
            font-size: 11px;
            margin: 4px 0;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">{{ __('pos_receipt.shift.print_btn') }}</button>
        <button class="btn-print" style="background: #475569;" onclick="window.close()">{{ __('pos_receipt.shift.close_btn') }}</button>
    </div>

    <!-- Cabeçalho da Empresa -->
    <div class="text-center">
        @if(!empty($shift->tenant?->logo_url))
            <div style="margin-bottom: 6px;">
                <img src="{{ $shift->tenant->logo_url }}" alt="{{ __('pos_receipt.sale.logo_alt') }}" style="max-height: 48px; max-width: 150px; object-fit: contain;">
            </div>
        @endif
        <h2 style="margin: 0; font-size: 15px; font-weight: bold;">{{ $shift->tenant?->name ?? config('app.name', 'ZBIZ+') }}</h2>
        <div style="font-size: 11px;">{{ $shift->branch?->name ?? __('pos_receipt.shift.branch_fallback') }}</div>
        @if($shift->tenant?->nuit)
            <div style="font-size: 11px;">NUIT: {{ $shift->tenant->nuit }}</div>
        @endif
        @if($shift->branch?->phone)
            <div style="font-size: 11px;">Tel: {{ $shift->branch->phone }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <!-- Título do Documento Fiscal/Operacional -->
    <div class="text-center">
        <div style="font-weight: bold; font-size: 13px;">{{ __('pos_receipt.shift.report_title') }}</div>
        <div style="font-size: 11px;">{{ __('pos_receipt.shift.report_sub') }}</div>
    </div>

    <div class="divider"></div>

    <!-- Metadados do Turno -->
    <div><strong>{{ __('pos_receipt.shift.shift_no') }}</strong> #{{ str_pad($shift->id, 5, '0', STR_PAD_LEFT) }}</div>
    <div><strong>{{ __('pos_receipt.shift.operator') }}</strong> {{ $shift->user?->name ?? __('pos_receipt.shift.operator_fallback') }}</div>
    <div><strong>{{ __('pos_receipt.shift.opened') }}</strong> {{ $shift->opened_at->format('d/m/Y H:i') }}</div>
    <div><strong>{{ __('pos_receipt.shift.closed') }}</strong> {{ $shift->closed_at ? $shift->closed_at->format('d/m/Y H:i') : __('pos_receipt.shift.still_open') }}</div>
    @if($shift->closed_at)
        <div><strong>{{ __('pos_receipt.shift.duration') }}</strong> {{ $shift->opened_at->diffInHours($shift->closed_at) }}h {{ $shift->opened_at->diff($shift->closed_at)->i }}m</div>
    @endif
    <div><strong>{{ __('pos_receipt.shift.sales_count') }}</strong> {{ $shift->sales()->count() }} {{ __('pos_receipt.shift.transactions') }}</div>

    <div class="divider"></div>

    <!-- Resumo por Método de Pagamento -->
    <div style="font-weight: bold; margin-bottom: 2px;">{{ __('pos_receipt.shift.sales_summary') }}</div>
    <table class="table">
        <tr>
            <td>{{ __('pos_receipt.shift.cash_line') }}</td>
            <td class="text-right">{{ number_format($shift->cash_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.shift.mpesa_line') }}</td>
            <td class="text-right">{{ number_format($shift->mpesa_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.shift.emola_line') }}</td>
            <td class="text-right">{{ number_format($shift->emola_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.shift.card_line') }}</td>
            <td class="text-right">{{ number_format($shift->card_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.shift.credit_line') }}</td>
            <td class="text-right">{{ number_format($shift->credit_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="border-top: 1px dashed #000; font-weight: bold;">
            <td>{{ __('pos_receipt.shift.total_billed') }}</td>
            <td class="text-right">{{ number_format($shift->total_sales_amount, 2, ',', '.') }} MT</td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Auditoria de Numerário na Gaveta (Fecho Cego) -->
    <div style="font-weight: bold; margin-bottom: 2px;">{{ __('pos_receipt.shift.cash_audit') }}</div>
    <table class="table">
        <tr>
            <td>{{ __('pos_receipt.shift.opening_float') }}</td>
            <td class="text-right">{{ number_format($shift->opening_balance, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.shift.cash_sales') }}</td>
            <td class="text-right">{{ number_format($shift->cash_sales_total, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="font-weight: bold; border-top: 1px dashed #000;">
            <td>{{ __('pos_receipt.shift.expected_system') }}</td>
            <td class="text-right">{{ number_format($shift->closing_balance_system ?? $shift->expected_cash, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="font-weight: bold;">
            <td>{{ __('pos_receipt.shift.physical_count') }}</td>
            <td class="text-right">{{ number_format($shift->closing_balance_actual ?? 0, 2, ',', '.') }} MT</td>
        </tr>
    </table>

    <div class="divider-double"></div>

    <!-- Situação do Fecho -->
    <div class="text-center">
        @php
            $diff = (float)($shift->difference ?? 0);
        @endphp
        @if(abs($diff) < 0.01)
            <div class="status-badge" style="border-color: #000;">{{ __('pos_receipt.shift.status_exact') }}</div>
        @elseif($diff < 0)
            <div class="status-badge" style="border-color: #000;">{{ __('pos_receipt.shift.status_short', ['amount' => number_format($diff, 2, ',', '.')]) }}</div>
            <div style="font-size: 10px;">{{ __('pos_receipt.shift.status_short_note') }}</div>
        @else
            <div class="status-badge" style="border-color: #000;">{{ __('pos_receipt.shift.status_over', ['amount' => number_format($diff, 2, ',', '.')]) }}</div>
            <div style="font-size: 10px;">{{ __('pos_receipt.shift.status_over_note') }}</div>
        @endif
    </div>

    @if($shift->notes)
        <div class="divider"></div>
        <div style="font-size: 10px;">
            <strong>{{ __('pos_receipt.shift.notes_label') }}</strong><br>
            {{ $shift->notes }}
        </div>
    @endif

    <div class="divider"></div>

    <!-- Linhas de Assinatura para Arquivo Físico -->
    <div style="margin-top: 25px; text-align: center;">
        <div>______________________________________</div>
        <div style="font-size: 10px; font-weight: bold;">{{ $shift->user?->name ?? __('pos_receipt.shift.operator_sign_fallback') }}</div>
        <div style="font-size: 9px; color: #444;">{{ __('pos_receipt.shift.operator_sign') }}</div>
    </div>

    <div style="margin-top: 25px; text-align: center;">
        <div>______________________________________</div>
        <div style="font-size: 10px; font-weight: bold;">{{ __('pos_receipt.shift.supervisor') }}</div>
        <div style="font-size: 9px; color: #444;">{{ __('pos_receipt.shift.supervisor_sign') }}</div>
    </div>

    <div class="divider"></div>

    <div class="text-center" style="font-size: 9px; margin-top: 5px;">
        {{ __('pos_receipt.shift.footer', ['datetime' => now()->format('d/m/Y H:i:s')]) }}
    </div>

    <script>
        // Auto-print imediato
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 400);
        }
    </script>
</body>
</html>

