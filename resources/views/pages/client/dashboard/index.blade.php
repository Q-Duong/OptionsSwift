@extends('layouts.default')
@section('title', 'Institutional Trading Terminal')
@section('robots', 'noindex, nofollow')

@php
    $currentUser = $user ?? Auth::guard('client')->user();
    $subscription = $currentUser?->subscription('default');
    $isTrial = $subscription && $subscription->onTrial();
    $daysLeft = $isTrial ? max(0, (int) ceil(now()->floatDiffInDays($subscription->trial_ends_at, false))) : 0;
    $trialPlan = $isTrial ? \App\Support\Plans::find($subscription->stripe_price) : null;
@endphp

@section('content')
    @include('layouts.section.client.dashboard_header')

    @if (session('success'))
        <div class="os-toast" id="welcomeToast">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            {{ session('success') }}
        </div>
        <script>
            setTimeout(() => {
                const t = document.getElementById('welcomeToast');
                if (t) { t.style.opacity = '0'; t.style.transform = 'translate(-50%, -16px)'; setTimeout(() => t.remove(), 700); }
            }, 5000);
        </script>
    @endif

    <div class="os-dash">
        @if ($isTrial)
            <div class="os-trial-banner">
                <span>
                    <span class="os-badge os-badge-info">Free trial</span>
                    &nbsp;<b>{{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left.</b>
                    Your {{ $trialPlan['name'] ?? 'plan' }} ({{ $trialPlan['price'] ?? '' }}/{{ $trialPlan['duration'] ?? 'month' }}) starts on
                    <b>{{ $subscription->trial_ends_at->format('M d, Y') }}</b>.
                </span>
                <a href="{{ route('client.pricing') }}" class="os-btn os-btn-primary os-btn-sm">Save with a longer plan</a>
            </div>
        @endif

        <div class="os-terminal-frame">
            {{-- Terminal ở server ngoài (TERMINAL_URL), mở bằng token ký có hạn ngắn (App\Services\TerminalToken) --}}
            @if ($terminalUrl)
                <iframe id="mainScannerIframe" src="{{ $terminalUrl }}" title="PhoHoaViet terminal" referrerpolicy="no-referrer"
                    sandbox="allow-same-origin allow-scripts allow-popups allow-popups-to-escape-sandbox"></iframe>
            @else
                <div class="os-center-page" style="min-height:100%;">
                    <div class="os-card" style="max-width:480px; text-align:center;">
                        <span class="os-badge os-badge-warn">Maintenance</span>
                        <h2 style="font-size:22px; margin:14px 0 10px;">The terminal is temporarily unavailable</h2>
                        <p class="text-muted">We're working on it. Please refresh in a few minutes or <a class="os-link" href="{{ route('contact') }}">contact support</a>.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ versionResource('assets/client/js/main.js') }}"></script>
@endpush
