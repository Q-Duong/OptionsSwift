@extends('layouts.admin')
@section('title', $client->name)
@section('eyebrow', 'Khách hàng #' . $client->id)

@section('actions')
    <a href="{{ route('admin.clients.index') }}" class="os-btn os-btn-ghost os-btn-sm">← Danh sách</a>
    @if ($stripeUrl)
        <a href="{{ $stripeUrl }}" target="_blank" rel="noopener" class="os-btn os-btn-ghost os-btn-sm">Mở trên Stripe ↗</a>
    @endif
@endsection

@section('content')
    <div class="os-admin-grid" style="margin-top:0;">
        <div style="display:grid; gap:18px; min-width:0;">
            {{-- Gói hiện tại --}}
            <div class="os-card">
                <div class="os-card-title">Gói dịch vụ <span class="os-badge {{ $billing['badge'] }}">{{ $billing['label'] }}</span></div>
                <div class="os-kv" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
                    <div>
                        <label>Gói</label>
                        <div class="val">{{ $billing['plan']['name'] ?? '—' }}
                            @if (!empty($billing['plan']['legacy']))
                                <span class="os-badge">giá cũ</span>
                            @endif
                        </div>
                        @if ($billing['plan'])
                            <div class="hint">{{ $billing['plan']['price'] }} / {{ $billing['plan']['duration'] }}</div>
                        @endif
                    </div>
                    <div>
                        <label>{{ $billing['key'] === 'trial' ? 'Hết dùng thử' : ($billing['key'] === 'canceling' ? 'Hết hạn vào' : 'Hạn') }}</label>
                        <div class="val big">{{ \App\Support\ClientBilling::date($billing['until']) }}</div>
                    </div>
                    <div>
                        <label>Tổng đã trả</label>
                        <div class="val big text-bull">${{ number_format((float) $paid, 2) }}</div>
                    </div>
                </div>

                @if ($client->subscriptions->count())
                    <div class="os-table-wrap" style="margin: 22px -22px -22px;">
                        <table class="os-table">
                            <thead>
                                <tr><th>Lịch sử gói</th><th>Trạng thái Stripe</th><th>Dùng thử đến</th><th>Kết thúc</th><th>Tạo lúc</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($client->subscriptions as $sub)
                                    <tr>
                                        <td style="color:var(--text);">{{ \App\Support\Plans::find($sub->stripe_price)['name'] ?? $sub->stripe_price }}</td>
                                        <td class="code">{{ $sub->stripe_status }}</td>
                                        <td class="mono">{{ \App\Support\ClientBilling::date($sub->trial_ends_at) }}</td>
                                        <td class="mono">{{ \App\Support\ClientBilling::date($sub->ends_at) }}</td>
                                        <td class="mono">{{ $sub->created_at?->format('d/m/Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Thanh toán --}}
            <div class="os-card">
                <div class="os-card-title">Lịch sử thanh toán <span class="text-muted" style="font-size:13px; font-weight:500;">{{ $orders->count() }} giao dịch</span></div>
                @if ($orders->isEmpty())
                    <p class="text-muted">Chưa có thanh toán nào.</p>
                @else
                    <div class="os-table-wrap" style="margin: 0 -22px -22px;">
                        <table class="os-table">
                            <thead><tr><th>Ngày</th><th>Gói</th><th>Số tiền</th><th>Trạng thái</th><th>Mã</th></tr></thead>
                            <tbody>
                                @foreach ($orders as $o)
                                    <tr>
                                        <td class="mono">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                                        <td style="color:var(--text);">{{ $o->plan_type }}</td>
                                        <td class="amt">${{ number_format((float) $o->amount, 2) }}</td>
                                        <td>
                                            @if ($o->status === 'failed')
                                                <span class="os-badge os-badge-bear">Thất bại</span>
                                            @elseif ($o->amount <= 0)
                                                <span class="os-badge os-badge-info">Hoàn / tín dụng</span>
                                            @else
                                                <span class="os-badge os-badge-bull">Đã trả</span>
                                            @endif
                                        </td>
                                        <td class="code">{{ $o->order_code }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div style="display:grid; gap:18px; align-content:start; min-width:0;">
            {{-- Thông tin --}}
            <div class="os-card">
                <div class="os-card-title">Thông tin</div>
                <div class="os-kv">
                    <div><label>Họ tên</label><div class="val">{{ $client->name }}</div></div>
                    <div>
                        <label>Email</label>
                        <div class="val">{{ $client->email }}</div>
                        <div class="hint">
                            @if ($client->email_verified_at)
                                <span class="text-bull">Đã xác thực</span> · {{ $client->email_verified_at->format('d/m/Y') }}
                            @else
                                <span style="color:var(--warn)">Chưa xác thực</span>
                            @endif
                        </div>
                    </div>
                    <div><label>Ngày đăng ký</label><div class="val">{{ $client->created_at?->format('d/m/Y H:i') }}</div></div>
                    <div>
                        <label>Tài khoản</label>
                        <div class="val">
                            @if ($client->status === 'denied')
                                <span class="os-badge os-badge-bear">Bị khoá</span>
                            @elseif ($client->status === 'past_due')
                                <span class="os-badge os-badge-warn">Nợ tiền</span>
                            @else
                                <span class="os-badge os-badge-bull">Hoạt động</span>
                            @endif
                            @if ($client->is_vip)
                                <span class="os-badge os-badge-gold">VIP</span>
                            @endif
                        </div>
                    </div>
                    <div><label>Stripe customer</label><div class="val mono" style="font-size:13px;">{{ $client->stripe_id ?? '—' }}</div></div>
                </div>
            </div>

            {{-- Thao tác --}}
            <div class="os-card">
                <div class="os-card-title">Thao tác</div>
                <div class="os-actions-list">
                    <form method="POST" action="{{ route('admin.clients.toggle_vip', $client->id) }}"
                        onsubmit="return confirm(@json($client->is_vip ? 'Bỏ VIP của ' . $client->email . '? Khách sẽ phải mua gói để tiếp tục dùng terminal.' : 'Cấp VIP trọn đời cho ' . $client->email . '?' . ($client->subscribed('default') ? ' Gói Stripe hiện tại sẽ bị HUỶ NGAY để không thu tiền nữa.' : '')))">
                        @csrf
                        <button type="submit" class="os-btn {{ $client->is_vip ? 'os-btn-ghost' : 'os-btn-gold' }} os-btn-block">{{ $client->is_vip ? 'Bỏ VIP' : 'Cấp VIP trọn đời' }}</button>
                    </form>
                    @if (!$client->is_vip && $client->subscribed('default'))
                        <p class="text-muted" style="font-size:12.5px; margin:-4px 0 4px;">Khách đang có gói Stripe: cấp VIP sẽ huỷ gói ngay (không hoàn tiền tự động — hoàn trên Stripe nếu cần).</p>
                    @endif

                    <form method="POST" action="{{ route('admin.clients.toggle_ban', $client->id) }}"
                        onsubmit="return confirm(@json($client->status === 'denied' ? 'Mở khoá tài khoản ' . $client->email . '?' : 'Khoá tài khoản ' . $client->email . '? Khách sẽ bị đăng xuất và không vào được nữa.'))">
                        @csrf
                        <button type="submit" class="os-btn {{ $client->status === 'denied' ? 'os-btn-primary' : 'os-btn-danger' }} os-btn-block">{{ $client->status === 'denied' ? 'Mở khoá tài khoản' : 'Khoá tài khoản' }}</button>
                    </form>

                    @unless ($client->email_verified_at)
                        <form method="POST" action="{{ route('admin.clients.resend_verification', $client->id) }}">
                            @csrf
                            <button type="submit" class="os-btn os-btn-ghost os-btn-block">Gửi lại email xác thực</button>
                        </form>
                    @endunless

                    @if ($stripeUrl)
                        <a href="{{ $stripeUrl }}" target="_blank" rel="noopener" class="os-btn os-btn-ghost os-btn-block">Hoàn tiền / đổi gói trên Stripe ↗</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
