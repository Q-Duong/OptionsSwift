@extends('layouts.default')
@section('title', __('Verify Your Email'))
@section('robots', 'noindex, nofollow')

@section('content')
    @include('layouts.section.client.header')

    <div class="os-center-page">
        <div class="os-card os-verify">
            <div class="os-verify-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>

            <span class="os-eyebrow">{{ __('Step 1 of 2') }}</span>
            <h1 style="margin-top:10px;">{{ __('Verify your email') }}</h1>

            @if (session('success'))
                <div class="os-alert os-alert-success" style="text-align:left;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <p>{{ __('We sent a secure verification link to') }}</p>
            <div class="email">{{ Auth::guard('client')->user()->email }}</div>
            <p>{{ __("Click the link in that email to unlock your account and continue to secure checkout. Don't forget to check your spam folder.") }}</p>

            <form method="POST" action="{{ route('verification.send') }}" id="formResendVerify" style="margin-top:26px;">
                @csrf
                <button type="submit" class="os-btn os-btn-primary os-btn-block os-btn-lg" id="btnResendVerify">
                    <span class="auth-spinner"></span>
                    <span id="textResendVerify">{{ __('Resend verification link') }}</span>
                </button>
            </form>

            <div class="os-verify-foot">
                {{ __('Used the wrong email?') }}
                <form method="POST" action="{{ route('logout') }}" style="display:inline; margin:0;">
                    @csrf
                    <button type="submit" class="os-link-plain os-link" style="color:var(--info);">{{ __('Log out and register again') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ versionResource('assets/client/js/main.js') }}"></script>
@endpush
