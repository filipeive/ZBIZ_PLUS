<?php

/*
|--------------------------------------------------------------------------
| Orders & Production (EN)
|--------------------------------------------------------------------------
| Listings lot 5: orders/index.blade.php.
| Data (customer name/phone, number, dates, amounts) and the model
| accessors (status_text, priority_text) are not translated.
*/

return [

    'index' => [
        'title'              => 'Orders & Requests',
        'page_title'         => 'Order & Production Management',

        // Header
        'header'             => 'Orders & Requests',
        'subtitle'           => 'Track customer orders, service jobs and the preparation workflow.',

        // View switcher
        'view_grid_title'    => 'Grid Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Actions
        'kds_title'          => 'Kitchen Display (KDS)',
        'kds'                => 'Kitchen (KDS)',
        'reports'            => 'Reports',
        'new_order_title'    => 'New Order',
        'new_order'          => 'New Order',

        // Metrics
        'flow'               => 'Production & Orders Flow',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',

        // Compact bar
        'compact_pending'    => 'Pending:',
        'compact_progress'   => 'In Production:',
        'compact_completed'  => 'Completed:',
        'compact_overdue'    => 'Overdue / Alert:',

        // KPI cards
        'stat_pending'            => 'Pending Orders',
        'stat_pending_desc'       => 'Awaiting start of processing',
        'stat_progress'           => 'In Production / Prep',
        'stat_progress_desc'      => 'Running in the workshop or kitchen',
        'stat_completed'          => 'Ready / Completed',
        'stat_completed_desc'     => 'Finished and delivered to the customer',
        'stat_overdue'            => 'Overdue / Alert',
        'stat_overdue_desc_active' => 'Delivery deadline expired',
        'stat_overdue_desc_ok'    => 'All deliveries within the deadline',

        // Filters
        'filter_search_ph'   => 'Search by customer, phone or order no...',
        'filter_all_status'  => 'All Statuses',
        'status_pending'     => 'Pending',
        'status_progress'    => 'In Production / Prep',
        'status_ready'       => 'Ready',
        'status_completed'   => 'Completed',
        'status_delivered'   => 'Delivered',
        'status_cancelled'   => 'Cancelled',
        'filter_priority'    => 'Priority',
        'priority_low'       => 'Low',
        'priority_medium'    => 'Normal',
        'priority_high'      => 'High',
        'priority_urgent'    => 'Urgent',
        'filter_submit'      => 'Filter',
        'filter_clear_title' => 'Clear Filters',

        // Fixed status badge
        'badge_cancelled'    => 'Cancelled',

        // Card
        'table_prefix'       => 'Table: ',
        'fallback_customer'  => 'Walk-in Customer',
        'date_order'         => 'Order Date:',
        'date_delivery'      => 'Delivery:',
        'delivery_immediate' => 'Immediate',
        'items_label'        => 'Items:',
        'items_suffix'       => 'item(s)',
        'priority_label'     => 'Priority:',
        'total_label'        => 'Total',
        'view_details'       => 'View Details',
        'bill_title'         => 'Complete / Invoice',
        'bill'               => 'Invoice',
        'bill_title_table'   => 'Complete and Invoice',

        // Empty state (grid)
        'empty_title'        => 'No orders found',
        'empty_desc_grid'    => 'There are no orders or service jobs matching the filters.',
        'empty_cta'          => 'Create New Order',

        // Empty state (table)
        'empty_desc_table'   => 'There are no orders matching the current search.',

        // Table headers
        'th_number'          => 'Order No.',
        'th_customer'        => 'Customer / Destination',
        'th_date'            => 'Record Date',
        'th_delivery'        => 'Delivery ETA',
        'th_items'           => 'Items',
        'th_total'           => 'Total',
        'th_status'          => 'Status',
        'th_actions'         => 'Actions',
    ],

    'create' => [
        'meta_title'          => 'New Order',
        'meta_page_title'     => 'New Order Registration',
        'header_title'        => 'New Order / Work Order',
        'subtitle'            => 'Register ordered items, expected delivery dates and initial deposit.',
        'back_orders'         => 'Back to Orders',
        'items_title'         => 'Order Items',
        'select_product'      => 'Select a product or service to include...',
        'add'                 => 'Add',
        'th_item'             => 'Item / Article',
        'th_quantity'         => 'Quantity',
        'th_unit_price'       => 'Unit Price',
        'th_subtotal'         => 'Subtotal',
        'th_action'           => 'Action',
        'specs_title'         => 'Order Specifications',
        'description_label'   => 'Detailed Order Description *',
        'description_ph'      => 'Technical specs, dimensions, intended materials...',
        'internal_notes'      => 'Internal Notes',
        'notes_ph'            => 'Internal notes for the production team...',
        'customer_deadline'   => 'Customer & Deadline',
        'phone_label'         => 'Phone Contact',
        'delivery_date_label' => 'Expected Delivery Date',
        'table_label'         => 'Table',
        'no_table'            => 'No table / counter',
        'seats'               => 'seats',
        'priority_label'      => 'Priority *',
        'prio_medium'         => 'Medium / Normal',
        'total_deposit'       => 'Total & Deposit',
        'total_estimated'     => 'Total Estimated Value',
        'advance_deposit'     => 'Advance Deposit (MT)',
        'remaining_balance'   => 'Remaining Balance:',
        'save_order'          => 'Save Order',
        'js_add_item'         => 'Add at least one item to the order before saving.',
    ],

    'edit' => [
        'meta_title'          => 'Edit Order #',
        'header_title'        => 'Edit Order',
        'subtitle'            => 'Update the work order items, customer and financial terms.',
        'view_order'          => 'View Order',
        'back'                => 'Back',
        'description_label'   => 'Description / Work Order *',
        'customer_id_title'   => 'Customer Identification',
        'phone_label'         => 'Contact Phone',
        'delivery_date_label' => 'Delivery Deadline',
        'priority_label'      => 'Priority',
        'financial_summary'   => 'Financial Summary',
        'total_estimated'     => 'Estimated Total:',
        'advance_paid'        => 'Advance Paid (MT)',
        'pending_balance'     => 'Pending Balance:',
        'js_no_items'         => 'No items added to the order.',
    ],

    'show' => [
        'meta_title'           => 'Order #',
        'meta_page_title'      => 'Order Details #',
        'order_label'          => 'Order',
        'created_at_prefix'    => 'Created on',
        'date_unregistered'    => 'Date not recorded',
        'thermal_pos'          => 'POS Thermal Receipt (80mm)',
        'view_invoice'         => 'View Invoice',
        'edit_order'           => 'Edit Order',
        'complete_invoice'     => 'Complete / Invoice',
        'priority_prefix'      => 'Priority',
        'table_prefix'         => 'Table:',
        'customer_prefix'      => 'Customer:',
        'walk_in_customer'     => 'Walk-in Customer',
        'invoice_registered'   => 'Invoice Registered:',
        'pos_receipt_short'    => 'POS Receipt',
        'order_total'          => 'Order Total',
        'remaining_prefix'     => 'Remaining:',
        'settled'              => 'Settled',
        'order_date'           => 'Order Date',
        'immediate'            => 'Immediate',
        'operator_responsible' => 'Responsible Operator',
        'operator_fallback'    => 'Operator',
        'payment_status'       => 'Payment Status',
        'partial_deposit'      => 'Partial (Deposit Paid)',
        'payment_pending'      => 'Payment Pending',
        'description_purpose'  => 'Order Description / Purpose',
        'notes_instructions'   => 'Notes & Instructions',
        'internal_note_label'  => 'Internal Note:',
        'order_items'          => 'Order Items',
        'items_subtitle'       => 'List of requested items and services',
        'th_article_service'   => 'Article / Service',
        'th_unit_price'        => 'Unit Price',
        'catalog_product'      => 'Catalog Product',
        'no_items'             => 'No items recorded in this order.',
        'items_total'          => 'Items Total:',
        'deposit_received'     => 'Deposit / Advance Received:',
        'remaining_to_charge'  => 'Remaining Balance to Charge:',
        'settlement_status'    => 'Settlement Status:',
        'fully_settled'        => 'Fully Settled',
    ],

    'details' => [
        'customer_info'     => 'Customer Information',
        'delivery_prefix'   => 'Delivery:',
        'overdue'           => 'Overdue',
        'desc_priority'     => 'Description & Priority',
        'no_description'    => 'No detailed description.',
        'th_price'          => 'Price',
        'no_items_short'    => 'No items recorded',
        'total_value'       => 'Total Value:',
        'deposit_received'  => 'Deposit Received:',
        'remaining_value'   => 'Remaining Value:',
        'linked_debt'       => 'Linked Debt',
        'debt_status'       => 'Debt Status:',
        'original'          => 'Original',
        'remaining'         => 'Remaining',
        'view_debt_dossier' => 'View Debt Dossier',
        'full_page'         => 'Full Page',
    ],

    'complete' => [
        'meta_title'               => 'Complete Order #',
        'meta_page_title'          => 'Order Finalization #',
        'header'                   => 'Complete & Dispatch Order',
        'cancel'                   => 'Cancel',
        'total_estimated'          => 'Estimated Total',
        'advance'                  => 'Advance Deposit',
        'balance_due'              => 'Balance Due',
        'close_procedure'          => 'Destination / Closing Procedure *',
        'opt_sale'                 => 'Generate Final Sale (Immediate Balance Payment)',
        'opt_debt'                 => 'Convert Balance to Customer Credit / Debt',
        'payment_method_remaining' => 'Payment Method for Remaining Amount',
        'pm_cash'                  => 'Cash in Register',
        'pm_card'                  => 'POS / Card',
        'info_sale'                => 'The order will be marked as delivered and the invoice will be generated.',
        'debt_due_date'            => 'Debt Due Date',
        'info_debt'                => 'A new debt will be registered in the name of :name.',
        'confirm'                  => 'Confirm Completion',
    ],

];
