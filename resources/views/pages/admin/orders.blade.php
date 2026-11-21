@extends('layouts.admin')
@section('title', 'Thanh toán')
@section('eyebrow', 'Hoá đơn từ Stripe')

@php
    $money = fn ($v) => '$' . number_format((float) $v, 2);
    $maxRevenue = max(1, collect($chart)->max('value'));
@endphp

@section('content')
    <div class="os-card" style="margin-bottom:18px;">
        <div class="os-card-title">Doanh thu 12 tháng</div>
        <div class="os-bars">
            @foreach ($chart as $m)
                <div class="bar" title="{{ $m['label'] }}: {{ $money($m['value']) }}">
                    <b>{{ $m['value'] > 0 ? '$' . number_format($m['value']) : '' }}</b>
                    <i style="height: {{ max(1, round($m['value'] / $maxRevenue * 100)) }}%"></i>
                    <span>{{ $m['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="os-chips">
        <a href="{{ route('admin.orders') }}" class="os-chip {{ !$status ? 'active' : '' }}">Tất cả</a>
        <a href="{{ route('admin.orders', ['status' => 'paid']) }}" class="os-chip {{ $status === 'paid' ? 'active' : '' }}">Đã trả</a>
        <a href="{{ route('admin.orders', ['status' => 'failed']) }}" class="os-chip {{ $status === 'failed' ? 'active' : '' }}">Thất bại</a>
    </div>

    <div class="os-card" style="padding:0;">
        <div class="os-table-wrap" style="margin:0;">
            <table class="os-table">
                <thead><tr><th>Ngày</th><th>Khách hàng</th><th>Gói</th><th>Số tiền</th><th>Trạng thái</th><th>Mã hoá đơn</th></tr></thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td class="mono">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($o->client)
                                    <a href="{{ route('admin.clients.show', $o->client_id) }}" class="name">{{ $o->client->name }}</a>
                                    <div class="sub">{{ $o->client->email }}</div>
                                @else
                                    <span class="text-muted">Khách đã xoá</span>
                                @endif
                            </td>
                            <td style="color:var(--text);">{{ $o->plan_type }}</td>
                            <td class="amt {{ $o->status === 'failed' ? 'text-bear' : '' }}">{{ $money($o->amount) }}</td>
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
                    @empty
                        <tr><td colspan="6" class="os-empty">Chưa có thanh toán nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->lastPage() > 1)
        <div class="os-pager">
            <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} / {{ $orders->total() }} giao dịch</span>
            <nav>
                @if (!$orders->onFirstPage())
                    <a href="{{ $orders->previousPageUrl() }}">← Trước</a>
                @endif
                <span class="cur">{{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}">Sau →</a>
                @endif
            </nav>
        </div>
    @endif
@endsection
