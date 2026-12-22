<?php

/*
|--------------------------------------------------------------------------
| Suppliers & Commercial Partners (EN)
|--------------------------------------------------------------------------
| Listings lot 8: suppliers/index.blade.php.
| Data (name, NUIT, contact, phone, bank details) is not translated.
*/

return [

    'index' => [
        'title'              => 'Suppliers',
        'page_title'         => 'Supplier & Partner Management',

        // Header
        'header'             => 'Suppliers & Commercial Partners',
        'subtitle'           => 'Register of supplier entities, bank details, purchases and associated expenses.',

        // View switcher
        'view_grid_title'    => 'Grid Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Action
        'new_supplier_title' => 'New Supplier',
        'new_supplier'       => 'New Supplier',

        // Metrics
        'indicators'         => 'Supply Indicators',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',

        // Compact bar
        'compact_total'      => 'Total Suppliers:',
        'compact_active'     => 'Active:',
        'compact_inactive'   => 'Inactive:',
        'compact_products'   => 'Linked Items:',

        // KPI cards
        'stat_total'          => 'Total Suppliers',
        'stat_total_desc'     => 'Commercial partners registered',
        'stat_active'         => 'Active Suppliers',
        'stat_active_desc'    => 'Enabled for purchases and expenses',
        'stat_inactive'       => 'Inactive Suppliers',
        'stat_inactive_desc'  => 'Temporarily disabled',
        'stat_products'       => 'Items in Catalogue',
        'stat_products_desc'  => 'Products linked to suppliers',

        // Filters
        'search_ph'          => 'Search by supplier, contact person, NUIT or phone...',
        'filter_all_status'  => 'All Statuses',
        'status_active'      => 'Active (Enabled)',
        'status_inactive'    => 'Inactive (Disabled)',
        'filter_submit'      => 'Filter',
        'filter_clear_title' => 'Clear Filters',

        // Card
        'nuit_label'         => 'NUIT:',
        'nd'                 => 'N/A',
        'toggle_active'      => 'Active (click to disable)',
        'toggle_inactive'    => 'Inactive (click to enable)',
        'no_contact'         => 'No contact',
        'stat_products_label' => 'Products',
        'stat_expenses_label' => 'Expenses',
        'disable'            => 'Disable',
        'enable'             => 'Enable',
        'edit'               => 'Edit',

        // Empty state (grid)
        'empty_grid_title'   => 'No supplier found',
        'empty_grid_desc'    => 'There are no commercial partners registered with the search parameters.',
        'empty_cta'          => 'Register New Supplier',

        // Table headers
        'th_supplier'        => 'Supplier',
        'th_contact'         => 'Contact / NUIT',
        'th_bank'            => 'Bank Details',
        'th_products'        => 'Products',
        'th_expenses'        => 'Expenses',
        'th_status'          => 'Status',
        'th_actions'         => 'Actions',

        // Table
        'terms_label'        => 'Terms:',
        'toggle_title'       => 'Click to toggle status',
        'badge_enabled'      => 'Enabled',
        'badge_disabled'     => 'Disabled',
        'edit_supplier'      => 'Edit Supplier',

        // Empty state (table)
        'empty_table_title'  => 'No supplier registered',
        'empty_table_desc'   => 'There are no suppliers matching the search criteria.',
    ],

];
