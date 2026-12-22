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

    'create' => [
        'title'            => 'New User / Collaborator',
        'page_title'       => 'Register User',
        'heading'          => 'New User / Collaborator',
        'subtitle'         => 'Fill in the credential details and contractual information.',
        'back_title'       => 'Back to List',
        'back'             => 'Back',
        'photo'            => 'Profile Photo (Optional)',
        'name'             => 'Full Name *',
        'employee_code'    => 'Employee Code',
        'employee_code_ph' => 'e.g. EMP-004',
        'email'            => 'Access Email *',
        'phone'            => 'Contact Phone',
        'phone_ph'         => '+258 84 000 0000',
        'job_title'        => 'Position / Role Held',
        'job_title_ph'     => 'e.g. Printing Technician, Manager...',
        'document'         => 'ID / Document No.',
        'document_ph'      => 'e.g. 110100234567M',
        'salary'           => 'Monthly Base Salary (MT)',
        'hire_date'        => 'Hire Date',
        'password'         => 'Password *',
        'password_confirm' => 'Confirm Password *',
        'role'             => 'Permission Level / Role *',
        'role_select'      => 'Select the level...',
        'active'           => 'Account Active in System',
        'cancel'           => 'Cancel',
        'save'             => 'Save User',
    ],

    'edit' => [
        'title'            => 'Edit User: :name',
        'page_title'       => 'Edit User',
        'subtitle'         => 'Edit the personal information, position and permissions.',
        'photo'            => 'Update Profile Photo',
        'phone'            => 'Phone',
        'job_title'        => 'Position / Role',
        'document'         => 'Identification Document',
        'password'         => 'New Password (Leave blank to keep)',
        'password_confirm' => 'Confirm New Password',
        'role'             => 'Role *',
        'active'           => 'Active User',
        'save'             => 'Update Data',
    ],

    'show' => [
        'title'              => 'Profile: :name',
        'page_title'         => 'User Profile',
        'cargo_label'        => 'Position:',
        'back_title'         => 'Back to List',
        'ficha'              => 'Collaborator Record',
        'code'               => 'Code',
        'document_bi'        => 'ID Document',
        'salary_undefined'   => 'Not defined',
        'temp_pw_title'      => 'Temporary Passwords History',
        'temp_pw'            => 'Temporary Passwords',
        'pay_history'        => 'Earnings & Salary History',
        'pay_new_title'      => 'Register New Payment',
        'pay_new'            => 'New Payment',
        'th_date'            => 'Date',
        'th_month'           => 'Ref. Month',
        'th_account'         => 'Account',
        'th_amount'          => 'Amount Paid',
        'th_receipt'         => 'Receipt',
        'receipt_signed'     => 'Signed',
        'receipt_pending'    => 'Pending',
        'print_receipt'      => 'Print Receipt',
        'upload_photo'       => 'Upload Photo',
        'no_payments'        => 'No salary payment recorded.',
        'recent_activity'    => 'Recent Activity',
        'view_all'           => 'View All',
        'no_activity'        => 'No recent activity recorded.',
        'pay_modal_title'    => 'Register Salary Payment: :name',
        'account_out'        => 'Source Account *',
        'base_salary_mt'     => 'Base Salary (MT) *',
        'adjust_bonus'       => 'Adjustment / Bonus (±)',
        'payment_date'       => 'Payment Date *',
        'reference_month'    => 'Reference Month',
        'notes'              => 'Notes',
        'notes_ph'           => 'Remarks...',
        'confirm_payment'    => 'Confirm Payment',
        'upload_modal_title' => 'Upload Signed Receipt',
        'file_label'         => 'File (JPEG, PNG or PDF)',
        'save_receipt'       => 'Save Receipt',
    ],

    'details' => [
        'role_label'       => 'Position / Role:',
        'staff'            => 'Staff',
        'status_label'     => 'Account Status:',
        'active'           => 'Active',
        'inactive'         => 'Inactive',
        'registered_label' => 'Registration Date:',
        'edit_user'        => 'Edit User',
    ],

];
