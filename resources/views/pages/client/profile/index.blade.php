@extends('layouts.default')
@section('title', __('Account & Billing'))
@section('robots', 'noindex, nofollow')

@section('content')
    @include('layouts.section.client.dashboard_header')

    @php
        // ĐỌC THÔNG TIN TỪ CASHIER & DATABASE
        $client = Auth::guard('client')->user();
        $subscription = $client->subscription('default');
        $isVip = $client->is_vip ?? false;

        $statusText = __('NO ACTIVE PLAN');
        $statusClass = 'os-badge-bear';
        $showUpgradeBtn = true;
        $nextBillingDate = __('None');
        $planName = 'Pro Plan';
        $plan = null;

        $isOnTrial = $isCancelled = $isOnGracePeriod = $isActive = false;

        if ($subscription) {
            $isOnTrial = $subscription->onTrial();
            $isCancelled = $subscription->canceled();
            $isOnGracePeriod = $subscription->onGracePeriod();
            $isActive = $subscription->active();
            // Tên gói lấy từ App\Support\Plans (gồm cả gói giá cũ)
            $plan = \App\Support\Plans::find($subscription->stripe_price);
            $planName = $plan['name'] ?? 'PRO PLAN';
        }

        // Badge trạng thái (ưu tiên VIP)
        if ($isVip) {
            [$statusText, $statusClass, $showUpgradeBtn] = [__('LIFETIME VIP'), 'os-badge-gold', false];
        } elseif ($isCancelled && $isOnGracePeriod) {
            [$statusText, $statusClass, $showUpgradeBtn] = [__('CANCELING SOON'), 'os-badge-warn', false];
        } elseif ($isOnTrial) {
            [$statusText, $statusClass, $showUpgradeBtn] = [__('FREE TRIAL'), 'os-badge-info', false];
        } elseif ($isActive) {
            [$statusText, $statusClass, $showUpgradeBtn] = [strtoupper($planName), 'os-badge-bull', false];
        }

        // Ngày tính phí tiếp theo
        if ($isVip) {
            $nextBillingDate = __('Never expires');
        } elseif ($isOnTrial) {
            $nextBillingDate = fmt_date($subscription->trial_ends_at);
        } elseif ($isCancelled && !$isOnGracePeriod) {
            $nextBillingDate = __('None');
        } elseif ($isActive) {
            $period = \App\Support\PlanChange::currentPeriodEnd($subscription);
            $nextBillingDate = $period ? fmt_date($period) : __('Auto-renews via Stripe');
        }

        // Số dư tín dụng trên Stripe (vd: tiền thừa khi đổi gói)
        $creditBalance = 0;
        if ($client->hasStripeId() && !$isVip) {
            try {
                $customer = $client->asStripeCustomer();
                if ($customer->balance < 0) {
                    $creditBalance = abs($customer->balance / 100);
                }
            } catch (\Exception $e) {
                // Bỏ qua nếu lỗi API
            }
        }
    @endphp

    <div class="os-app">
        <div class="os-container">
            <div class="os-app-head">
                <div>
                    <span class="os-eyebrow">{{ __('Account') }}</span>
                    <h1>{{ __('Account & billing') }}</h1>
                    <p>{{ __('Your profile, subscription status and payment history.') }}</p>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    @if ($client->stripe_id && !$isVip)
                        <a href="{{ route('client.billing_portal') }}" class="os-btn os-btn-ghost os-btn-sm">{{ __('Payment method & invoices') }}</a>
                    @endif
                    <a href="{{ route('client.pricing') }}" class="os-btn os-btn-primary os-btn-sm">{{ __('Manage plan') }}</a>
                </div>
            </div>

            @if (session('success'))
                <div class="os-alert os-alert-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('warning'))
                <div class="os-alert os-alert-warn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if (!$client->hasVerifiedEmail())
                <div class="os-alert os-alert-warn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span><strong>{{ __('Action required:') }}</strong> {!! __('your email :email is not verified yet. Verify it to unlock checkout.', ['email' => '<strong>' . e($client->email) . '</strong>']) !!}</span>
                    <form action="{{ route('verification.send') }}" method="POST" id="formResendEmail" class="os-alert-actions">
                        @csrf
                        <button type="submit" class="os-btn os-btn-ghost os-btn-sm" id="btnResendEmail">
                            <span class="btn-spinner" id="spinnerResend"></span>
                            <span id="textResend">{{ __('Resend link') }}</span>
                        </button>
                    </form>
                </div>
            @endif

            <div class="os-profile">
                {{-- Thông tin tài khoản --}}
                <div class="os-card">
                    <div class="os-card-title">
                        {{ __('Account details') }}
                        <span class="os-badge {{ $statusClass }}">{{ $statusText }}</span>
                    </div>

                    <div class="os-kv">
                        <div>
                            <label>{{ __('Full name') }}</label>
                            {{-- Sửa tên tại chỗ --}}
                            <details class="os-inline-edit" {{ $errors->profile->any() ? 'open' : '' }}>
                                <summary><span class="val">{{ $client->name }}</span> <span class="os-link" style="font-size:13px;">{{ __('Edit') }}</span></summary>
                                <form action="{{ route('client.profile.update') }}" method="POST" class="os-inline-form">
                                    @csrf
                                    <input class="os-input" type="text" name="name" value="{{ old('name', $client->name) }}" maxlength="255" autocomplete="name" required>
                                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">{{ __('Save') }}</button>
                                    <button type="button" class="os-btn os-btn-ghost os-btn-sm" data-close-details>{{ __('Cancel') }}</button>
                                </form>
                                @if ($errors->profile->has('name'))
                                    <span class="os-error">{{ $errors->profile->first('name') }}</span>
                                @endif
                            </details>
                        </div>
                        <div>
                            <label>{{ __('Email') }}</label>
                            <div class="val">{{ $client->email }}
                                @if ($client->hasVerifiedEmail())
                                    <span class="os-badge os-badge-bull" style="margin-left:6px;">{{ __('Verified') }}</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label>{{ __('Member since') }}</label>
                            <div class="val">{{ fmt_date($client->created_at) }}</div>
                        </div>
                        @if (!$isVip)
                            <div>
                                <label>{{ __('Payment method') }}</label>
                                @if ($card)
                                    <div class="val mono">{{ strtoupper($card['brand'] ?? 'Card') }} •••• {{ $card['last4'] }}</div>
                                @else
                                    <div class="val text-muted">{{ __('No card on file') }}</div>
                                @endif
                                @if ($client->stripe_id)
                                    <a href="{{ route('client.billing_portal') }}" class="os-link" style="font-size:13px;">{{ __('Update card') }}</a>
                                @endif
                            </div>
                        @endif
                        <div>
                            <label>{{ __('Access status') }}</label>
                            @if ($isVip)
                                <div class="val text-gold" style="font-weight:700;">{{ __('VIP sponsor') }}</div>
                                <div class="hint">{{ __('Complimentary lifetime access. No billing required.') }}</div>
                            @elseif ($isCancelled && $isOnGracePeriod)
                                <div class="val" style="color:var(--warn); font-weight:700;">{{ __('Canceled — active until period end') }}</div>
                                <div class="hint">{{ __('You can resume from Manage plan before :date.', ['date' => fmt_date($subscription->ends_at)]) }}</div>
                            @elseif ($isOnTrial)
                                <div class="val text-bull" style="font-weight:700;">{{ __('Trial active') }}</div>
                                <div class="hint">{{ __(":plan starts when the trial ends. You won't be charged until then.", ['plan' => $planName]) }}</div>
                            @elseif ($isActive && !$isCancelled)
                                <div class="val text-bull" style="font-weight:700;">{{ __('Active · auto-renews') }}</div>
                                <div class="hint">{{ $planName }} @if ($plan) ({{ $plan['price'] }} / {{ __($plan['duration']) }}) @endif</div>
                            @else
                                <div class="val text-bear" style="font-weight:700;">{{ __('Expired / no plan') }}</div>
                            @endif
                        </div>
                        <div>
                            @if ($isVip)
                                <label>{{ __('Expiration') }}</label>
                                <div class="val big text-gold">{{ $nextBillingDate }}</div>
                            @elseif ($isCancelled && $isOnGracePeriod)
                                <label>{{ __('Expires on') }}</label>
                                <div class="val big" style="color:var(--warn);">{{ fmt_date($subscription->ends_at) }}</div>
                            @else
                                <label>{{ $isOnTrial ? __('First charge') : __('Next billing date') }}</label>
                                <div class="val big">{{ $nextBillingDate }}</div>
                            @endif
                        </div>
                    </div>

                    @if ($creditBalance > 0)
                        <div class="os-credit">
                            <strong style="color:var(--bull);">{{ __('Account credit:') }}</strong>
                            {!! __('you have :amount credit. It will be applied automatically to your next invoice.', ['amount' => '<b>$' . number_format($creditBalance, 2) . '</b>']) !!}
                        </div>
                    @endif

                    @if ($showUpgradeBtn)
                        <a href="{{ route('client.pricing') }}" class="os-btn os-btn-primary os-btn-block" style="margin-top:24px;">{{ __('Choose a plan') }}</a>
                    @endif
                </div>

                {{-- Lịch sử thanh toán --}}
                <div class="os-card">
                    <div class="os-card-title">{{ __('Billing history') }}</div>

                    @if ($orders->isEmpty())
                        <div class="os-empty">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                            <p>{{ __('No billing history yet.') }}</p>
                        </div>
                    @else
                        <div class="os-table-wrap">
                            <table class="os-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Plan') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Reference') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($orders as $order)
                                        @php $status = strtolower($order->status); @endphp
                                        <tr>
                                            <td>{{ fmt_date($order->created_at) }}</td>
                                            <td style="color:var(--text);">{{ $order->plan_type }}</td>
                                            <td class="amt">
                                                @if ($order->amount < 0)
                                                    <span class="text-bull">-${{ number_format(abs($order->amount), 2) }}</span>
                                                @else
                                                    ${{ number_format($order->amount, 2) }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($status === 'failed')
                                                    <span class="os-badge os-badge-bear">{{ __('Failed') }}</span>
                                                @elseif ($order->amount <= 0)
                                                    <span class="os-badge os-badge-info">{{ __('Credited') }}</span>
                                                @elseif (in_array($status, ['paid', 'completed', 'succeeded']))
                                                    <span class="os-badge os-badge-bull">{{ __('Paid') }}</span>
                                                @else
                                                    <span class="os-badge os-badge-warn">{{ __('Pending') }}</span>
                                                @endif
                                            </td>
                                            <td class="code">
                                                @if ($status === 'failed' && $client->stripe_id)
                                                    <a href="{{ route('client.billing_portal') }}" class="os-link">{{ __('Update card') }}</a>
                                                @else
                                                    {{ $order->order_code }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Bảo mật: đổi mật khẩu --}}
            {{-- Mặc định thu gọn; bấm "Change password" mới mở form. Có lỗi đổi mật khẩu thì tự mở để khách thấy lỗi. --}}
            <details class="os-card os-security" style="margin-top:20px;" id="security" {{ $errors->password->any() ? 'open' : '' }}>
                <summary class="os-security-head">
                    <div>
                        <div style="font-size:16px; font-weight:700;">{{ __('Security') }}</div>
                        <div class="text-muted" style="font-size:13.5px; margin-top:4px;">
                            {{ __('Password') }} <span class="mono" style="letter-spacing:2px; color:var(--text-2);">••••••••</span>
                        </div>
                    </div>
                    <span class="os-btn os-btn-ghost os-btn-sm os-security-toggle">
                        <span class="when-closed">{{ __('Change password') }}</span>
                        <span class="when-open">{{ __('Cancel') }}</span>
                    </span>
                </summary>
                <form action="{{ route('client.profile.password') }}" method="POST" class="os-security-form" id="formChangePassword" style="margin-top:22px;">
                    @csrf
                    <div class="os-field">
                        <label class="os-label" for="current_password">{{ __('Current password') }}</label>
                        <input class="os-input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        @if ($errors->password->has('current_password'))
                            <span class="os-error">{{ $errors->password->first('current_password') }}</span>
                        @endif
                    </div>
                    <div class="os-field">
                        <label class="os-label" for="new_password">{{ __('New password') }}</label>
                        <input class="os-input" type="password" id="new_password" name="password" placeholder="{{ __('Create a strong password') }}" autocomplete="new-password" required>
                        @include('layouts.section.client.password_rules', ['for' => 'new_password'])
                        @if ($errors->password->has('password'))
                            <span class="os-error">{{ $errors->password->first('password') }}</span>
                        @endif
                    </div>
                    <div class="os-field">
                        <label class="os-label" for="new_password_confirmation">{{ __('Confirm new password') }}</label>
                        <input class="os-input" type="password" id="new_password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    </div>
                    <div>
                        <button type="submit" class="os-btn os-btn-primary" id="btnChangePassword">
                            <span class="auth-spinner"></span>
                            <span class="btn-text">{{ __('Change password') }}</span>
                        </button>
                        <a href="{{ route('password.request') }}" class="os-link" style="font-size:13px; margin-left:14px;">{{ __('Forgot your current password?') }}</a>
                    </div>
                </form>
            </details>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ versionResource('assets/client/js/main.js') }}"></script>
@endpush
