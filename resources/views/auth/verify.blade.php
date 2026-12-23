@extends('layouts.guest')

@section('title', __('auth.verify.title'))
@section('subtitle', __('auth.verify.subtitle'))

@section('content')
<div class="space-y-5">
    <div class="text-center">
        <h1 class="auth-title">{{ __('auth.verify.heading') }}</h1>
        <p class="mt-2 auth-copy">{{ __('auth.verify.description') }}</p>
    </div>

    @if (session('resent'))
        <div class="auth-note" role="status">
            <i class="fa-solid fa-circle-check mr-2"></i>{{ __('auth.verify.resent') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <button type="submit" class="auth-button">{{ __('auth.verify.resend') }}</button>
    </form>
</div>
@endsection
