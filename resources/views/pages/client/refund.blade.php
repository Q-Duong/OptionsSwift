@extends('layouts.default')
@section('title', __('Refund & Cancellation Policy'))
@section('description', __('PhoHoaViet free trial, cancellation, plan change and refund policy for monthly, 6-month and annual subscriptions.'))

@php
    $trialDays = \App\Support\Plans::trialDays();
    $monthly = \App\Support\Plans::all()[0];
@endphp

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">{{ __('Legal') }}</span>
            <h1>{{ __('Refund & Cancellation Policy') }}</h1>
            <p class="mono" style="font-size:14px;">{{ __('Last updated: :date', ['date' => fmt_date('2026-11-21')]) }}</p>
        </div>
    </section>

    @if (is_vi())
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Dùng thử miễn phí</h2>
                <ul>
                    <li>Tài khoản mới được dùng thử PhoHoaViet miễn phí <strong>{{ $trialDays }} ngày</strong>. Cần nhập thẻ để bắt đầu dùng thử.</li>
                    <li>Nếu bạn không huỷ trước khi hết thời gian dùng thử, gói sẽ tự động bắt đầu và thẻ của bạn bị trừ tiền gói {{ $monthly['name'] }} ({{ $monthly['price'] }}/{{ __($monthly['duration']) }}), hoặc gói bạn đã chuyển sang trong lúc dùng thử.</li>
                    <li>Huỷ bất cứ lúc nào trước khi hết dùng thử thì <strong>bạn sẽ không bị trừ tiền</strong>.</li>
                    <li>Mỗi khách hàng chỉ được dùng thử một lần.</li>
                </ul>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Huỷ gói</h2>
                <ul>
                    <li>Bạn có thể huỷ bất cứ lúc nào tại <strong>Quản lý gói</strong> sau khi đăng nhập.</li>
                    <li>Huỷ gói sẽ dừng các lần gia hạn tiếp theo. Bạn vẫn được dùng đầy đủ đến hết kỳ thanh toán đã trả.</li>
                    <li>Bạn có thể kích hoạt lại gói bất cứ lúc nào trước khi kỳ đó kết thúc.</li>
                </ul>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Đổi gói</h2>
                <ul>
                    <li><strong>Nâng gói</strong> (sang gói dài hơn) có hiệu lực ngay. Bạn trả giá gói mới trừ đi phần tiền chưa dùng của gói hiện tại. Số tiền chính xác được hiển thị trước khi bạn xác nhận.</li>
                    <li><strong>Hạ gói</strong> (sang gói ngắn hơn) có hiệu lực từ ngày gia hạn tiếp theo. Không trừ tiền hay hoàn tiền tại thời điểm đổi.</li>
                </ul>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Hoàn tiền</h2>
                <ul>
                    <li>Các khoản thanh toán gói <strong>không được hoàn lại</strong>, kể cả kỳ đã dùng một phần, trừ trường hợp pháp luật yêu cầu.</li>
                    <li>Nếu bạn bị trừ tiền nhầm (ví dụ trừ hai lần, hoặc bị trừ sau khi đã huỷ), hãy liên hệ chúng tôi trong vòng <strong>14 ngày</strong> kể từ ngày trừ tiền, chúng tôi sẽ kiểm tra và hoàn tiền.</li>
                    <li>Tiền hoàn được trả về phương thức thanh toán ban đầu. Tuỳ ngân hàng, có thể mất 5–10 ngày làm việc để hiển thị.</li>
                </ul>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Thanh toán thất bại</h2>
                <p>Nếu lần gia hạn bị trừ tiền thất bại, chúng tôi sẽ thông báo và thử trừ lại. Vui lòng cập nhật thẻ tại <strong>Tài khoản &amp; thanh toán</strong> để không bị gián đoạn truy cập.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Liên hệ</h2>
                <p>Mọi thắc mắc về thanh toán hoặc yêu cầu hoàn tiền, vui lòng gửi email tới <a class="os-link" href="mailto:optionsswift85@gmail.com">optionsswift85@gmail.com</a> kèm email tài khoản của bạn.</p>
            </section>
        </div>
    </div>
    @else
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Free trial</h2>
                <ul>
                    <li>New accounts can try PhoHoaViet free for <strong>{{ $trialDays }} days</strong>. A card is required to start the trial.</li>
                    <li>If you do not cancel before the trial ends, your subscription starts automatically and your card is charged for the {{ $monthly['name'] }} plan ({{ $monthly['price'] }}/{{ $monthly['duration'] }}), or for the plan you switched to during the trial.</li>
                    <li>Cancel any time before the trial ends and <strong>you will not be charged</strong>.</li>
                    <li>The free trial is available once per customer.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Cancelling your subscription</h2>
                <ul>
                    <li>You can cancel at any time from <strong>Manage plan</strong> after logging in.</li>
                    <li>Cancellation stops future renewals. You keep full access until the end of the billing period you already paid for.</li>
                    <li>You can resume your subscription any time before that period ends.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Changing plans</h2>
                <ul>
                    <li><strong>Upgrades</strong> (to a longer plan) take effect immediately. You are charged the new plan price minus a credit for the unused time on your current plan. The exact amount is shown before you confirm.</li>
                    <li><strong>Downgrades</strong> (to a shorter plan) take effect at your next renewal date. There is no charge or refund at the time of the change.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Refunds</h2>
                <ul>
                    <li>Subscription payments are <strong>non-refundable</strong>, including partially used billing periods, except where required by applicable law.</li>
                    <li>If you were charged in error (for example, a duplicate charge or a charge after you cancelled), contact us within <strong>14 days</strong> of the charge and we will review and refund it.</li>
                    <li>Approved refunds are returned to the original payment method. Depending on your bank, it may take 5–10 business days to appear.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Failed payments</h2>
                <p>If a renewal payment fails, we will notify you and retry the charge. Please update your card from <strong>Account &amp; billing</strong> to avoid losing access.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Contact</h2>
                <p>For billing questions or refund requests, email <a class="os-link" href="mailto:optionsswift85@gmail.com">optionsswift85@gmail.com</a> with the email address of your account.</p>
            </section>
        </div>
    </div>

    @endif

    @include('layouts.section.client.footer')
@endsection
