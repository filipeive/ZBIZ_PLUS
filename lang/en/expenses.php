<?php

/*
|--------------------------------------------------------------------------
| Expenses & Costs (EN)
|--------------------------------------------------------------------------
| Listings lot 9: expenses/index.blade.php (list + create/edit expense modals
| and the quick category mini-modal). Includes JS (Alpine) strings.
| Data (description, category/account/product names, amounts) is not translated.
*/

return [

    'index' => [
        // Sections / header (fallbacks)
        'title_fallback'           => 'Expenses & Costs',
        'subtitle_fallback'        => 'Expense & Cash-Outflow Control',
        'header_fallback'          => 'Recorded Expenses',
        'header_subtitle_fallback' => 'Record operational costs, material purchases, rents and cash outflows.',
        'badge_operational'        => 'Operational',

        // Action bar
        'view_grid_title'    => 'Card Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',
        'filters_title'      => 'Filters',
        'filters'            => 'Filters',
        'categories_title'   => 'Categories',
        'categories'         => 'Categories',
        'new_expense_title'  => 'New Expense',
        'new_expense'        => 'New Expense',

        // Metrics
        'metrics_period'     => 'Period Metrics',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',
        'compact_total'      => 'Total Expenses:',
        'compact_avg'        => 'Average per Expense:',
        'compact_highest'    => 'Highest Expense:',
        'compact_lowest'     => 'Lowest Expense:',
        'stat_total'         => 'Total Expenses',
        'stat_total_desc'    => 'Total of confirmed outflows',
        'stat_avg'           => 'Average per Expense',
        'stat_avg_desc'      => 'Average value per entry',
        'stat_highest'       => 'Highest Expense',
        'stat_highest_desc'  => 'Largest single value recorded',
        'stat_lowest'        => 'Lowest Expense',
        'stat_lowest_desc'   => 'Smallest single value recorded',

        // Filters
        'filter_dates'       => 'Date Range',
        'filter_search'      => 'Search Description',
        'filter_search_ph'   => 'Search expense...',
        'filter_submit'      => 'Filter',
        'filter_clear'       => 'Clear',

        // Card / table
        'cat_fallback'       => 'General',
        'doc_label'          => 'Doc:',
        'attachment'         => 'Attachment',
        'attachment_title'   => 'View Proof / Attached Invoice',
        'amount_paid'        => 'Amount Paid',
        'edit_expense'       => 'Edit Expense',
        'delete_confirm'     => 'Are you sure you want to delete this expense?',
        'delete_expense'     => 'Delete Expense',
        'empty_period'       => 'No expenses recorded in this period.',

        // Payment methods / account types
        'pm_cash'            => 'Cash',
        'pm_mpesa'           => 'M-Pesa',
        'pm_emola'           => 'e-Mola',
        'pm_mobile'          => 'Mobile Wallet',
        'pm_transfer'        => 'Bank Transfer',
        'pm_card'            => 'Card',
        'acct_bank'          => 'Bank',
        'acct_generic'       => 'Account',
        'cash_account_fallback' => 'Main Cash Register',

        // Table headers
        'th_date'            => 'Date',
        'th_description'     => 'Expense Description',
        'th_category'        => 'Category',
        'th_receipt'         => 'Receipt / Doc No.',
        'th_method'          => 'Payment Method',
        'th_account'         => 'Source Account',
        'th_amount'          => 'Amount (MT)',
        'th_actions'         => 'Actions',

        // Create modal
        'modal_new_title'    => 'Record New Expense',
        'modal_new_sub'      => 'Record cash outflows from the register or bank accounts',
        'errors_heading'     => 'Please correct the errors below:',
        'field_description'  => 'Expense Description *',
        'field_description_ph' => 'E.g.: EDM Energy / Water payment / Cleaning supplies',
        'field_category'     => 'Expense Category *',
        'quick_new'          => 'New',
        'manage'             => 'Manage',
        'manage_title'       => 'Manage categories in a new tab',
        'select_category'    => 'Select the category',
        'operational_tag'    => '(Operational)',
        'field_account'      => 'Financial Account (Source) *',
        'select_account'     => 'Select the source account',
        'balance_label'      => 'Balance:',
        'field_amount'       => 'Expense Amount (MT) *',
        'field_date'         => 'Payment Date *',
        'field_receipt'      => 'Receipt / Invoice No. (Optional)',
        'field_receipt_ph'   => 'E.g.: INV 2026/894 or REC-042',
        'field_file'         => 'Proof (File)',
        'file_formats'       => 'Formats: PDF, JPG, PNG (max. 5MB)',
        'link_stock'         => 'Link to Item / Stock Purchase (Optional)',
        'field_product'      => 'Catalogue Item',
        'select_product'     => 'Select the item...',
        'current_stock'      => 'Current stock:',
        'field_quantity'     => 'Quantity Purchased',
        'cancel'             => 'Cancel',
        'save_expense'       => 'Record Expense',

        // Edit modal
        'edit_modal_sub'     => 'Update category, financial account, amount, date or proof',
        'field_new_file'     => 'New Proof (Optional)',
        'view_current'       => 'View current',
        'field_notes'        => 'Notes (Optional)',
        'field_notes_ph'     => 'Internal notes or observations...',
        'save_changes'       => 'Save Changes',

        // Category mini-modal
        'cat_modal_title'    => 'New Expense Category',
        'cat_modal_sub'      => 'Classification for cost control',
        'cat_name'           => 'Category Name *',
        'cat_name_ph'        => 'E.g.: Transport / Fuel / Food',
        'cat_desc'           => 'Description (Optional)',
        'cat_desc_ph'        => 'Brief note about the purpose of this cost',
        'cat_operational'    => 'Operational Expense',
        'cat_operational_hint' => '(visible in the day-to-day register)',
        'save_category'      => 'Save Category',
        'saving'             => 'Saving...',

        // JS strings (Alpine)
        'js_cat_required'    => 'The category name is required.',
        'js_cat_added'       => 'Category added and selected!',
        'js_cat_error'       => 'Error creating category.',
        'js_cat_comm_error'  => 'Communication error while creating the category.',
    ],

    'rent' => [
        'doc_title'         => 'Rent Receipt - :ref',
        'title'             => 'Rent Receipt',
        'ref'               => 'Ref:',
        'received_from'     => 'Received from',
        'mr'                => 'Mr.',
        'landlord_fallback' => 'Owner / Property Manager',
        'reference_month'   => 'Reference Month',
        'location'          => 'Location',
        'amount_of'         => 'The Amount of',
        'regarding'         => 'Regarding',
        'issue_date'        => 'Issue Date',
        'notes'             => 'Notes',
        'landlord_sign'     => 'Landlord Signature',
        'tenant_sign'       => 'Tenant Signature',
        'legal_note'        => 'This document is a proof of rent settlement.',
    ],

    'edit' => [
        'title'           => 'Edit Expense #:id',
        'page_title'      => 'Edit Expense & Cash Outflow',
        'subtitle'        => 'Modify the classification, amount or notes of the payment.',
        'back'            => 'Back',
        'select_category' => 'Select a category...',
        'account'         => 'Source Financial Account *',
        'select_account'  => 'Select the cash account...',
        'date'            => 'Expense Date *',
        'amount'          => 'Outflow Amount (MT) *',
        'description'     => 'Description / Purpose *',
        'description_ph'  => 'e.g. Electricity payment, supplies purchase...',
        'receipt'         => 'Receipt / Supplier Invoice No.',
        'receipt_ph'      => 'e.g. FT 2026/089',
        'file'            => 'Receipt (Optional)',
        'link_product'    => 'Link to Stock Product (Optional)',
        'no_product'      => 'No product linked',
        'in_stock'        => 'in stock',
        'quantity_ph'     => 'Quantity',
        'notes'           => 'Detailed Notes',
        'submit'          => 'Update Expense',
    ],

    'show' => [
        'title'              => 'Expense Details #:id',
        'page_title'         => 'Expense Statement #:id',
        'back'               => 'Back to Expenses',
        'edit'               => 'Edit',
        'rent_receipt'       => 'Rent Receipt',
        'cash_out'           => 'Cash Outflow',
        'category_label'     => 'Category:',
        'amount_label'       => 'Amount Disbursed',
        'payment_date'       => 'Payment Date',
        'account'            => 'Financial Account',
        'registered_by'      => 'Registered By',
        'system'             => 'System',
        'notes_label'        => 'Notes / Remarks',
        'receipt_title'      => 'Payment Receipt',
        'upload'             => 'Upload Receipt',
        'document_attached'  => 'Document attached',
        'view'               => 'View',
        'empty_receipt'      => 'No receipt attached yet.',
        'upload_modal_title' => 'Upload Digital Receipt',
        'file_label'         => 'File (JPEG, PNG or PDF - Max: 5MB)',
        'save_file'          => 'Save File',
    ],

];
