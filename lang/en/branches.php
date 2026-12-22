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

];
