<?php

/*
|--------------------------------------------------------------------------
| Point of Sale (POS) — main screen (English)
|--------------------------------------------------------------------------
| Lot 1: index, header, catalog, cart and mobile nav.
| (Modals, scripts and receipts follow in later lots.)
*/

return [

    'index' => [
        'page_title' => 'ZBIZ+ POS 2.0 | Point of Sale & Checkout',
    ],

    'header' => [
        'go_dashboard'    => 'Go to Main Dashboard',
        'main_counter'    => 'Main Counter',
        'operator'        => 'Operator',
        'shift'           => 'Shift',
        'close_drawer'    => 'Close Drawer',
        'close_shift_aria' => 'Close current cash shift',
        'open_drawer'     => 'Open Drawer',
        'open_shift_aria' => 'Open a new cash shift',
        'tables_aria'     => 'Open the restaurant table map (F7)',
        'tables_title'    => 'Table Map (F7)',
        'tables_label'    => 'Tables:',
        'occupied_suffix' => 'occupied',
        'online'          => 'ONLINE',
        'offline_cache'   => 'OFFLINE (Sales Cached)',
        'sync'            => 'Sync',
        'review'          => 'Review',
        'exit_title'      => 'Close the Point of Sale and go back to the Main Dashboard',
        'exit'            => 'Exit POS',
    ],

    'catalog' => [
        'search_placeholder' => '[F2] Scan Barcode, SKU or Name...',
        'search_aria'    => 'Search product by barcode, SKU or name',
        'clear_search_aria' => 'Clear search text',
        'all'            => 'All',
        'products'       => 'Products',
        'services'       => 'Services',
        'low_stock'      => 'Low Stock',
        'all_categories' => 'All Categories',
        'loading'        => 'Loading the store catalog...',
        'empty_title'    => 'No item or service found',
        'empty_sub'      => 'Try a different term or clear the filters to see the available products.',
        'clear_filters'  => 'Clear Filters and Show All',
        'promo'          => 'PROMO',
        'service_label'  => 'Service',
        'qty_prefix'     => 'Qty: ',
        'listed'         => 'Listed:',
        'items'          => 'Items:',
        'services_count' => 'Services:',
        'active'         => 'Catalog Active',
    ],

    'cart' => [
        'customer_label'      => 'Sale Customer',
        'walk_in'             => 'Walk-in Customer (End Consumer)',
        'change_customer_aria' => 'Change the current sale customer (F4)',
        'customer_btn'        => '[F4] Customer',
        'service_label'       => 'Service:',
        'occupied'            => 'Occupied',
        'free'                => 'Free',
        'seats_suffix'        => 'seats',
        'counter_sale'        => 'Counter Sale (No Table)',
        'unlink_table_title'  => 'Unlink table and go back to Counter',
        'change_table'        => 'Change Table',
        'tables_f7'           => 'Tables (F7)',
        'open_bill'           => 'Open bill:',
        'items_launched_suffix' => 'item(s) placed',
        'pull_consumption'    => 'Load Consumption',
        'empty_title'         => 'The cart is empty',
        'empty_sub'           => 'Scan a barcode or pick items from the catalog on the left.',
        'decrease_qty'        => 'Decrease quantity',
        'increase_qty'        => 'Increase quantity',
        'remove_item'         => 'Remove item from cart',
        'discount'            => 'Trade Discount',
        'reset'               => 'Reset',
        'fixed_value'         => 'Fixed Amount (MT):',
        'include_vat'         => 'Include VAT (16%)',
        'vat_included_title'  => 'Selling prices already include the 16% VAT',
        'included'            => 'Included',
        'vat_add_title'       => 'Add 16% VAT on top of the product value',
        'exempt'              => 'Exempt (Art. 9)',
        'subtotal'            => 'Subtotal:',
        'discount_line'       => 'Trade Discount:',
        'vat_incl_line'       => 'VAT 16% (Included):',
        'vat_add_line'        => 'VAT 16% (+Added):',
        'tax_regime'          => 'Tax Regime:',
        'vat_exemption'       => 'VAT Exemption (Art. 9 CIVA)',
        'total_due'           => 'TOTAL DUE:',
        'clear'               => '[ESC] Clear',
        'send_kitchen'        => 'Send to Kitchen',
        'close_table_bill'    => '[F9] CLOSE TABLE BILL',
        'cancel'              => '[ESC] Cancel',
        'cancel_aria'         => 'Cancel the current sale and empty the cart (ESC)',
        'finalize'            => '[F9] CHECKOUT',
        'finalize_aria'       => 'Open the modal to finalize the sale (F9)',
    ],

    'mobile' => [
        'catalog' => 'Catalog',
        'cart'    => 'Cart',
    ],

];
