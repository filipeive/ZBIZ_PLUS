<?php

/*
|--------------------------------------------------------------------------
| Quotations & Commercial Proposals (EN)
|--------------------------------------------------------------------------
| Listings lot 6: quotations/index.blade.php.
| Data (number, customer name/NUIT, dates, amounts, VAT rate) is not translated.
*/

return [

    'index' => [
        'title'              => 'Quotations & Commercial Proposals',
        'page_title'         => 'Commercial Quotations',

        // Header
        'header'             => 'Quotations & Commercial Proposals',
        'subtitle'           => 'Issue formal estimates with VAT calculation, letterhead PDF export and one-click conversion to an invoice.',

        // View switcher
        'view_grid_title'    => 'Grid Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Actions
        'templates'          => 'Templates & VAT',
        'new_quote_title'    => 'New Quotation',
        'new_quote'          => 'New Quotation',

        // Metrics
        'indicators'         => 'Proposals & Quotations Indicators',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',

        // Compact bar
        'compact_all'        => 'Total Issued:',
        'compact_draft'      => 'Drafts:',
        'compact_sent'       => 'Sent:',
        'compact_approved'   => 'Approved:',
        'compact_converted'  => 'Converted to Sale:',

        // KPI cards
        'stat_all'            => 'Total Issued',
        'stat_all_desc'       => 'Estimates generated',
        'stat_draft'          => 'Drafts',
        'stat_draft_desc'     => 'In internal editing',
        'stat_sent'           => 'Sent',
        'stat_sent_desc'      => 'Awaiting response',
        'stat_approved'       => 'Approved',
        'stat_approved_desc'  => 'Ready to invoice',
        'stat_converted'      => 'Converted',
        'stat_converted_desc' => 'Invoiced as a sale',

        // Filters
        'filter_search_ph'   => 'Search by no., customer or NUIT...',
        'filter_all_status'  => 'All Statuses',
        'status_draft'       => 'Draft',
        'status_sent'        => 'Sent',
        'status_approved'    => 'Approved',
        'status_converted'   => 'Converted to Sale',
        'status_rejected'    => 'Rejected',
        'date_from_title'    => 'Date From',
        'date_to_title'      => 'Date To',
        'filter_submit_title' => 'Filter',
        'filter_clear_title'  => 'Clear Filters',

        // Status badges
        'badge_converted'    => 'Converted',
        'badge_approved'     => 'Approved',
        'badge_sent'         => 'Sent',
        'badge_rejected'     => 'Rejected',
        'badge_draft'        => 'Draft',

        // Card
        'nuit_label'         => 'NUIT:',
        'date_issue'         => 'Issue Date:',
        'validity'           => 'Valid Until:',
        'expired_full'       => '(Expired)',
        'subtotal_vat'       => 'Subtotal / VAT:',
        'exempt'             => 'Exempt',
        'total_general'      => 'Grand Total',
        'view_details'       => 'View Details',
        'download_pdf'       => 'Download PDF',

        // Empty state (grid)
        'empty_grid_title'   => 'No quotations found.',
        'empty_grid_desc'    => 'Click "New Quotation" to issue the first commercial proposal.',

        // Table headers
        'th_number'          => 'Quotation No.',
        'th_date'            => 'Date & Validity',
        'th_customer'        => 'Customer / Entity',
        'th_subtotal'        => 'Subtotal',
        'th_vat'             => 'VAT',
        'th_total'           => 'Grand Total',
        'th_status'          => 'Status',
        'th_actions'         => 'Actions',

        // Table (validity + empty)
        'until'              => 'Until',
        'expired_short'      => '(Exp)',
        'empty_table'        => 'No quotations found. Click "+ New Quotation" to issue the first proposal.',
    ],

    'create' => [
        'title'              => 'New Commercial Quotation',
        'page_title'         => 'Issue Quotation',
        'subtitle'           => 'Next Official Number: :number • Letterhead proposal with VAT calculation and commercial terms.',
        'back'               => 'Back to List',
        'sec_items'          => 'Quotation Items & Services',
        'add_line'           => 'Add Line',
        'th_item'            => 'Item / Service Description',
        'th_qty'             => 'Qty',
        'th_unit_price'      => 'Unit Price',
        'th_discount'        => 'Disc. (MT)',
        'th_total'           => 'Total',
        'select_inventory'   => '-- Select from Inventory (Optional) --',
        'item_name_ph'       => 'Name of item or service provided...',
        'item_desc_ph'       => 'Additional specifications, brand, model (optional)...',
        'remove_line'        => 'Remove Line',
        'sec_terms'          => 'Remarks & Commercial Terms',
        'terms_label'        => 'Proposal Terms & Conditions',
        'notes_label'        => 'Internal Notes or Customer Remarks',
        'notes_ph'           => 'E.g.: Expected delivery within 48 hours after deposit confirmation...',
        'sec_recipient'      => 'Quotation Recipient',
        'registered_cust'    => 'Registered Customer (Optional)',
        'walk_in_cust'       => '-- New / Walk-in Customer --',
        'no_phone_short'     => 'No Ph.',
        'cust_name'          => 'Name / Entity',
        'cust_name_ph'       => 'E.g.: ABC Company or Customer Name',
        'cust_nuit'          => 'NUIT',
        'cust_nuit_ph'       => '400...',
        'cust_phone'         => 'Phone',
        'cust_phone_ph'      => '+258...',
        'cust_email'         => 'Email',
        'cust_email_ph'      => 'customer@email.com',
        'cust_address'       => 'Address / Location',
        'cust_address_ph'    => 'City / Neighbourhood',
        'sec_validity_tax'   => 'Validity & Taxes',
        'issue_date'         => 'Issue Date',
        'valid_until'        => 'Valid Until',
        'tax_regime'         => 'VAT Regime',
        'regime_normal'      => 'Standard Regime (16% VAT)',
        'regime_exempt'      => 'Exempt Regime (Art. 9 CIVA)',
        'regime_simplified'  => 'Simplified Regime (ISPC)',
        'tax_rate'           => 'VAT Rate (%)',
        'prices_inc_tax'     => 'Prices incl. VAT',
        'sec_summary'        => 'Quotation Summary',
        'subtotal_label'     => 'Taxable Subtotal:',
        'discounts_label'    => 'Applied Discounts:',
        'tax_total_label'    => 'Total VAT:',
        'grand_total_label'  => 'PROPOSAL TOTAL:',
        'submit'             => 'Issue Official Quotation',
    ],

    'show' => [
        'title'              => 'Quotation :number',
        'page_title'         => 'Quotation Details',
        'subtitle'           => 'Issued on :date • Valid until: :valid',
        'valid_undefined'    => 'Not defined',
        'back'               => 'Back',
        'download_pdf'       => 'Download A4 PDF',
        'wa_soon'            => 'soon',
        'wa_message'         => 'Hello :customer, please find Quotation :number issued by :tenant for a total amount of :amount MT. Valid until :valid.',
        'whatsapp'           => 'WhatsApp',
        'convert_btn'        => 'Convert to Invoice',
        'view_invoice'       => 'View Invoice (:number)',
        'proponent_label'    => 'Proposing Company',
        'nd'                 => 'N/A',
        'country_fallback'   => 'Mozambique',
        'recipient_label'    => 'Proposal Recipient',
        'nuit_prefix'        => 'NUIT:',
        'final_consumer'     => 'Final Consumer',
        'address_fallback'   => 'Address not specified',
        'no_phone'           => 'No phone',
        'quoted_items'       => 'Quoted Items & Services',
        'th_item'            => 'Item / Description',
        'th_qty'             => 'Qty',
        'th_unit_price'      => 'Unit Price',
        'th_discount'        => 'Disc.',
        'th_vat'             => 'VAT',
        'th_total'           => 'Total',
        'exempt'             => 'Exempt',
        'terms_title'        => 'Commercial & Payment Terms:',
        'notes_title'        => 'Internal / Customer Notes:',
        'summary_title'      => 'Financial Summary',
        'subtotal_label'     => 'Taxable Subtotal:',
        'discounts_label'    => 'Discounts Granted:',
        'vat_label'          => 'VAT (:rate):',
        'grand_total_label'  => 'GRAND TOTAL:',
        'bank_title'         => 'Bank Details',
        'account_label'      => 'Account:',
        'nib_label'          => 'NIB:',
        'no_banks'           => 'No bank accounts configured in templates.',
        'modal_title'        => 'Convert to Invoice',
        'invoice_type'       => 'Invoicing Type',
        'type_cash'          => 'Cash Receipt-Invoice (Immediate Payment - FR Series)',
        'type_invoice'       => 'Commercial Invoice (Credit / Term - FT Series)',
        'type_proforma'      => 'Proforma Invoice (FP Series)',
        'payment_method'     => 'Payment Method',
        'pm_transfer'        => 'Bank Transfer',
        'pm_mpesa'           => 'M-Pesa (Vodacom)',
        'pm_emola'           => 'E-Mola (Movitel)',
        'pm_cash'            => 'Cash',
        'pm_card'            => 'Card / Bank POS',
        'pm_credit'          => 'On Credit (Current Account / Debt)',
        'due_date'           => 'Invoice Due Date',
        'convert_info'       => 'Conversion will automatically deduct physical stock items and create the official sale with the corresponding sequential fiscal number.',
        'cancel'             => 'Cancel',
        'confirm_convert'    => 'Confirm & Invoice',
    ],

];
