{{-- Thanh điều hướng trang công khai --}}
<header class="os-nav" id="osNav">
    <div class="os-container os-nav-inner">
        <a href="{{ route('home.index') }}" class="os-brand" aria-label="PhoHoaViet home">
            <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet logo" width="40" height="40">
            <span class="os-brand-name">PhoHoa<span>Viet</span></span>
        </a>

        <button type="button" class="os-nav-toggle" id="osNavToggle" aria-label="Toggle menu" aria-expanded="false"><span></span></button>

        <nav class="os-nav-links" aria-label="Main">
            {{-- Features / Pricing: trên trang chủ được đánh dấu active theo vị trí cuộn (home.js) --}}
            <a href="{{ route('home.index') }}#features" data-spy="features">Features</a>
            <a href="{{ route('home.index') }}#pricing" data-spy="pricing">Pricing</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
        </nav>

        <div class="os-nav-actions">
            @if (Auth::guard('client')->check())
                <a href="{{ route('dashboard') }}" class="os-btn os-btn-primary os-btn-sm">
                    <span class="os-live-dot" style="background:#03140a; box-shadow:none; animation:none;"></span>
                    Open Terminal
                </a>
            @else
                <a href="{{ route('login') }}" class="os-btn os-btn-ghost os-btn-sm {{ request()->routeIs('login') ? 'active' : '' }}">Log in</a>
                <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-primary os-btn-sm">Start free trial</a>
            @endif
        </div>
    </div>
</header>
