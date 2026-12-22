@extends('layouts.app')

@section('title', __('reports.customer_profitability.title'))
@section('page-title', __('reports.customer_profitability.title'))
@section('title-icon', 'fa-users')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">{{ __('reports.common.reports') }}</a></li>
    <li class="breadcrumb-item active">{{ __('reports.customer_profitability.title') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0">
                <i class="fas fa-users me-2"></i>
                {{ __('reports.customer_profitability.card_title') }}
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('reports.common.customer') }}</th>
                            <th>{{ __('reports.common.phone') }}</th>
                            <th class="text-center">{{ __('reports.customer_profitability.sales') }}</th>
                            <th class="text-end">{{ __('reports.customer_profitability.total_revenue') }}</th>
                            <th class="text-end">{{ __('reports.customer_profitability.total_profit') }}</th>
                            <th class="text-center">{{ __('reports.customer_profitability.margin') }}</th>
                            <th class="text-end">{{ __('reports.customer_profitability.average_ticket') }}</th>
                            <th>{{ __('reports.customer_profitability.last_purchase') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customerAnalysis as $customer)
                            <tr>
                                <td><strong>{{ $customer['customer_name'] }}</strong></td>
                                <td>{{ $customer['phone'] ?? 'N/A' }}</td>
                                <td class="text-center">{{ $customer['sales_count'] }}</td>
                                <td class="text-end text-success fw-bold">
                                    {{ number_format($customer['total_revenue'], 2, ',', '.') }} MT
                                </td>
                                <td class="text-end {{ $customer['total_profit'] >= 0 ? 'text-success' : 'text-danger' }} fw-bold">
                                    {{ number_format($customer['total_profit'], 2, ',', '.') }} MT
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $customer['profit_margin'] >= 25 ? 'success' : ($customer['profit_margin'] >= 15 ? 'warning' : 'danger') }}">
                                        {{ number_format($customer['profit_margin'], 1) }}%
                                    </span>
                                </td>
                                <td class="text-end">{{ number_format($customer['average_ticket'], 2, ',', '.') }} MT</td>
                                <td>{{ \Carbon\Carbon::parse($customer['last_purchase'])->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    {{ __('reports.customer_profitability.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection