@php
    app()->setLocale(tenant_document_locale($tenant));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('receipt_book.doc_title') }}</title>
    <style>
        @page {
            size: A4;
            margin: 15mm 10mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10px;
            line-height: 1.4;
            color: #000;
        }
        .page {
            page-break-after: always;
            width: 100%;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .header h1 {
            font-size: 14px;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .header .subtitle {
            font-size: 9px;
            color: #555;
            margin-top: 3px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 8px;
        }
        .info-row strong {
            color: #333;
        }
        .table-header {
            background-color: #f0f0f0;
            font-weight: bold;
            border-top: 2px solid #000;
            border-bottom: 1px solid #000;
        }
        .receipt-row {
            border-bottom: 1px dotted #ccc;
            height: 22px;
        }
        .receipt-row td {
            padding: 2px 4px;
            vertical-align: middle;
        }
        .receipt-row .num {
            width: 25px;
            text-align: center;
            font-weight: bold;
        }
        .receipt-row .date {
            width: 60px;
            text-align: center;
            font-size: 9px;
        }
        .receipt-row .payer {
            width: 70px;
        }
        .receipt-row .address {
            width: 80px;
        }
        .receipt-row .description {
            width: 90px;
        }
        .receipt-row .amount {
            width: 55px;
            text-align: right;
            font-family: 'Courier New', Courier, monospace;
        }
        .receipt-row .sign {
            width: 60px;
            text-align: center;
            font-size: 8px;
        }
        .amount-ext {
            font-size: 9px;
            border-bottom: 1px solid #000;
            min-height: 14px;
            padding: 0 3px;
        }
        .sign-box {
            border-bottom: 1px solid #000;
            height: 20px;
            margin-top: 2px;
        }
        .legend {
            font-size: 7px;
            color: #666;
            margin-top: 3px;
            font-style: italic;
        }
        .page-number {
            text-align: center;
            font-size: 9px;
            color: #999;
            margin-top: 5px;
            border-top: 1px solid #ccc;
            padding-top: 3px;
        }
        .footer-note {
            font-size: 7px;
            color: #888;
            text-align: center;
            margin-top: 5px;
            font-style: italic;
        }
        .fillable-box {
            border: 1px solid #999;
            background-color: #fff;
            display: inline-block;
            min-width: 30px;
            text-align: center;
        }
        .instructions {
            font-size: 8px;
            color: #555;
            border: 1px solid #ccc;
            padding: 5px;
            margin: 5px 0;
            background-color: #fafafa;
        }
    </style>
</head>
<body>

    <div class="page">
        <div class="header">
            <h1>{{ __('receipt_book.h1') }}</h1>
            <div class="subtitle">{{ __('receipt_book.subtitle') }}</div>
        </div>

        <div class="info-row">
            <span><strong>{{ __('receipt_book.label_landlord') }}</strong> Filipe Domingos dos Santos</span>
            <span><strong>{{ __('receipt_book.label_tenant') }}</strong> Minora Nhatambo Paquete</span>
        </div>
        <div class="info-row">
            <span><strong>{{ __('receipt_book.label_address') }}</strong> 1 de Maio B, Cidade de Quelimane</span>
            <span><strong>{{ __('receipt_book.label_property_location') }}</strong> Avenida Eduardo Mondlane</span>
        </div>
        <div class="info-row">
            <span><strong>{{ __('receipt_book.label_activity') }}</strong> Reprografia, Serigrafia & Escritório</span>
            <span><strong>{{ __('receipt_book.label_monthly_rent') }}</strong> MT 5.000,00</span>
        </div>
        
        <div class="instructions">
            <strong>{{ __('receipt_book.instructions_label') }}</strong> {{ __('receipt_book.instructions_body1') }} 
            {{ __('receipt_book.instructions_body2') }}
        </div>

        <table width="100%">
            <thead class="table-header">
                <tr>
                    <th class="num">{{ __('receipt_book.col_num') }}</th>
                    <th class="date">{{ __('receipt_book.col_date') }}</th>
                    <th class="payer">{{ __('receipt_book.col_payer') }}</th>
                    <th class="address">{{ __('receipt_book.col_address') }}</th>
                    <th class="description">{{ __('receipt_book.col_description') }}</th>
                    <th class="amount">{{ __('receipt_book.col_amount') }}</th>
                    <th class="sign">{{ __('receipt_book.col_sign') }}</th>
                </tr>
            </thead>
            <tbody>
                <!-- Linha 1: Janeiro -->
                <tr class="receipt-row">
                    <td class="num">1</td>
                    <td class="date">01/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Janeiro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 2: Fevereiro -->
                <tr class="receipt-row">
                    <td class="num">2</td>
                    <td class="date">02/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Fevereiro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 3: Março -->
                <tr class="receipt-row">
                    <td class="num">3</td>
                    <td class="date">03/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Março 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 4: Abril -->
                <tr class="receipt-row">
                    <td class="num">4</td>
                    <td class="date">04/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Abril 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 5: Maio -->
                <tr class="receipt-row">
                    <td class="num">5</td>
                    <td class="date">05/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Maio 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 6: Junho -->
                <tr class="receipt-row">
                    <td class="num">6</td>
                    <td class="date">06/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Junho 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 7: Julho -->
                <tr class="receipt-row">
                    <td class="num">7</td>
                    <td class="date">07/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Julho 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 8: Agosto -->
                <tr class="receipt-row">
                    <td class="num">8</td>
                    <td class="date">08/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Agosto 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 9: Setembro -->
                <tr class="receipt-row">
                    <td class="num">9</td>
                    <td class="date">09/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Setembro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 10: Outubro -->
                <tr class="receipt-row">
                    <td class="num">10</td>
                    <td class="date">10/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Outubro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 11: Novembro -->
                <tr class="receipt-row">
                    <td class="num">11</td>
                    <td class="date">11/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Novembro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
                
                <!-- Linha 12: Dezembro -->
                <tr class="receipt-row">
                    <td class="num">12</td>
                    <td class="date">12/2026</td>
                    <td class="payer">Minora N.</td>
                    <td class="address">17 Setembro</td>
                    <td class="description">{{ __('receipt_book.rent_month') }} Dezembro 2026</td>
                    <td class="amount">5.000,00</td>
                    <td class="sign">
                        <div class="sign-box"></div>
                    </td>
                </tr>
                <tr><td colspan="7" class="amount-ext">{{ __('receipt_book.in_words_label') }} CINCO MIL METICAIS</td></tr>
            </tbody>
        </table>

        <div class="page-number">
            {{ __('receipt_book.page_label') }}
        </div>

        <div class="footer-note">
            {{ __('receipt_book.footer1') }}
            <br>
            {{ __('receipt_book.footer2') }}
        </div>
    </div>
</body>
</html>
