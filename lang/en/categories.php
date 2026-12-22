<?php

/*
|--------------------------------------------------------------------------
| Product & Service Categories (EN)
|--------------------------------------------------------------------------
| Listings lot 7: categories/index.blade.php (includes the create/edit modal).
| Data (category name and description) is not translated.
*/

return [

    'index' => [
        'title'              => 'Categories',
        'page_title'         => 'Category Management',

        // Header
        'header'             => 'Product & Service Categories',
        'subtitle'           => 'Organize your catalogue for fast search, grouping and filtering in the Sales POS.',

        // View switcher
        'view_grid_title'    => 'Grid Mode',
        'view_grid'          => 'Grid',
        'view_table_title'   => 'Table Mode',
        'view_table'         => 'Table',

        // Action
        'new_category_title' => 'New Category',
        'new_category'       => 'New Category',

        // Metrics
        'indicators'         => 'Catalogue Indicators',
        'show_metrics'       => 'View Metrics',
        'hide_metrics'       => 'Hide Metrics',

        // Compact bar
        'compact_total'      => 'Total Categories:',
        'compact_active'     => 'Active:',
        'compact_inactive'   => 'Inactive:',
        'compact_products'   => 'Linked Items:',

        // KPI cards
        'stat_total'          => 'Total Categories',
        'stat_total_desc'     => 'Groups registered in the system',
        'stat_active'         => 'Active Categories',
        'stat_active_desc'    => 'Available on the sales screen',
        'stat_inactive'       => 'Inactive Categories',
        'stat_inactive_desc'  => 'Temporarily hidden from POS',
        'stat_products'       => 'Categorized Items',
        'stat_products_desc'  => 'Products and services grouped',

        // Search
        'search_ph'          => 'Search category by name or description...',

        // Card
        'badge_active'       => 'Active',
        'badge_inactive'     => 'Inactive',
        'no_description'     => 'No additional description.',
        'products_suffix'    => 'product(s)',
        'edit'               => 'Edit',
        'delete'             => 'Delete',
        'delete_confirm'     => 'Are you sure you want to delete this category?',

        // Empty state
        'empty_title'        => 'No categories registered',
        'empty_desc_grid'    => 'Create categories to organize your catalogue of products and services.',
        'empty_cta'          => 'Create New Category',
        'empty_desc_table'   => 'There are no categories available at the moment.',

        // Table headers
        'th_category'        => 'Icon & Category',
        'th_description'     => 'Description',
        'th_products'        => 'Registered Items',
        'th_status'          => 'Status',
        'th_actions'         => 'Actions',

        // Modal
        'modal_edit'         => 'Edit Category',
        'modal_new'          => 'New Category',
        'field_name'         => 'Category Name *',
        'field_name_ph'      => 'E.g.: Drinks, Medicines, Services',
        'field_icon'         => 'Representative Visual Icon',
        'field_description'  => 'Description (optional)',
        'field_description_ph' => 'Summary of the items grouped in this category...',
        'field_active'       => 'Category Active for POS Sales',
        'cancel'             => 'Cancel',
        'save'               => 'Save Category',

        // Icon labels (picker tooltips)
        'icons' => [
            'fa-utensils'             => 'Main Dish / General',
            'fa-burger'               => 'Burgers / Fast Food',
            'fa-pizza-slice'          => 'Pizzas',
            'fa-bowl-food'            => 'Soups / Pasta / Meals',
            'fa-drumstick-bite'       => 'Meat / Grill / Barbecue',
            'fa-fish'                 => 'Fish & Seafood',
            'fa-bread-slice'          => 'Bread / Starters / Snacks',
            'fa-ice-cream'            => 'Ice Cream / Desserts',
            'fa-cake-candles'         => 'Cakes / Pastry',
            'fa-carrot'               => 'Salads / Vegetarian',
            'fa-bottle-water'         => 'Water / Soft Drinks',
            'fa-glass-water'          => 'Juices / Refreshments',
            'fa-mug-hot'              => 'Coffee / Tea / Breakfast',
            'fa-beer-mug-empty'       => 'Beers / Draught',
            'fa-wine-glass'           => 'Wines / Cellar',
            'fa-martini-glass-citrus' => 'Cocktails / Spirits',
            'fa-tag'                  => 'General Label',
            'fa-box'                  => 'Box / Goods',
            'fa-pills'                => 'Medicines / Health',
            'fa-mobile-screen'        => 'Electronics / Phones',
            'fa-laptop'               => 'Computing / Tech',
            'fa-shirt'                => 'Clothing / Fashion',
            'fa-screwdriver-wrench'   => 'Services / Maintenance',
            'fa-cart-shopping'        => 'Sales / Market',
            'fa-scissors'             => 'Beauty / Salon',
            'fa-car'                  => 'Garage / Automotive',
            'fa-store'                => 'Shop / Retail',
            'fa-print'                => 'Printing / Graphics',
        ],
    ],

];
