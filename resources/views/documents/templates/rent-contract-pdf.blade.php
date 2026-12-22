@php(app()->setLocale(tenant_document_locale($tenant)))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('rent_contract.doc_title') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 12px; line-height: 1.55; }
        .container { padding: 24px 28px; }
        h1 { font-size: 20px; text-align: center; margin: 0 0 6px; }
        h2 { font-size: 13px; margin: 18px 0 8px; text-transform: uppercase; }
        p { margin: 0 0 10px; text-align: justify; }
        .parties, .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .parties td { vertical-align: top; width: 50%; padding: 8px 10px 8px 0; }
        .table th, .table td { border: 1px solid #d6d6d6; padding: 8px; }
        .table th { background: #f2f4f7; text-align: left; }
        .muted { color: #666; }
        .signature-grid { width: 100%; margin-top: 40px; }
        .signature-grid td { width: 50%; text-align: center; vertical-align: top; padding: 0 10px; }
        .signature-line { margin-top: 65px; border-top: 1px solid #111; padding-top: 6px; font-size: 11px; }
        .small { font-size: 11px; }
        .section { margin-top: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>{{ __('rent_contract.h1') }}</h1>
        <p class="muted" style="text-align:center;">{{ __('rent_contract.subtitle') }}</p>

        <table class="parties">
            <tr>
                <td>
                    <h2>{{ __('rent_contract.party_landlord') }}</h2>
                    <p><strong>{{ __('rent_contract.label_name') }}</strong> {{ $contract['landlord_name'] }}</p>
                    <p><strong>{{ __('rent_contract.label_marital') }}</strong> {{ $contract['landlord_marital_status'] }}</p>
                    <p><strong>{{ __('rent_contract.label_document') }}</strong> {{ $contract['landlord_document'] }}</p>
                    <p><strong>{{ __('rent_contract.label_address') }}</strong> {{ $contract['landlord_address'] }}</p>
                </td>
                <td>
                    <h2>{{ __('rent_contract.party_tenant') }}</h2>
                    <p><strong>{{ __('rent_contract.label_name') }}</strong> {{ $contract['tenant_name'] }}</p>
                    <p><strong>{{ __('rent_contract.label_marital') }}</strong> {{ $contract['tenant_marital_status'] }}</p>
                    <p><strong>{{ __('rent_contract.label_document') }}</strong> {{ $contract['tenant_document'] }}</p>
                    <p><strong>{{ __('rent_contract.label_address') }}</strong> {{ $contract['tenant_address'] }}</p>
                </td>
            </tr>
        </table>

        <div class="section">
            <p><strong>{{ __('rent_contract.clause1_label') }}</strong> {{ __('rent_contract.clause1_a') }} <strong>{{ $contract['property_location'] }}</strong>{{ __('rent_contract.clause1_b') }} <strong>{{ $contract['business_activity'] }}</strong>.</p>
            <p><strong>{{ __('rent_contract.clause2_label') }}</strong> {{ __('rent_contract.clause2_a') }} <strong>{{ $contract['contract_term'] }}</strong>{{ __('rent_contract.clause2_b') }} <strong>{{ \Carbon\Carbon::parse($contract['contract_start_date'])->format('d/m/Y') }}</strong>{{ __('rent_contract.clause2_c') }}</p>
            <p><strong>{{ __('rent_contract.clause3_label') }}</strong> {{ __('rent_contract.clause3_a') }} <strong>MT {{ number_format((float) $contract['monthly_rent'], 2, ',', '.') }}</strong>{{ __('rent_contract.clause3_b') }} <strong>{{ $contract['payment_day'] }}</strong> {{ __('rent_contract.clause3_c') }} <strong>{{ $contract['payment_methods'] }}</strong>.</p>
            <p><strong>{{ __('rent_contract.clause4_label') }}</strong> {{ __('rent_contract.clause4_a') }} <strong>{{ $contract['prior_notice_days'] }}</strong> {{ __('rent_contract.clause4_b') }}</p>
        </div>

        <div class="section">
            <h2>{{ __('rent_contract.rehab_heading') }}</h2>
            <p>{{ __('rent_contract.rehab_intro') }}</p>

            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 70%;">{{ __('rent_contract.rehab_col_area') }}</th>
                        <th style="width: 30%;">{{ __('rent_contract.rehab_col_value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($contract['rehab_items'] as $item)
                        <tr>
                            <td>{{ $item['label'] }}</td>
                            <td>MT {{ number_format((float) $item['amount'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><strong>{{ __('rent_contract.rehab_total_label') }}</strong></td>
                        <td><strong>MT {{ number_format((float) $contract['rehab_total_investment'], 2, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>

            <p><strong>{{ __('rent_contract.mech_label') }}</strong> {{ __('rent_contract.mech_a') }} <strong>MT {{ number_format((float) $contract['rent_paid_amount'], 2, ',', '.') }}</strong> {{ __('rent_contract.mech_b') }} <strong>MT {{ number_format((float) $contract['rehab_monthly_deduction'], 2, ',', '.') }}</strong> {{ __('rent_contract.mech_c') }} <strong>{{ $contract['rehab_estimated_months'] }}</strong> {{ __('rent_contract.mech_d') }}</p>
        </div>

        @if(!empty($contract['special_clauses']))
            <div class="section">
                <h2>{{ __('rent_contract.special_heading') }}</h2>
                <p>{{ $contract['special_clauses'] }}</p>
            </div>
        @endif

        <div class="section">
            <p>{{ __('rent_contract.closing_copies') }}</p>
            <p><strong>{{ __('rent_contract.label_place') }}</strong> {{ $contract['issue_location'] }} &nbsp;&nbsp;&nbsp; <strong>{{ __('rent_contract.label_date') }}</strong> ____ / ____ / ______</p>
        </div>

        <table class="signature-grid">
            <tr>
                <td>
                    <div class="signature-line">{{ __('rent_contract.sign_landlord') }}</div>
                    <div class="small">{{ $contract['landlord_name'] }}</div>
                </td>
                <td>
                    <div class="signature-line">{{ __('rent_contract.sign_tenant') }}</div>
                    <div class="small">{{ $contract['tenant_name'] }}</div>
                </td>
            </tr>
        </table>

        <table class="signature-grid">
            <tr>
                <td>
                    <div class="signature-line">{{ __('rent_contract.witness1') }}</div>
                </td>
                <td>
                    <div class="signature-line">{{ __('rent_contract.witness2') }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
