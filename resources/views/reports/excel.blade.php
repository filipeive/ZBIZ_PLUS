<table>
    <thead>
        <tr>
            <th colspan="5">{{ __('reports.export.report_of') }} {{ ucfirst($reportType) }}</th>
        </tr>
        <tr>
            <th>{{ __('reports.export.period') }}</th>
            <th>{{ __('reports.export.total_sales') }}</th>
            <th>{{ __('reports.export.total_revenue') }}</th>
            <th>{{ __('reports.export.total_expenses') }}</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $dateFrom }} {{ __('reports.export.date_range_sep') }} {{ $dateTo }}</td>
            <td>{{ $totalSales }}</td>
            <td>{{ number_format($totalRevenue, 2, ',', '.') }}</td>
            <td>{{ number_format($totalExpenses, 2, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

@if($sales->count())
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