@extends('layouts.guest')

@section('title', __('auth.passwords_confirm.title'))
@section('subtitle', __('auth.passwords_confirm.subtitle'))

@section('content')
<form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
    @csrf

    <div class="text-center mb-6">
        <h1 class="auth-title">{{ __('auth.passwords_confirm.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.passwords_confirm.description') }}</p>
    </div>

    <div>
        <label for="password" class="auth-label">{{ __('auth.passwords_confirm.password') }}</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center auth-icon">
                <i class="fa-solid fa-lock"></i>
            </span>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="auth-input pl-9">
        </div>
        @error('password')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="auth-button">
        {{ __('auth.passwords_confirm.submit') }}
    </button>

    @if (Route::has('password.request'))
        <div class="text-center">
            <a href="{{ route('password.request') }}" class="auth-link">{{ __('auth.passwords_confirm.forgot') }}</a>
        </div>
    @endif
</form>
@endsection
