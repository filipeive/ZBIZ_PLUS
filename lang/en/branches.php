<?php

/*
|--------------------------------------------------------------------------
| Branches & Stores (EN)
|--------------------------------------------------------------------------
| Listings lot 11: branches/index.blade.php.
| Data (name, code, address, phone) is not translated.
*/

return [

    'index' => [
        'title'              => 'Branches & Stores',
        'page_title'         => 'Branch & Unit Management',

        // Header
        'header'             => 'Company Units & Branches',
        'subtitle'           => 'Manage points of sale, warehouses and switch between units.',

        // View switcher
        'view_grid_title'    => 'Card Mode (Mobile / Tablet)',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode (Desktop)',
        'view_table'         => 'Table',
        'new_branch'         => 'Register New Branch',

        // Card / table
        'code_fallback'      => 'BR',
        'badge_main'         => 'Head Office / HQ',
        'active_now'         => 'Active Now',
        'switch'             => 'Switch',
        'address_fallback'   => 'Address not specified',
        'phone_label'        => 'Phone',
        'nd'                 => 'N/A',
        'collaborators_label' => 'Collaborators',
        'users_suffix'       => 'users',
        'status_operating'   => 'Operating',
        'status_inactive'    => 'Inactive',
        'edit_branch'        => 'Edit Branch',
        'delete_confirm_grid' => 'Are you sure you want to delete/deactivate this branch?',
        'delete_confirm_table' => 'Are you sure you want to delete this branch?',
        'delete_branch'      => 'Delete Branch',

        // Empty state (grid)
        'empty_title'        => 'No branch registered',
        'empty_desc'         => 'Create your first branch to manage stock and sales across multiple locations.',

        // Table headers
        'th_code'            => 'Code & Branch',
        'th_type'            => 'Type / HQ',
        'th_address'         => 'Address',
        'th_contact'         => 'Contact',
        'th_collaborators'   => 'Collaborators',
        'th_status'          => 'Status',
        'th_actions'         => 'Quick Actions',
        'badge_main_table'   => 'HQ / Head Office',
        'pos_point'          => 'Point of Sale',

        // Empty state (table)
        'empty_table'        => 'No branch registered.',
    ],

    'form' => [
        'back'             => 'Back',
        'name'             => 'Branch / Store Name *',
        'name_ph'          => 'E.g.: Matola Rio Branch, Central Warehouse, Mall Store...',
        'code'             => 'Code / Acronym',
        'code_ph'          => 'E.g.: MAT-01',
        'phone'            => 'Phone / Contact',
        'phone_ph'         => 'E.g.: +258 84 123 4567',
        'email'            => 'Branch Email',
        'email_ph'         => 'E.g.: matola@company.co.mz',
        'address'          => 'Address / Location',
        'address_ph'       => 'E.g.: Av. 25 de Setembro, No. 123',
        'is_main_html'     => 'Set as <strong>Head Office / Main HQ</strong> of the company',
        'is_active'        => 'Active Branch for Sales, Stock and Cash Shifts',
        'cancel'           => 'Cancel',
    ],

    'create' => [
        'title'      => 'New Branch',
        'page_title' => 'Register New Branch / Store',
        'heading'    => 'Add Unit',
        'subtitle'   => 'Register a new store, sales counter or warehouse.',
        'submit'     => 'Register Branch',
    ],

    'edit' => [
        'title'      => 'Edit Branch: :name',
        'page_title' => 'Edit Branch',
        'subtitle'   => 'Edit the registration information for this branch.',
        'submit'     => 'Save Changes',
    ],

];
