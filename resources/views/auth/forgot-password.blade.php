@extends('layouts.guest')

@section('title', __('auth.forgot_password.title'))
@section('subtitle', __('auth.forgot_password.subtitle'))

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-5">
    @csrf

    <div class="text-center mb-6">
        <h1 class="auth-title">{{ __('auth.forgot_password.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.forgot_password.description') }}</p>
    </div>

    <div>
        <label for="email" class="auth-label">{{ __('auth.forgot_password.email_or_phone') }}</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center auth-icon">
                <i class="fa-solid fa-user-shield"></i>
            </span>
            <input id="email" name="email" type="text" value="{{ old('email') }}" required autofocus
                   placeholder="{{ __('auth.forgot_password.placeholder') }}"
                   class="auth-input pl-9">
        </div>
        @error('email')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="auth-button">
        {{ __('auth.forgot_password.submit') }}
    </button>

    <div class="pt-2 text-center">
        <a href="{{ route('login') }}" class="auth-link">{{ __('auth.forgot_password.back_to_login') }}</a>
    </div>
</form>
@endsection
