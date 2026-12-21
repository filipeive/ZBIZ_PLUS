<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2.3: quantidades e stock eram colunas inteiras, pelo que vender 1,5 kg baixava 1 e 0,5
 * baixava 0. Passam a `decimal(12,3)` (como `sale_adjustment_audits.quantity` e
 * `product_insumos.quantity_used`, já decimais). Aditiva e preserva os valores existentes
 * (10 -> 10.000). `quotation_items.quantity` já era `decimal(10,2)` e fica como está.
 */
return new class extends Migration
{
    /** Colunas a converter: tabela => [[coluna, nullable, default], ...]. */
    private function columns(): array
    {
        return [
            'products'                 => [['stock_quantity', false, 0], ['min_stock_level', false, 5]],
            'product_branches'         => [['stock_quantity', false, 0], ['min_stock_level', false, 5]],
            'sale_items'               => [['quantity', false, null]],
            'debt_items'               => [['quantity', false, 1]],
            'order_items'              => [['quantity', false, 1]],
            'stock_movements'          => [['quantity', false, null]],
            'product_batches'          => [['quantity', false, 0]],
            'stock_transfers'          => [['quantity', false, null]],
            'expenses'                 => [['quantity', true, null], ['product_quantity', true, null]],
            'branch_product_inquiries' => [['quantity', true, null]],
            'stock_reviews'            => [
                ['quantity_sold', false, null],
                ['quantity_deducted', false, null],
                ['shortfall_quantity', false, null],
                ['batch_shortfall_quantity', false, 0],
                ['available_at_sync', false, null],
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->columns() as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as [$col, $nullable, $default]) {
                    if (! Schema::hasColumn($table, $col)) {
                        continue;
                    }
                    $column = $t->decimal($col, 12, 3);
                    $nullable ? $column->nullable() : $column->nullable(false);
                    if ($default !== null) {
                        $column->default($default);
                    }
                    $column->change();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->columns() as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as [$col, $nullable, $default]) {
                    if (! Schema::hasColumn($table, $col)) {
                        continue;
                    }
                    $column = $t->integer($col);
                    $nullable ? $column->nullable() : $column->nullable(false);
                    if ($default !== null) {
                        $column->default((int) $default);
                    }
                    $column->change();
                }
            });
        }
    }
};
