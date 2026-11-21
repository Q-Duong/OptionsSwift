{{-- Cột giới thiệu bên trái của trang đăng nhập / đăng ký (ẩn trên mobile) --}}
<aside class="os-auth-aside">
    <span class="os-eyebrow">{{ $eyebrow ?? __('PhoHoaViet terminal') }}</span>
    <h2>{{ $heading ?? __('Follow institutional money flow in real time.') }}</h2>
    <p>{{ __('Large options orders, gamma levels and option chain pressure on SPY, QQQ, SPX and the Mag 7 — in one professional terminal.') }}</p>

    <ul class="os-auth-points">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>{{ __('Live option flow scanner & block alerts') }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>{{ __('Gamma walls, GEX and estimated hedge shares') }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>{{ __(':days-day free trial · cancel anytime', ['days' => \App\Support\Plans::trialDays()]) }}</li>
    </ul>

    @include('layouts.section.client.terminal_preview')
</aside>
