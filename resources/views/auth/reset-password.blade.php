@extends('layouts.guest')

@section('title', __('auth.reset_password.title'))
@section('subtitle', __('auth.reset_password.subtitle'))

@section('content')
<form method="POST" action="{{ route('password.store') }}" class="space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div class="text-center mb-4">
        <h1 class="auth-title">{{ __('auth.reset_password.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.reset_password.description') }}</p>
    </div>

    <div>
        <label for="email" class="auth-label">{{ __('auth.reset_password.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
               class="auth-input">
        @error('email')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="auth-label">{{ __('auth.reset_password.password') }}</label>
        <input id="password" type="password" name="password" required autocomplete="new-password"
               class="auth-input">
        @error('password')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="auth-label">{{ __('auth.reset_password.confirm_password') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
               class="auth-input">
        @error('password_confirmation')
            <p class="mt-2 text-xs text-rose-400">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="auth-button">
        {{ __('auth.reset_password.submit') }}
    </button>
</form>
@endsection
