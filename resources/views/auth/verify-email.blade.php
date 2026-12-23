@extends('layouts.guest')

@section('title', __('auth.verify_email.title'))
@section('subtitle', __('auth.verify_email.subtitle'))

@section('content')
<div class="space-y-5">
    <div class="text-center">
        <h1 class="auth-title">{{ __('auth.verify_email.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.verify_email.description') }}</p>
    </div>
    <div class="auth-card-soft p-4 text-xs text-slate-600">
        {{ __('auth.verify_email.notice') }}
    </div>

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="auth-button">
            {{ __('auth.verify_email.resend') }}
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="auth-secondary-button">
            {{ __('auth.verify_email.logout') }}
        </button>
    </form>
</div>
@endsection
