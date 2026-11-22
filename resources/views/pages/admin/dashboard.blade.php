@extends('layouts.admin')
@section('title', 'Overview')
@section('eyebrow', now()->format('M d, Y'))

@php
    $money = fn ($v) => '$' . number_format((float) $v, $v == (int) $v ? 0 : 2);
    $maxRevenue = max(1, collect($stats['revenue_chart'])->max('value'));
@endphp

@section('actions')
    <a href="{{ route('admin.clients.index') }}" class="os-btn os-btn-ghost os-btn-sm">Customers</a>
    <a href="{{ route('admin.clients.export') }}" class="os-btn os-btn-ghost os-btn-sm">Export CSV</a>
@endsection

@section('content')
    <div class="os-stats">
        <div class="os-stat">
            <div class="k">Total customers</div>
            <a class="v" href="{{ route('admin.clients.index') }}">{{ $stats['total'] }}</a>
            <div class="s">+{{ $stats['new_7d'] }} last 7 days · +{{ $stats['new_30d'] }} last 30 days</div>
        </div>
        <div class="os-stat">
            <div class="k">On trial</div>
            <a class="v" style="color:var(--info)" href="{{ route('admin.clients.index', ['filter' => 'trial']) }}">{{ $stats['trial'] }}</a>
            <div class="s">{{ $stats['trials_ending']->count() }} trial(s) ending in the next 3 days</div>
        </div>
        <div class="os-stat">
            <div class="k">Paying</div>
            <a class="v text-bull" href="{{ route('admin.clients.index', ['filter' => 'paying']) }}">{{ $stats['paying'] }}</a>
            <div class="s">{{ $stats['canceling'] }} canceling at period end · {{ $stats['vip'] }} VIP</div>
        </div>
        <div class="os-stat">
            <div class="k">Estimated MRR</div>
            <div class="v">{{ $money($stats['mrr']) }}</div>
            <div class="s">Monthly recurring revenue from paying customers</div>
        </div>
        <div class="os-stat">
            <div class="k">Revenue this month</div>
            <div class="v text-bull">{{ $money($stats['revenue_month']) }}</div>
            <div class="s">Last 30 days: {{ $money($stats['revenue_30d']) }}</div>
        </div>
        <div class="os-stat">
            <div class="k">Total revenue</div>
            <a class="v" href="{{ route('admin.orders') }}">{{ $money($stats['revenue_total']) }}</a>
            <div class="s">From paid invoices</div>
        </div>
        <div class="os-stat">
            <div class="k">Needs attention</div>
            <a class="v text-bear" href="{{ route('admin.clients.index', ['filter' => 'past_due']) }}">{{ $stats['past_due'] }}</a>
            <div class="s">Failed payments · {{ $stats['denied'] }} suspended account(s)</div>
        </div>
        <div class="os-stat">
            <div class="k">Unverified email</div>
            <div class="v" style="color:var(--warn)">{{ $stats['unverified'] }}</div>
            <div class="s">Signed up but never clicked the verification link</div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Revenue (6 months) <a href="{{ route('admin.orders') }}" class="os-link" style="font-size:13px; font-weight:500;">View payments →</a></div>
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
            <div class="os-card-title">Customers by plan</div>
            <div class="os-list">
                @forelse ($stats['by_plan'] as $plan => $n)
                    <div class="os-list-row"><span>{{ $plan }}</span><b class="mono">{{ $n }}</b></div>
                @empty
                    <p class="text-muted">No customers on a plan yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Trials ending (next 3 days) <span class="os-badge os-badge-info">Follow up</span></div>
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
                    <p class="text-muted">No trials ending soon.</p>
                @endforelse
            </div>
        </div>

        <div class="os-card">
            <div class="os-card-title">Failed payments (30 days)</div>
            <div class="os-list">
                @forelse ($stats['failed_orders'] as $o)
                    <div class="os-list-row">
                        <div>
                            @if ($o->client)
                                <a href="{{ route('admin.clients.show', $o->client_id) }}" class="os-link">{{ $o->client->email }}</a>
                            @endif
                            <div class="sub">{{ $o->plan_type }} · {{ $o->created_at->format('M d, Y') }}</div>
                        </div>
                        <span class="mono text-bear">{{ $money($o->amount) }}</span>
                    </div>
                @empty
                    <p class="text-muted">No failed payments.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="os-admin-grid">
        <div class="os-card">
            <div class="os-card-title">Recent payments</div>
            <div class="os-list">
                @forelse ($stats['recent_orders'] as $o)
                    <div class="os-list-row">
                        <div>
                            @if ($o->client)
                                <a href="{{ route('admin.clients.show', $o->client_id) }}" class="os-link">{{ $o->client->email }}</a>
                            @endif
                            <div class="sub">{{ $o->plan_type }} · {{ $o->created_at->format('M d, Y H:i') }}</div>
                        </div>
                        <span class="mono {{ $o->status === 'failed' ? 'text-bear' : '' }}">{{ $money($o->amount) }}</span>
                    </div>
                @empty
                    <p class="text-muted">No payments yet.</p>
                @endforelse
            </div>
        </div>

        <div class="os-card">
            <div class="os-card-title">New sign-ups</div>
            <div class="os-list">
                @forelse ($stats['recent_clients'] as $c)
                    <div class="os-list-row">
                        <div>
                            <a href="{{ route('admin.clients.show', $c->id) }}" class="os-link">{{ $c->name }}</a>
                            <div class="sub">{{ $c->email }}</div>
                        </div>
                        <span class="mono" style="font-size:13px;">{{ $c->created_at?->format('M d, Y') }}</span>
                    </div>
                @empty
                    <p class="text-muted">No customers yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
