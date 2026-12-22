@php app()->setLocale(tenant_document_locale($debt->tenant)); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('debts.thermal.meta_title') }} #{{ $payment->id }}</title>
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
            margin-bottom: 6px;
            width: 100%;
            font-weight: bold;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ {{ __('debts.thermal.btn_print') }}</button>
        <a href="{{ route('debts.payments.receipt', ['payment' => $payment->id, 'format' => 'a4']) }}" class="btn-print" style="background: #059669; text-align: center; display: block; text-decoration: none; margin-bottom: 6px;">📄 {{ __('debts.thermal.btn_a4') }}</a>
        <button class="btn-print" style="background: #475569;" onclick="window.close()">✖ {{ __('debts.thermal.btn_close') }}</button>
    </div>

    <!-- Cabeçalho -->
    <div class="text-center">
        @if(!empty($debt->tenant?->logo_url))
            <div style="margin-bottom: 6px;">
                <img src="{{ $debt->tenant->logo_url }}" alt="Logo" style="max-height: 48px; max-width: 150px; object-fit: contain;">
            </div>
        @endif
        <h2 style="margin: 0; font-size: 15px; font-weight: bold;">{{ $debt->tenant?->name ?? config('app.name', 'ZBIZ+') }}</h2>
        <div style="font-size: 11px;">{{ $debt->branch?->name ?? __('debts.thermal.branch_fallback') }}</div>
        @if($debt->tenant?->nuit)
            <div style="font-size: 11px;">NUIT: {{ $debt->tenant->nuit }}</div>
        @endif
        @if($debt->branch?->phone)
            <div style="font-size: 11px;">Tel: {{ $debt->branch->phone }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <!-- Título do Documento -->
    <div class="text-center">
        <div style="font-weight: bold; font-size: 13px;">{{ __('debts.thermal.doc_title') }}</div>
        <div style="font-size: 10px;">{{ __('debts.thermal.doc_subtitle') }}</div>
    </div>

    <div class="divider"></div>

    <div><strong>{{ __('debts.thermal.receipt_no') }}</strong> #RC-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</div>
    <div><strong>{{ __('debts.thermal.debt_ref') }}</strong> #DIV-{{ str_pad($debt->id, 6, '0', STR_PAD_LEFT) }}</div>
    <div><strong>{{ __('debts.thermal.datetime') }}</strong> {{ $payment->created_at->format('d/m/Y H:i') }}</div>
    <div><strong>{{ __('debts.thermal.operator') }}</strong> {{ $payment->user?->name ?? __('debts.doc.register') }}</div>
    <div><strong>{{ __('debts.thermal.customer') }}</strong> {{ $debt->customer_name ?? $debt->customer?->name }}</div>
    @if($debt->customer?->nuit)
        <div><strong>{{ __('debts.thermal.customer_nuit') }}</strong> {{ $debt->customer->nuit }}</div>
    @endif
    @if($debt->customer_phone ?? $debt->customer?->phone)
        <div><strong>{{ __('debts.doc.phone') }}</strong> {{ $debt->customer_phone ?? $debt->customer?->phone }}</div>
    @endif

    <div class="divider"></div>

    <!-- Detalhes da Liquidação -->
    <table class="table">
        <tr>
            <td>{{ __('debts.thermal.original_value') }}</td>
            <td class="text-right">{{ number_format($debt->original_amount ?? $debt->total_amount, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('debts.thermal.payment_method') }}</td>
            <td class="text-right" style="font-weight: bold;">{{ strtoupper($payment->payment_method_text ?? $payment->payment_method ?? __('debts.thermal.cash_fallback')) }}</td>
        </tr>
        @if($payment->notes)
        <tr>
            <td colspan="2" style="font-size: 10px; color: #333;">{{ __('debts.thermal.obs_prefix') }} {{ $payment->notes }}</td>
        </tr>
        @endif
        <tr style="border-top: 1px dashed #000; font-weight: bold; font-size: 13px;">
            <td>{{ __('debts.thermal.amount_paid') }}</td>
            <td class="text-right">{{ number_format($payment->amount, 2, ',', '.') }} MT</td>
        </tr>
        <tr style="border-top: 1px dashed #000;">
            <td>{{ __('debts.thermal.remaining') }}</td>
            <td class="text-right" style="font-weight: bold;">{{ number_format($debt->remaining_amount, 2, ',', '.') }} MT</td>
        </tr>
    </table>

    <div class="divider-double"></div>

    <!-- Status -->
    <div class="text-center" style="font-weight: bold;">
        @if($debt->remaining_amount <= 0.01)
            {{ __('debts.thermal.status_paid') }}
        @else
            {{ __('debts.thermal.status_active_prefix') }} {{ number_format($debt->remaining_amount, 2, ',', '.') }} MT ]
        @endif
    </div>

    <div class="divider"></div>

    <!-- Assinaturas -->
    <div style="margin-top: 20px; text-align: center;">
        <div>______________________________________</div>
        <div style="font-size: 10px; font-weight: bold;">{{ $payment->user?->name ?? __('debts.thermal.operator_sig') }}</div>
        <div style="font-size: 9px; color: #444;">{{ __('debts.thermal.operator_sign_label') }}</div>
    </div>

    <div style="margin-top: 20px; text-align: center;">
        <div>______________________________________</div>
        <div style="font-size: 10px; font-weight: bold;">{{ $debt->customer_name ?? $debt->customer?->name }}</div>
        <div style="font-size: 9px; color: #444;">{{ __('debts.thermal.customer_sign_label') }}</div>
    </div>

    <div class="divider"></div>

    <div class="text-center" style="font-size: 9px; margin-top: 5px;">
        {{ __('debts.thermal.thanks') }}<br>
        {{ __('debts.thermal.processed_by') }} • {{ now()->format('d/m/Y H:i:s') }}
    </div>

    <script>
        window.addEventListener('load', () => {
            if (window.location.search.includes('autoprint=1')) {
                window.print();
            }
        });
    </script>
</body>
</html>

