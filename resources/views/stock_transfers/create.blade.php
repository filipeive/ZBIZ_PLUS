@extends('layouts.app')

@section('title', __('stock_transfers.new'))
@section('page-title', __('stock_transfers.new'))
@section('title-icon', 'fa-right-left')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('stock-transfers.index') }}">{{ __('stock_transfers.title') }}</a></li>
    <li class="breadcrumb-item active">{{ __('stock_transfers.new') }}</li>
@endsection

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <header>
            <a href="{{ route('stock-transfers.index') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>{{ __('stock_transfers.back') }}
            </a>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('stock_transfers.new') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('stock_transfers.confirm_help') }}</p>
        </header>

        @if($branches->count() < 2)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">{{ __('stock_transfers.branches_required') }}</div>
        @elseif($products->isEmpty())
            <div role="status" class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">{{ __('stock_transfers.products_required') }}</div>
        @else
            <form method="POST" action="{{ route('stock-transfers.store') }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                @csrf
                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200">
                        <p class="font-semibold">{{ __('stock_transfers.errors_title') }}</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="from_branch_id" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('stock_transfers.from_branch') }}</label>
                        <select required id="from_branch_id" name="from_branch_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">{{ __('stock_transfers.select') }}</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('from_branch_id') === (string) $branch->id)>{{ $branch->name }}{{ $branch->code ? ' · ' . $branch->code : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="to_branch_id" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('stock_transfers.to_branch') }}</label>
                        <select required id="to_branch_id" name="to_branch_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">{{ __('stock_transfers.select') }}</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('to_branch_id') === (string) $branch->id)>{{ $branch->name }}{{ $branch->code ? ' · ' . $branch->code : '' }}</option>
                            @endforeach
                        </select>
                        <p id="same-branch-hint" class="mt-1 hidden text-xs text-rose-600 dark:text-rose-300">{{ __('stock_transfers.same_branch') }}</p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_12rem]">
                    <div>
                        <label for="product_id" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('stock_transfers.product') }}</label>
                        <select required id="product_id" name="product_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">{{ __('stock_transfers.choose_product') }}</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}{{ $product->sku ? ' · ' . $product->sku : '' }}</option>
                            @endforeach
                        </select>
                        <p id="available-stock" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400" aria-live="polite"></p>
                    </div>
                    <div>
                        <label for="quantity" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('stock_transfers.quantity') }}</label>
                        <input required id="quantity" name="quantity" type="number" min="0.001" max="999999999.999" step="0.001" value="{{ old('quantity') }}" inputmode="decimal" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </div>
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('stock_transfers.notes') }}</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('notes') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('stock_transfers.notes_hint') }}</p>
                </div>

                <footer class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end dark:border-slate-800">
                    <a href="{{ route('stock-transfers.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('stock_transfers.cancel') }}</a>
                    <button id="submit-transfer" type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>{{ __('stock_transfers.submit') }}
                    </button>
                </footer>
            </form>
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('from_branch_id');
    const destination = document.getElementById('to_branch_id');
    const product = document.getElementById('product_id');
    const quantity = document.getElementById('quantity');
    const stockHint = document.getElementById('available-stock');
    const sameBranchHint = document.getElementById('same-branch-hint');
    const submit = document.getElementById('submit-transfer');
    if (!source || !destination || !product || !quantity || !stockHint || !submit) return;

    const stock = @json($stockByProductAndBranch);
    const refresh = () => {
        const sameBranch = source.value && destination.value && source.value === destination.value;
        sameBranchHint?.classList.toggle('hidden', !sameBranch);
        const available = stock[`${product.value}:${source.value}`] ?? 0;
        submit.disabled = Boolean(sameBranch) || (Boolean(product.value && source.value) && available <= 0);
        stockHint.textContent = product.value && source.value
            ? `{{ __('stock_transfers.available') }}: ${new Intl.NumberFormat(undefined, { maximumFractionDigits: 3 }).format(available)}`
            : '';
        quantity.max = available > 0 ? available : '999999999.999';
    };
    [source, destination, product].forEach((field) => field.addEventListener('change', refresh));
    refresh();
});
</script>
@endpush
