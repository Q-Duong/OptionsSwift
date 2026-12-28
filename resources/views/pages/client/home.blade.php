@extends('layouts.default')

@php
    $trialDays = \App\Support\Plans::trialDays();
    $monthlyPrice = collect($plans)->firstWhere('months', 1)['price'] ?? '$100';
    $faqs = [
        ['q' => __('What is PhoHoaViet?'), 'a' => __('PhoHoaViet is a real-time institutional options flow platform. It shows where large options capital is entering and leaving the market — flow, gamma levels, block alerts and option chain pressure — so you can read institutional positioning as it happens.')],
        ['q' => __('How does the :days-day free trial work?', ['days' => $trialDays]), 'a' => __('Create an account, verify your email and add a card. You get full access for :days days at no cost. If you keep your plan, the Monthly plan (:price/month) starts automatically when the trial ends. Cancel any time before the trial ends and you will not be charged.', ['days' => $trialDays, 'price' => $monthlyPrice])],
        ['q' => __('Can I change my plan later?'), 'a' => __('Yes. Upgrading to a longer plan takes effect immediately and you are only charged the difference after credit for unused time. Switching to a shorter plan takes effect at your next renewal date, with no extra charge.')],
        ['q' => __('How do I cancel?'), 'a' => __('You can cancel from Manage Plan at any time. Your access stays active until the end of the period you already paid for, and you can resume before it ends.')],
        ['q' => __('Is this financial advice?'), 'a' => __('No. PhoHoaViet provides market data and analysis for informational and educational purposes only. You are solely responsible for your trading decisions.')],
    ];
    // Băng chạy: tính năng + ưu đãi (không có giá / % thị trường). true = ưu đãi (màu vàng)
    // Tạm ẩn theo yêu cầu (2026-11-29). Bật lại: đổi thành true.
    $showTicker = false;
    $tickerItems = [
        [__('SPY & QQQ options flow'), false],
        [__('0DTE flow'), false],
        [__('Gamma walls'), false],
        [__(':days-day free trial', ['days' => $trialDays]), true],
        [__('Block alerts'), false],
        [__('Call / put imbalance'), false],
        [__('Cancel anytime'), true],
        [__('Option chain pressure'), false],
        [__('Real-time stream'), false],
        [__('From :price/month', ['price' => $monthlyPrice]), true],
    ];
@endphp

@push('seo')
    {{-- Dữ liệu cấu trúc cho Google: tổ chức + website + FAQ --}}
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => 'PhoHoaViet',
                    'url' => url('/'),
                    'logo' => asset('assets/images/logo/phohoaviet-logo.png'),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => 'PhoHoaViet',
                    'url' => url('/'),
                    'inLanguage' => app()->getLocale(),
                    'publisher' => ['@id' => url('/') . '#organization'],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => collect($faqs)->map(fn ($f) => [
                        '@type' => 'Question',
                        'name' => $f['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                    ])->all(),
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>
@endpush

@section('content')
    @include('layouts.section.client.header')

    {{-- Băng chạy: lặp 2 lần để chạy liền mạch (bản thứ 2 ẩn với trình đọc màn hình) --}}
    @if ($showTicker)
        <div class="os-ticker" aria-label="{{ __('Platform highlights') }}">
            <div class="os-ticker-track">
                @for ($pass = 0; $pass < 2; $pass++)
                    @foreach ($tickerItems as [$text, $isOffer])
                        <span class="os-ticker-item {{ $isOffer ? 'is-offer' : '' }}" @if ($pass) aria-hidden="true" @endif><span class="dot">●</span><b>{{ $text }}</b></span>
                    @endforeach
                @endfor
            </div>
        </div>
    @endif

    {{-- HERO --}}
    <section class="os-hero">
        <div class="os-container os-hero-grid">
            <div>
                <span class="os-badge os-badge-bull"><span class="os-live-dot"></span> {{ __('Real-time institutional options flow') }}</span>
                <h1>{!! __('See where the <span class="grad">smart money</span> moves — before price does.') !!}</h1>
                <p class="os-hero-lead">
                    {{ __('Track large options orders, gamma levels and option chain pressure on SPY and QQQ in one professional terminal. No lagging indicators — just live money flow.') }}
                </p>
                <div class="os-hero-cta">
                    @guest('client')
                        <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Start :days-day free trial', ['days' => $trialDays]) }}</a>
                        <a href="#pricing" class="os-btn os-btn-ghost os-btn-lg">{{ __('View pricing') }}</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Open terminal') }}</a>
                        <a href="{{ route('client.pricing') }}" class="os-btn os-btn-ghost os-btn-lg">{{ __('Manage plan') }}</a>
                    @endguest
                </div>
                @guest('client')
                    <p class="os-hero-note">{{ __(':days days free · then :price/month · cancel anytime', ['days' => $trialDays, 'price' => $monthlyPrice]) }}</p>
                @endguest

                <div class="os-hero-meta">
                    <div><b>SPY &amp; QQQ</b><span>{{ __('S&P 500 & Nasdaq-100') }}</span></div>
                    <div><b class="text-bull">{{ __('Real-time') }}</b><span>{{ __('Streaming options flow') }}</span></div>
                    <div><b>GEX</b><span>{{ __('Gamma walls & hedge shares') }}</span></div>
                </div>
            </div>

            <div>
                @include('layouts.section.client.terminal_preview')
            </div>
        </div>
    </section>

    {{-- TÍNH NĂNG --}}
    <section class="os-section os-section-alt" id="features">
        <div class="os-container">
            <div class="os-section-head">
                <span class="os-eyebrow">{{ __('Core features') }}</span>
                <h2>{{ __('Everything you need to read institutional flow') }}</h2>
                <p>{{ __('Built for intraday and options traders who want to follow capital, not lagging indicators.') }}</p>
            </div>

            <div class="os-features">
                <div class="os-feature">
                    <div class="os-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></div>
                    <h3>{{ __('Live Option Flow Scanner') }}</h3>
                    <p>{{ __('Large premium trades streamed as they print, grouped by symbol, side and expiry so you can spot aggressive positioning instantly.') }}</p>
                </div>
                <div class="os-feature">
                    <div class="os-feature-icon gold"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18"/><path d="M3 6h18"/><path d="M3 18h18"/></svg></div>
                    <h3>{{ __('Gamma Levels & Walls') }}</h3>
                    <p>{{ __('Call walls, put walls and key gamma levels that tend to act as magnets and barriers for price.') }}</p>
                </div>
                <div class="os-feature">
                    <div class="os-feature-icon bear"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></div>
                    <h3>{{ __('Block Alerts') }}</h3>
                    <p>{{ __('Get notified when unusually large blocks hit the tape so you never miss the trades that move the market.') }}</p>
                </div>
                <div class="os-feature">
                    <div class="os-feature-icon info"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg></div>
                    <h3>{{ __('Option Chain Imbalance') }}</h3>
                    <p>{{ __('Call vs put pressure across strikes and expiries, highlighting where buyers and sellers are stacking up.') }}</p>
                </div>
                <div class="os-feature">
                    <div class="os-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
                    <h3>{{ __('GEX Analysis') }}</h3>
                    <p>{{ __('Net gamma exposure by strike to understand when dealers dampen volatility — and when they amplify it.') }}</p>
                </div>
                <div class="os-feature">
                    <div class="os-feature-icon info"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l9 4.5v6c0 5-3.8 8.7-9 9.5-5.2-.8-9-4.5-9-9.5v-6L12 2z"/><path d="M9 12l2 2 4-4"/></svg></div>
                    <h3>{{ __('Estimated Hedge Shares') }}</h3>
                    <p>{{ __('Estimate the shares dealers may need to buy or sell to stay hedged as price moves through key levels.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- CÁCH BẮT ĐẦU --}}
    <section class="os-section">
        <div class="os-container">
            <div class="os-section-head">
                <span class="os-eyebrow">{{ __('Get started') }}</span>
                <h2>{{ __('From sign-up to live flow in minutes') }}</h2>
            </div>
            <div class="os-steps">
                <div class="os-step">
                    <h3>{{ __('Create your account') }}</h3>
                    <p>{{ __('Sign up with your email and verify it to secure your access.') }}</p>
                </div>
                <div class="os-step">
                    <h3>{{ __('Start your free trial') }}</h3>
                    <p>{{ __("Add a card through Stripe's secure checkout. Nothing is charged for :days days.", ['days' => $trialDays]) }}</p>
                </div>
                <div class="os-step">
                    <h3>{{ __('Open the terminal') }}</h3>
                    <p>{{ __('Follow institutional flow, gamma levels and block alerts in real time from your dashboard.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- BẢNG GIÁ --}}
    <section class="os-section os-section-alt" id="pricing">
        <div class="os-container">
            <div class="os-section-head">
                <span class="os-eyebrow">{{ __('Pricing') }}</span>
                <h2>{{ __('Simple plans. Full access on every plan.') }}</h2>
                <p>{{ __('Every plan includes the complete terminal. Longer plans simply cost less per month.') }}</p>
            </div>

            {{-- Nút dùng thử: khách chưa đăng nhập, hoặc đã đăng nhập nhưng CHƯA TỪNG có gói --}}
            @if (!Auth::guard('client')->check() || (!$hasSubscription && $canStartTrial))
                <div class="os-trial-box">
                    @guest('client')
                        <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-outline os-btn-lg">{{ __('Start :days-Day Free Trial', ['days' => $trialDays]) }}</a>
                    @else
                        <form action="{{ route('client.checkout') }}" method="GET" class="form-pricing">
                            <button type="submit" class="os-btn os-btn-outline os-btn-lg btn-trial">
                                <span class="auth-spinner"></span>
                                <span class="btn-text">{{ __('Start :days-Day Free Trial', ['days' => $trialDays]) }}</span>
                            </button>
                        </form>
                    @endguest
                    <p class="trial-note">{{ __("Card required · :days days free, then :price/month · Cancel anytime before the trial ends and you won't be charged.", ['days' => $trialDays, 'price' => $monthlyPrice]) }} <a class="os-link" href="{{ lroute('refund') }}">{{ __('Refund policy') }}</a></p>
                </div>
            @endif

            <div class="os-plans">
                @foreach ($plans as $plan)
                    <div class="os-plan {{ isset($plan['popular']) ? 'popular' : '' }}">
                        @if (isset($plan['popular']))
                            <span class="os-badge os-badge-bull os-plan-tag">{{ __('Most popular') }}</span>
                        @endif

                        <div class="os-plan-name">{{ $plan['name'] }}</div>
                        <div class="os-plan-price"><b>{{ $plan['price'] }}</b><span>/ {{ __($plan['duration']) }}</span></div>
                        <div class="os-plan-breakdown">{{ __($plan['breakdown']) }}</div>

                        <ul class="os-plan-features">
                            @foreach ($features as $feature)
                                <li>{{ __($feature) }}</li>
                            @endforeach
                        </ul>

                        {{--
                            Trang chủ KHÔNG trừ tiền trực tiếp:
                            - Khách đang có gói: gói đang dùng hiện CURRENT PLAN, gói khác dẫn sang /pricing (có bước xác nhận số tiền).
                            - Khách chưa có gói: sang Stripe Checkout (trang của Stripe chính là bước xác nhận).
                        --}}
                        @if ($isVip)
                            <a href="{{ route('dashboard') }}" class="os-btn os-btn-gold os-btn-block">{{ __('VIP ACCESS · GO TO DASHBOARD') }}</a>
                        @elseif ($hasSubscription && $plan['id'] === $currentPlanId)
                            <button class="os-btn os-btn-ghost os-btn-block" disabled>{{ __('CURRENT PLAN') }}</button>
                        @elseif ($hasSubscription)
                            <a href="{{ route('client.pricing') }}" class="os-btn os-btn-ghost os-btn-block">{{ __('MANAGE PLAN') }}</a>
                        @elseif (Auth::guard('client')->check())
                            <form action="{{ route('client.checkout') }}" method="GET" class="form-pricing">
                                <input type="hidden" name="plan_type" value="{{ $plan['id'] }}">
                                <button type="submit" class="os-btn {{ isset($plan['popular']) ? 'os-btn-primary' : 'os-btn-ghost' }} os-btn-block btn-pricing-neon">
                                    <span class="auth-spinner"></span>
                                    <span class="btn-text">{{ __('SELECT PLAN') }}</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('register', ['plan_type' => $plan['id']]) }}" class="os-btn {{ isset($plan['popular']) ? 'os-btn-primary' : 'os-btn-ghost' }} os-btn-block">{{ __('SELECT PLAN') }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="os-section" id="faq">
        <div class="os-container">
            <div class="os-section-head">
                <span class="os-eyebrow">FAQ</span>
                <h2>{{ __('Questions, answered') }}</h2>
            </div>
            <div class="os-faq">
                @foreach ($faqs as $i => $faq)
                    <details {{ $i === 0 ? 'open' : '' }}>
                        <summary>{{ $faq['q'] }}</summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="os-container">
        <div class="os-cta">
            <h2>{{ __('Trade with the flow, not against it.') }}</h2>
            <p>{{ __('Join PhoHoaViet and follow institutional positioning in real time.') }}</p>
            @guest('client')
                <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Start :days-day free trial', ['days' => $trialDays]) }}</a>
            @else
                <a href="{{ route('dashboard') }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Open terminal') }}</a>
            @endguest
        </div>
    </section>

    @include('layouts.section.client.footer')
@endsection
