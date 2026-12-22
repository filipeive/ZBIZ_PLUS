<?php

return [
    // Page / header
    'page_title' => 'Stock Reviews',
    'page_heading' => 'Stock Reviews: offline sales without enough stock',
    'header_title' => 'Stock Reviews',
    'header_subtitle' => 'Sales made offline when the recorded stock was not enough. The sale is recorded; the stock discrepancy still needs to be reconciled.',

    // Stat cards
    'stat_pending_title' => 'Pending reviews',
    'stat_pending_subtitle' => 'Offline sales with discrepancy to reconcile',
    'stat_units_title' => 'Units short',
    'stat_units_subtitle' => 'Sold without recorded stock (pending)',

    // Status filter tabs
    'filter_pending' => 'Pending',
    'filter_resolved' => 'Reconciled',
    'filter_all' => 'All',

    // Empty state
    'empty_title' => 'No stock reviews',
    'empty_description' => 'There are no offline sales with a stock discrepancy in this filter.',

    // Table headers
    'col_sale' => 'Sale',
    'col_product' => 'Product',
    'col_sold' => 'Sold',
    'col_deducted' => 'Deducted',
    'col_shortfall' => 'Short',
    'col_status' => 'Status',
    'col_resolution' => 'Reconciliation',

    // Rows
    'sale_label' => 'Sale',
    'sale_deleted' => '(deleted)',
    'sold_as' => 'sold as',
    'batch_shortfall' => 'Valid batches short:',
    'badge_pending' => 'Pending',
    'badge_resolved' => 'Reconciled',
    'reason_placeholder' => 'Reason (required)',
    'btn_resolve' => 'Reconcile',
    'requires_permission' => 'Requires stock-adjustment permission.',
];
