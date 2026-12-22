@php app()->setLocale(tenant_document_locale($debt->tenant)); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('debts.receipt_a4.meta_title') }} #RC-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }} - {{ $debt->tenant?->name ?? 'ZBIZ+' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 15mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #1e293b;
            background-color: #f1f5f9;
            margin: 0;
            padding: 20px;
        }
        .page-container {
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 18mm 20mm;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .logo {
            max-height: 70px;
            max-width: 200px;
            object-fit: contain;
            margin-bottom: 8px;
        }
        .company-title {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .company-details {
            font-size: 10px;
            color: #475569;
            line-height: 1.35;
        }
        .doc-badge {
            background-color: #0f172a;
            color: #ffffff;
            padding: 10px 16px;
            text-align: right;
            border-radius: 8px;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
            color: #10b981;
        }
        .doc-number {
            font-size: 14px;
            font-weight: bold;
            margin-top: 3px;
            color: #ffffff;
        }
        .info-box-table {
            margin-top: 18px;
            margin-bottom: 18px;
        }
        .info-box {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            background-color: #f8fafc;
            height: 100%;
        }
        .info-box-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 8px;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            letter-spacing: 0.5px;
        }
        .info-box-content {
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
        }
        .financial-table {
            margin-top: 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
        }
        .financial-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 9px 12px;
            letter-spacing: 0.5px;
        }
        .financial-table td {
            padding: 9px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }
        .financial-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .financial-table tr.highlight-payment {
            background-color: #ecfdf5;
            font-weight: bold;
        }
        .financial-table tr.highlight-payment td {
            color: #065f46;
            font-size: 12px;
            border-top: 2px solid #10b981;
            border-bottom: 2px solid #10b981;
        }
        .financial-table tr.remaining-row td {
            font-weight: bold;
            font-size: 11.5px;
        }
        .declaration-box {
            margin-top: 18px;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 10.5px;
            line-height: 1.45;
        }
        .declaration-paid {
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            color: #166534;
        }
        .declaration-partial {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .signatures-table {
            margin-top: 35px;
            page-break-inside: avoid;
        }
        .signatures-table td {
            text-align: center;
            font-size: 10px;
            color: #475569;
            vertical-align: top;
            padding: 0 15px;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            width: 80%;
            margin: 0 auto 6px auto;
        }
        .footer-note {
            margin-top: 25px;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: monospace; }
        
        /* Barra de Ações (Apenas na Visualização de Ecrã) */
        .no-print {
            max-width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
        }
        .btn-primary {
            background-color: #0f172a;
            color: #ffffff;
        }
        .btn-primary:hover {
            background-color: #1e293b;
        }
        .btn-emerald {
            background-color: #059669;
            color: #ffffff;
        }
        .btn-emerald:hover {
            background-color: #047857;
        }
        .btn-outline {
            background-color: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-outline:hover {
            background-color: #f8fafc;
        }
        .btn-close {
            background-color: #64748b;
            color: #ffffff;
        }
        .btn-close:hover {
            background-color: #475569;
        }

        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
            .page-container {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
                width: 100%;
                max-width: 100%;
                min-height: auto;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    @php
        $tenant = $debt->tenant;
        $docSettings = $tenant ? $tenant->getDocumentSettings() : [];
        $isFullyPaid = ($debt->remaining_amount <= 0.01);
        $receiptNumber = 'RC-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT);
        $debtRef = 'DIV-' . str_pad($debt->id, 6, '0', STR_PAD_LEFT);

        // Logo Path
        $logoUrl = null;
        if (!empty($tenant?->logo_url)) {
            $logoUrl = $tenant->logo_url;
        } elseif (!empty($docSettings['logo_url'])) {
            $logoUrl = asset($docSettings['logo_url']);
        }
    @endphp

    <!-- Barra de Ações Superior (Não impressa) -->
    <div class="no-print">
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-primary">
                🖨️ {{ __('debts.receipt_a4.btn_print') }}
            </button>
            <a href="{{ route('debts.payments.receipt', ['payment' => $payment->id, 'download' => 'pdf']) }}" class="btn btn-emerald">
                ⬇️ {{ __('debts.receipt_a4.btn_download') }}
            </a>
            <a href="{{ route('debts.payments.receipt', ['payment' => $payment->id, 'format' => 'thermal']) }}" class="btn btn-outline">
                🧾 {{ __('debts.receipt_a4.btn_thermal') }}
            </a>
        </div>
        <div>
            <button onclick="window.close()" class="btn btn-close">
                ✖ {{ __('debts.doc.close') }}
            </button>
        </div>
    </div>

    <!-- Folha A4 Oficial -->
    <div class="page-container">
        
        <!-- Cabeçalho Oficial Timbrado -->
        <table class="header-table">
            <tr>
                <td style="width: 58%;">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo" class="logo"><br>
                    @endif
                    <div class="company-title">{{ $tenant?->name ?? config('app.name', 'ZBIZ+') }}</div>
                    <div class="company-details">
                        @if(!empty($tenant?->legal_name) && $tenant->legal_name !== $tenant->name)
                            <strong>{{ __('debts.doc.legal_name') }}</strong> {{ $tenant->legal_name }}<br>
                        @endif
                        <strong>NUIT:</strong> {{ $tenant?->nuit ?? __('debts.doc.na') }}<br>
                        <strong>{{ __('debts.doc.address') }}</strong> {{ $tenant?->address ?? 'Moçambique' }}, {{ $tenant?->city ?? '' }}<br>
                        <strong>{{ __('debts.doc.branch') }}</strong> {{ $debt->branch?->name ?? 'Sede Central' }}<br>
                        <strong>{{ __('debts.doc.phone') }}</strong> {{ $tenant?->phone ?? $debt->branch?->phone ?? __('debts.doc.na') }} | <strong>{{ __('debts.doc.email') }}</strong> {{ $tenant?->email ?? __('debts.doc.na') }}
                    </div>
                </td>
                <td style="width: 42%;">
                    <div class="doc-badge">
                        <div class="doc-title">{{ $isFullyPaid ? __('debts.receipt_a4.badge_quittance') : __('debts.receipt_a4.badge_amortization') }}</div>
                        <div class="doc-number">#{{ $receiptNumber }}</div>
                        <div style="font-size: 9.5px; margin-top: 4px; color: #cbd5e1;">
                            {{ __('debts.receipt_a4.original_word') }} &bull; {{ __('debts.receipt_a4.valid_proof') }}
                        </div>
                    </div>
                    <div style="margin-top: 10px; font-size: 10.5px; text-align: right; color: #475569;">
                        <div><strong>{{ __('debts.receipt_a4.payment_date_label') }}</strong> {{ $payment->created_at ? $payment->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</div>
                        <div><strong>{{ __('debts.receipt_a4.debt_ref_label') }}</strong> #{{ $debtRef }}</div>
                        @if($debt->sale_id)
                            <div><strong>{{ __('debts.doc.origin_sale_label') }}</strong> #VD-{{ str_pad($debt->sale_id, 6, '0', STR_PAD_LEFT) }}</div>
                        @endif
                        <div><strong>{{ __('debts.receipt_a4.operator_label') }}</strong> {{ $payment->user?->name ?? auth()->user()?->name ?? __('debts.doc.register') }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Quadro de Dados: Cliente e Conta Corrente -->
        <table class="info-box-table">
            <tr>
                <td style="width: 58%; padding-right: 10px;">
                    <div class="info-box">
                        <div class="info-box-title">{{ __('debts.receipt_a4.debtor_box_title') }}</div>
                        <div class="info-box-content">
                            <strong>{{ __('debts.receipt_a4.name_entity_label') }}</strong> {{ $debt->customer_name ?? $debt->customer?->name ?? __('debts.doc.registered_customer') }}<br>
                            <strong>NUIT:</strong> {{ $debt->customer?->nuit ?? $debt->customer_document ?? __('debts.doc.final_consumer') }}<br>
                            <strong>{{ __('debts.doc.phone') }}</strong> {{ $debt->customer_phone ?? $debt->customer?->phone ?? __('debts.doc.na') }}<br>
                            <strong>{{ __('debts.doc.address') }}</strong> {{ $debt->customer?->address ?? 'Moçambique' }}
                        </div>
                    </div>
                </td>
                <td style="width: 42%;">
                    <div class="info-box">
                        <div class="info-box-title">{{ __('debts.receipt_a4.obligation_status') }}</div>
                        <div class="info-box-content">
                            <strong>{{ __('debts.receipt_a4.current_status_label') }}</strong> 
                            @if($isFullyPaid)
                                <span style="color: #059669; font-weight: bold;">{{ __('debts.doc.fully_settled') }}</span>
                            @else
                                <span style="color: #d97706; font-weight: bold;">{{ __('debts.receipt_a4.active_pending') }}</span>
                            @endif
                            <br>
                            <strong>{{ __('debts.receipt_a4.concession_date') }}</strong> {{ $debt->debt_date ? \Carbon\Carbon::parse($debt->debt_date)->format('d/m/Y') : ($debt->created_at ? \Carbon\Carbon::parse($debt->created_at)->format('d/m/Y') : now()->format('d/m/Y')) }}<br>
                            <strong>{{ __('debts.receipt_a4.due_date_label') }}</strong> {{ $debt->due_date ? \Carbon\Carbon::parse($debt->due_date)->format('d/m/Y') : __('debts.doc.not_stipulated') }}<br>
                            <strong>{{ __('debts.receipt_a4.currency_label') }}</strong> {{ __('debts.receipt_a4.currency_value') }}
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Tabela Demonstrativa da Liquidação Financeira -->
        <table class="financial-table">
            <thead>
                <tr>
                    <th style="width: 60%; text-align: left;">{{ __('debts.receipt_a4.th_description') }}</th>
                    <th style="width: 40%; text-align: right;">{{ __('debts.receipt_a4.th_amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ __('debts.receipt_a4.original_debt') }}</strong><br>
                        <span style="font-size: 10px; color: #64748b;">
                            {{ __('debts.receipt_a4.original_debt_sub') }}
                        </span>
                    </td>
                    <td class="text-right font-mono" style="font-size: 11.5px;">
                        {{ number_format($debt->original_amount ?? $debt->total_amount, 2, ',', '.') }} MT
                    </td>
                </tr>
                @php
                    $previousAmortizations = max(0, ($debt->original_amount ?? $debt->total_amount) - $debt->remaining_amount - $payment->amount);
                @endphp
                @if($previousAmortizations > 0.01)
                <tr>
                    <td>
                        <strong>{{ __('debts.receipt_a4.prev_amortized') }}</strong><br>
                        <span style="font-size: 10px; color: #64748b;">
                            {{ __('debts.receipt_a4.prev_amortized_sub') }}
                        </span>
                    </td>
                    <td class="text-right font-mono" style="color: #475569;">
                        - {{ number_format($previousAmortizations, 2, ',', '.') }} MT
                    </td>
                </tr>
                @endif
                <tr class="highlight-payment">
                    <td>
                        <strong style="font-size: 12.5px;">{{ __('debts.receipt_a4.amount_this_op') }}</strong><br>
                        <span style="font-size: 10.5px; font-weight: normal; color: #047857;">
                            {{ __('debts.receipt_a4.payment_means_prefix') }} <strong>{{ strtoupper($payment->payment_method_text ?? $payment->payment_method ?? __('debts.receipt_a4.cash_fallback')) }}</strong>
                            @if($payment->notes) &bull; {{ __('debts.receipt_a4.obs_prefix') }} {{ $payment->notes }} @endif
                        </span>
                    </td>
                    <td class="text-right font-mono" style="font-size: 14px;">
                        {{ number_format($payment->amount, 2, ',', '.') }} MT
                    </td>
                </tr>
                <tr class="remaining-row">
                    <td>
                        <strong>{{ __('debts.receipt_a4.remaining_label') }}</strong><br>
                        <span style="font-size: 10px; color: #64748b;">
                            {{ __('debts.receipt_a4.remaining_sub') }}
                        </span>
                    </td>
                    <td class="text-right font-mono" style="font-size: 12.5px; color: {{ $isFullyPaid ? '#059669' : '#e11d48' }};">
                        {{ number_format($debt->remaining_amount, 2, ',', '.') }} MT
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Termo Formal de Declaração de Quitação / Amortização -->
        @if($isFullyPaid)
            <div class="declaration-box declaration-paid">
                <strong>{{ __('debts.receipt_a4.decl_total_title') }}</strong><br>
                {{ __('debts.receipt_a4.decl_total_p1') }} <strong>{{ number_format($payment->amount, 2, ',', '.') }} MT</strong> {{ __('debts.receipt_a4.decl_total_p2') }} <strong>#{{ $debtRef }}</strong>{{ __('debts.receipt_a4.decl_total_p3') }} <strong>{{ $debt->customer_name ?? $debt->customer?->name }}</strong> {{ __('debts.receipt_a4.decl_total_p4') }}
            </div>
        @else
            <div class="declaration-box declaration-partial">
                <strong>{{ __('debts.receipt_a4.decl_partial_title') }}</strong><br>
                {{ __('debts.receipt_a4.decl_partial_p1') }} <strong>{{ number_format($payment->amount, 2, ',', '.') }} MT</strong> {{ __('debts.receipt_a4.decl_partial_p2') }} <strong>#{{ $debtRef }}</strong>{{ __('debts.receipt_a4.decl_partial_p3') }} <strong>{{ number_format($debt->remaining_amount, 2, ',', '.') }} MT</strong>{{ __('debts.receipt_a4.decl_partial_p4') }}
            </div>
        @endif

        @if($debt->notes)
            <div style="margin-top: 12px; font-size: 10px; color: #64748b; background: #f8fafc; padding: 8px 12px; border-radius: 6px; border: 1px solid #e2e8f0;">
                <strong>{{ __('debts.receipt_a4.account_notes_label') }}</strong> {{ $debt->notes }}
            </div>
        @endif

        <!-- Assinaturas Formais e Carimbo -->
        <table class="signatures-table">
            <tr>
                <td style="width: 50%;">
                    <div class="sig-line"></div>
                    <strong>{{ __('debts.receipt_a4.sig_creditor_operator') }}</strong><br>
                    <span>{{ $payment->user?->name ?? auth()->user()?->name ?? __('debts.receipt_a4.sig_operator_fallback') }}</span><br>
                    <span style="font-size: 9px; color: #94a3b8;">{{ __('debts.doc.sig_stamp') }}</span>
                </td>
                <td style="width: 50%;">
                    <div class="sig-line"></div>
                    <strong>{{ __('debts.receipt_a4.sig_client_debtor') }}</strong><br>
                    <span>{{ $debt->customer_name ?? $debt->customer?->name }}</span><br>
                    <span style="font-size: 9px; color: #94a3b8;">{{ __('debts.doc.sig_compliance') }}</span>
                </td>
            </tr>
        </table>

        <!-- Nota de Rodapé -->
        <div class="footer-note">
            {{ __('debts.receipt_a4.footer_prefix') }} <strong>ZBIZ+ Enterprise Cloud & POS Suite</strong> &bull; {{ now()->format('d/m/Y H:i:s') }}<br>
            {{ __('debts.receipt_a4.developed_by') }} Fdsmultiservices &bull; {{ __('debts.receipt_a4.support_line') }} (+258) 86 213 4230 &bull; fdsmultiservices@gmail.com
        </div>

    </div>

</body>
</html>
