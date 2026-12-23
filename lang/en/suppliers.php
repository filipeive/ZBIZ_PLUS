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

    'form' => [
        'back'             => 'Back to Suppliers',
        'name'             => 'Company / Supplier Name',
        'name_ph'          => 'E.g.: National Pharmaceutical Distributor, Ltd',
        'contact_person'   => 'Contact Person / Salesperson',
        'contact_ph'       => 'E.g.: Dr. Ana Paula or Mr. Carlos',
        'contact_edit_ph'  => 'E.g.: Dr. Ana Paula',
        'phone'            => 'Phone / Mobile',
        'phone_ph'         => 'E.g.: +258 84 999 8888',
        'email'            => 'Email Address',
        'email_ph'         => 'orders@supplier.co.mz',
        'nuit'             => 'Supplier NUIT',
        'nuit_ph'          => 'E.g.: 400987654',
        'nuit_hint'        => 'Important for invoicing and commercial expenses',
        'address'          => 'Address / Warehouse',
        'address_ph'       => 'E.g.: Machava Industrial Zone, Matola',
        'bank_details'     => 'Bank Details (BIM, BCI, NIB, IBAN)',
        'bank_details_ph'  => 'E.g.: Millennium BIM - Account: 123456789 | NIB: 000100000012345678901',
        'payment_terms'    => 'Payment Terms & Deadlines',
        'payment_terms_ph' => 'E.g.: Cash on Delivery, 15 Days, 30 Days',
        'terms_edit_ph'    => 'E.g.: Cash on Delivery, 30 Days',
        'is_active'        => 'Active / Enabled Supplier',
        'notes'            => 'Internal Notes & Remarks',
        'notes_ph'         => 'Information on supplied products, delivery times, agreed discounts...',
        'cancel'           => 'Cancel',
    ],

    'create' => [
        'title'      => 'New Supplier',
        'page_title' => 'Register New Supplier',
        'heading'    => 'New Commercial Supplier',
        'subtitle'   => 'Record registration details, contact person, NUIT and bank details of the partner.',
        'save'       => 'Save Supplier',
    ],

    'edit' => [
        'title'      => 'Edit Supplier - :name',
        'page_title' => 'Edit Supplier',
        'heading'    => 'Edit Supplier: :name',
        'subtitle'   => 'Update registration details, contacts and payment terms of the partner.',
        'update'     => 'Update Supplier',
    ],

];
