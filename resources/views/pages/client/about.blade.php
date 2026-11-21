@extends('layouts.default')
@section('title', __('About Us'))
@section('description', __('Learn about PhoHoaViet: professional real-time institutional money flow intelligence with options flow analytics, large premium trade detection and option chain insights.'))

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">{{ __('About PhoHoaViet') }}</span>
            <h1>{!! __('Real-time institutional<br>money flow intelligence') !!}</h1>
            <p>{{ __('Built for traders who want to understand how capital is moving through the options market — as it happens.') }}</p>
        </div>
    </section>

    <div class="os-container">
        <div class="os-features" style="margin-bottom:28px;">
            <div class="os-feature">
                <div class="os-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></div>
                <h3>{{ __('Not an indicator') }}</h3>
                <p>{{ __("We don't recalculate past prices. We show live institutional money flow as orders hit the market.") }}</p>
            </div>
            <div class="os-feature">
                <div class="os-feature-icon info"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div>
                <h3>{{ __('Clear, actionable insight') }}</h3>
                <p>{{ __('Flow analytics, large premium detection and option chain intelligence turned into a clean, readable terminal.') }}</p>
            </div>
            <div class="os-feature">
                <div class="os-feature-icon gold"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3 7h7l-5.5 4.5L18.5 21 12 16.5 5.5 21l2-7.5L2 9h7z"/></svg></div>
                <h3>{{ __('Professional grade') }}</h3>
                <p>{{ __('Designed for intraday traders and active options traders who make data-driven decisions.') }}</p>
            </div>
        </div>

        @if (is_vi())
        <div class="os-card os-prose">
            <section>
                <h2>Chúng tôi là ai</h2>
                <p><strong>PhoHoaViet</strong> là nền tảng <strong>phân tích dòng tiền của tổ chức theo thời gian thực (Real-Time Institutional Options Flow)</strong>, được xây dựng dành cho các nhà giao dịch muốn hiểu rõ cách dòng vốn đang dịch chuyển trong thị trường.</p>
                <p>Khác với các chỉ báo (indicator) truyền thống dựa trên dữ liệu giá trong quá khứ, <strong>PhoHoaViet không phải là một chỉ báo</strong>. Nền tảng của chúng tôi cung cấp <strong>dữ liệu dòng tiền tổ chức theo thời gian thực</strong>, giúp nhà giao dịch theo dõi chính xác nơi dòng vốn lớn đang chảy vào và rút ra khỏi thị trường khi các giao dịch diễn ra.</p>
                <p>Thông qua công nghệ phân tích dòng tiền, phát hiện các lệnh premium lớn, phân tích chuỗi (Option Chain) và giám sát toàn thị trường, PhoHoaViet chuyển đổi dữ liệu phức tạp thành những thông tin rõ ràng và dễ sử dụng, giúp nhà giao dịch hiểu rõ hơn về vị thế của các tổ chức và tâm lý thị trường.</p>
                <p>Dù bạn là nhà giao dịch trong ngày (Day Trader) hay nhà giao dịch chuyên nghiệp, PhoHoaViet cung cấp công cụ phân tích thị trường đạt tiêu chuẩn chuyên nghiệp, hỗ trợ bạn đưa ra các quyết định giao dịch dựa trên dữ liệu thực tế.</p>
            </section>
        </div>

        @else
        <div class="os-card os-prose">
            <section>
                <h2>Who we are</h2>
                <p><strong>PhoHoaViet</strong> is a professional <strong>real-time institutional options flow platform</strong> built for traders who want to understand how capital is moving through the options market.</p>
                <p>Unlike traditional indicators that rely on historical price calculations, <strong>PhoHoaViet is not an indicator</strong>. Our platform delivers <strong>real-time institutional money flow</strong>, allowing traders to monitor where significant options capital is entering and exiting the market as activity unfolds.</p>
                <p>Through advanced options flow analytics, large premium trade detection, option chain intelligence and market-wide monitoring, PhoHoaViet transforms complex market data into clear, actionable insights that help traders better understand institutional positioning and market sentiment.</p>
                <p>Whether you trade intraday or actively manage options positions, PhoHoaViet provides professional-grade market intelligence designed to support informed, data-driven trading decisions.</p>
            </section>
        </div>

        @endif

        <div class="os-cta" style="margin-top:40px;">
            <h2>{{ __('See the flow for yourself.') }}</h2>
            <p>{{ __('Start your :days-day free trial and open the terminal today.', ['days' => \App\Support\Plans::trialDays()]) }}</p>
            @guest('client')
                <a href="{{ route('register', ['trial' => 'true']) }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Start free trial') }}</a>
            @else
                <a href="{{ route('dashboard') }}" class="os-btn os-btn-primary os-btn-lg">{{ __('Open terminal') }}</a>
            @endguest
        </div>
    </div>

    @include('layouts.section.client.footer')
@endsection
