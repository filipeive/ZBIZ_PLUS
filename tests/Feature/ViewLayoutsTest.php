<?php

test('core application layouts are available and accessible', function () {
    expect(view()->exists('layouts.app'))->toBeTrue()
        ->and(view()->exists('layouts.auth'))->toBeTrue()
        ->and(view()->exists('layouts.guest'))->toBeTrue();
});

test('dashboard view renders sidebar and allowed navigation links by role', function () {
    $this->seed(\Database\Seeders\PlanSeeder::class);

    $tenant = \App\Models\Tenant::create([
        'name'          => 'Farmácia Zambézia',
        'slug'          => 'farmacia-zambezia',
        'business_type' => 'pharmacy',
        'status'        => 'active',
    ]);

    app(\App\Services\Billing\SubscriptionService::class)->startTrial($tenant, \App\Models\Plan::where('slug', 'pharmacy_plus')->firstOrFail());

    $branch = \App\Models\Branch::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Balcão Central',
        'code'      => 'BC01',
        'is_main'   => true,
        'is_active' => true,
    ]);

    $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $cashierRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);

    $adminUser = \App\Models\User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $branch->id,
        'role_id'   => $adminRole->id,
        'name'      => 'Admin Farmácia',
        'username'  => 'admin_farma',
        'email'     => 'admin@farma.mz',
        'password'  => bcrypt('password123'),
        'is_active' => true,
    ]);

    $cashierUser = \App\Models\User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $branch->id,
        'role_id'   => $cashierRole->id,
        'name'      => 'Caixa Farmácia',
        'username'  => 'caixa_farma',
        'email'     => 'caixa@farma.mz',
        'password'  => bcrypt('password123'),
        'is_active' => true,
    ]);

    // Admin sees management links
    $adminResponse = $this->actingAs($adminUser)->get('/dashboard');
    $adminResponse->assertStatus(200);
    $adminResponse->assertSee('ZBIZ');
    $adminResponse->assertSee('Frente de Caixa (POS)');
    $adminResponse->assertSee('Painel Principal');

    // Cashier sees restricted POS / cashier links
    $cashierResponse = $this->actingAs($cashierUser)->get('/dashboard');
    $cashierResponse->assertStatus(200);
    $cashierResponse->assertSee('ZBIZ');
    $cashierResponse->assertSee('Frente de Caixa (POS)');
});

test('compiled css bundle defines semantic dark/light theme tokens and classes', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(is_file($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $cssRel = $manifest['resources/css/app.css']['file'] ?? null;
    expect($cssRel)->not->toBeNull();

    $cssPath = public_path('build/' . ltrim((string) $cssRel, '/'));
    expect(is_file($cssPath))->toBeTrue();

    $css = (string) file_get_contents($cssPath);
    expect($css)
        ->toContain('--color-surface-base')
        ->toContain('.bg-surface-base')
        ->toContain('.bg-surface-card')
        ->toContain('.border-border-default')
        ->toContain('.text-content-main')
        ->toContain('.text-content-dimmed');
});

test('sales manual-create and create render non-floating desktop cart layout classes', function () {
    $this->seed(\Database\Seeders\PlanSeeder::class);

    $tenant = \App\Models\Tenant::create([
        'name'          => 'FDS Multiservices Teste',
        'slug'          => 'fds-teste-sales',
        'business_type' => 'reprografia',
        'status'        => 'active',
    ]);

    app(\App\Services\Billing\SubscriptionService::class)->startTrial($tenant, \App\Models\Plan::where('slug', 'enterprise_plus')->first() ?? \App\Models\Plan::firstOrFail());

    $branch = \App\Models\Branch::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Loja Principal',
        'code'      => 'LP01',
        'is_main'   => true,
        'is_active' => true,
    ]);

    $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $adminUser = \App\Models\User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $branch->id,
        'role_id'   => $adminRole->id,
        'name'      => 'Admin Vendas',
        'username'  => 'admin_vendas_layout',
        'email'     => 'admin.vendas@fds.mz',
        'password'  => bcrypt('password123'),
        'is_active' => true,
    ]);

    foreach (['/sales/manual-create', '/sales/create'] as $uri) {
        $response = $this->actingAs($adminUser)->get($uri);
        $response->assertStatus(200);

        $html = $response->getContent();
        expect($html)
            ->toContain('sales-workspace-grid')
            ->toContain('sales-catalog-col')
            ->toContain('id="mobile-cart-sider"')
            ->toContain('id="mobile-cart-sider-panel"')
            ->toContain('id="cart-actions-footer"');

        expect($html)->not->toMatch('/<div\s+id="mobile-cart-sider"[^>]*bg-slate-950\/60/');
    }
});
