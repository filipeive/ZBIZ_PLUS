<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C12 §6/§7: todas as páginas GET sem parâmetros respondem sem erro 500 para um administrador
 * de empresa. Na validação no Percona hospedado 10 páginas davam 500 (vistas em falta,
 * relações inexistentes, colunas inexistentes ou ambíguas).
 */
class C12GetRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    private const SKIP = '#(logout|download|export|backup|/run|sync|impersonat|cron|webhook|print|pdf|receipt|stream|install|setup|health|^up$|_ignition|sanctum/csrf|storage/)#i';

    private function routes(): array
    {
        $out = [];
        foreach ($this->app['router']->getRoutes() as $r) {
            if (in_array('GET', $r->methods(), true) && !str_contains($r->uri(), '{') && !preg_match(self::SKIP, $r->uri())) {
                $out[] = $r->uri();
            }
        }
        sort($out);

        return array_values(array_unique($out));
    }

    public function test_every_parameterless_get_page_answers_without_server_error(): void
    {
        $this->setUpTwoTenants();
        Http::preventStrayRequests();
        Http::fake();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        $admin = $this->makeTenantUser($this->tenantA, $this->branchA, Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']), 'admin.smoke@c12.test', $this->cashA);

        $failures = [];
        foreach ($this->routes() as $uri) {
            $this->useTenant($this->tenantA, $this->branchA);
            $response = $this->actingAs($admin)->get('/' . ltrim($uri, '/'), str_starts_with($uri, 'api/') ? ['Accept' => 'application/json'] : []);
            if ($response->getStatusCode() >= 500) {
                $e = $response->exception;
                $failures[] = $uri . ' → ' . $response->getStatusCode() . ($e ? ' ' . get_class($e) . ': ' . substr($e->getMessage(), 0, 160) : '');
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_pdf_engine_uses_the_application_public_path(): void
    {
        $this->assertSame($this->app->publicPath(), config('dompdf.public_path'));
        $this->assertInstanceOf(\Dompdf\Dompdf::class, $this->app->make('dompdf'));
    }

    public function test_sales_product_search_matches_sku_and_barcode(): void
    {
        $this->setUpTwoTenants();
        $admin = $this->makeTenantUser($this->tenantA, $this->branchA, Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']), 'admin.search@c12.test', $this->cashA);
        $this->productA->forceFill(['sku' => 'ARZ-A-77', 'barcode' => '6001234500017'])->saveQuietly();

        $bySku = $this->actingAs($admin)->getJson('/sales/api/search-products?q=ARZ-A')->assertOk()->json();
        $byBarcode = $this->actingAs($admin)->getJson('/sales/api/search-products?q=600123450')->assertOk()->json();

        $this->assertSame([$this->productA->id], array_column($bySku, 'id'));
        $this->assertSame('ARZ-A-77', $bySku[0]['code']);
        $this->assertSame([$this->productA->id], array_column($byBarcode, 'id'));
    }
}
