@extends('layouts.admin')
@section('title', 'Customers')
@section('eyebrow', 'Customer management')

@section('actions')
    @if ($junkCount > 0)
        <form method="POST" action="{{ route('admin.clients.purge_junk') }}" style="display:inline;"
            onsubmit="return confirm(@json('Permanently delete ' . $junkCount . ' junk account(s)? These are accounts with an unverified email, no payments and no Stripe account, created more than ' . $junkDays . ' days ago. This cannot be undone.'))">
            @csrf
            <button type="submit" class="os-btn os-btn-danger os-btn-sm" title="Unverified, never paid, older than {{ $junkDays }} days">Delete junk accounts ({{ $junkCount }})</button>
        </form>
    @endif
    <a href="{{ route('admin.clients.export', request()->only('filter', 'q')) }}" class="os-btn os-btn-ghost os-btn-sm">Export CSV ({{ $rows->total() }})</a>
@endsection

@section('content')
    <div class="os-toolbar">
        <form method="GET" action="{{ route('admin.clients.index') }}">
            @if ($filter)
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input class="os-input" type="search" name="q" value="{{ $search }}" placeholder="Search by name or email…" autocomplete="off">
            <button type="submit" class="os-btn os-btn-primary os-btn-sm" style="height:40px;">Search</button>
            @if ($search)
                <a href="{{ route('admin.clients.index', array_filter(['filter' => $filter])) }}" class="os-btn os-btn-ghost os-btn-sm" style="height:40px;">Clear</a>
            @endif
        </form>
    </div>

    <div class="os-chips">
        <a href="{{ route('admin.clients.index', array_filter(['q' => $search])) }}" class="os-chip {{ !$filter ? 'active' : '' }}">All<b>{{ $counts['all'] ?? 0 }}</b></a>
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.clients.index', array_filter(['filter' => $key, 'q' => $search])) }}" class="os-chip {{ $filter === $key ? 'active' : '' }}">{{ $label }}<b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
    </div>

    <div class="os-card" style="padding:0;">
        <div class="os-table-wrap" style="margin:0;">
            <table class="os-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Plan status</th>
                        <th>Plan</th>
                        <th>Until</th>
                        <th>Paid</th>
                        <th>Account</th>
                        <th>Signed up</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        @php $c = $r['client']; @endphp
                        <tr class="clickable" onclick="location.href='{{ route('admin.clients.show', $c->id) }}'">
                            <td>
                                <a href="{{ route('admin.clients.show', $c->id) }}" class="name">{{ $c->name }}</a>
                                <div class="sub">{{ $c->email }}
                                    @unless ($c->email_verified_at)
                                        · <span style="color:var(--warn)">unverified</span>
                                    @endunless
                                </div>
                            </td>
                            <td><span class="os-badge {{ $r['badge'] }}">{{ $r['label'] }}</span></td>
                            <td>
                                {{ $r['plan']['name'] ?? '—' }}
                                @if (!empty($r['plan']['legacy']))
                                    <span class="os-badge" style="margin-left:4px;">legacy</span>
                                @endif
                            </td>
                            <td class="mono">{{ \App\Support\ClientBilling::date($r['until']) }}</td>
                            <td class="amt">${{ number_format($r['paid'], 2) }}</td>
                            <td>
                                @if ($c->status === 'denied')
                                    <span class="os-badge os-badge-bear">Suspended</span>
                                @elseif ($c->status === 'past_due')
                                    <span class="os-badge os-badge-warn">Past due</span>
                                @else
                                    <span class="text-muted">Active</span>
                                @endif
                            </td>
                            <td class="mono">{{ $c->created_at?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="os-empty">No matching customers.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($rows->lastPage() > 1)
        <div class="os-pager">
            <span>Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }} customers</span>
            <nav>
                @if (!$rows->onFirstPage())
                    <a href="{{ $rows->previousPageUrl() }}">← Previous</a>
                @endif
                <span class="cur">{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
                @if ($rows->hasMorePages())
                    <a href="{{ $rows->nextPageUrl() }}">Next →</a>
                @endif
            </nav>
        </div>
    @endif
@endsection
