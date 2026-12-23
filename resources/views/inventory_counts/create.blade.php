@extends('layouts.app')

@section('title', __('inventory_counts.new'))
@section('page-title', __('inventory_counts.new'))

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <header>
        <a href="{{ route('inventory-counts.index') }}"
           class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>{{ __('inventory_counts.back') }}
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('inventory_counts.new') }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('inventory_counts.subtitle') }}</p>
    </header>

    <form method="POST" action="{{ route('inventory-counts.store') }}"
          class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @csrf
        <div>
            <label for="branch_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('inventory_counts.branch') }} *</label>
            <select id="branch_id" name="branch_id" required
                    class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) old('branch_id', current_branch_id()) === $branch->id)>
                        {{ $branch->name }}{{ $branch->code ? ' · ' . $branch->code : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('inventory_counts.notes') }}</label>
            <textarea id="notes" name="notes" rows="3" maxlength="500"
                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('notes') }}</textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('inventory-counts.index') }}"
               class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                {{ __('inventory_counts.back') }}
            </a>
            <button type="submit"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                <span>{{ __('inventory_counts.start_btn') }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
