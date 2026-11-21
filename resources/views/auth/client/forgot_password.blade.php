@extends('layouts.default')
@section('title', __('Forgot Password'))
@section('robots', 'noindex, follow')

@section('content')
    @include('layouts.section.client.header')

    <div class="os-center-page">
        <div class="os-card" style="width:100%; max-width:460px;">
            <div class="os-verify-icon" style="margin:0 0 20px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <h1 style="font-size:28px; font-weight:800; margin-bottom:8px;">{{ __('Forgot your password?') }}</h1>
            <p class="text-muted" style="margin-bottom:24px;">{{ __("Enter the email you signed up with and we'll send you a link to reset your password.") }}</p>

            @if (session('status'))
                <div class="os-alert os-alert-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" id="formForgot">
                @csrf
                <div class="os-field">
                    <label class="os-label" for="email">{{ __('Email') }}</label>
                    <input class="os-input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="{{ __('you@example.com') }}" autocomplete="email" required autofocus>
                    @error('email')
                        <span class="os-error">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-lg os-btn-block" id="btnForgot">
                    <span class="auth-spinner"></span>
                    <span class="btn-text">{{ __('Send reset link') }}</span>
                </button>
            </form>

            <div class="os-auth-foot">
                {{ __('Remembered it?') }} <a href="{{ route('login') }}">{{ __('Back to log in') }}</a>
            </div>
        </div>
    </div>
@endsection
