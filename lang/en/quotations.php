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

];
