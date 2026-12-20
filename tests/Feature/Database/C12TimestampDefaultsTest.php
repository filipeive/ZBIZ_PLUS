<?php

namespace Tests\Feature\Database;

use App\Models\Branch;
use App\Models\CashShift;
use App\Models\FinancialAccount;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * C12 §6: no Percona 5.7 hospedado (explicit_defaults_for_timestamp=OFF) cash_shifts.opened_at e
 * temporary_passwords.expires_at tinham ON UPDATE CURRENT_TIMESTAMP implícito.
 */
class C12TimestampDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_column_is_silently_rewritten_on_update(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Só se aplica a MySQL/MariaDB/Percona.');
        }

        $columns = DB::select("select table_name t, column_name c from information_schema.columns
            where table_schema = database() and lower(extra) like '%on update%'");

        $this->assertSame([], array_map(fn ($r) => $r->t . '.' . $r->c, $columns));
    }

    public function test_closing_a_cash_shift_keeps_its_opening_time(): void
    {
        $tenant = Tenant::create(['name' => 'Turnos', 'slug' => 'turnos-c12', 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'TC12', 'is_main' => true, 'is_active' => true]);
        $account = FinancialAccount::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Caixa', 'slug' => 'caixa-principal',
            'type' => 'cash', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true,
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa', 'email' => 'caixa@turnos-c12.test', 'password' => bcrypt('x'), 'is_active' => true,
        ]);
        $opened = Carbon::parse('2026-12-01 08:00:00');
        $shift = CashShift::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'financial_account_id' => $account->id, 'opened_at' => $opened, 'opening_balance' => 0, 'status' => 'open',
        ]);

        $this->travelTo(Carbon::parse('2026-12-01 18:00:00'));
        DB::table('cash_shifts')->where('id', $shift->id)->update(['status' => 'closed', 'closed_at' => now()]);

        $this->assertSame('2026-12-01 08:00:00', Carbon::parse(DB::table('cash_shifts')->where('id', $shift->id)->value('opened_at'))->format('Y-m-d H:i:s'));
    }
}
