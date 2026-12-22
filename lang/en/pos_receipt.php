<?php

/*
|--------------------------------------------------------------------------
| Printed POS receipts (English)
|--------------------------------------------------------------------------
| Always issued in the tenant's language (tenant_document_locale), not the
| operator's UI language — see resources/views/pos/receipt.blade.php and
| shift-receipt.blade.php.
*/

return [

    'sale' => [
        'page_title'        => 'Receipt #:id',
        'print_btn'         => 'PRINT RECEIPT (80mm)',
        'branch_fallback'   => 'Main Store',
        'logo_alt'          => 'Logo',
        'doc'               => 'Doc:',
        'number'            => 'No.:',
        'date'              => 'Date:',
        'operator'          => 'Operator:',
        'operator_fallback' => 'Cashier',
        'customer'          => 'Customer:',
        'customer_nuit'     => 'Customer NUIT:',
        'table'             => 'Table:',
        'col_item'          => 'Item',
        'col_qty'           => 'Qty',
        'col_total'         => 'Total',
        'item_fallback'     => 'Item',
        'subtotal'          => 'Subtotal:',
        'discount'          => 'Discount:',
        'vat'               => 'VAT (:rate%):',
        'vat_regime'        => 'VAT Regime:',
        'vat_exempt'        => 'Exempt (Art. 9 CIVA)',
        'total'             => 'TOTAL:',
        'payment'           => 'Payment (:method):',
        'debt_balance'      => 'Outstanding Balance:',
        'change'            => 'Change:',
        'thanks'            => 'Thank you for your business!',
        'processed_by'      => 'Document processed by',
        'close_btn'         => 'CLOSE',
    ],

    'shift' => [
        'page_title'         => 'Cash Close #:id',
        'print_btn'          => '🖨️ PRINT CASH CLOSE (80mm)',
        'close_btn'          => '✖ CLOSE WINDOW',
        'branch_fallback'    => 'Service Counter',
        'report_title'       => 'CASH CLOSE REPORT',
        'report_sub'         => '(Z CLOSE / OPERATOR SHIFT)',
        'shift_no'           => 'Shift No.:',
        'operator'           => 'Operator:',
        'operator_fallback'  => 'Cashier',
        'opened'             => 'Opened:',
        'closed'             => 'Closed:',
        'still_open'         => 'Still Open',
        'duration'           => 'Duration:',
        'sales_count'        => 'Sales Count:',
        'transactions'       => 'transactions',
        'sales_summary'      => 'SHIFT SALES SUMMARY',
        'cash_line'          => '(+) Cash:',
        'mpesa_line'         => '(+) M-Pesa Wallet:',
        'emola_line'         => '(+) e-Mola Wallet:',
        'card_line'          => '(+) Card / POS:',
        'credit_line'        => '(+) Credit / On Account:',
        'total_billed'       => '(=) TOTAL BILLED:',
        'cash_audit'         => 'CASH AUDIT (DRAWER)',
        'opening_float'      => 'Initial Float:',
        'cash_sales'         => '(+) Cash Sales:',
        'expected_system'    => '(=) Expected System Balance:',
        'physical_count'     => 'Actual Physical Count (Blind):',
        'status_exact'       => '✓ STATUS: BALANCED DRAWER (0.00 MT)',
        'status_short'       => '⚠ CASH SHORTAGE: :amount MT',
        'status_short_note'  => '(Cash shortage found during the shift)',
        'status_over'        => '⚠ CASH OVERAGE: +:amount MT',
        'status_over_note'   => '(Cash overage found during the shift)',
        'notes_label'        => 'Remarks / Justification:',
        'operator_sign_fallback' => 'Cash Operator',
        'operator_sign'      => 'Operator Signature',
        'supervisor'         => 'Supervisor / Store Manager',
        'supervisor_sign'    => 'Audit & Review Sign-off',
        'footer'             => 'Processed by ZBIZ+ ERP • :datetime',
    ],

];
