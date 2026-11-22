@extends('layouts.default')
@section('title', __('Institutional Trading Terminal'))
@section('robots', 'noindex, nofollow')

@php
    $currentUser = $user ?? Auth::guard('client')->user();
    $subscription = $currentUser?->subscription('default');
    $isTrial = $subscription && $subscription->onTrial();
    $daysLeft = $isTrial ? max(0, (int) ceil(now()->floatDiffInDays($subscription->trial_ends_at, false))) : 0;
    $trialPlan = $isTrial ? \App\Support\Plans::find($subscription->stripe_price) : null;
@endphp

@section('content')
    @include('layouts.section.client.dashboard_header')

    @if (session('success'))
        <div class="os-toast" id="welcomeToast">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            {{ session('success') }}
        </div>
        <script>
            setTimeout(() => {
                const t = document.getElementById('welcomeToast');
                if (t) { t.style.opacity = '0'; t.style.transform = 'translate(-50%, -16px)'; setTimeout(() => t.remove(), 700); }
            }, 5000);
        </script>
    @endif

    <div class="os-dash">
        @if ($isTrial)
            <div class="os-trial-banner">
                <span>
                    <span class="os-badge os-badge-info">{{ __('Free trial') }}</span>
                    &nbsp;<b>{{ trans_choice('{1} :count day left.|[2,*] :count days left.', $daysLeft, ['count' => $daysLeft]) }}</b>
                    {!! __('Your :plan (:price/:duration) starts on :date.', [
                        'plan' => e($trialPlan['name'] ?? __('plan')),
                        'price' => e($trialPlan['price'] ?? ''),
                        'duration' => e(__($trialPlan['duration'] ?? 'month')),
                        'date' => '<b>' . e(fmt_date($subscription->trial_ends_at)) . '</b>',
                    ]) !!}
                </span>
                <a href="{{ route('client.pricing') }}" class="os-btn os-btn-primary os-btn-sm">{{ __('Save with a longer plan') }}</a>
            </div>
        @endif

        <div class="os-terminal-frame">
            {{-- Terminal ở server ngoài (TERMINAL_URL), mở bằng token ký có hạn ngắn (App\Services\TerminalToken) --}}
            @if ($terminalUrl)
                <iframe id="mainScannerIframe" src="{{ $terminalUrl }}" title="{{ __('PhoHoaViet terminal') }}" referrerpolicy="no-referrer"
                    sandbox="allow-same-origin allow-scripts allow-popups allow-popups-to-escape-sandbox"></iframe>
            @else
                <div class="os-center-page" style="min-height:100%;">
                    <div class="os-card" style="max-width:480px; text-align:center;">
                        <span class="os-badge os-badge-warn">{{ __('Maintenance') }}</span>
                        <h2 style="font-size:22px; margin:14px 0 10px;">{{ __('The terminal is temporarily unavailable') }}</h2>
                        <p class="text-muted">{{ __("We're working on it. Please refresh in a few minutes or") }} <a class="os-link" href="{{ lroute('contact') }}">{{ __('contact support') }}</a>.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ versionResource('assets/client/js/main.js') }}"></script>
    @if ($terminalUrl)
        <script>
            // Gia hạn phiên terminal: định kỳ lấy token mới rồi gửi vào iframe (postMessage, chỉ tới đúng origin terminal).
            // Mất quyền (bị khoá / hết gói / đăng xuất) -> tải lại trang để middleware chuyển hướng.
            (function () {
                const frame = document.getElementById('mainScannerIframe');
                const terminalOrigin = @json($terminalOrigin);
                const tokenUrl = @json(route('terminal.token'));
                const every = @json($refreshMs);
                let last = Date.now();
                let busy = false;

                async function refresh() {
                    if (busy || !frame) return;
                    busy = true;
                    try {
                        const res = await fetch(tokenUrl, {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin', redirect: 'manual', cache: 'no-store'
                        });
                        if (res.type === 'opaqueredirect' || [401, 403, 419].includes(res.status)) {
                            location.reload();
                            return;
                        }
                        if (!res.ok) return; // lỗi tạm thời: thử lại lần sau
                        const data = await res.json();
                        frame.contentWindow.postMessage({ type: 'phv:terminal-token', token: data.token }, terminalOrigin);
                        last = Date.now();
                    } catch (e) {
                        // mất mạng: thử lại lần sau
                    } finally {
                        busy = false;
                    }
                }

                setInterval(refresh, every);
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden && Date.now() - last >= every) refresh();
                });
                // Terminal báo phiên đã hết hạn -> gửi token mới ngay
                window.addEventListener('message', function (e) {
                    if (e.origin === terminalOrigin && e.source === frame.contentWindow && e.data && e.data.type === 'phv:terminal-expired') {
                        refresh();
                    }
                });
            })();
        </script>
    @endif
@endpush
