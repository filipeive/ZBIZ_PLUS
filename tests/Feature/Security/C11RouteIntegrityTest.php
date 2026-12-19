<?php

namespace Tests\Feature\Security;

use App\Models\Debt;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C11 secção 6 — rotas que apontavam para métodos inexistentes. */
#[Group('c11-remediation')]
class C11RouteIntegrityTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    /**
     * Rotas ainda sem método, documentadas em docs/C11-SECURITY-REMEDIATION.md (secção 6) com
     * proposta. Qualquer rota nova sem método, ou a correcção de uma destas, obriga a actualizar
     * a lista e a documentação.
     */
    private const DOCUMENTED_MISSING = [
        'GET products/export/{format}',
        'POST sales/{sale}/create-debt',
        'GET sales/export/{format}',
        'POST sales/{sale}/items/{item}/discount',
        'DELETE sales/{sale}/items/{item}/discount',
        'GET sales/reports/discounts',
        'GET sales/reports/discount-impact',
        'GET sales/reports/discounts/export/{format}',
        'GET sales/api/discount-stats',
        'POST sales/api/discount/validate',
        'GET suppliers/{supplier}',
        'GET reports/export-pdf',
        'GET reports/export-csv',
        'GET api/products/available',
        'GET api/dashboard/counters',
    ];

    private User $staffA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        $this->staffA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'staff'], ['guard_name' => 'web'])->id,
            'name' => 'Staff A', 'email' => 'staff.a@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
        // O staff recebe edit_orders (para chegar a process-completion), mas não create_debts.
        $settings = $this->tenantA->fresh()->settings;
        $staff = config('auth_permissions.role_permissions.staff', []);
        $settings['role_permissions']['staff'] = array_values(array_unique(array_merge(
            array_diff($staff, ['create_debts']), ['view_orders', 'edit_orders']
        )));
        $this->tenantA->forceFill(['settings' => $settings])->save();
        Cache::flush();
    }

    private function order(): Order
    {
        return Order::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'user_id' => $this->adminA->id,
            'customer_name' => 'Cliente C11', 'description' => 'Pedido C11', 'estimated_amount' => 100,
            'advance_payment' => 0, 'priority' => 'medium', 'status' => 'pending', 'payment_status' => 'pending',
        ]);
    }

    public function test_only_documented_routes_still_lack_a_method(): void
    {
        $missing = [];
        foreach (app('router')->getRoutes() as $route) {
            $uses = $route->getAction('uses');
            if (!is_string($uses) || !str_contains($uses, '@')) {
                continue;
            }
            [$class, $method] = explode('@', $uses);
            if (!class_exists($class) || !method_exists($class, $method)) {
                $missing[] = $route->methods()[0] . ' ' . $route->uri();
            }
        }
        sort($missing);
        $expected = self::DOCUMENTED_MISSING;
        sort($expected);

        $this->assertSame($expected, $missing);
    }

    public function test_register_verify_admin_route_is_gone(): void
    {
        $this->postJson('/register/verify-admin', ['admin_password' => 'x'])->assertNotFound();
    }

    public function test_order_debt_routes_require_create_debts(): void
    {
        $this->assertTrue($this->staffA->fresh()->hasPermission('view_orders'));
        $this->assertFalse($this->staffA->fresh()->hasPermission('create_debts'));
        $order = $this->order();

        foreach (['create-debt', 'convert-to-debt'] as $action) {
            $res = $this->actAsTenantUser($this->staffA->fresh())->postJson("/orders/{$order->id}/{$action}", ['due_date' => now()->addWeek()->toDateString()]);
            $this->assertContains($res->status(), [302, 403], $action);
            $this->app['auth']->forgetGuards();
        }
        $this->assertSame(0, Debt::withoutGlobalScopes()->count());
    }

    public function test_process_completion_requires_the_permission_of_the_chosen_action(): void
    {
        $order = $this->order();

        $this->actAsTenantUser($this->staffA->fresh())->postJson("/orders/{$order->id}/process-completion", ['action' => 'create_debt'])
            ->assertForbidden();
        $this->assertSame(0, Debt::withoutGlobalScopes()->count());
    }

    public function test_convert_to_debt_now_reaches_the_existing_implementation(): void
    {
        $this->assertTrue($this->managerA->hasPermission('create_debts'));
        $order = $this->order();

        $res = $this->actAsTenantUser($this->managerA)->postJson("/orders/{$order->id}/convert-to-debt", []);
        $this->assertNotSame(500, $res->status(), 'antes: método inexistente (500)');
        $this->assertContains($res->status(), [200, 201, 400, 422]);
    }
}
