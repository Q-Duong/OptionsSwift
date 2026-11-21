<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị') · PhoHoaViet Admin</title>
    <link rel="icon" href="{{ versionResource('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ versionResource('assets/client/styles/app.css') }}">
</head>

<body class="os-admin-body">
    @php
        $nav = [
            ['admin.dashboard', 'Tổng quan', '<path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>'],
            ['admin.clients.index', 'Khách hàng', '<circle cx="9" cy="8" r="4"/><path d="M1 21c0-4 4-6 8-6s8 2 8 6"/><path d="M17 11a3 3 0 1 0 0-6"/><path d="M23 21c0-3-2-5-5-5.5"/>'],
            ['admin.orders', 'Thanh toán', '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>'],
        ];
    @endphp
    <div class="os-admin">
        <aside class="os-admin-side" id="adminSide">
            <a href="{{ route('admin.dashboard') }}" class="os-brand">
                <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet" width="36" height="36">
                <span class="os-brand-name">PhoHoa<span>Viet</span></span>
            </a>
            <span class="os-badge os-badge-bear" style="margin:14px 0 18px; align-self:flex-start;">Admin</span>

            <nav class="os-admin-nav">
                @foreach ($nav as [$route, $label, $icon])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($route) || ($route === 'admin.clients.index' && request()->routeIs('admin.clients.*')) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="os-admin-side-foot">
                <a href="{{ route('home.index') }}" target="_blank" class="os-admin-ext">Xem website ↗</a>
                <a href="https://dashboard.stripe.com/{{ str_starts_with((string) config('cashier.secret'), 'sk_test_') ? 'test/' : '' }}dashboard" target="_blank" rel="noopener" class="os-admin-ext">Stripe Dashboard ↗</a>
                <div class="os-admin-user">
                    <span class="os-avatar">{{ mb_strtoupper(mb_substr(Auth::guard('web')->user()->name ?? 'A', 0, 1)) }}</span>
                    <div style="min-width:0;">
                        <div style="font-size:13px; font-weight:600;">{{ Auth::guard('web')->user()->name ?? 'Admin' }}</div>
                        <div class="text-muted" style="font-size:12px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ Auth::guard('web')->user()->email ?? '' }}</div>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="os-btn os-btn-ghost os-btn-sm os-btn-block">Đăng xuất</button>
                </form>
            </div>
        </aside>

        <main class="os-admin-main">
            <div class="os-admin-top">
                <button type="button" class="os-nav-toggle os-admin-toggle" onclick="document.getElementById('adminSide').classList.toggle('open')" aria-label="Menu"><span></span></button>
                <div>
                    <div class="os-eyebrow">@yield('eyebrow', 'Quản trị')</div>
                    <h1>@yield('title', 'Quản trị')</h1>
                </div>
                <div class="os-admin-top-actions">@yield('actions')</div>
            </div>

            @foreach (['success' => 'os-alert-success', 'error' => 'os-alert-error', 'warning' => 'os-alert-warn'] as $key => $cls)
                @if (session($key))
                    <div class="os-alert {{ $cls }}"><span>{{ session($key) }}</span></div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</body>

</html>
