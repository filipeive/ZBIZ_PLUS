<?php

return [
    // Page / header
    'page_title' => 'Cash Shifts (Z Close)',
    'page_heading' => 'Shift Auditing & Cash Closures',
    'header_title' => 'Cash Shifts & Z Close',
    'header_description' => 'Management of float funds, blind operator closures and shortage/surplus auditing.',

    // Top controls
    'hide_metrics' => 'Hide Metrics',
    'show_metrics' => 'Show Metrics',
    'view_cards_title' => 'Card Mode (Mobile / Tablet)',
    'view_cards' => 'Cards',
    'view_table_title' => 'Table Mode (Desktop)',
    'view_table' => 'Table',
    'go_to_pos' => 'Go to POS',

    // Filters
    'filter_date_from' => 'Start Date:',
    'filter_date_to' => 'End Date:',
    'filter_operator' => 'Cashier:',
    'filter_all_operators' => 'All Operators',
    'filter_status' => 'Shift Status:',
    'filter_all_statuses' => 'All Statuses',
    'filter_status_open' => 'Open (In Progress)',
    'filter_status_closed' => 'Closed (Ended)',
    'filter_submit' => 'Filter',
    'filter_clear' => 'Clear Filters',

    // Stat cards
    'stat_total_title' => 'Total Shifts',
    'stat_total_unit' => 'shifts',
    'stat_total_subtitle' => 'shift(s) currently in progress',
    'stat_open_title' => 'Open Shifts',
    'stat_open_unit' => 'drawers',
    'stat_open_subtitle' => 'Drawers in active operation right now',
    'stat_shortages_title' => 'Shortages',
    'stat_shortages_subtitle' => 'Negative differences found in blind closure',
    'stat_surpluses_title' => 'Cash Surpluses',
    'stat_surpluses_subtitle' => 'Cash excess found at closure',

    // Collapsed metrics bar
    'collapsed_total' => 'Total Shifts:',
    'collapsed_open' => 'Open:',
    'collapsed_shortages' => 'Shortages:',
    'collapsed_surpluses' => 'Surpluses:',
    'expand' => 'Expand',

    // Cards / rows
    'sales_count' => '{1} :count sale|[2,*] :count sales',
    'badge_open' => 'Open',
    'badge_closed' => 'Closed',
    'operator_fallback' => 'Operator',
    'branch_fallback' => 'Main Store',
    'opened_label' => 'Opened:',
    'closed_label' => 'Closed:',
    'still_open' => 'Still open',
    'opening_fund_label' => 'Opening Fund:',
    'system_balance_label' => 'System Balance:',
    'physical_count_label' => 'Physical Count:',
    'difference_label' => 'Difference',
    'balanced' => 'Balanced (0.00 MT)',
    'in_progress' => 'In progress...',
    'action_audit' => 'View Shift Audit',
    'action_print' => 'Print Z Close (80mm)',

    // Empty state
    'empty_title' => 'No cash shift found',
    'empty_description_grid' => 'There are no shifts recorded for the selected filters or period.',
    'empty_description_table' => 'There are no shifts recorded for the selected period.',

    // Table headers
    'col_shift' => 'Shift',
    'col_operator_branch' => 'Operator & Branch',
    'col_opened' => 'Opened',
    'col_closed' => 'Closed',
    'col_opening_fund' => 'Opening Fund',
    'col_system_balance' => 'System Balance',
    'col_physical_count' => 'Physical Count',
    'col_difference' => 'Difference (Short/Over)',
    'col_status' => 'Status',
    'col_audit_receipt' => 'Audit & Receipt',
    'col_z_receipt' => 'Z Receipt',
    'action_audit_detail' => 'View detailed audit',
];
