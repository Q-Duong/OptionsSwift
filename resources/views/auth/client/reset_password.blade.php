@extends('layouts.default')
@section('title', __('Reset Password'))
@section('robots', 'noindex, nofollow')

@section('content')
    @include('layouts.section.client.header')

    <div class="os-center-page">
        <div class="os-card" style="width:100%; max-width:460px;">
            <div class="os-verify-icon" style="margin:0 0 20px; background:var(--bull-soft); color:var(--bull); border-color:rgba(63,240,138,.3);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
            </div>
            <h1 style="font-size:28px; font-weight:800; margin-bottom:8px;">{{ __('Choose a new password') }}</h1>
            <p class="text-muted" style="margin-bottom:24px;">{{ __("Choose a strong password. You'll log in with it from now on.") }}</p>

            <form action="{{ route('password.update') }}" method="POST" id="formReset">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="os-field">
                    <label class="os-label" for="email">{{ __('Email') }}</label>
                    <input class="os-input" type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                    @error('email')
                        <span class="os-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="os-field">
                    <label class="os-label" for="password">{{ __('New password') }}</label>
                    <input class="os-input" type="password" id="password" name="password" placeholder="{{ __('Create a strong password') }}" autocomplete="new-password" minlength="8" required autofocus>
                    @include('layouts.section.client.password_rules', ['for' => 'password'])
                    @error('password')
                        <span class="os-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="os-field">
                    <label class="os-label" for="password_confirmation">{{ __('Confirm new password') }}</label>
                    <input class="os-input" type="password" id="password_confirmation" name="password_confirmation" placeholder="{{ __('Repeat your new password') }}" autocomplete="new-password" required>
                </div>

                <button type="submit" class="os-btn os-btn-primary os-btn-lg os-btn-block" id="btnReset">
                    <span class="auth-spinner"></span>
                    <span class="btn-text">{{ __('Reset password') }}</span>
                </button>
            </form>

            <div class="os-auth-foot">
                <a href="{{ route('login') }}">{{ __('Back to log in') }}</a>
            </div>
        </div>
    </div>
@endsection
