<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ==========================================
// API V1 CONTROLLERS IMPORTS
// ==========================================
use App\Http\Controllers\Api\V1\{
    AuthController,
    DashboardController,
    CategoryController,
    ProductController,
    SaleController,
    OrderController,
    DebtController,
    ExpenseController,
    StockMovementController,
    ReportController,
    UserController,
    NotificationController
};

// ==========================================
// PUBLIC API ROUTES
// ==========================================
Route::prefix('v1')->name('api.v1.')->group(function () {
    
    // ==========================================
    // AUTHENTICATION (PUBLIC)
    // ==========================================
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('/login', function (\Illuminate\Http\Request $request) {
            if ($request->expectsJson() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'message' => 'O método GET não é suportado para autenticação na API. Utilize POST com email e password.'
                ], 405);
            }
            return redirect()->route('login');
        });
        // C9.5: limites por IP nos pontos públicos de autenticação; registo público desactivado.
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('forgot-password');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('reset-password');
    });
    
    // ==========================================
    // PROTECTED API ROUTES
    // ==========================================
    Route::middleware(['auth:sanctum', 'tenant', 'tenant.required'])->group(function () {
        
        // ==========================================
        // AUTH USER INFO
        // ==========================================
        Route::prefix('auth')->name('auth.')->group(function () {
            Route::get('/user', [AuthController::class, 'user'])->name('user');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            // C11.6: gestão dos tokens da própria conta.
            Route::get('/tokens', [AuthController::class, 'tokens'])->name('tokens');
            Route::delete('/tokens/{tokenId}', [AuthController::class, 'revokeToken'])->whereNumber('tokenId')->name('tokens.revoke');
            Route::patch('/update-profile', [AuthController::class, 'updateProfile'])->name('update-profile');
            Route::patch('/change-password', [AuthController::class, 'changePassword'])->name('change-password');
        });
        
        // ==========================================
        // DASHBOARD API
        // ==========================================
        // C13 SEC-04: as leituras da API exigem a mesma permissão (e módulo do plano) que a web.
        Route::prefix('dashboard')->name('dashboard.')->middleware('permission:view_dashboard')->group(function () {
            Route::get('/metrics', [DashboardController::class, 'metrics'])->name('metrics');
            Route::get('/counters', [DashboardController::class, 'counters'])->name('counters');
            Route::get('/charts', [DashboardController::class, 'charts'])->name('charts');
        });
        
        // ==========================================
        // CATEGORIES API
        // ==========================================
        Route::middleware('permission:manage_categories')->group(function () {
            Route::apiResource('categories', CategoryController::class)->names([
                'index' => 'categories.index',
                'store' => 'categories.store', 
                'show' => 'categories.show',
                'update' => 'categories.update',
                'destroy' => 'categories.destroy'
            ]);
            Route::patch('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        });
        
        // ==========================================
        // PRODUCTS API
        // ==========================================
        Route::prefix('products')->name('products.')->group(function () {
            // View products
            Route::middleware('permission:view_products')->group(function () {
                Route::get('/', [ProductController::class, 'index'])->name('index');
                Route::get('/{product}', [ProductController::class, 'show'])->name('show');
                Route::get('/search/{term}', [ProductController::class, 'search'])->name('search');
                Route::get('/low-stock/list', [ProductController::class, 'lowStock'])->name('low-stock');
            });
            
            // Create products
            Route::middleware('permission:create_products')->group(function () {
                Route::post('/', [ProductController::class, 'store'])->name('store');
                Route::post('/{product}/duplicate', [ProductController::class, 'duplicate'])->name('duplicate');
            });
            
            // Edit products
            Route::middleware('permission:edit_products')->group(function () {
                Route::put('/{product}', [ProductController::class, 'update'])->name('update');
                Route::patch('/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('adjust-stock');
                Route::patch('/bulk-toggle', [ProductController::class, 'bulkToggle'])->name('bulk-toggle');
            });
            
            // Delete products
            Route::middleware('permission:delete_products')->group(function () {
                Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // SALES API
        // ==========================================
        Route::prefix('sales')->name('sales.')->group(function () {
            // View sales
            Route::middleware('permission:view_sales')->group(function () {
                Route::get('/', [SaleController::class, 'index'])->name('index');
                Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
                Route::get('/{sale}/items', [SaleController::class, 'items'])->name('items');
            });
            
            // Create sales
            Route::middleware('permission:create_sales')->group(function () {
                Route::post('/', [SaleController::class, 'store'])->name('store');
                Route::post('/{sale}/create-debt', [SaleController::class, 'createDebt'])->name('create-debt');
            });
            
            // Edit sales
            Route::middleware('permission:edit_sales')->group(function () {
                Route::put('/{sale}', [SaleController::class, 'update'])->name('update');
                Route::patch('/{sale}/payment-status', [SaleController::class, 'updatePaymentStatus'])->name('update-payment-status');
            });

            // Descontos pós-venda: exigem edit_sales E apply_discount (Workstream C2)
            Route::middleware('permission:edit_sales,apply_discount')->group(function () {
                Route::patch('/{sale}/discount', [SaleController::class, 'applyDiscount'])->name('apply-discount');
                Route::delete('/{sale}/discount', [SaleController::class, 'removeDiscount'])->name('remove-discount');
            });
            
            // Delete sales
            Route::middleware('permission:delete_sales')->group(function () {
                Route::delete('/{sale}', [SaleController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // ORDERS API
        // ==========================================
        Route::prefix('orders')->name('orders.')->group(function () {
            // View orders
            Route::middleware('permission:view_orders')->group(function () {
                Route::get('/', [OrderController::class, 'index'])->name('index');
                Route::get('/{order}', [OrderController::class, 'show'])->name('show');
            });
            
            // Create orders
            Route::middleware('permission:create_orders')->group(function () {
                Route::post('/', [OrderController::class, 'store'])->name('store');
            });
            
            // Edit orders
            Route::middleware('permission:edit_orders')->group(function () {
                Route::put('/{order}', [OrderController::class, 'update'])->name('update');
                Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('update-status');
            });
            
            // Convert orders
            Route::middleware('permission:convert_orders')->group(function () {
                Route::post('/{order}/convert-to-sale', [OrderController::class, 'convertToSale'])->name('convert-to-sale');
            });
            
            // Delete orders
            Route::middleware('permission:delete_orders')->group(function () {
                Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // DEBTS API
        // ==========================================
        Route::prefix('debts')->name('debts.')->middleware('feature:debts')->group(function () {
            // View debts
            Route::middleware('permission:view_debts')->group(function () {
                Route::get('/', [DebtController::class, 'index'])->name('index');
                Route::get('/{debt}', [DebtController::class, 'show'])->name('show');
                Route::get('/overdue/list', [DebtController::class, 'overdueDebts'])->name('overdue');
            });
            
            // Create debts
            Route::middleware('permission:create_debts')->group(function () {
                Route::post('/', [DebtController::class, 'store'])->name('store');
                Route::post('/from-sale', [DebtController::class, 'storeFromSale'])->name('store-from-sale');
            });
            
            // Edit debts
            Route::middleware('permission:edit_debts')->group(function () {
                Route::put('/{debt}', [DebtController::class, 'update'])->name('update');
            });
            
            // Manage payments
            Route::middleware('permission:manage_payments')->group(function () {
                Route::post('/{debt}/payments', [DebtController::class, 'addPayment'])->name('add-payment');
                Route::patch('/{debt}/mark-as-paid', [DebtController::class, 'markAsPaid'])->name('mark-as-paid');
            });
            
            // Delete debts
            Route::middleware('permission:delete_debts')->group(function () {
                Route::patch('/{debt}/cancel', [DebtController::class, 'cancel'])->name('cancel');
                Route::delete('/{debt}', [DebtController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // EXPENSES API
        // ==========================================
        Route::prefix('expenses')->name('expenses.')->group(function () {
            // View expenses
            Route::middleware('permission:view_expenses')->group(function () {
                Route::get('/', [ExpenseController::class, 'index'])->name('index');
                Route::get('/{expense}', [ExpenseController::class, 'show'])->name('show');
            });
            
            // Create expenses
            Route::middleware('permission:create_expenses')->group(function () {
                Route::post('/', [ExpenseController::class, 'store'])->name('store');
            });
            
            // Edit expenses
            Route::middleware('permission:edit_expenses')->group(function () {
                Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
            });
            
            // Delete expenses
            Route::middleware('permission:delete_expenses')->group(function () {
                Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // STOCK MOVEMENTS API
        // ==========================================
        Route::prefix('stock-movements')->name('stock-movements.')->group(function () {
            // View movements
            Route::middleware('permission:view_stock_movements')->group(function () {
                Route::get('/', [StockMovementController::class, 'index'])->name('index');
                Route::get('/{stockMovement}', [StockMovementController::class, 'show'])->name('show');
            });
            
            // Create movements
            Route::middleware('permission:create_stock_movements')->group(function () {
                Route::post('/', [StockMovementController::class, 'store'])->name('store');
            });
            
            // Manage stock
            Route::middleware('permission:manage_stock')->group(function () {
                Route::put('/{stockMovement}', [StockMovementController::class, 'update'])->name('update');
                Route::delete('/{stockMovement}', [StockMovementController::class, 'destroy'])->name('destroy');
            });
        });
        
        // ==========================================
        // REPORTS API
        // ==========================================
        Route::prefix('reports')->name('reports.')->middleware('permission:view_reports')->group(function () {
            Route::get('/sales/daily', [ReportController::class, 'dailySales'])->name('sales.daily');
            Route::get('/sales/monthly', [ReportController::class, 'monthlySales'])->name('sales.monthly');
            Route::get('/sales/by-product', [ReportController::class, 'salesByProduct'])->name('sales.by-product');
            Route::get('/inventory/current', [ReportController::class, 'inventory'])->name('inventory.current');
            Route::get('/inventory/low-stock', [ReportController::class, 'lowStock'])->name('inventory.low-stock');
            Route::get('/financial/profit-loss', [ReportController::class, 'profitLoss'])->name('financial.profit-loss');
            Route::get('/financial/cash-flow', [ReportController::class, 'cashFlow'])->name('financial.cash-flow');
        });
        
        // ==========================================
        // USERS API
        // ==========================================
        Route::prefix('users')->name('users.')->middleware('permission:manage_users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->name('show');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
            Route::post('/{user}/revoke-tokens', [UserController::class, 'revokeTokens'])->name('revoke-tokens');
        });
        
        // ==========================================
        // NOTIFICATIONS API
        // ==========================================
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('mark-as-read');
            Route::patch('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
            Route::delete('/clear-all', [NotificationController::class, 'clearAll'])->name('clear-all');
        });
        
        // ==========================================
        // SEARCH API
        // ==========================================
        Route::prefix('search')->name('search.')->group(function () {
            // A pesquisa global filtra cada secção pela permissão correspondente (SearchController).
            Route::get('/global/{term}', [App\Http\Controllers\Api\V1\SearchController::class, 'global'])->name('global');
            Route::get('/products/{term}', [ProductController::class, 'search'])
                ->middleware(['feature:stock_basic', 'permission:view_products'])->name('products');
            Route::middleware(['feature:debts', 'permission:view_debts|create_debts'])->group(function () {
                Route::get('/customers/{term}', [DebtController::class, 'searchCustomers'])->name('customers');
                Route::get('/employees/{term}', [DebtController::class, 'searchEmployees'])->name('employees');
            });
        });
    });
    
    // ==========================================
    // PUBLIC READ-ONLY ENDPOINTS (NO AUTH)
    // ==========================================
    // C13 SEC-01: limite por IP partilhado pelos três endpoints (o tenant identifica-se por cabeçalho,
    // por isso qualquer um serve para enumerar); respostas com campos explícitos (app/Http/Resources/PublicApi).
    Route::prefix('public')->name('public.')->middleware('throttle:public-api')->group(function () {
        Route::get('/products/featured', [ProductController::class, 'featured'])->name('products.featured');
        Route::get('/categories/active', [CategoryController::class, 'active'])->name('categories.active');
        Route::get('/business/info', [App\Http\Controllers\Api\V1\BusinessController::class, 'businessInfo'])->name('business.info');
    });
});

// ==========================================
// WEBHOOK ROUTES (NO AUTH - EXTERNAL SERVICES)
// ==========================================
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::post('/payment-gateway', [App\Http\Controllers\Api\V1\WebhookController::class, 'paymentGateway'])->name('payment-gateway');
    Route::post('/stock-sync', [App\Http\Controllers\Api\V1\WebhookController::class, 'stockSync'])->name('stock-sync');
});

// ==========================================
// HEALTH CHECK & CONNECTIVITY (PUBLIC)
// ==========================================
Route::get('/health', function (\Illuminate\Http\Request $request) {
    $dbOnline = false;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbOnline = true;
    } catch (\Throwable) {
        $dbOnline = false;
    }

    $logsPath = (string) config('services.health.storage_path', storage_path('logs'));
    $storageWritable = is_dir($logsPath) && is_writable($logsPath);

    $queueDriver = (string) config('queue.default', 'sync');
    $queueStatus = 'n/a';
    $queueHealthy = true;

    try {
        if ($queueDriver === 'database') {
            if ($dbOnline && \Illuminate\Support\Facades\Schema::hasTable('jobs')) {
                \Illuminate\Support\Facades\DB::table('jobs')->limit(1)->count();
                $queueStatus = 'up';
            } else {
                $queueStatus = 'down';
                $queueHealthy = false;
            }
        } elseif ($queueDriver === 'redis') {
            \Illuminate\Support\Facades\Redis::connection()->ping();
            $queueStatus = 'up';
        } elseif (in_array($queueDriver, ['sync', 'null', 'array'], true)) {
            $queueStatus = 'n/a';
        } else {
            $queueStatus = 'up';
        }
    } catch (\Throwable) {
        $queueStatus = 'down';
        $queueHealthy = false;
    }

    $isHealthy = $dbOnline && $storageWritable && $queueHealthy;
    $payload = [
        'status'    => $isHealthy ? 'ok' : 'degraded',
        'timestamp' => now()->toISOString(),
    ];

    $user = $request->user() ?? auth('sanctum')->user() ?? auth()->user();
    $expectedHealthToken = (string) config('services.health.token', '');
    $providedHealthToken = (string) ($request->header('X-Health-Token') ?? $request->bearerToken() ?? '');
    $canViewDetails = ($user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
        || ($expectedHealthToken !== '' && $providedHealthToken !== '' && hash_equals($expectedHealthToken, $providedHealthToken));

    if ($canViewDetails) {
        $payload['checks'] = [
            'database' => $dbOnline ? 'up' : 'down',
            'storage'  => $storageWritable ? 'writable' : 'readonly',
            'queue'    => $queueStatus,
        ];
    }

    return response()->json($payload, $isHealthy ? 200 : 503);
})->name('health');

Route::get('/ping', function () {
    return response()->json([
        'pong' => true,
        'timestamp' => now()->timestamp,
    ]);
})->name('ping');
// ==========================================
// M-PESA & MOBILE PAYMENTS (ZBIZ+)
// ==========================================
Route::prefix('webhooks')->middleware(['mpesa.webhook', 'throttle:60,1'])->group(function () {
    Route::post('/mpesa', [\App\Http\Controllers\API\PaymentWebhookController::class, 'handleMpesaWebhook'])->name('webhooks.mpesa');
});

Route::prefix('payments')->middleware(['auth:sanctum', 'tenant', 'throttle:10,1'])->group(function () {
    Route::post('/mpesa/c2b', [\App\Http\Controllers\API\PaymentWebhookController::class, 'initiateMpesa'])->name('payments.mpesa.c2b');
});

// ==========================================
// LOCAL -> CLOUD ASYNC SYNC INGESTION
// ==========================================
Route::prefix('sync')->name('sync.')->middleware('throttle:30,1')->group(function () {
    Route::post('/ingest', [\App\Http\Controllers\Api\SyncIngestController::class, 'ingest'])->name('ingest');
    Route::post('/verify-license', [\App\Http\Controllers\Api\SyncIngestController::class, 'verifyLicense'])->name('verify_license');
    Route::post('/backup-upload', [\App\Http\Controllers\Api\SyncIngestController::class, 'uploadBackup'])->name('backup_upload');
});

