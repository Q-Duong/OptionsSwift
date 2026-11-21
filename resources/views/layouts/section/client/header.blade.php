{{-- Thanh điều hướng trang công khai --}}
<header class="os-nav" id="osNav">
    <div class="os-container os-nav-inner">
        <a href="{{ lroute('home.index') }}" class="os-brand" aria-label="{{ __('PhoHoaViet home') }}">
            <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet logo" width="40" height="40">
            <span class="os-brand-name">PhoHoa<span>Viet</span></span>
        </a>

        <button type="button" class="os-nav-toggle" id="osNavToggle" aria-label="{{ __('Toggle menu') }}" aria-expanded="false"><span></span></button>

        <nav class="os-nav-links" aria-label="{{ __('Main menu') }}">
            {{-- Features / Pricing: trên trang chủ được đánh dấu active theo vị trí cuộn (home.js) --}}
            <a href="{{ lroute('home.index') }}#features" data-spy="features">{{ __('Features') }}</a>
            <a href="{{ lroute('home.index') }}#pricing" data-spy="pricing">{{ __('Pricing') }}</a>
            <a href="{{ lroute('about') }}" class="{{ request()->routeIs('about', 'vi.about') ? 'active' : '' }}">{{ __('About') }}</a>
            <a href="{{ lroute('contact') }}" class="{{ request()->routeIs('contact', 'vi.contact') ? 'active' : '' }}">{{ __('Contact') }}</a>
        </nav>

        <div class="os-nav-actions">
            @include('layouts.section.client.lang_switch')
            @if (Auth::guard('client')->check())
                <a href="{{ route('dashboard') }}" class="os-btn os-btn-primary os-btn-sm">
                    <span class="os-live-dot" style="background:#03140a; box-shadow:none; animation:none;"></span>
                    {{ __('Open Terminal') }}
                </a>
            @else
                <a href="{{ route('login') }}" class="os-btn os-btn-ghost os-btn-sm {{ request()->routeIs('login') ? 'active' : '' }}">{{ __('Log in') }}</a>
                <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-primary os-btn-sm">{{ __('Start free trial') }}</a>
            @endif
        </div>
    </div>
</header>
