@extends('layouts.default')
@section('title', 'Terms & Conditions')
@section('description', 'Read the PhoHoaViet terms and conditions, risk acknowledgement and disclaimer. Market data and analysis are provided for informational purposes only.')

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">Legal</span>
            <h1>Terms &amp; Conditions</h1>
            <p class="mono" style="font-size:14px;">Last updated: June 24, 2026</p>
        </div>
    </section>

    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Disclaimer</h2>
                <p>PhoHoaViet provides market data, analysis, and educational content for informational purposes only. Nothing on this website, dashboard, alerts, or communications should be considered financial, investment, legal, or tax advice, nor a recommendation to buy or sell any security or financial instrument.</p>
                <p>Trading stocks, options, futures, and other financial products involves substantial risk and may result in the loss of some or all of your invested capital. Past performance is not indicative of future results, and no representation is made that any account will achieve profits or losses similar to those discussed or displayed.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Risk acknowledgement</h2>
                <p>By using PhoHoaViet and its services, you acknowledge and accept that:</p>
                <ul>
                    <li><strong>No profits are guaranteed.</strong></li>
                    <li>Past performance does not guarantee future results.</li>
                    <li>Trading involves substantial risk of loss.</li>
                    <li>PhoHoaViet is not a registered investment advisor or broker-dealer.</li>
                    <li>You assume full responsibility for all trades and investment decisions.</li>
                    <li>PhoHoaViet and its owners, employees, and affiliates shall not be liable for any losses, damages, or expenses arising from the use of this service.</li>
                </ul>
            </section>
        </div>
    </div>

    @include('layouts.section.client.footer')
@endsection
