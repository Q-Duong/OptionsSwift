@extends('layouts.default')
@section('title', __('Manage Plan & Pricing'))
@section('robots', 'noindex, nofollow')

@php
    $user = Auth::guard('client')->user();
    $hasSubscription = $user && $user->subscribed('default');
    $subscription = $hasSubscription ? $user->subscription('default') : null;
    $onGracePeriod = $hasSubscription && $subscription->onGracePeriod();
    $onTrial = $hasSubscription && $subscription->onTrial();
    $trialDays = \App\Support\Plans::trialDays();

    // 1. Gói đang dùng (tìm cả trong gói giá cũ)
    $currentPlan = \App\Support\Plans::find($currentPlanId ?? null);
    $currentMonths = $currentPlan['months'] ?? 0;
    $popularFirst = fn ($plan) => (isset($plan['popular']) ? 100 : 0) + $plan['months'];

    // 2. Tách theo số tháng (khớp logic App\Support\PlanChange):
    //    - Nhiều tháng hơn  -> nâng gói, trừ tiền ngay
    //    - Ít / bằng số tháng -> đổi vào cuối kỳ (hạ gói, hoặc gói giá cũ -> gói mới cùng thời hạn)
    $higherPlans = [];
    $lowerPlans = [];
    if ($hasSubscription) {
        $others = collect($plans)->where('id', '!=', $currentPlanId);
        $higherPlans = $others->filter(fn ($plan) => $plan['months'] > $currentMonths)->sortByDesc($popularFirst)->all();
        $lowerPlans = $others->filter(fn ($plan) => $plan['months'] <= $currentMonths)->sortByDesc('months')->all();
    } else {
        $higherPlans = collect($plans)->sortByDesc($popularFirst)->all();
    }
    $lowerTitle = collect($lowerPlans)->contains(fn ($p) => $p['months'] == $currentMonths) ? __('Change at renewal') : __('Lower plans');

    $icon = [
        'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
        'alert' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
        'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
    ];
@endphp

@section('content')
    @include('layouts.section.client.dashboard_header')

    <div class="os-app">
        <div class="os-container" style="max-width: 960px;">

            @if ($user && $user->is_vip)
                {{-- Khách VIP: không cần mua gói --}}
                <div class="os-vip">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M4.5 17L3 6l5.5 4.5L12 4l3.5 6.5L21 6l-1.5 11h-15zM20 19c0 .55-.45 1-1 1H5c-.55 0-1-.45-1-1v-1h16v1z"/></svg>
                    <h2>{{ __('Lifetime VIP access') }}</h2>
                    <p>{{ __('You have been granted complimentary, unrestricted access to PhoHoaViet. There is no need to purchase a plan — enjoy your lifetime privileges.') }}</p>
                    <a href="{{ route('dashboard') }}" class="os-btn os-btn-gold os-btn-lg">{{ __('Open terminal') }}</a>
                </div>
            @else
                <div class="os-app-head">
                    <div>
                        <span class="os-eyebrow">{{ __('Billing') }}</span>
                        <h1>{{ __('Manage your plan') }}</h1>
                        <p>{{ __('Upgrades apply immediately with credit for unused time. Downgrades apply at your next renewal.') }}</p>
                    </div>
                    @if ($user && $user->stripe_id)
                        <a href="{{ route('client.billing_portal') }}" class="os-btn os-btn-ghost os-btn-sm">{{ __('Update payment method') }}</a>
                    @endif
                </div>

                {{-- Thông báo --}}
                @if (session('success'))
                    <div class="os-alert os-alert-success">{!! $icon['check'] !!}<span>{{ session('success') }}</span></div>
                @endif
                @if (session('error'))
                    <div class="os-alert os-alert-error">{!! $icon['alert'] !!}<span>{{ session('error') }}</span></div>
                @endif
                @if (session('warning'))
                    <div class="os-alert os-alert-warn">{!! $icon['alert'] !!}<span>{{ session('warning') }}</span></div>
                @endif

                {{-- Lịch đổi gói đã hẹn (đổi vào cuối kỳ) --}}
                @if (!empty($pendingChange))
                    <div class="os-alert os-alert-warn">
                        {!! $icon['clock'] !!}
                        <span>
                            <strong>{{ __('Scheduled change:') }}</strong>
                            {!! __('your plan will switch to :plan (:price / :duration) on :date.', [
                                'plan' => '<strong>' . e($pendingChange['plan']['name']) . '</strong>',
                                'price' => e($pendingChange['plan']['price']),
                                'duration' => e(__($pendingChange['plan']['duration'])),
                                'date' => '<strong>' . e(fmt_date($pendingChange['date'])) . '</strong>',
                            ]) !!}
                        </span>
                        <form method="POST" action="{{ route('client.subscription.cancel_change') }}" class="os-alert-actions">
                            @csrf
                            <button type="submit" class="os-btn os-btn-ghost os-btn-sm">{{ __('Keep current plan') }}</button>
                        </form>
                    </div>
                @endif

                {{-- Dùng thử: chỉ cho khách chưa từng có gói --}}
                @if (!$hasSubscription && !empty($canStartTrial))
                    <div class="os-card" style="display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; margin-bottom:28px; border-color:rgba(63,240,138,.35);">
                        <div>
                            <span class="os-badge os-badge-bull">{{ __('New account') }}</span>
                            <h3 style="font-size:20px; margin:12px 0 6px;">{{ __('Try everything free for :days days', ['days' => $trialDays]) }}</h3>
                            <p class="text-muted" style="font-size:14px;">{{ __("Card required · then :price/month · cancel anytime before the trial ends and you won't be charged.", ['price' => \App\Support\Plans::all()[0]['price']]) }}</p>
                        </div>
                        <form action="{{ route('client.checkout') }}" method="GET" class="form-pricing">
                            <button type="submit" class="os-btn os-btn-primary os-btn-lg btn-trial">
                                <span class="auth-spinner"></span>
                                <span class="btn-text">{{ __('Start :days-Day Free Trial', ['days' => $trialDays]) }}</span>
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Gói hiện tại --}}
                @if ($hasSubscription && $currentPlan)
                    <div class="os-group-title">{{ __('Current plan') }}</div>
                    <div class="os-plan-row current">
                        <div>
                            <h3>
                                {{ $currentPlan['name'] }}
                                @if ($onGracePeriod)
                                    <span class="os-badge os-badge-warn">{{ __('Cancels :date', ['date' => fmt_date($subscription->ends_at)]) }}</span>
                                @elseif ($onTrial)
                                    <span class="os-badge os-badge-info">{{ __('Free trial · ends :date', ['date' => fmt_date($subscription->trial_ends_at)]) }}</span>
                                @else
                                    <span class="os-badge os-badge-bull"><span class="os-live-dot"></span> {{ __('Active') }}</span>
                                @endif
                                @if (!empty($currentPlan['legacy']))
                                    <span class="os-badge">{{ __('Legacy pricing') }}</span>
                                @endif
                            </h3>
                            <p class="desc">{{ __($currentPlan['breakdown']) }}</p>
                            <details class="os-benefits">
                                <summary>{{ __('View all benefits') }}</summary>
                                <ul>
                                    @foreach ($features as $feature)
                                        <li>{{ __($feature) }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        </div>
                        <div class="price">
                            <b>{{ $currentPlan['price'] }}</b><span>/ {{ __($currentPlan['duration']) }}</span>
                            <div class="actions">
                                @if ($onGracePeriod)
                                    <form method="POST" action="{{ route('client.subscription.resume') }}" id="formResumeSubscription">
                                        @csrf
                                        <button type="submit" id="btnResumeSubscription" class="os-btn os-btn-primary os-btn-sm">
                                            <span class="auth-spinner" id="spinnerResume"></span>
                                            <span class="btn-text">{{ __('Resume subscription') }}</span>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" id="btnTriggerCancel" class="os-btn os-btn-danger os-btn-sm">{{ __('Cancel subscription') }}</button>
                                    <form method="POST" action="{{ route('client.subscription.cancel') }}" id="formCancelSubscription" style="display:none;">
                                        @csrf
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Gói nâng cấp / gói để mua mới --}}
                @if (count($higherPlans) > 0)
                    <div class="os-group-title">{{ $hasSubscription ? __('Upgrade') : __('Choose a plan') }}</div>
                    @foreach ($higherPlans as $plan)
                        <div class="os-plan-row {{ isset($plan['popular']) ? 'popular' : '' }}">
                            <div>
                                <h3>
                                    {{ $plan['name'] }}
                                    @if (isset($plan['popular']))
                                        <span class="os-badge os-badge-info">{{ __('Recommended') }}</span>
                                    @endif
                                </h3>
                                <p class="desc">{{ __($plan['breakdown']) }}</p>
                                <details class="os-benefits">
                                    <summary>{{ __('View all benefits') }}</summary>
                                    <ul>
                                        @foreach ($features as $feature)
                                            <li>{{ __($feature) }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            </div>
                            <div class="price">
                                <b>{{ $plan['price'] }}</b><span>/ {{ __($plan['duration']) }}</span>
                                <div class="actions">
                                    @if ($hasSubscription)
                                        {{-- Đổi gói: POST + hộp xác nhận số tiền (xem script cuối trang) --}}
                                        <form action="{{ route('client.subscription.change') }}" method="POST" class="form-plan-change" data-plan-name="{{ $plan['name'] }}">
                                            @csrf
                                            <input type="hidden" name="plan_type" value="{{ $plan['id'] }}">
                                            <button type="submit" class="os-btn os-btn-primary">
                                                <span class="auth-spinner"></span>
                                                <span class="btn-text">{{ $onTrial ? __('SWITCH PLAN') : __('UPGRADE PLAN') }}</span>
                                            </button>
                                        </form>
                                    @else
                                        {{-- Mua mới: sang Stripe Checkout --}}
                                        <form action="{{ route('client.checkout') }}" method="GET" class="form-pricing">
                                            <input type="hidden" name="plan_type" value="{{ $plan['id'] }}">
                                            <button type="submit" class="os-btn {{ isset($plan['popular']) ? 'os-btn-primary' : 'os-btn-ghost' }} btn-pricing-neon">
                                                <span class="auth-spinner"></span>
                                                <span class="btn-text">{{ __('SUBSCRIBE NOW') }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                {{-- Gói đổi vào cuối kỳ (hạ gói / gói mới cùng thời hạn với gói giá cũ) --}}
                @if (count($lowerPlans) > 0)
                    <div class="os-group-title">{{ $lowerTitle }}</div>
                    @foreach ($lowerPlans as $plan)
                        <div class="os-plan-row">
                            <div>
                                <h3>
                                    {{ $plan['name'] }}
                                    @if ($plan['months'] < $currentMonths)
                                        <span class="os-badge">{{ __('Downgrade') }}</span>
                                    @endif
                                </h3>
                                <p class="desc">{{ __($plan['breakdown']) }}</p>
                                <details class="os-benefits">
                                    <summary>{{ __('View all benefits') }}</summary>
                                    <ul>
                                        @foreach ($features as $feature)
                                            <li>{{ __($feature) }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            </div>
                            <div class="price">
                                <b>{{ $plan['price'] }}</b><span>/ {{ __($plan['duration']) }}</span>
                                <div class="actions">
                                    @if (!empty($pendingChange) && $pendingChange['plan']['id'] === $plan['id'])
                                        <button type="button" class="os-btn os-btn-ghost" disabled>{{ __('SCHEDULED · :date', ['date' => fmt_date($pendingChange['date'])]) }}</button>
                                    @else
                                        <form action="{{ route('client.subscription.change') }}" method="POST" class="form-plan-change" data-plan-name="{{ $plan['name'] }}">
                                            @csrf
                                            <input type="hidden" name="plan_type" value="{{ $plan['id'] }}">
                                            <button type="submit" class="os-btn os-btn-ghost">
                                                <span class="auth-spinner"></span>
                                                <span class="btn-text">{{ $plan['months'] < $currentMonths ? __('DOWNGRADE AT RENEWAL') : __('SWITCH AT RENEWAL') }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                <p class="text-muted" style="font-size:13px; margin-top:28px;">
                    {{ __('Payments are processed securely by Stripe. Prices in USD.') }}
                    <a class="os-link" href="{{ lroute('refund') }}">{{ __('Refund & Cancellation Policy') }}</a> ·
                    <a class="os-link" href="{{ lroute('contact') }}">{{ __('Contact support') }}</a>
                </p>
            @endif
        </div>
    </div>

    @include('layouts.section.client.retention_modal')

    {{-- Hộp xác nhận đổi gói: hỏi server số tiền thật (Stripe preview) trước khi gửi POST --}}
    <div id="planChangeModal" class="os-modal" role="dialog" aria-modal="true" aria-labelledby="planChangeTitle">
        <div class="os-modal-box">
            <div class="os-modal-icon" style="background:var(--bull-soft); color:var(--bull); border:1px solid rgba(63,240,138,.3);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            </div>
            <h3 id="planChangeTitle">{{ __('Confirm plan change') }}</h3>
            <p id="planChangeMessage">{{ __('Loading…') }}</p>
            <div class="os-modal-actions">
                <button type="button" id="planChangeCancel" class="os-btn os-btn-ghost">{{ __('Cancel') }}</button>
                <button type="button" id="planChangeConfirm" class="os-btn os-btn-primary" disabled>{{ __('Confirm') }}</button>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ versionResource('assets/client/js/main.js') }}"></script>
@php $planChangeText = [
                'switchTo' => __('Switch to :plan?'),
                'calculating' => __('Calculating the amount…'),
                'unable' => __('Unable to calculate the amount.'),
                'retry' => __('Unable to calculate the amount. Please try again.'),
                'confirm' => __('Confirm'),
                'processing' => __('Processing…'),
                'processingBtn' => __('PROCESSING...'),
]; @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('planChangeModal');
            const msg = document.getElementById('planChangeMessage');
            const title = document.getElementById('planChangeTitle');
            const btnOk = document.getElementById('planChangeConfirm');
            const btnCancel = document.getElementById('planChangeCancel');
            const previewUrl = @json(route('client.subscription.preview'));
            const t = @json($planChangeText);
            let pendingForm = null;

            const close = () => { modal.classList.remove('is-active'); pendingForm = null; };
            btnCancel.addEventListener('click', close);
            modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

            document.querySelectorAll('.form-plan-change').forEach(function (form) {
                form.addEventListener('submit', async function (e) {
                    if (form.dataset.confirmed === '1') return; // đã xác nhận -> cho gửi
                    e.preventDefault();
                    pendingForm = form;
                    title.textContent = t.switchTo.replace(':plan', form.dataset.planName);
                    msg.textContent = t.calculating;
                    btnOk.disabled = true;
                    btnOk.textContent = t.confirm;
                    modal.classList.add('is-active');
                    try {
                        const planId = form.querySelector('input[name=plan_type]').value;
                        const res = await fetch(previewUrl + '?plan_type=' + encodeURIComponent(planId), { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        msg.textContent = data.message || data.error || t.unable;
                        btnOk.disabled = !res.ok;
                    } catch (err) {
                        msg.textContent = t.retry;
                    }
                });
            });

            btnOk.addEventListener('click', function () {
                if (!pendingForm) return;
                const form = pendingForm;
                form.dataset.confirmed = '1';
                btnOk.disabled = true;
                btnOk.textContent = t.processing;
                const b = form.querySelector('button[type=submit]');
                if (b) { b.classList.add('is-loading'); const tx = b.querySelector('.btn-text'); if (tx) tx.innerText = t.processingBtn; }
                form.submit();
            });
        });
    </script>
@endpush
