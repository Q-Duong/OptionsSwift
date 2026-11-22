@extends('layouts.admin')
@section('title', 'Payments')
@section('eyebrow', 'Stripe invoices')

@php
    $money = fn ($v) => '$' . number_format((float) $v, 2);
    $maxRevenue = max(1, collect($chart)->max('value'));
@endphp

@section('content')
    <div class="os-card" style="margin-bottom:18px;">
        <div class="os-card-title">Revenue (12 months)</div>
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
        <a href="{{ route('admin.orders') }}" class="os-chip {{ !$status ? 'active' : '' }}">All</a>
        <a href="{{ route('admin.orders', ['status' => 'paid']) }}" class="os-chip {{ $status === 'paid' ? 'active' : '' }}">Paid</a>
        <a href="{{ route('admin.orders', ['status' => 'failed']) }}" class="os-chip {{ $status === 'failed' ? 'active' : '' }}">Failed</a>
    </div>

    <div class="os-card" style="padding:0;">
        <div class="os-table-wrap" style="margin:0;">
            <table class="os-table">
                <thead><tr><th>Date</th><th>Customer</th><th>Plan</th><th>Amount</th><th>Status</th><th>Invoice</th></tr></thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td class="mono">{{ $o->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                @if ($o->client)
                                    <a href="{{ route('admin.clients.show', $o->client_id) }}" class="name">{{ $o->client->name }}</a>
                                    <div class="sub">{{ $o->client->email }}</div>
                                @else
                                    <span class="text-muted">Deleted customer</span>
                                @endif
                            </td>
                            <td style="color:var(--text);">{{ $o->plan_type }}</td>
                            <td class="amt {{ $o->status === 'failed' ? 'text-bear' : '' }}">{{ $money($o->amount) }}</td>
                            <td>
                                @if ($o->status === 'failed')
                                    <span class="os-badge os-badge-bear">Failed</span>
                                @elseif ($o->amount <= 0)
                                    <span class="os-badge os-badge-info">Refund / credit</span>
                                @else
                                    <span class="os-badge os-badge-bull">Paid</span>
                                @endif
                            </td>
                            <td class="code">{{ $o->order_code }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="os-empty">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($orders->lastPage() > 1)
        <div class="os-pager">
            <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }} transactions</span>
            <nav>
                @if (!$orders->onFirstPage())
                    <a href="{{ $orders->previousPageUrl() }}">← Previous</a>
                @endif
                <span class="cur">{{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}">Next →</a>
                @endif
            </nav>
        </div>
    @endif
@endsection
