<?php

namespace Tests\Feature\I18n;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * 4.4 (passo 3): cobertura de traduções. Garante que cada ficheiro PHP de idioma tem
 * o mesmo conjunto de chaves em pt e en (sem traduções em falta) e que as chaves da
 * navegação/estrutura resolvem para o idioma activo.
 */
class TranslationCoverageTest extends TestCase
{
    /** @return array<int, string> */
    private function flatKeys(string $file): array
    {
        $path = lang_path($file);
        $this->assertFileExists($path, "Falta o ficheiro de idioma: {$file}");

        $data = require $path;
        $this->assertIsArray($data, "O ficheiro {$file} deve devolver um array.");

        return array_keys(Arr::dot($data));
    }

    /** @return array<int, string> */
    public static function translationFiles(): array
    {
        return [
            ['auth.php'],
            ['passwords.php'],
            ['validation.php'],
            ['profile.php'],
            ['nav.php'],
            ['layout.php'],
            ['topbar.php'],
            ['dashboard.php'],
            ['pos.php'],
            ['pos_receipt.php'],
            ['products.php'],
            ['customers.php'],
            ['sales.php'],
            ['sale_returns.php'],
            ['debts.php'],
            ['orders.php'],
            ['quotations.php'],
            ['categories.php'],
            ['suppliers.php'],
            ['expenses.php'],
            ['users.php'],
            ['branches.php'],
            ['cash_shifts.php'],
            ['stock_movements.php'],
            ['stock_transfers.php'],
            ['inventory_counts.php'],
            ['stock_reviews.php'],
            ['notifications.php'],
            ['branch_product_inquiries.php'],
            ['finances.php'],
            ['restaurant_tables.php'],
            ['restaurant_kitchen.php'],
            ['settings.php'],
            ['rent_contract.php'],
            ['cash_shift_pdf.php'],
            ['invoice_pdf.php'],
            ['quotation_pdf.php'],
            ['receipt_book.php'],
            ['document_templates.php'],
            ['reports.php'],
            ['report_export.php'],
            ['owner.php'],
            ['search.php'],
            ['license.php'],
        ];
    }

    #[DataProvider('translationFiles')]
    public function test_pt_and_en_have_the_same_keys(string $file): void
    {
        $pt = $this->flatKeys("pt/{$file}");
        $en = $this->flatKeys("en/{$file}");

        sort($pt);
        sort($en);

        $this->assertSame($pt, $en, "As chaves de pt/{$file} e en/{$file} divergem.");
    }

    public function test_navigation_keys_resolve_per_locale(): void
    {
        app()->setLocale('pt');
        $this->assertSame('Frente de Caixa (POS)', __('nav.items.pos'));
        $this->assertSame('Painel Principal', __('nav.items.dashboard'));

        app()->setLocale('en');
        $this->assertSame('Point of Sale (POS)', __('nav.items.pos'));
        $this->assertSame('Main Dashboard', __('nav.items.dashboard'));

        app()->setLocale('pt');
    }

    public function test_layout_pluralization_resolves(): void
    {
        app()->setLocale('pt');
        $this->assertSame('dia', trans_choice('layout.license.day', 1));
        $this->assertSame('dias', trans_choice('layout.license.day', 3));

        app()->setLocale('en');
        $this->assertSame('day', trans_choice('layout.license.day', 1));
        $this->assertSame('days', trans_choice('layout.license.day', 3));

        app()->setLocale('pt');
    }
}
