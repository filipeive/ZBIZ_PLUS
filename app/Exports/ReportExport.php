<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Collection;

class ReportExport implements WithMultipleSheets
{
    protected $sales;
    protected $expenses;
    protected $products;
    protected $dateFrom;
    protected $dateTo;
    protected $reportType;
    protected $metrics;

    public function __construct($sales, $expenses, $products, $dateFrom, $dateTo, $reportType, $metrics)
    {
        $this->sales = $sales;
        $this->expenses = $expenses;
        $this->products = $products;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
        $this->reportType = $reportType;
        $this->metrics = $metrics;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Aba de Resumo Executivo
        $sheets[] = new ReportSummarySheet(
            $this->metrics,
            $this->dateFrom,
            $this->dateTo
        );

        // Abas condicionais baseadas no tipo de relatório
        if ($this->reportType === 'sales' || $this->reportType === 'all') {
            $sheets[] = new SalesSheet($this->sales);
        }

        if ($this->reportType === 'expenses' || $this->reportType === 'all') {
            $sheets[] = new ExpensesSheet($this->expenses);
        }

        if ($this->reportType === 'products' || $this->reportType === 'all') {
            $sheets[] = new ProductsSheet($this->products);
        }

        return $sheets;
    }
}

class ReportSummarySheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    protected $metrics;
    protected $dateFrom;
    protected $dateTo;

    public function __construct($metrics, $dateFrom, $dateTo)
    {
        $this->metrics = $metrics;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function collection()
    {
        return collect([
            // Informações do Período
            [__('report_export.summary.report_title'), ''],
            [__('report_export.summary.period'), \Carbon\Carbon::parse($this->dateFrom)->format('d/m/Y') . ' ' . __('report_export.summary.until') . ' ' . \Carbon\Carbon::parse($this->dateTo)->format('d/m/Y')],
            [__('report_export.summary.generated_at'), now()->format('d/m/Y H:i:s')],
            ['', ''],

            // Métricas Principais
            [__('report_export.summary.executive_summary'), ''],
            [__('report_export.summary.total_sales_qty'), $this->metrics['totalSales']],
            [__('report_export.summary.gross_revenue'), number_format($this->metrics['totalRevenue'], 2, ',', '.')],
            [__('report_export.summary.cogs'), number_format($this->metrics['costOfGoodsSold'], 2, ',', '.')],
            [__('report_export.summary.gross_profit'), number_format($this->metrics['grossProfit'], 2, ',', '.')],
            [__('report_export.summary.operating_expenses'), number_format($this->metrics['totalExpenses'], 2, ',', '.')],
            [__('report_export.summary.net_profit'), number_format($this->metrics['netProfit'], 2, ',', '.')],
            ['', ''],

            // Indicadores de Performance
            [__('report_export.summary.performance_indicators'), ''],
            [__('report_export.summary.gross_margin_pct'), number_format($this->metrics['grossMargin'], 2, ',', '.') . '%'],
            [__('report_export.summary.net_margin_pct'), number_format($this->metrics['netMargin'], 2, ',', '.') . '%'],
            [__('report_export.summary.average_ticket'), number_format($this->metrics['averageTicket'], 2, ',', '.')],
            [__('report_export.summary.revenue_growth_pct'), number_format($this->metrics['revenueGrowth'] ?? 0, 2, ',', '.') . '%'],
            ['', ''],

            // Análise de Eficiência
            [__('report_export.summary.efficiency_analysis'), ''],
            [__('report_export.summary.roi'), $this->metrics['costOfGoodsSold'] > 0 ? number_format(($this->metrics['netProfit'] / $this->metrics['costOfGoodsSold']) * 100, 2, ',', '.') . '%' : '0%'],
            [__('report_export.summary.inventory_turnover'), $this->metrics['totalRevenue'] > 0 ? number_format($this->metrics['costOfGoodsSold'] / ($this->metrics['totalRevenue'] / 12), 1, ',', '.') : '0'],
            [__('report_export.summary.operational_efficiency_pct'), $this->metrics['totalRevenue'] > 0 ? number_format((1 - ($this->metrics['totalExpenses'] / $this->metrics['totalRevenue'])) * 100, 1, ',', '.') . '%' : '0%'],
            ['', ''],

            // Status da Performance
            [__('report_export.summary.performance_status'), ''],
            [__('report_export.summary.gross_margin'), $this->getPerformanceStatus($this->metrics['grossMargin'], 30, 15)],
            [__('report_export.summary.net_margin'), $this->getPerformanceStatus($this->metrics['netMargin'], 15, 5)],
            [__('report_export.summary.growth'), $this->metrics['revenueGrowth'] >= 0 ? __('report_export.status.positive') : __('report_export.status.negative')],
            [__('report_export.summary.overall_result'), $this->metrics['netProfit'] >= 0 ? __('report_export.status.profit') : __('report_export.status.loss')]
        ]);
    }

    private function getPerformanceStatus($value, $excellent, $good)
    {
        if ($value >= $excellent) return __('report_export.status.excellent');
        if ($value >= $good) return __('report_export.status.good');
        return __('report_export.status.attention_needed');
    }

    public function headings(): array
    {
        return [__('report_export.headings.indicator'), __('report_export.headings.value')];
    }

    public function title(): string
    {
        return __('report_export.titles.summary');
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            5 => ['font' => ['bold' => true, 'size' => 12], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E3F2FD']]],
            13 => ['font' => ['bold' => true, 'size' => 12], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3E5F5']]],
            18 => ['font' => ['bold' => true, 'size' => 12], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F5E8']]],
            23 => ['font' => ['bold' => true, 'size' => 12], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF3E0']]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 35,
            'B' => 25,
        ];
    }
}

class SalesSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    protected $sales;

    public function __construct($sales)
    {
        $this->sales = $sales;
    }

    public function collection()
    {
        return $this->sales->map(function ($sale) {
            return [
                'id' => $sale->id,
                'date' => \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y'),
                'customer' => $sale->customer_name ?? 'N/A',
                'phone' => $sale->customer_phone ?? 'N/A',
                'items_qty' => $sale->items->count(),
                'total_value' => number_format($sale->total_amount, 2, ',', '.'),
                'cost' => number_format($sale->cost ?? 0, 2, ',', '.'),
                'profit' => number_format($sale->profit ?? 0, 2, ',', '.'),
                'margin' => number_format($sale->margin ?? 0, 1, ',', '.') . '%',
                'payment_method' => ucfirst($sale->payment_method),
                'seller' => $sale->user->name ?? 'N/A'
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID', __('report_export.sales.date'), __('report_export.sales.customer'), __('report_export.sales.phone'), __('report_export.sales.items_qty'),
            __('report_export.sales.total_value'), __('report_export.sales.cost'), __('report_export.sales.profit'), __('report_export.sales.margin'),
            __('report_export.sales.payment_method'), __('report_export.sales.seller')
        ];
    }

    public function title(): string
    {
        return __('report_export.titles.sales');
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E3F2FD']]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,  // ID
            'B' => 12, // Data
            'C' => 20, // Cliente
            'D' => 15, // Telefone
            'E' => 10, // Qtd Itens
            'F' => 15, // Valor Total
            'G' => 12, // Custo
            'H' => 12, // Lucro
            'I' => 10, // Margem
            'J' => 15, // Pagamento
            'K' => 15, // Vendedor
        ];
    }
}

class ExpensesSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    protected $expenses;

    public function __construct($expenses)
    {
        $this->expenses = $expenses;
    }

    public function collection()
    {
        return $this->expenses->map(function ($expense) {
            return [
                'id' => $expense->id,
                'date' => \Carbon\Carbon::parse($expense->expense_date)->format('d/m/Y'),
                'category' => $expense->category->name ?? __('report_export.expenses.no_category'),
                'description' => $expense->description,
                'value' => number_format($expense->amount, 2, ',', '.'),
                'receipt' => $expense->receipt_number ?? 'N/A',
                'user' => $expense->user->name ?? 'N/A',
                'notes' => $expense->notes ?? ''
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID', __('report_export.expenses.date'), __('report_export.expenses.category'), __('report_export.expenses.description'), __('report_export.expenses.value'),
            __('report_export.expenses.receipt'), __('report_export.expenses.user'), __('report_export.expenses.notes')
        ];
    }

    public function title(): string
    {
        return __('report_export.titles.expenses');
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFEBEE']]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,  // ID
            'B' => 12, // Data
            'C' => 15, // Categoria
            'D' => 30, // Descrição
            'E' => 15, // Valor
            'F' => 12, // Recibo
            'G' => 15, // Usuário
            'H' => 25, // Observações
        ];
    }
}

class ProductsSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    protected $products;

    public function __construct($products)
    {
        $this->products = $products;
    }

    public function collection()
    {
        return $this->products->map(function ($product) {
            $stockStatus = 'N/A';
            if ($product->type === 'product') {
                if ($product->stock_quantity <= 0) {
                    $stockStatus = __('report_export.products.stock_out');
                } elseif ($product->stock_quantity <= $product->min_stock_level) {
                    $stockStatus = __('report_export.products.stock_low');
                } else {
                    $stockStatus = __('report_export.products.stock_ok');
                }
            }

            return [
                'name' => $product->name,
                'category' => $product->category->name ?? 'N/A',
                'type' => $product->type === 'product' ? __('report_export.products.type_product') : __('report_export.products.type_service'),
                'current_stock' => $product->type === 'product' ? $product->stock_quantity : '-',
                'min_stock' => $product->type === 'product' ? $product->min_stock_level : '-',
                'stock_status' => $stockStatus,
                'cost_price' => number_format($product->purchase_price ?? 0, 2, ',', '.'),
                'selling_price' => number_format($product->selling_price, 2, ',', '.'),
                'markup' => number_format($product->markup ?? 0, 1, ',', '.') . '%',
                'qty_sold' => $product->quantity_sold ?? 0,
                'revenue_generated' => number_format($product->revenue_generated ?? 0, 2, ',', '.'),
                'performance' => $this->getProductPerformance($product)
            ];
        });
    }

    private function getProductPerformance($product)
    {
        $quantitySold = $product->quantity_sold ?? 0;
        $markup = $product->markup ?? 0;

        if ($quantitySold === 0) return __('report_export.products.perf_no_sales');
        if ($quantitySold >= 50 && $markup >= 30) return __('report_export.products.perf_excellent');
        if ($quantitySold >= 20 && $markup >= 15) return __('report_export.products.perf_good');
        if ($quantitySold >= 10) return __('report_export.products.perf_regular');
        return __('report_export.products.perf_low');
    }

    public function headings(): array
    {
        return [
            __('report_export.products.name'), __('report_export.products.category'), __('report_export.products.type'), __('report_export.products.current_stock'), __('report_export.products.min_stock'),
            __('report_export.products.stock_status'), __('report_export.products.cost_price'), __('report_export.products.selling_price'),
            __('report_export.products.markup'), __('report_export.products.qty_sold'), __('report_export.products.revenue_generated'), __('report_export.products.performance')
        ];
    }

    public function title(): string
    {
        return __('report_export.titles.products');
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F5E8']]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 25, // Nome
            'B' => 15, // Categoria
            'C' => 10, // Tipo
            'D' => 12, // Estoque Atual
            'E' => 12, // Estoque Mínimo
            'F' => 15, // Status Estoque
            'G' => 15, // Preço Custo
            'H' => 15, // Preço Venda
            'I' => 10, // Markup
            'J' => 12, // Qtd Vendida
            'K' => 18, // Receita Gerada
            'L' => 15, // Performance
        ];
    }
}
