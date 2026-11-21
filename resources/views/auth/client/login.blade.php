@extends('layouts.default')
@section('title', __('Login'))
@section('description', __('Log in to your PhoHoaViet account to access the real-time institutional options flow terminal.'))
@section('robots', 'noindex, follow')

@section('content')
    @include('layouts.section.client.header')

    <div class="os-auth">
        @include('layouts.section.client.auth_aside', ['eyebrow' => __('Welcome back'), 'heading' => __('The flow is moving. Pick up where you left off.')])

        <div class="os-auth-main">
            <div class="os-auth-card">
                <h1>{{ __('Log in') }}</h1>
                <p class="sub">{{ __('Access your PhoHoaViet terminal.') }}</p>

                @if (session('verified_status'))
                    <div class="os-alert os-alert-success">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>{{ session('verified_status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="os-alert os-alert-error">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" id="formLogin">
                    @csrf
                    <div class="os-field">
                        <label class="os-label" for="email">{{ __('Email') }}</label>
                        <input class="os-input" type="email" id="email" name="email" placeholder="{{ __('you@example.com') }}" value="{{ old('email') }}" autocomplete="email" required autofocus>
                        @error('email')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="os-field">
                        <div style="display:flex; justify-content:space-between; align-items:baseline;">
                            <label class="os-label" for="password">{{ __('Password') }}</label>
                            <a href="{{ route('password.request') }}" class="os-link" style="font-size:13px;">{{ __('Forgot password?') }}</a>
                        </div>
                        <input class="os-input" type="password" id="password" name="password" placeholder="{{ __('Your password') }}" autocomplete="current-password" required>
                        @error('password')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="os-field">
                        <label class="os-check" for="disclaimer">
                            <input type="checkbox" name="disclaimer" id="disclaimer" required>
                            <span>{{ __('I understand that PhoHoaViet provides educational and informational content only and does not provide financial advice. I acknowledge that trading involves risk and that I am solely responsible for my trading decisions and any resulting gains or losses.') }}</span>
                        </label>
                        @error('disclaimer')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="os-btn os-btn-primary os-btn-lg os-btn-block" id="btnLogin">
                        <span class="auth-spinner"></span>
                        <span class="btn-text">{{ __('Log in') }}</span>
                    </button>
                </form>

                <div class="os-auth-foot">
                    {{ __("Don't have an account?") }} <a href="{{ route('register', ['trial' => 'true']) }}">{{ __('Start free trial') }}</a>
                </div>
                <div class="os-auth-legal">
                    {{ __('By logging in, you agree to our') }} <a href="{{ lroute('terms') }}" target="_blank">{{ __('Terms') }}</a> {{ __('and') }}
                    <a href="{{ lroute('privacy') }}" target="_blank">{{ __('Privacy Policy') }}</a>.
                </div>
            </div>
        </div>
    </div>
@endsection
