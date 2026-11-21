@extends('layouts.default')
@section('title', __('Create Account'))
@section('description', __('Create a PhoHoaViet account to access real-time institutional options flow, live option scanners, gamma levels and block alerts.'))

@php
    $trialDays = \App\Support\Plans::trialDays();
    $chosenPlan = \App\Support\Plans::find(request('plan_type'));
@endphp

@section('content')
    @include('layouts.section.client.header')

    <div class="os-auth">
        @include('layouts.section.client.auth_aside', ['eyebrow' => __('Create your account'), 'heading' => __('Trade with the flow, not against it.')])

        <div class="os-auth-main">
            <div class="os-auth-card">
                <h1>{{ __('Create account') }}</h1>
                <p class="sub">
                    @if ($chosenPlan)
                        {!! __('You selected :plan (:price / :duration). Create your account to continue to secure checkout.', ['plan' => '<strong style="color:var(--text)">' . e($chosenPlan['name']) . '</strong>', 'price' => e($chosenPlan['price']), 'duration' => e(__($chosenPlan['duration']))]) !!}
                    @else
                        {{ __('Start your :days-day free trial. Verify your email, then add a card — no charge until the trial ends.', ['days' => $trialDays]) }}
                    @endif
                </p>

                <form action="{{ route('register.submit') }}" method="POST" id="formRegister">
                    @csrf
                    <input type="hidden" name="plan_type" value="{{ request('plan_type') }}">

                    <div class="os-field">
                        <label class="os-label" for="name">{{ __('Full name') }}</label>
                        <input class="os-input" type="text" id="name" name="name" value="{{ old('name') }}" placeholder="{{ __('John Doe') }}" autocomplete="name" required autofocus>
                        @error('name')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="os-field">
                        <label class="os-label" for="email">{{ __('Email') }}</label>
                        <input class="os-input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="{{ __('you@example.com') }}" autocomplete="email" required>
                        @error('email')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="os-field">
                        <label class="os-label" for="password">{{ __('Password') }}</label>
                        <input class="os-input" type="password" id="password" name="password" placeholder="{{ __('Create a strong password') }}" autocomplete="new-password" minlength="8" required>
                        @include('layouts.section.client.password_rules', ['for' => 'password'])
                        @error('password')
                            <span class="os-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="os-field">
                        <label class="os-label" for="password_confirmation">{{ __('Confirm password') }}</label>
                        <input class="os-input" type="password" id="password_confirmation" name="password_confirmation" placeholder="{{ __('Repeat your password') }}" autocomplete="new-password" required>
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

                    <button type="submit" class="os-btn os-btn-primary os-btn-lg os-btn-block" id="btnRegister">
                        <span class="auth-spinner"></span>
                        <span class="btn-text">{{ __('Create account') }}</span>
                    </button>
                </form>

                <div class="os-auth-foot">
                    {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                </div>
                <div class="os-auth-legal">
                    {{ __('By creating an account, you agree to our') }} <a href="{{ lroute('terms') }}" target="_blank">{{ __('Terms') }}</a>,
                    <a href="{{ lroute('privacy') }}" target="_blank">{{ __('Privacy Policy') }}</a> {{ __('and') }}
                    <a href="{{ lroute('refund') }}" target="_blank">{{ __('Refund Policy') }}</a>.
                </div>
            </div>
        </div>
    </div>
@endsection
