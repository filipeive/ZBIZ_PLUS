<?php

namespace Tests\Feature\Debts;

use App\Jobs\UpdateOverdueDebtsJob;
use App\Models\Branch;
use App\Models\Debt;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateOverdueDebtsJobTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(string $name, string $slug, string $status = 'active'): array
    {
        $tenant = Tenant::create([
            'name' => $name,
            'slug' => $slug,
            'business_type' => 'retail',
            'status' => $status,
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sede',
            'code' => strtoupper(substr($slug, 0, 3)),
            'is_main' => true,
            'is_active' => true,
        ]);

        return [$tenant, $branch];
    }

    private function makeDebt(Tenant $tenant, Branch $branch, array $overrides = []): Debt
    {
        return Debt::withoutGlobalScopes()->create(array_merge([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_name' => 'Cliente Teste',
            'debt_type' => 'product',
            'original_amount' => 1000,
            'total_amount' => 1000,
            'paid_amount' => 0,
            'remaining_amount' => 1000,
            'status' => 'active',
            'debt_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
        ], $overrides));
    }

    public function test_job_marks_overdue_debts_idempotently_and_respects_tenant_scope(): void
    {
        [$tenantA, $branchA] = $this->makeTenant('Empresa A', 'emp-a');
        [$tenantB, $branchB] = $this->makeTenant('Empresa B', 'emp-b');

        $overdueActive = $this->makeDebt($tenantA, $branchA, ['status' => 'active', 'due_date' => now()->subDays(2)->toDateString()]);
        $overduePartial = $this->makeDebt($tenantA, $branchA, ['status' => 'partially_paid', 'paid_amount' => 400, 'remaining_amount' => 600, 'due_date' => now()->subDay()->toDateString()]);
        $dueToday = $this->makeDebt($tenantA, $branchA, ['status' => 'active', 'due_date' => now()->toDateString()]);
        $futureDebt = $this->makeDebt($tenantA, $branchA, ['status' => 'active', 'due_date' => now()->addDays(5)->toDateString()]);
        $paidDebt = $this->makeDebt($tenantA, $branchA, ['status' => 'paid', 'paid_amount' => 1000, 'remaining_amount' => 0, 'due_date' => now()->subDays(3)->toDateString()]);
        $otherTenantDebt = $this->makeDebt($tenantB, $branchB, ['status' => 'active', 'due_date' => now()->subDays(2)->toDateString()]);

        // Scoped run for tenant A only
        (new UpdateOverdueDebtsJob($tenantA->id))->handle();

        $this->assertSame('overdue', $overdueActive->fresh()->status);
        $this->assertSame('overdue', $overduePartial->fresh()->status);
        $this->assertSame('active', $dueToday->fresh()->status);
        $this->assertSame('active', $futureDebt->fresh()->status);
        $this->assertSame('paid', $paidDebt->fresh()->status);
        $this->assertSame('active', $otherTenantDebt->fresh()->status, 'Tenant B debt must not be modified by Tenant A job');

        // Idempotency: second run updates 0 rows
        $this->assertSame(0, UpdateOverdueDebtsJob::markOverdueForTenant($tenantA->id));

        // Global scheduled run updates tenant B as well
        (new UpdateOverdueDebtsJob())->handle();
        $this->assertSame('overdue', $otherTenantDebt->fresh()->status);
    }
}
