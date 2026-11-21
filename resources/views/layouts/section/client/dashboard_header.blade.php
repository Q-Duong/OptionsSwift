{{-- Thanh trên cùng khu vực đã đăng nhập (dashboard, pricing, profile) --}}
@php
    $user = Auth::guard('client')->user();

    // Badge trạng thái gói (ưu tiên VIP)
    $badgeText = __('NO ACTIVE PLAN');
    $badgeClass = 'os-badge-bear';

    if ($user) {
        $isVip = $user->is_vip ?? false;
        $subscription = $user->subscription('default');

        if ($isVip) {
            $badgeText = __('LIFETIME VIP');
            $badgeClass = 'os-badge-gold';
        } elseif ($subscription && $subscription->valid()) {
            // Tên gói lấy từ App\Support\Plans (gồm cả gói giá cũ)
            $planName = \App\Support\Plans::find($subscription->stripe_price)['name'] ?? 'PRO PLAN';

            if ($subscription->canceled() && $subscription->onGracePeriod()) {
                $badgeText = __('CANCELING SOON');
                $badgeClass = 'os-badge-warn';
            } elseif ($subscription->onTrial()) {
                $badgeText = __('FREE TRIAL');
                $badgeClass = 'os-badge-info';
            } elseif ($subscription->active()) {
                $badgeText = strtoupper($planName);
                $badgeClass = 'os-badge-bull';
            }
        }
    }
    $initial = $user ? mb_strtoupper(mb_substr(trim($user->name), 0, 1)) : 'U';
@endphp

<header class="os-nav os-appbar">
    <div class="os-container os-nav-inner">
        <a href="{{ route('dashboard') }}" class="os-brand" aria-label="{{ __('PhoHoaViet dashboard') }}">
            <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet logo" width="36" height="36">
            <span class="os-brand-name">PhoHoa<span>Viet</span></span>
        </a>

        <nav class="os-nav-links os-appbar-links" aria-label="{{ __('Account') }}">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">{{ __('Terminal') }}</a>
            <a href="{{ route('client.pricing') }}" class="{{ request()->routeIs('client.pricing') ? 'active' : '' }}">{{ __('Manage plan') }}</a>
            <a href="{{ route('client.profile') }}" class="{{ request()->routeIs('client.profile') ? 'active' : '' }}">{{ __('Account & billing') }}</a>
        </nav>

        <div class="os-nav-actions">
            @include('layouts.section.client.lang_switch')
            <a href="{{ route('client.pricing') }}" class="os-badge {{ $badgeClass }} os-appbar-badge">{{ $badgeText }}</a>

            <div class="user-dropdown" id="profileDropdown">
                <button type="button" class="dropdown-trigger" id="userMenuBtn" aria-haspopup="true">
                    <span class="os-avatar">{{ $initial }}</span>
                    <span class="name">{{ $user ? \Illuminate\Support\Str::limit($user->name, 18) : 'User' }}</span>
                    <span class="arrow">▼</span>
                </button>

                <div class="dropdown-menu" id="userDropdownMenu">
                    <div class="dropdown-head">
                        <span class="os-badge {{ $badgeClass }}">{{ $badgeText }}</span>
                        <div class="email">{{ $user ? $user->email : '' }}</div>
                    </div>
                    <div class="dropdown-divider"></div>

                    <a href="{{ route('dashboard') }}" class="dropdown-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/></svg>
                        {{ __('Terminal') }}
                    </a>
                    <a href="{{ route('client.profile') }}" class="dropdown-item {{ request()->routeIs('client.profile') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                        {{ __('My account & billing') }}
                    </a>
                    <a href="{{ route('client.pricing') }}" class="dropdown-item {{ request()->routeIs('client.pricing') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        {{ __('Manage plan') }}
                    </a>
                    <a href="{{ lroute('home.index') }}" class="dropdown-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                        {{ __('Website home') }}
                    </a>

                    <div class="dropdown-divider"></div>
                    <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="dropdown-item danger">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
