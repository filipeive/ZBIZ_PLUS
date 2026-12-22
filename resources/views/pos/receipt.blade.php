@php(app()->setLocale(tenant_document_locale($sale->tenant)))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('pos_receipt.sale.page_title', ['id' => $sale->id]) }}</title>
    <style>
        @page {
            margin: 0;
            size: 80mm auto;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.2;
            width: 78mm;
            margin: 0 auto;
            padding: 5px;
            color: #000;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 5px 0; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 2px 0; }
        @media print {
            .no-print { display: none; }
        }
        .btn-print {
            padding: 8px 16px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 10px;
            width: 100%;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">{{ __('pos_receipt.sale.print_btn') }}</button>
    </div>

    <div class="text-center">
        @if(!empty($sale->tenant?->logo_url))
            <div style="margin-bottom: 6px;">
                <img src="{{ $sale->tenant->logo_url }}" alt="{{ __('pos_receipt.sale.logo_alt') }}" style="max-height: 48px; max-width: 150px; object-fit: contain;">
            </div>
        @endif
        <h2 style="margin: 0; font-size: 16px;">{{ $sale->tenant?->name ?? config('app.name', 'ZBIZ+') }}</h2>
        <div>{{ $sale->branch?->name ?? __('pos_receipt.sale.branch_fallback') }}</div>
        @if($sale->tenant?->nuit)
            <div>NUIT: {{ $sale->tenant->nuit }}</div>
        @endif
        @if($sale->branch?->phone)
            <div>Tel: {{ $sale->branch->phone }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <div><strong>{{ __('pos_receipt.sale.doc') }}</strong> {{ $sale->official_invoice_title }}</div>
    <div><strong>{{ __('pos_receipt.sale.number') }}</strong> {{ $sale->invoice_number ?? ('#' . str_pad($sale->id, 6, '0', STR_PAD_LEFT)) }}</div>
    <div><strong>{{ __('pos_receipt.sale.date') }}</strong> {{ $sale->created_at->format('d/m/Y H:i') }}</div>
    <div><strong>{{ __('pos_receipt.sale.operator') }}</strong> {{ $sale->user?->name ?? __('pos_receipt.sale.operator_fallback') }}</div>
    <div><strong>{{ __('pos_receipt.sale.customer') }}</strong> {{ $sale->customer_display_name }}</div>
    @if($sale->customer?->nuit || $sale->customer_nuit)
        <div><strong>{{ __('pos_receipt.sale.customer_nuit') }}</strong> {{ $sale->customer?->nuit ?? $sale->customer_nuit }}</div>
    @endif
    @if($sale->order?->restaurantTable)
        <div><strong>{{ __('pos_receipt.sale.table') }}</strong> {{ $sale->order->restaurantTable->name }}</div>
    @endif

    <div class="divider"></div>

    <table class="table">
        <thead>
            <tr>
                <th style="text-align: left;">{{ __('pos_receipt.sale.col_item') }}</th>
                <th class="text-center">{{ __('pos_receipt.sale.col_qty') }}</th>
                <th class="text-right">{{ __('pos_receipt.sale.col_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td colspan="3" style="font-weight: bold;">{{ $item->product_name ?? $item->product?->name ?? __('pos_receipt.sale.item_fallback') }}</td>
                </tr>
                <tr>
                    <td>{{ number_format($item->unit_price, 2, ',', '.') }} MT</td>
                    <td class="text-center">x{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->total_price, 2, ',', '.') }} MT</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <table class="table">
        <tr>
            <td>{{ __('pos_receipt.sale.subtotal') }}</td>
            <td class="text-right">{{ number_format($sale->subtotal, 2, ',', '.') }} MT</td>
        </tr>
        @if($sale->discount_amount > 0)
        <tr>
            <td>{{ __('pos_receipt.sale.discount') }}</td>
            <td class="text-right">-{{ number_format($sale->discount_amount, 2, ',', '.') }} MT</td>
        </tr>
        @endif
        @if($sale->tax_amount > 0)
        <tr>
            <td>{{ __('pos_receipt.sale.vat', ['rate' => number_format($sale->tax_rate, 0)]) }}</td>
            <td class="text-right">{{ number_format($sale->tax_amount, 2, ',', '.') }} MT</td>
        </tr>
        @elseif($sale->tax_regime === 'exempt')
        <tr>
            <td style="font-size: 10px;">{{ __('pos_receipt.sale.vat_regime') }}</td>
            <td class="text-right" style="font-size: 10px;">{{ __('pos_receipt.sale.vat_exempt') }}</td>
        </tr>
        @endif
        <tr style="font-size: 14px; font-weight: bold;">
            <td>{{ __('pos_receipt.sale.total') }}</td>
            <td class="text-right">{{ number_format($sale->total_amount, 2, ',', '.') }} MT</td>
        </tr>
        <tr>
            <td>{{ __('pos_receipt.sale.payment', ['method' => $sale->formatted_payment_method]) }}</td>
            <td class="text-right">{{ number_format($sale->display_amount_paid, 2, ',', '.') }} MT</td>
        </tr>
        @if($sale->payment_method === 'credit')
            @if($sale->debt && $sale->debt->remaining_amount > 0)
            <tr style="font-weight: bold;">
                <td>{{ __('pos_receipt.sale.debt_balance') }}</td>
                <td class="text-right">{{ number_format($sale->debt->remaining_amount, 2, ',', '.') }} MT</td>
            </tr>
            @endif
        @else
            <tr>
                <td>{{ __('pos_receipt.sale.change') }}</td>
                <td class="text-right">{{ number_format($sale->display_change_amount, 2, ',', '.') }} MT</td>
            </tr>
        @endif
    </table>

    <div class="divider"></div>

    <div class="text-center" style="font-size: 10px;">
        <p>{{ __('pos_receipt.sale.thanks') }}</p>
        <p>{{ __('pos_receipt.sale.processed_by') }} <strong>ZBIZ+</strong></p>
    </div>
    <!-- botao de fechar ou fecha automaticamente a janela após 5 segundos de impressão -->
    <div class="text-center">
        <button class="btn-print" onclick="window.close()">{{ __('pos_receipt.sale.close_btn') }}</button>
    </div>
    <script>
        window.onload = function() {
            if (window.location.search.includes('autoprint=1')) {
                window.print();
            }
            //close automatically after printing/ cancel printing
            window.onafterprint = function() {
                //depois de 1 segundo fecha a janela
                setTimeout(function() {
                    window.close();
                }, 300);
            };
        };
    </script>
</body>
</html>
