<?php

/*
|--------------------------------------------------------------------------
| Sales History & Invoicing (EN)
|--------------------------------------------------------------------------
| Listings lot 3: sales/index.blade.php.
| Data (customer name and phone, sale number, dates, amounts) is not translated.
*/

return [

    'index' => [
        'title'              => 'Sales History',
        'page_title'         => 'Sales History & Invoicing',

        // Payment methods
        'pm_cash'            => 'Cash',
        'pm_mpesa'           => 'M-Pesa',
        'pm_emola'           => 'e-Mola',
        'pm_card'            => 'POS Card',
        'pm_transfer'        => 'Transfer',
        'pm_credit'          => 'Credit / Debt',
        'pm_split'           => 'Mixed',

        // Header
        'header'             => 'Recorded Transactions',
        'subtitle'           => 'Review invoices, receipts and sales issued with date, time and the operator responsible.',

        // Metrics toggle
        'hide_metrics_title' => 'Hide metric cards',
        'show_metrics_title' => 'Show metric cards',
        'hide_metrics'       => 'Hide Metrics',
        'show_metrics'       => 'View Metrics',

        // View switcher
        'view_grid_title'    => 'Card Mode (Mobile / Tablet)',
        'view_grid'          => 'Cards',
        'view_table_title'   => 'Table Mode (Desktop)',
        'view_table'         => 'Table',

        // Actions
        'reports'            => 'Reports',
        'manual_sale'        => 'Manual Sale',
        'pos'                => 'POS Checkout',

        // KPI cards
        'stat_listed'        => 'Sales Listed',
        'stat_listed_sub'    => ':count record(s) visible on this page',
        'stat_volume'        => 'Volume on Page',
        'stat_volume_sub'    => 'Invoiced total of visible items',
        'stat_avg'           => 'Average Ticket (Page)',
        'stat_avg_sub'       => 'Average per listed transaction',
        'stat_discount'      => 'Discounts Granted',
        'stat_discount_sub'  => 'Total rebates on this page',

        // Compact bar
        'compact_sales'      => 'sales (:count on this page)',
        'compact_volume'     => 'Volume:',
        'compact_avg'        => 'Average Ticket:',
        'expand_metrics'     => 'Expand metrics',

        // Filters
        'filter_search'      => 'Search Customer',
        'filter_search_ph'   => 'Customer name or phone...',
        'filter_method'      => 'Payment Method',
        'filter_all_methods' => 'All methods',
        'filter_date_from'   => 'Start Date',
        'filter_date_to'     => 'End Date',
        'filter_submit'      => 'Filter',
        'filter_clear'       => 'Clear',
        'filter_clear_title' => 'Clear active filters',

        // Fallbacks (missing data)
        'fallback_customer'  => 'Final Consumer',
        'fallback_operator'  => 'Operator',
        'fallback_branch'    => 'Head Office',

        // Stock review (offline sale)
        'stock_pending_title'  => 'Offline sale without sufficient stock: stock reconciliation pending',
        'stock_pending'        => 'Stock review',
        'stock_resolved_title' => 'Offline sale stock discrepancy reconciled',
        'stock_resolved'       => 'Stock reconciled',

        // Card
        'total_paid'         => 'Total Paid',
        'view_details'       => 'View Details',
        'print_receipt'      => 'Print Receipt (80mm)',

        // Empty states
        'empty_title'        => 'No sales recorded',
        'empty_desc_grid'    => 'We could not find transactions for the selected filters. Try clearing the search or issuing a new sale.',
        'empty_cta'          => 'Go to POS Checkout',
        'empty_desc_table'   => 'There are no sales for the current filter.',

        // Table headers
        'th_number'          => 'Sale No.',
        'th_datetime'        => 'Date / Time',
        'th_branch'          => 'Branch',
        'th_customer'        => 'Customer',
        'th_operator'        => 'Operator',
        'th_method'          => 'Payment Method',
        'th_total'           => 'Total (MT)',
        'th_actions'         => 'Actions',

        // In-line discount
        'discount_label'     => 'Disc:',
    ],

    'create' => [
        // Wrapper: direct sale (create.blade)
        'direct_meta_title'      => 'Direct Sale Registration',
        'direct_description'     => 'Quick counter billing, invoice-receipt issuance, conversion to orders or credit sale.',
        'open_pos_terminal'      => 'Open POS Terminal',
        'sales_history'          => 'Sales History',
        'bc_sales'               => 'Sales',
        'bc_new_sale'            => 'New Sale',
        // Wrapper: manual sale (manual-create.blade)
        'manual_meta_title'      => 'Register Manual Sale',
        'manual_page_title'      => 'Register Manual Sale & Billing',
        'manual_header_title'    => 'Manual Sale Form',
        'manual_description'     => 'Register sales with quick catalog selection, automatic or manual discounts and date/time customization.',
        'pos_front'              => 'POS Checkout',
        'back_history'           => 'Back to History',
        'bc_manual_sale'         => 'Manual Sale',
        // Shared (both wrappers + cart-panel)
        'cart_finalize'          => 'Cart & Checkout',
        'hide_metrics'           => 'Hide Metrics',
        'show_metrics'           => 'Show Metrics',
        'card_total_catalog'     => 'Total in Catalog',
        'card_physical_products' => 'Physical Products',
        'card_services_available'=> 'Available Services',
        'card_low_stock_alert'   => 'Low Stock Alert',
        'compact_catalog'        => 'Catalog:',
        'compact_products'       => 'Products:',
        'compact_services'       => 'Services:',
        'compact_low_stock'      => 'Low Stock:',
        'expand'                 => 'Expand',
        // Catalog panel (catalog-panel)
        'catalog' => [
            'title'          => 'Item Catalog',
            'available'      => 'available',
            'filter_aria'    => 'Filter by category',
            'all_categories' => 'All Categories',
            'search_ph'      => 'Search name or code (F2)...',
            'clear_search'   => 'Clear search',
            'tab_all'        => 'All',
            'tab_products'   => 'Products',
            'tab_services'   => 'Services',
            'tab_low_stock'  => 'Low Stock',
            'tab_promo'      => 'Promotions',
            'stock_out'      => 'Out of Stock',
            'stock_service'  => 'Service',
            'unavailable'    => 'Unavailable',
            'add'            => 'Add',
            'empty_title'    => 'No items found',
            'empty_desc'     => 'Check the search terms or clear the selected filters.',
            'reset_filters'  => 'Reset All Filters',
            'footer_visible' => 'Visible',
            'footer_products'=> 'Products',
            'footer_services'=> 'Services',
            'footer_low_stock'=> 'Low Stock',
        ],
        // Cart panel (cart-panel)
        'cart' => [
            'total_pay'            => 'Total to Pay',
            'summary_billing'      => 'Summary & Billing',
            'items'                => 'items',
            'retro_date_title'     => 'Set retroactive date/time',
            'clear'                => 'Clear',
            'close_cart_title'     => 'Close Cart',
            'customer'             => 'Customer',
            'customer_ph'          => 'Final / Walk-in Customer',
            'contact'              => 'Contact / Mobile',
            'datetime'             => 'Transaction Date & Time',
            'items_in_cart'        => 'Items in Cart',
            'discount_f3'          => 'Discount (F3)',
            'edit_prices'          => 'Edit Prices',
            'empty_title'          => 'No item selected',
            'empty_desc'           => 'Click the catalog items on the left to add them.',
            'general_discount'     => 'General Discount on Sale',
            'value'                => 'Value',
            'modality'             => 'Mode',
            'fixed_value'          => 'Fixed Value (MT)',
            'percentage'           => 'Percentage (%)',
            'apply_discount'       => 'Apply Discount',
            'reset'                => 'Reset',
            'subtotal_gross'       => 'Gross Subtotal:',
            'item_discount'        => 'Item Discount:',
            'general_discount_row' => 'General Discount:',
            'total_volume'         => 'Total Volume:',
            'net_total'            => 'Net Total',
            'payment_means'        => 'Payment Method',
            'pm_cash'              => 'Cash',
            'pm_card'              => 'Card / POS',
            'pm_transfer'          => 'Bank Transfer',
            'pm_credit'            => 'Credit / Running Account',
            'notes'                => 'Notes',
            'notes_ph'             => 'Optional note on invoice...',
            'amount_received'      => 'Amount Received (MT)',
            'change_due'           => 'Change Due',
            'finalize_sale'        => 'Finalize Sale (Ctrl+Enter)',
            'create_order'         => 'Create Order',
            'register_credit'      => 'Register on Credit',
        ],
        // Modals and drawers (create-modals)
        'modals' => [
            'edit_prices_title'        => 'Manual Per-Item Price Adjustment',
            'th_article'               => 'Item',
            'th_qty'                   => 'Qty',
            'th_base_price'            => 'Base Price',
            'th_final_price'           => 'Final Price (MT)',
            'th_unit_discount'         => 'Unit Discount',
            'cancel'                   => 'Cancel',
            'save_changes'             => 'Save Changes',
            'convert_order_title'      => 'Convert Cart to Order',
            'customer_name'            => 'Customer Name *',
            'phone'                    => 'Phone',
            'description_instructions' => 'Description / Instructions *',
            'delivery_date'            => 'Delivery Date',
            'priority'                 => 'Priority',
            'prio_low'                 => 'Low',
            'prio_medium'              => 'Medium',
            'prio_high'                => 'High',
            'prio_urgent'              => 'Urgent',
            'estimated_amount'         => 'Estimated Amount (MT)',
            'advance'                  => 'Deposit / Advance',
            'confirm_order'            => 'Confirm Order',
            'debt_title'               => 'Credit Sale / Register Debt',
            'warning_label'            => 'Warning:',
            'warning_text'             => 'The products will be deducted from stock immediately and the outstanding balance will be posted to the customer\'s running account.',
            'debt_desc'                => 'Credit Description *',
            'sale_date'                => 'Sale Date *',
            'due_30d'                  => 'Due Date (Default 30d)',
            'debt_notes'               => 'Notes / Payment Terms',
            'debt_notes_ph'            => 'Terms agreed with the customer...',
            'confirm_credit'           => 'Confirm Credit',
        ],
    ],

];
