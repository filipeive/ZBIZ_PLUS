<?php

/*
|--------------------------------------------------------------------------
| Users & Employees (EN)
|--------------------------------------------------------------------------
| Listings lot 10: users/index.blade.php (users and employees modes).
| Data and model accessors (role_display, employee_label, status_display,
| last_login_formatted, formatted_monthly_salary) are not translated.
*/

return [

    'index' => [
        // Title / header (per mode)
        'page_title_employees' => 'Employees & Collaborators',
        'page_title_users'     => 'System Users',
        'heading_employees'    => 'Employee Management',
        'heading_users'        => 'User Management',
        'badge_employees'      => 'Team & HR',
        'badge_users'          => 'Access Management',
        'records_suffix'       => 'records',
        'desc_employees'       => 'Administration of roles, contractual data and team remuneration.',
        'desc_users'           => 'Control of users, roles, access permissions and passwords.',

        // View switcher
        'view_grid_title'    => 'Card Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Actions
        'payroll_title'      => 'Monthly Payroll',
        'payroll'            => 'Payroll',
        'new_employee'       => 'New Collaborator',
        'new_user'           => 'New User',

        // Metrics
        'metrics_heading'    => 'Users & Access Metrics',
        'metrics_toggle_aria' => 'Toggle metrics display',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',
        'compact_total'      => 'Total:',
        'compact_active'     => 'Active:',
        'compact_admin'      => 'Admins:',
        'compact_manager'    => 'Managers:',
        'compact_staff'      => 'Staff / Op:',
        'compact_temp'       => 'Temp Password:',
        'stat_total'         => 'Total',
        'stat_active'        => 'Active',
        'stat_admin'         => 'Admins',
        'stat_manager'       => 'Managers',
        'stat_staff'         => 'Staff / Op.',
        'stat_temp'          => 'Temp Password',

        // Filters
        'search_ph'          => 'Search by name, email or role...',
        'filter_all_roles'   => 'All Roles',
        'filter_all_status'  => 'All Statuses',
        'status_active'      => 'Active',
        'status_inactive'    => 'Inactive',
        'filter_submit_title' => 'Filter Results',
        'filter_submit'      => 'Filter',
        'filter_clear_title' => 'Clear Filters',
        'filter_clear'       => 'Clear',
        'showing_prefix'     => 'Showing',
        'records_count_suffix' => 'record(s)',

        // Card
        'cargo_label'        => 'Position:',
        'salary_label'       => 'Salary:',
        'view_profile'       => 'View Profile',
        'edit'               => 'Edit',
        'delete'             => 'Delete',
        'empty_title'        => 'No records found.',
        'empty_desc'         => 'Try adjusting the search or the selected filters.',

        // Table headers
        'th_user'            => 'User',
        'th_job'             => 'Position & Doc.',
        'th_salary'          => 'Base Salary',
        'th_role'            => 'Role',
        'th_status'          => 'Status',
        'th_last_login'      => 'Last Access',
        'th_actions'         => 'Actions',
        'no_document'        => 'No ID/Doc',
        'hire_prefix'        => 'Hired:',

        // Delete modal
        'delete_title'       => 'Confirm Deletion',
        'delete_text_before' => 'Are you sure you want to delete the user',
        'delete_text_after'  => '? All associated access and permissions will be revoked.',
        'cancel'             => 'Cancel',
        'confirm_delete'     => 'Yes, Delete',
    ],

];
