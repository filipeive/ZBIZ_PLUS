@extends('layouts.guest')

@section('title', __('auth.confirm_password.title'))
@section('subtitle', __('auth.confirm_password.subtitle'))

@section('content')
<form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
    @csrf

    <div class="text-center mb-6">
        <h1 class="auth-title">{{ __('auth.confirm_password.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.confirm_password.description') }}</p>
    </div>

    <div>
        <label for="password" class="auth-label">{{ __('auth.confirm_password.password') }}</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center auth-icon">
                <i class="fa-solid fa-lock"></i>
            </span>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="auth-input pl-9">
        </div>
        @error('password')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="auth-button">{{ __('auth.confirm_password.submit') }}</button>
</form>
@endsection
