<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Services\Billing\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-03: as notificações (toasts) mostravam a mensagem com x-html e várias mensagens
 * flash interpolam nomes escritos pelos utilizadores. Na auditoria, uma filial chamada
 * "Loja <img src=x onerror=…>" executava código em quem alternava para ela, incluindo o
 * super admin em modo suporte.
 */
class C13ToastXssTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    private const IMG_PAYLOAD = '<img src=x onerror=alert(document.domain)>';
    private const SCRIPT_PAYLOAD = '</script><script>alert(1)</script>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
    }

    private function tenantAdmin()
    {
        $admin = $this->makeTenantUser(
            $this->tenantA,
            $this->branchA,
            Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']),
            'admin-xss@loja-a.test',
            $this->cashA
        );
        app(SubscriptionService::class)->subscribe($this->tenantA, Plan::where('slug', 'business')->firstOrFail(), 'mpesa', 'C13XSS');
        Cache::flush();

        return $admin;
    }

    private function assertToastRendersAsText(string $html): void
    {
        $this->assertStringNotContainsString('x-html="toast.message"', $html);
        $this->assertStringContainsString('x-text="toast.message"', $html);
    }

    public function test_c13_scenario_branch_name_with_html_does_not_reach_the_page_as_markup(): void
    {
        $admin = $this->tenantAdmin();
        $branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'name'      => 'Loja ' . self::IMG_PAYLOAD,
            'code'      => 'XSS',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->from('/dashboard')->post("/branches/switch/{$branch->id}")->assertRedirect();
        $this->assertStringContainsString(self::IMG_PAYLOAD, (string) session('success'), 'O cenário depende da mensagem com o nome.');

        $html = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertToastRendersAsText($html);
        $this->assertStringNotContainsString(self::IMG_PAYLOAD, $html);
        $this->assertStringContainsString('\u003Cimg src=x onerror=alert(document.domain)\u003E', $html, 'A mensagem continua a ser entregue, codificada.');
    }

    public function test_normal_branch_switch_message_is_still_shown(): void
    {
        $admin = $this->tenantAdmin();
        $branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'name' => 'Loja Centro', 'code' => 'CEN', 'is_active' => true,
        ]);

        $this->actingAs($admin)->from('/dashboard')->post("/branches/switch/{$branch->id}");
        $html = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Loja Centro', $html);
        $this->assertMatchesRegularExpression("/addToast\\(\\{ type: 'success'.*Loja Centro/", $html);
    }

    /** @return array<string, array{string}> */
    public static function flashKeys(): array
    {
        return [
            'success' => ['success'], 'error' => ['error'], 'warning' => ['warning'],
            'info' => ['info'], 'status' => ['status'], 'toast_message' => ['toast_message'],
        ];
    }

    /** @dataProvider flashKeys */
    public function test_every_flash_key_is_encoded_in_the_authenticated_layout(string $key): void
    {
        $this->actingAs($this->managerA);

        foreach ([self::IMG_PAYLOAD, self::SCRIPT_PAYLOAD] as $payload) {
            $html = $this->withSession([$key => "Cliente {$payload}"])->get('/dashboard')->assertOk()->getContent();

            $this->assertToastRendersAsText($html);
            $this->assertStringNotContainsString($payload, $html, "Flash '{$key}' chegou à página sem codificação.");
        }
    }

    public function test_toast_type_cannot_break_out_of_the_script(): void
    {
        $this->actingAs($this->managerA);
        $html = $this->withSession([
            'toast_message' => 'ok',
            'toast_type'    => "info'});alert(1);//",
        ])->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString("info'});alert(1)", $html);
    }

    public function test_validation_errors_are_encoded(): void
    {
        $this->actingAs($this->managerA);
        $errors = (new ViewErrorBag())->put('default', new MessageBag(['name' => 'Nome inválido: ' . self::SCRIPT_PAYLOAD]));

        $html = $this->withSession(['errors' => $errors])->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString(self::SCRIPT_PAYLOAD, $html);
    }

    public function test_guest_layout_encodes_flash_messages_too(): void
    {
        $html = $this->withSession(['status' => 'Aviso ' . self::IMG_PAYLOAD])->get('/login')->assertOk()->getContent();

        $this->assertToastRendersAsText($html);
        $this->assertStringNotContainsString(self::IMG_PAYLOAD, $html);
    }

    public function test_no_view_uses_x_html(): void
    {
        $offenders = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file) => preg_match('/\bx-html\s*=/', $file->getContents()))
            ->map(fn ($file) => $file->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $offenders, 'x-html interpreta HTML; usar x-text ou justificar a excepção com teste próprio.');
    }
}
