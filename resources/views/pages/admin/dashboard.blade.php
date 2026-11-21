@extends('layouts.admin')
@section('title', 'Tổng quan')
@section('eyebrow', now()->format('d/m/Y'))

@php
    $money = fn ($v) => '$' . number_format((float) $v, $v == (int) $v ? 0 : 2);
    $maxRevenue = max(1, collect($stats['revenue_chart'])->max('value'));
@endphp

@section('actions')
    <a href="{{ route('admin.clients.index') }}" class="os-btn os-btn-ghost os-btn-sm">Danh sách khách</a>
    <a href="{{ route('admin.clients.export') }}" class="os-btn os-btn-ghost os-btn-sm">Xuất CSV</a>
@endsection

@section('content')
    <div class="os-stats">
        <div class="os-stat">
            <div class="k">Tổng khách</div>
            <a class="v" href="{{ route('admin.clients.index') }}">{{ $stats['total'] }}</a>
            <div class="s">+{{ $stats['new_7d'] }} trong 7 ngày · +{{ $stats['new_30d'] }} trong 30 ngày</div>
        </div>
        <div class="os-stat">
            <div class="k">Đang dùng thử</div>
            <a class="v" style="color:var(--info)" href="{{ route('admin.clients.index', ['filter' => 'trial']) }}">{{ $stats['trial'] }}</a>
            <div class="s">{{ $stats['trials_ending']->count() }} khách hết dùng thử trong 3 ngày tới</div>
        </div>
        <div class="os-stat">
            <div class="k">Đang trả phí</div>
            <a class="v text-bull" href="{{ route('admin.clients.index', ['filter' => 'paying']) }}">{{ $stats['paying'] }}</a>
            <div class="s">{{ $stats['canceling'] }} đã huỷ chờ hết kỳ · {{ $stats['vip'] }} VIP</div>
        </div>
        <div class="os-stat">
            <div class="k">MRR ước tính</div>
            <div class="v">{{ $money($stats['mrr']) }}</div>
            <div class="s">Doanh thu quy ra mỗi tháng của khách đang trả phí</div>
        </div>
        <div class="os-stat">
            <div class="k">Doanh thu tháng này</div>
            <div class="v text-bull">{{ $money($stats['revenue_month']) }}</div>
            <div class="s">30 ngày qua: {{ $money($stats['revenue_30d']) }}</div>
        </div>
        <div class="os-stat">
            <div class="k">Tổng doanh thu</div>
            <a class="v" href="{{ route('admin.orders') }}">{{ $money($stats['revenue_total']) }}</a>
            <div class="s">Từ các hoá đơn đã thanh toán</div>
        </div>
        <div class="os-stat">
            <div class="k">Cần chú ý</div>
            <a class="v text-bear" href="{{ route('admin.clients.index', ['filter' => 'past_due']) }}">{{ $stats['past_due'] }}</a>
            <div class="s">Thanh toán lỗi · {{ $stats['denied'] }} tài khoản bị khoá</div>
        </div>
        <div class="os-stat">
            <div class="k">Chưa xác thực email</div>
            <div class="v" style="color:var(--warn)">{{ $stats['unverified'] }}</div>
            <div class="s">Đăng ký nhưng chưa bấm link xác thực</div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Doanh thu 6 tháng <a href="{{ route('admin.orders') }}" class="os-link" style="font-size:13px; font-weight:500;">Xem thanh toán →</a></div>
            <div class="os-bars">
                @foreach ($stats['revenue_chart'] as $m)
                    <div class="bar" title="{{ $m['label'] }}: {{ $money($m['value']) }}">
                        <b>{{ $m['value'] > 0 ? $money($m['value']) : '' }}</b>
                        <i style="height: {{ max(1, round($m['value'] / $maxRevenue * 100)) }}%"></i>
                        <span>{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="os-card">
            <div class="os-card-title">Khách theo gói</div>
            <div class="os-list">
                @forelse ($stats['by_plan'] as $plan => $n)
                    <div class="os-list-row"><span>{{ $plan }}</span><b class="mono">{{ $n }}</b></div>
                @empty
                    <p class="text-muted">Chưa có khách nào có gói.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Sắp hết dùng thử (3 ngày tới) <span class="os-badge os-badge-info">Nên liên hệ</span></div>
            <div class="os-list">
                @forelse ($stats['trials_ending'] as $s)
                    <div class="os-list-row">
                        <div>
                            <a href="{{ route('admin.clients.show', $s['client']->id) }}" class="os-link">{{ $s['client']->name }}</a>
                            <div class="sub">{{ $s['client']->email }}</div>
                        </div>
                        <span class="mono" style="font-size:13px;">{{ \App\Support\ClientBilling::date($s['until']) }}</span>
                    </div>
                @empty
                    <p class="text-muted">Không có khách nào sắp hết dùng thử.</p>
                @endforelse
            </div>
        </div>

        <div class="os-card">
            <div class="os-card-title">Thanh toán lỗi (30 ngày)</div>
            <div class="os-list">
                @forelse ($stats['failed_orders'] as $o)
                    <div class="os-list-row">
                        <div>
                            @if ($o->client)
                                <a href="{{ route('admin.clients.show', $o->client_id) }}" class="os-link">{{ $o->client->email }}</a>
                            @endif
                            <div class="sub">{{ $o->plan_type }} · {{ $o->created_at->format('d/m/Y') }}</div>
                        </div>
                        <span class="mono text-bear">{{ $money($o->amount) }}</span>
                    </div>
                @empty
                    <p class="text-muted">Không có thanh toán lỗi.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Thanh toán gần đây</div>
            <div class="os-list">
                @forelse ($stats['recent_orders'] as $o)
                    <div class="os-list-row">
                        <div>
                            @if ($o->client)
                                <a href="{{ route('admin.clients.show', $o->client_id) }}" class="os-link">{{ $o->client->email }}</a>
                            @endif
                            <div class="sub">{{ $o->plan_type }} · {{ $o->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <span class="mono {{ $o->status === 'failed' ? 'text-bear' : '' }}">{{ $money($o->amount) }}</span>
                    </div>
                @empty
                    <p class="text-muted">Chưa có thanh toán nào.</p>
                @endforelse
            </div>
        </div>

        <div class="os-card">
            <div class="os-card-title">Khách mới đăng ký</div>
            <div class="os-list">
                @forelse ($stats['recent_clients'] as $c)
                    <div class="os-list-row">
                        <div>
                            <a href="{{ route('admin.clients.show', $c->id) }}" class="os-link">{{ $c->name }}</a>
                            <div class="sub">{{ $c->email }}</div>
                        </div>
                        <span class="mono" style="font-size:13px;">{{ $c->created_at?->format('d/m/Y') }}</span>
                    </div>
                @empty
                    <p class="text-muted">Chưa có khách nào.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
