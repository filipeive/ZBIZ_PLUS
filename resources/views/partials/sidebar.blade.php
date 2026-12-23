
        <!-- Mobile Sidebar Backdrop -->
        <div x-cloak x-show="sidebarOpen" 
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-950/80 backdrop-blur-sm lg:hidden transition-opacity"></div>

        <!-- Sidebar Navigation -->
        <aside :class="{ 'is-collapsed': sidebarCollapsed, 'translate-x-0 shadow-2xl': sidebarOpen, '-translate-x-full lg:translate-x-0': !sidebarOpen }"
               id="main-sidebar"
               x-init="$el.querySelectorAll('nav a').forEach(link => { const label = link.innerText.trim().replace(/\\s+/g, ' '); if (label) { link.setAttribute('aria-label', label); link.setAttribute('title', label); } })"
               aria-label="{{ __('nav.a11y.main_nav') }}"
               class="app-sidebar fixed inset-y-0 left-0 z-50 w-72 h-full flex-shrink-0 bg-slate-900/95 border-r border-slate-800/80 backdrop-blur-xl flex flex-col justify-between shadow-xl overflow-hidden">
            
            <!-- Sidebar Top: Brand & Tenant Info -->
            <div class="sidebar-header flex-shrink-0 border-b border-slate-800/60">
                <div class="sidebar-header-inner p-5 flex items-center justify-between">
                    <a href="{{ $isOwnerConsole ? route('owner.tenants.index') : route('dashboard.index') }}" class="sidebar-brand flex items-center space-x-3 group min-w-0">
                        <x-brand.tenant-logo
                            :src="$theme['logo_url'] ?? $tenant?->logo_url"
                            :name="$isOwnerConsole ? 'Owner Console' : ($tenant?->name ?? 'ZBIZ ERP')"
                            size="sm"
                            :show-name="true"
                            :subtitle="$isOwnerConsole ? 'Owner Console' : ($tenant?->name ?? 'SaaS Moçambique')"
                        />
                    </a>

                    <div class="sidebar-header-actions flex items-center gap-1">
                        <button @click="toggleSidebar()" type="button"
                                :aria-expanded="(!sidebarCollapsed).toString()"
                                :aria-label="sidebarCollapsed ? '{{ __('nav.a11y.expand_sidebar') }}' : '{{ __('nav.a11y.collapse_sidebar') }}'"
                                class="hidden lg:flex w-8 h-8 flex-shrink-0 rounded-lg items-center justify-center transition text-slate-400 hover:text-white hover:bg-slate-800"
                                :title="sidebarCollapsed ? '{{ __('nav.a11y.expand_menu') }}' : '{{ __('nav.a11y.collapse_menu') }}'">
                            <svg x-show="!sidebarCollapsed" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M9 4v16"/>
                                <path d="M15 12l-3-3m0 3l3 3"/>
                            </svg>
                            <svg x-show="sidebarCollapsed" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M15 4v16"/>
                                <path d="M9 12l3-3m0 3l-3 3"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col flex-1 min-h-0 overflow-y-auto">
                <!-- Navigation Links -->
                <nav class="p-4 space-y-5 text-xs font-medium">
                    @if($isOwnerConsole)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.owner_saas') }}</div>
                        <div class="space-y-1">
                            <a href="{{ route('owner.tenants.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('owner.tenants.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-building-shield w-4 text-center {{ request()->routeIs('owner.tenants.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.tenants_clients') }}</span>
                            </a>
                            <a href="{{ route('owner.cms.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('owner.cms.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-wand-magic-sparkles w-4 text-center {{ request()->routeIs('owner.cms.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.home_cms') }}</span>
                            </a>
                            <a href="{{ route('license.activate') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('license.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-key w-4 text-center {{ request()->routeIs('license.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.license_activate') }}</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.admin_global') }}</div>
                        <div class="space-y-1">
                            <a href="{{ route('users.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users.index') || request()->routeIs('users.show') || request()->routeIs('users.edit') || request()->routeIs('users.create') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-users-gear w-4 text-center {{ request()->routeIs('users.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.all_users') }}</span>
                            </a>
                            <a href="{{ route('users.activity') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users.activity') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-clock-rotate-left w-4 text-center {{ request()->routeIs('users.activity') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.audit_activities') }}</span>
                            </a>
                            <a href="{{ route('admin.settings') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.settings*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-sliders w-4 text-center {{ request()->routeIs('admin.settings*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.system_settings') }}</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.account') }}</div>
                        <div class="space-y-1">
                            <a href="{{ route('profile.edit') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('profile.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-user-gear w-4 text-center {{ request()->routeIs('profile.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.owner_profile') }}</span>
                            </a>
                        </div>
                    </div>
                    @else
                    
                    <!-- Visão Geral -->
                    @php
                        $canPosSidebar = !$isOwnerConsole && tenant_has_feature('pos') && (auth()->user()->isCashier() || auth()->user()->isManager() || auth()->user()->isAdmin() || auth()->user()->hasPermission('create_sales')) && App\Helpers\PermissionHelper::userCan('create_sales');
                        $canOverview = App\Helpers\PermissionHelper::userCan('view_dashboard');
                    @endphp
                    @if($canOverview || $canPosSidebar)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.overview') }}</div>
                        <div class="space-y-1">
                            @if($canOverview)
                            <a href="{{ route('dashboard.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('dashboard*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-chart-pie w-4 text-center {{ request()->routeIs('dashboard*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.dashboard') }}</span>
                            </a>
                            @endif
                            @if($canPosSidebar)
                            <a href="{{ route('pos.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('pos.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-cash-register w-4 text-center {{ request()->routeIs('pos.*') ? $theme['text_accent'] : 'text-emerald-400' }}"></i>
                                <span class="flex items-center justify-between flex-1">
                                    <span>{{ __('nav.items.pos') }}</span>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold uppercase tracking-wider">{{ __('nav.items.pos_badge') }}</span>
                                </span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Vendas & Comercial -->
                    @php
                        $canSales = tenant_has_feature('sales') && App\Helpers\PermissionHelper::userCan('view_sales');
                        $canOrders = tenant_has_feature('sales') && App\Helpers\PermissionHelper::userCan('view_orders');
                        $canDebts = tenant_has_feature('debts') && App\Helpers\PermissionHelper::userCan('view_debts');
                        $canCustomers = App\Helpers\PermissionHelper::userCan('view_customers');
                    @endphp
                    @if($canSales || $canOrders || $canDebts || $canCustomers)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.sales_commercial') }}</div>
                        <div class="space-y-1">
                            @if($canSales)
                            <a href="{{ route('sales.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('sales.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-receipt w-4 text-center {{ request()->routeIs('sales.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.sales_billing') }}</span>
                            </a>
                            @endif

                            @if($canOrders)
                            <a href="{{ route('quotations.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('quotations.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-file-signature w-4 text-center {{ request()->routeIs('quotations.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.quotations') }}</span>
                            </a>
                            @endif

                            @if($canDebts)
                            <a href="{{ route('debts.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('debts.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-hand-holding-dollar w-4 text-center {{ request()->routeIs('debts.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.receivables') }}</span>
                            </a>
                            @endif

                            @if($canOrders)
                            <a href="{{ route('orders.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('orders.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-clipboard-list w-4 text-center {{ request()->routeIs('orders.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.orders') }}</span>
                            </a>
                            @endif

                            @if($canCustomers)
                            <a href="{{ route('customers.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-users w-4 text-center {{ request()->routeIs('customers.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.customers') }}</span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if($tenant?->business_type === 'restaurant')
                        <div>
                            <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.restaurant') }}</div>
                            <div class="space-y-1">
                                <a href="{{ route('restaurant.tables.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('restaurant.tables.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                    <i class="fa-solid fa-chair w-4 text-center {{ request()->routeIs('restaurant.tables.*') ? $theme['text_accent'] : '' }}"></i>
                                    <span>{{ __('nav.items.tables_room') }}</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    <!-- Catálogo & Stock -->
                    @php
                        $canProducts = tenant_has_feature('stock_basic') && App\Helpers\PermissionHelper::userCan('view_products');
                        $canCategories = App\Helpers\PermissionHelper::userCan('view_categories');
                        $canStockMovements = tenant_has_feature('stock_basic') && App\Helpers\PermissionHelper::userCan('view_stock_movements');
                        $canStockTransfers = tenant_has_feature('stock_transfers') && App\Helpers\PermissionHelper::userCan('manage_stock');
                        $canSuppliers = App\Helpers\PermissionHelper::userCan('view_suppliers');
                    @endphp
                    @if($canProducts || $canCategories || $canStockMovements || $canStockTransfers || $canSuppliers)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.catalog_stock') }}</div>
                        <div class="space-y-1">
                            @if($canProducts)
                            <a href="{{ route('products.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-box-open w-4 text-center {{ request()->routeIs('products.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ $theme['catalog_title'] ?? __('nav.items.catalog_items') }}</span>
                            </a>
                            @endif

                            @if($canCategories)
                            <a href="{{ route('categories.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-tags w-4 text-center {{ request()->routeIs('categories.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.categories') }}</span>
                            </a>
                            @endif

                            @if($canStockMovements)
                            <a href="{{ route('stock-movements.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('stock-movements.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-boxes-stacked w-4 text-center {{ request()->routeIs('stock-movements.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.stock_movements') }}</span>
                            </a>
                            @endif

                            @if($canStockTransfers)
                            <a href="{{ route('stock-transfers.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('stock-transfers.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-right-left w-4 text-center {{ request()->routeIs('stock-transfers.*') ? $theme['text_accent'] : '' }}" aria-hidden="true"></i>
                                <span>{{ __('nav.items.stock_transfers') }}</span>
                            </a>
                            @endif

                            @if(tenant_has_feature('stock_basic') && App\Helpers\PermissionHelper::userCan('manage_stock'))
                            <a href="{{ route('inventory-counts.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('inventory-counts.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-clipboard-check w-4 text-center {{ request()->routeIs('inventory-counts.*') ? $theme['text_accent'] : '' }}" aria-hidden="true"></i>
                                <span>{{ __('nav.items.inventory_counts') }}</span>
                            </a>
                            @endif

                            @if($canStockMovements)
                            @php
                                $pendingStockReviews = rescue(fn () => \App\Models\StockReview::query()->where('status', 'pending')->count(), 0, false);
                            @endphp
                            <a href="{{ route('stock-reviews.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('stock-reviews.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-triangle-exclamation w-4 text-center {{ $pendingStockReviews > 0 ? 'text-amber-400' : '' }}"></i>
                                <span>{{ __('nav.items.stock_reviews') }}</span>
                                @if($pendingStockReviews > 0)
                                    <span class="ml-auto inline-flex h-5 items-center justify-center rounded-full bg-amber-500 px-1.5 text-[10px] font-bold text-white" title="{{ __('nav.tooltips.pending_stock_reviews') }}">{{ $pendingStockReviews }}</span>
                                @endif
                            </a>
                            @endif

                            @if($canSuppliers)
                            <a href="{{ route('suppliers.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-truck w-4 text-center {{ request()->routeIs('suppliers.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.suppliers') }}</span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Financeiro & Despesas -->
                    @php
                        $canFinances = tenant_has_feature('cash_management') && App\Helpers\PermissionHelper::userCan('view_finances');
                        $canExpenses = App\Helpers\PermissionHelper::userCan('view_expenses');
                        $canShifts = App\Helpers\PermissionHelper::userCan('view_shifts');
                        $canReports = tenant_has_feature('reports_advanced') && App\Helpers\PermissionHelper::userCan('view_reports');
                    @endphp
                    @if($canFinances || $canExpenses || $canShifts || $canReports)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.finance_cash') }}</div>
                        <div class="space-y-1">
                            @if($canFinances)
                            <a href="{{ route('finances.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('finances.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-scale-balanced w-4 text-center {{ request()->routeIs('finances.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.ledger_accounts') }}</span>
                            </a>
                            @endif

                            @if($canExpenses)
                            <a href="{{ route('expenses.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('expenses.*') || request()->routeIs('expense-categories.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-money-bill-transfer w-4 text-center {{ request()->routeIs('expenses.*') || request()->routeIs('expense-categories.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.expenses') }}</span>
                            </a>
                            @endif

                            @if($canShifts)
                            <a href="{{ route('cash-shifts.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('cash-shifts.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-cash-register w-4 text-center {{ request()->routeIs('cash-shifts.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.cash_shifts') }}</span>
                            </a>
                            @endif

                            @if($canReports)
                            <a href="{{ route('reports.tax-iva') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('reports.tax-iva*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-file-invoice-dollar w-4 text-center {{ request()->routeIs('reports.tax-iva*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.vat_return') }}</span>
                            </a>

                            <a href="{{ route('reports.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-file-waveform w-4 text-center {{ request()->routeIs('reports.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.reports') }}</span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Administração & Equipa -->
                    @php
                        $canManageUsers = App\Helpers\PermissionHelper::userCan('manage_users');
                        $canManageSettings = App\Helpers\PermissionHelper::userCan('manage_settings');
                        $isSuper = auth()->user()->isSuperAdmin();
                    @endphp
                    @if($canManageUsers || $canManageSettings || $isSuper)
                    <div>
                        <div class="sidebar-section-title text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 mb-2">{{ __('nav.sections.admin_team') }}</div>
                        <div class="space-y-1">
                            {{-- Em modo suporte a consola do dono está bloqueada até sair do suporte. --}}
                            @if($isSuper && !session('is_support_mode'))
                            <a href="{{ route('owner.tenants.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('owner.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-building-shield w-4 text-center {{ request()->routeIs('owner.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.saas_control_center') }}</span>
                            </a>
                            @endif

                            @if($canManageUsers)
                            <a href="{{ route('users.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users.*') && !request()->routeIs('users.activity') && !request()->routeIs('users.payroll') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-users-gear w-4 text-center {{ request()->routeIs('users.*') && !request()->routeIs('users.activity') && !request()->routeIs('users.payroll') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.staff_access') }}</span>
                            </a>

                            @if(tenant_has_feature('salaries'))
                            <a href="{{ route('users.payroll') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users.payroll') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-money-check-dollar w-4 text-center {{ request()->routeIs('users.payroll') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.payroll') }}</span>
                            </a>
                            @endif
                            @endif

                            @if(tenant_has_feature('multi_branch') && ($canManageSettings || auth()->user()->isAdmin()))
                            <a href="{{ route('branches.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('branches.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-store w-4 text-center {{ request()->routeIs('branches.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.branches') }}</span>
                            </a>
                            @endif

                            @if($canManageSettings)
                            <a href="{{ route('document-templates.index') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('document-templates.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-file-invoice w-4 text-center {{ request()->routeIs('document-templates.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.document_templates') }}</span>
                            </a>
                            @endif

                            @if($canManageUsers || $canManageSettings)
                            <a href="{{ route('users.activity') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users.activity') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-clock-rotate-left w-4 text-center {{ request()->routeIs('users.activity') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.audit_activity') }}</span>
                            </a>
                            @endif

                            @if($canManageSettings)
                            <a href="{{ route('admin.settings') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.settings*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-gears w-4 text-center {{ request()->routeIs('admin.settings*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.system_config') }}</span>
                            </a>
                            @endif

                            <a href="{{ route('profile.edit') }}"
                               class="flex items-center space-x-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('profile.*') ? 'bg-slate-800 text-white font-bold border-l-2 ' . $theme['border'] : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-200' }}">
                                <i class="fa-solid fa-user-gear w-4 text-center {{ request()->routeIs('profile.*') ? $theme['text_accent'] : '' }}"></i>
                                <span>{{ __('nav.items.company_profile') }}</span>
                            </a>
                        </div>
                    </div>
                    @endif
                    @endif

                </nav>
            </div>

            <!-- Sidebar Bottom: Active Branch & User Info -->
            <div class="sidebar-footer border-t border-slate-800/70 bg-slate-900/95" x-data="{ userMenuOpen: false }">
                <!-- Branch info strip -->
                @if(!$isOwnerConsole && $branch)
                <div class="sidebar-branch-strip px-4 py-2 border-b border-slate-800/40 flex items-center gap-2">
                    <i class="fa-solid fa-store text-[9px] {{ $theme['text_accent'] }}"></i>
                    <span class="text-[10px] text-slate-400 font-medium truncate">{{ $branch?->name ?? __('nav.items.main_branch') }}</span>
                </div>
                @endif
                <!-- User row -->
                <div class="sidebar-user-row p-3 flex items-center justify-between gap-2">
                    <button @click="userMenuOpen = !userMenuOpen"
                            :aria-expanded="userMenuOpen.toString()"
                            aria-haspopup="menu"
                            aria-label="{{ __('nav.a11y.account_menu') }}"
                            class="sidebar-user-btn flex items-center gap-2.5 min-w-0 flex-1 rounded-xl px-2 py-1.5 text-left transition-colors hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-tenant-500 group" type="button">
                        <div class="w-9 h-9 rounded-xl bg-slate-700 border border-slate-600 flex items-center justify-center font-black text-[11px] text-white flex-shrink-0 group-hover:bg-slate-600 transition">
                            {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 2)) }}
                        </div>
                        <div class="sidebar-user-text min-w-0 text-left">
                            <div class="text-[11px] font-bold text-white truncate max-w-[110px]">{{ auth()->user()?->name ?? __('nav.user.fallback') }}</div>
                            <div class="text-[9px] text-slate-500 truncate">{{ auth()->user()?->role?->name ?? __('nav.user.fallback') }}</div>
                        </div>
                        <i class="sidebar-user-chevron fa-solid fa-chevron-up text-[8px] text-white transition" :class="userMenuOpen ? 'rotate-0' : 'rotate-180'"></i>
                    </button>

                    <form class="sidebar-user-logout" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-8 h-8 rounded-lg hover:bg-rose-500/20 text-slate-500 hover:text-rose-400 flex items-center justify-center transition" title="{{ __('nav.user.logout') }}">
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                        </button>
                    </form>
                </div>
                <!-- User popup menu -->
                <div x-show="userMenuOpen" @click.away="userMenuOpen = false" @keydown.escape.stop="userMenuOpen = false" x-transition.opacity.duration.150ms x-cloak
                     class="sidebar-user-menu mx-3 mb-3 bg-slate-800 border border-slate-700/80 rounded-2xl overflow-hidden shadow-2xl shadow-slate-950/40">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-xs text-slate-300 hover:bg-slate-700 hover:text-white transition">
                        <i class="fa-solid fa-user-gear w-4 text-center text-slate-400"></i> {{ __('nav.user.profile_account') }}
                    </a>

                    @if(!$isOwnerConsole && (auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->isManager()))
                    <a href="{{ route('admin.settings') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-xs text-slate-300 hover:bg-slate-700 hover:text-white transition border-t border-slate-700/50">
                        <i class="fa-solid fa-sliders w-4 text-center text-slate-400"></i> {{ __('nav.user.settings') }}
                    </a>
                    @endif
                    <div class="border-t border-slate-700/50">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs text-rose-400 hover:bg-rose-500/10 transition">
                                <i class="fa-solid fa-power-off w-4 text-center"></i> {{ __('nav.user.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </aside>

