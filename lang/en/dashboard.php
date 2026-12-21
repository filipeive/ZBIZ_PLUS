<?php

/*
|--------------------------------------------------------------------------
| Dashboard (English)
|--------------------------------------------------------------------------
*/

return [

    'page_title' => 'Control Panel',

    'greeting' => [
        'morning'       => 'Good morning',
        'afternoon'     => 'Good afternoon',
        'evening'       => 'Good evening',
        'name_fallback' => 'Operator',
    ],

    'header' => [
        'active_branch_fallback' => 'Active Branch',
        'subtitle'               => 'Real-time operational summary of sales, stock and liquidity.',
    ],

    'actions' => [
        'pos_terminal'     => 'POS Terminal',
        'manual_sale'      => 'Record Manual Sale',
        'shift_open_since' => 'Cash drawer open since',
        'close_shift'      => 'Close Drawer',
        'open_shift'       => 'Open Drawer',
        'new_product'      => 'New Product',
        'stock'            => 'Stock',
    ],

    'cards' => [
        'business_value'     => 'Real Business Value',
        'business_value_sub' => 'Cash on hand + receivables',
        'today_sales'        => 'Today\'s Sales',
        'vs_yesterday'       => 'vs yesterday',
        'month_total'        => 'Month Total',
        'items_sold_today'   => 'Items Sold Today',
        'items'              => 'items',
        'items_sold_sub'     => 'Quantity recorded in the day shift',
        'real_profit'        => 'Real Profit',
        'net_margin'         => 'Net Margin:',
        'receivable'         => 'Receivable (Credit)',
        'receivable_sub'     => 'Total pending in debts',
    ],

    'chart' => [
        'last_7_days'     => 'Last 7 Days',
        'sales_series'    => 'Sales (MT)',
        'expenses_series' => 'Expenses (MT)',
        'days'            => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    ],

    'table' => [
        'title'        => 'Recent Sales',
        'subtitle'     => 'Latest recorded transactions',
        'see_all'      => 'See All',
        'datetime'     => 'Date / Time',
        'customer'     => 'Customer',
        'operator'     => 'Operator',
        'payment'      => 'Payment',
        'total'        => 'Total (MT)',
        'actions'      => 'Actions',
        'empty'        => 'No sales recorded today.',
        'view_details' => 'View Sale Details',
        'print_receipt' => 'Print Receipt',
    ],

    'alerts' => [
        'low_stock_title' => 'Low Stock',
        'alerts_suffix'   => 'Alerts',
        'minimum'         => 'Minimum:',
        'unit'            => 'un',
        'manage_catalog'  => 'Manage Full Catalog',
        'expiry_title'    => 'Expiry Alerts',
        'expirations'     => 'Expirations',
        'mute'            => 'Mute alerts',
        'unmute'          => 'Unmute alerts',
        'batch'           => 'Batch:',
        'anarme_report'   => 'ANARME Expiry Report',
    ],

];
