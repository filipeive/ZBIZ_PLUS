<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('reports.export.doc_title') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px;}
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left;}
        th { background: #f5f5f5; }
        h2 { margin-top: 0; }
    </style>
</head>
<body>
    <h2>{{ __('reports.export.report_of') }} {{ ucfirst($reportType) }}</h2>
    <p>{{ __('reports.export.period') }}: {{ $dateFrom }} {{ __('reports.export.date_range_sep') }} {{ $dateTo }}</p>
    <p>{{ __('reports.export.total_sales') }}: {{ $totalSales }}</p>
    <p>{{ __('reports.export.total_revenue') }}: {{ number_format($totalRevenue, 2, ',', '.') }}</p>
    <p>{{ __('reports.export.total_expenses') }}: {{ number_format($totalExpenses, 2, ',', '.') }}</p>

    @if($sales->count())
        <h3>{{ __('reports.common.sales') }}</h3>
        <table>
            <thead>
                <tr>
                    <th>{{ __('reports.common.date') }}</th>
                    <th>{{ __('reports.common.customer') }}</th>
                    <th>{{ __('reports.common.amount') }}</th>
                    <th>{{ __('reports.common.products') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>{{ $sale->sale_date }}</td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td>{{ number_format($sale->total_amount, 2, ',', '.') }}</td>
                        <td>
                            @foreach($sale->items as $item)
                                {{ $item->product->name }} ({{ $item->quantity }})<br>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($expenses->count())
        <h3>{{ __('reports.common.expenses') }}</h3>
        <table>
            <thead>
                <tr>
                    <th>{{ __('reports.common.date') }}</th>
                    <th>{{ __('reports.common.description') }}</th>
                    <th>{{ __('reports.common.amount') }}</th>
                    <th>{{ __('reports.common.user') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ number_format($expense->amount, 2, ',', '.') }}</td>
                        <td>{{ $expense->user->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($products->count())
        <h3>{{ __('reports.common.products') }}</h3>
        <table>
            <thead>
                <tr>
                    <th>{{ __('reports.common.product') }}</th>
                    <th>{{ __('reports.common.category') }}</th>
                    <th>{{ __('reports.common.sale_price') }}</th>
                    <th>{{ __('reports.common.stock') }}</th>
                    <th>{{ __('reports.common.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->category->name ?? '-' }}</td>
                        <td>{{ number_format($product->selling_price, 2, ',', '.') }}</td>
                        <td>{{ $product->stock_quantity }}</td>
                        <td>{{ $product->is_active ? __('reports.common.active') : __('reports.common.inactive') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>