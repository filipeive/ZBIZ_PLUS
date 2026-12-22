@extends('layouts.app')

@section('title', __('users.edit.title', ['name' => $user->name]))
@section('page-title', __('users.edit.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header Bar -->
    <div class="flex items-center justify-between bg-surface-card border border-border-default rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div class="flex items-center space-x-3">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-2xl object-cover border border-border-default">
            <div>
                <h2 class="text-lg font-black font-heading text-content-main">{{ $user->name }}</h2>
                <p class="text-xs text-content-dimmed">{{ __('users.edit.subtitle') }}</p>
            </div>
        </div>
        <a href="{{ route('users.index') }}" class="px-3.5 sm:px-4 py-2 bg-surface-hover hover:bg-surface-active text-content-main font-bold text-xs rounded-xl flex items-center gap-2 transition" title="{{ __('users.create.back_title') }}">
            <i class="fa-solid fa-arrow-left"></i>
            <span class="hidden sm:inline">{{ __('users.create.back') }}</span>
        </a>
    </div>

    <!-- Form Container -->
    <div class="bg-surface-card border border-border-default rounded-3xl p-6 sm:p-8 shadow-2xl backdrop-blur-xl">
        <form action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.photo') }}</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-xs text-content-dimmed file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-hover file:text-content-main hover:file:bg-surface-active cursor-pointer">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.create.name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.create.employee_code') }}</label>
                    <input type="text" name="employee_code" value="{{ old('employee_code', $user->employee_code) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.create.email') }}</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.job_title') }}</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.document') }}</label>
                    <input type="text" name="document_number" value="{{ old('document_number', $user->document_number) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.create.salary') }}</label>
                    <input type="number" step="0.01" min="0" name="monthly_salary" value="{{ old('monthly_salary', $user->monthly_salary) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs font-mono font-bold focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.create.hire_date') }}</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', optional($user->hire_date)->format('Y-m-d')) }}" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.password') }}</label>
                    <input type="password" name="password" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.password_confirm') }}</label>
                    <input type="password" name="password_confirmation" class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-content-dimmed uppercase tracking-wider mb-2">{{ __('users.edit.role') }}</label>
                    <select name="role_id" required class="w-full px-4 py-2.5 bg-surface-base border border-border-default rounded-xl text-content-main text-xs focus:ring-1 focus:ring-emerald-400">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>
                                {{ ucfirst($role->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 text-xs text-content-main cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="rounded bg-surface-base border-border-default text-emerald-500 focus:ring-0">
                        <span>{{ __('users.edit.active') }}</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-border-default">
                <a href="{{ route('users.index') }}" class="px-4 py-2.5 bg-surface-hover hover:bg-surface-active text-content-dimmed hover:text-content-main font-bold text-xs rounded-xl transition">{{ __('users.create.cancel') }}</a>
                <button type="submit" class="px-5 py-2.5 rounded-2xl {{ $theme['btn'] }} text-xs font-bold transition shadow-lg">{{ __('users.edit.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
