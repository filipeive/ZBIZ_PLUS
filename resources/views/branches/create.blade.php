@extends('layouts.app')

@section('title', __('branches.create.title'))
@section('page-title', __('branches.create.page_title'))

@php
    $theme = tenant_theme();
@endphp

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between bg-slate-900/80 border border-slate-800 rounded-3xl p-5 shadow-xl backdrop-blur-xl">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400">
                <i class="fa-solid fa-store text-lg"></i>
            </div>
            <div>
                <h2 class="text-lg font-black font-heading text-white">{{ __('branches.create.heading') }}</h2>
                <p class="text-xs text-slate-400">{{ __('branches.create.subtitle') }}</p>
            </div>
        </div>
        <a href="{{ route('branches.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl flex items-center gap-2 transition">
            <i class="fa-solid fa-arrow-left"></i> {{ __('branches.form.back') }}
        </a>
    </div>

    <!-- Form Card -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl backdrop-blur-xl">
        <form method="POST" action="{{ route('branches.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('branches.form.name') }}</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="{{ __('branches.form.name_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                    @error('name') <p class="text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('branches.form.code') }}</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="{{ __('branches.form.code_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 {{ $theme['ring'] }} outline-none uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('branches.form.phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="{{ __('branches.form.phone_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('branches.form.email') }}</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('branches.form.email_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">{{ __('branches.form.address') }}</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="{{ __('branches.form.address_ph') }}"
                           class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:ring-2 {{ $theme['ring'] }} outline-none">
                </div>

                <div class="sm:col-span-2 pt-2 space-y-3">
                    <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_main" value="1" {{ old('is_main') ? 'checked' : '' }} class="rounded bg-slate-950 border-slate-800 text-emerald-500">
                        <span>{!! __('branches.form.is_main_html') !!}</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded bg-slate-950 border-slate-800 text-emerald-500">
                        <span>{{ __('branches.form.is_active') }}</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <a href="{{ route('branches.index') }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl transition">{{ __('branches.form.cancel') }}</a>
                <button type="submit" class="px-5 py-2.5 rounded-2xl {{ $theme['btn'] }} text-xs hover:scale-105 active:scale-95 transition">
                    {{ __('branches.create.submit') }}
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

