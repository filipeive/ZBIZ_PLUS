<?php

/*
|--------------------------------------------------------------------------
| Top bar: search, branch, notifications, trial, user menu (English)
|--------------------------------------------------------------------------
| Items shared with the sidebar (Profile & Account, Settings, Sign Out, name
| fallback, POS title) reuse the nav.* keys.
*/

return [

    'page_title_default' => 'Dashboard',

    'search' => [
        'placeholder'  => 'Search products, sales, customers…',
        'quick_access' => 'Quick Access',
        'new_sale'     => 'New Sale',
        'products'     => 'Products',
        'expenses'     => 'Expenses',
        'reports'      => 'Reports',
        'debts'        => 'Receivables',
        'stock'        => 'Stock',
        'loading'      => 'Searching…',
        'no_results'   => 'No results for',
        'see_full'     => 'See full search →',
        'see_all_for'  => 'See all results for',
    ],

    'branch' => [
        'fallback' => 'Branch',
        'switch'   => 'Switch Branch',
        'none'     => 'No branches',
    ],

    'notifications' => [
        'title'           => 'Notifications',
        'mark_read'       => 'Mark Read',
        'center'          => 'Center',
        'low_stock_title' => 'Low Stock & Expiry',
        'low_stock_items' => 'product(s) expiring or low on stock',
        'none_pending'    => 'No pending notifications!',
        'see_all'         => 'See all notifications →',
    ],

    'trial' => [
        'badge_title'  => 'Trial Plan: :days day(s) remaining. Click to see details and activate a license.',
        'label'        => 'Trial:',
        'expired'      => 'Expired',
        'expired_full' => 'Trial Expired',
        'activate'     => 'Activate',
    ],

    'user' => [
        'trial_short'   => 'Trial',
        'expired_short' => 'exp.',
        'active'        => 'Active',
        'plan_active'   => 'Active Plan',
        'owner_console' => 'Owner Console',
    ],

    'theme' => [
        'to_light' => 'Switch to Light Mode',
        'to_dark'  => 'Switch to Dark Mode',
    ],

];
