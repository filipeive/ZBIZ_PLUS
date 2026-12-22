<?php

/*
|--------------------------------------------------------------------------
| Accounts Receivable & Credit (EN)
|--------------------------------------------------------------------------
| Listings lot 4: debts/index.blade.php.
| Data (debtor name/phone/employee, dates, amounts) is not translated.
*/

return [

    'index' => [
        'title'              => 'Accounts Receivable / Credit Management',
        'page_title'         => 'Accounts Receivable & Credit',

        // Header
        'header'             => 'Accounts Receivable & Credit',
        'subtitle'           => 'Track customer credit, corporate debts, collections and the repayment history.',

        // View switcher
        'view_grid_title'    => 'Grid Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Actions
        'report_debtors'       => 'Debtors Report',
        'report_debtors_short' => 'Report',
        'new_debt_title'       => 'Record Debt',
        'new_debt'             => 'Record Debt',

        // Metrics
        'indicators'         => 'Collection Indicators',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',

        // Compact bar
        'compact_total'      => 'To Collect:',
        'compact_overdue'    => 'Overdue:',
        'compact_active'     => 'Active Accounts:',
        'compact_paid_month' => 'Settled This Month:',

        // KPI cards
        'stat_pending'       => 'Total Pending to Collect',
        'stat_pending_desc'  => 'Open balance from customers and credit',
        'stat_overdue'       => 'Overdue Debts / Alert',
        'stat_overdue_desc'  => 'Past the payment deadline',
        'stat_active'        => 'Active Accounts',
        'stat_active_desc'   => 'Debtors with a positive balance',
        'stat_paid'          => 'Settled This Month',
        'stat_paid_desc'     => 'Fully completed repayments',

        // Filters
        'filter_search_ph'   => 'Search by customer, employee or phone...',
        'filter_all_status'  => 'All Statuses',
        'status_active'      => 'Pending (Unpaid)',
        'status_partial'     => 'Partially Paid',
        'status_paid'        => 'Fully Settled',
        'filter_all_types'   => 'All Types',
        'type_product_opt'   => 'Product / Sale Credit',
        'type_money_opt'     => 'Advance / Cash',
        'filter_submit'      => 'Filter',
        'filter_clear_title' => 'Clear Filters',

        // Status badges
        'badge_paid'         => 'Settled',
        'badge_overdue'      => 'Overdue',
        'badge_pending'      => 'Pending',

        // Fallbacks (missing data)
        'fallback_customer'   => 'Walk-in Customer',
        'fallback_no_contact' => 'No contact',

        // Card
        'created_label'      => 'Created:',
        'due_label'          => '• Due:',
        'amortized_label'    => 'Repaid:',
        'balance_due'        => 'Outstanding Balance',
        'view_statement'     => 'View Statement',
        'pay'                => 'Pay',

        // Empty state (grid)
        'empty_grid_title'   => 'No accounts receivable found',
        'empty_grid_desc'    => 'There are no credit or debt records for the selected filters.',
        'empty_grid_cta'     => 'Record New Credit',

        // Table headers
        'th_date'            => 'Record Date',
        'th_debtor'          => 'Debtor / Customer',
        'th_contact'         => 'Contact',
        'th_original'        => 'Original Amount',
        'th_paid'            => 'Already Paid',
        'th_balance'         => 'Outstanding Balance',
        'th_status'          => 'Status',
        'th_actions'         => 'Actions',

        // In-line type label
        'type_money_label'   => 'Loan / Cash',
        'type_product_label' => 'Item Credit',

        // Empty state (table)
        'empty_table_title'  => 'No pending accounts receivable',
        'empty_table_desc'   => 'There are no credit records with the current search parameters.',
    ],

];
