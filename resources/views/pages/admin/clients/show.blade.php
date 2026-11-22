@extends('layouts.admin')
@section('title', $client->name)
@section('eyebrow', 'Customer #' . $client->id)

@section('actions')
    <a href="{{ route('admin.clients.index') }}" class="os-btn os-btn-ghost os-btn-sm">← All customers</a>
    @if ($stripeUrl)
        <a href="{{ $stripeUrl }}" target="_blank" rel="noopener" class="os-btn os-btn-ghost os-btn-sm">Open in Stripe ↗</a>
    @endif
@endsection

@section('content')
    <div class="os-admin-grid" style="margin-top:0;">
        <div style="display:grid; gap:18px; min-width:0;">
            {{-- Gói hiện tại --}}
            <div class="os-card">
                <div class="os-card-title">Subscription <span class="os-badge {{ $billing['badge'] }}">{{ $billing['label'] }}</span></div>
                <div class="os-kv" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
                    <div>
                        <label>Plan</label>
                        <div class="val">{{ $billing['plan']['name'] ?? '—' }}
                            @if (!empty($billing['plan']['legacy']))
                                <span class="os-badge">legacy</span>
                            @endif
                        </div>
                        @if ($billing['plan'])
                            <div class="hint">{{ $billing['plan']['price'] }} / {{ $billing['plan']['duration'] }}</div>
                        @endif
                    </div>
                    <div>
                        <label>{{ $billing['key'] === 'trial' ? 'Trial ends' : ($billing['key'] === 'canceling' ? 'Ends on' : 'Until') }}</label>
                        <div class="val big">{{ \App\Support\ClientBilling::date($billing['until']) }}</div>
                    </div>
                    <div>
                        <label>Total paid</label>
                        <div class="val big text-bull">${{ number_format((float) $paid, 2) }}</div>
                    </div>
                </div>

                @if ($client->subscriptions->count())
                    <div class="os-table-wrap" style="margin: 22px -22px -22px;">
                        <table class="os-table">
                            <thead>
                                <tr><th>Subscription history</th><th>Stripe status</th><th>Trial ends</th><th>Ended</th><th>Created</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($client->subscriptions as $sub)
                                    <tr>
                                        <td style="color:var(--text);">{{ \App\Support\Plans::find($sub->stripe_price)['name'] ?? $sub->stripe_price }}</td>
                                        <td class="code">{{ $sub->stripe_status }}</td>
                                        <td class="mono">{{ \App\Support\ClientBilling::date($sub->trial_ends_at) }}</td>
                                        <td class="mono">{{ \App\Support\ClientBilling::date($sub->ends_at) }}</td>
                                        <td class="mono">{{ $sub->created_at?->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Thanh toán --}}
            <div class="os-card">
                <div class="os-card-title">Payment history <span class="text-muted" style="font-size:13px; font-weight:500;">{{ $orders->count() }} transaction(s)</span></div>
                @if ($orders->isEmpty())
                    <p class="text-muted">No payments yet.</p>
                @else
                    <div class="os-table-wrap" style="margin: 0 -22px -22px;">
                        <table class="os-table">
                            <thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead>
                            <tbody>
                                @foreach ($orders as $o)
                                    <tr>
                                        <td class="mono">{{ $o->created_at->format('M d, Y H:i') }}</td>
                                        <td style="color:var(--text);">{{ $o->plan_type }}</td>
                                        <td class="amt">${{ number_format((float) $o->amount, 2) }}</td>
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
                <div class="os-card-title">Details</div>
                <div class="os-kv">
                    <div><label>Name</label><div class="val">{{ $client->name }}</div></div>
                    <div>
                        <label>Email</label>
                        <div class="val">{{ $client->email }}</div>
                        <div class="hint">
                            @if ($client->email_verified_at)
                                <span class="text-bull">Verified</span> · {{ $client->email_verified_at->format('M d, Y') }}
                            @else
                                <span style="color:var(--warn)">Not verified</span>
                            @endif
                        </div>
                    </div>
                    <div><label>Signed up</label><div class="val">{{ $client->created_at?->format('M d, Y H:i') }}</div></div>
                    <div>
                        <label>Account</label>
                        <div class="val">
                            @if ($client->status === 'denied')
                                <span class="os-badge os-badge-bear">Suspended</span>
                            @elseif ($client->status === 'past_due')
                                <span class="os-badge os-badge-warn">Past due</span>
                            @else
                                <span class="os-badge os-badge-bull">Active</span>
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
                <div class="os-card-title">Actions</div>
                <div class="os-actions-list">
                    <form method="POST" action="{{ route('admin.clients.toggle_vip', $client->id) }}"
                        onsubmit="return confirm(@json($client->is_vip ? 'Remove VIP from ' . $client->email . '? They will need to buy a plan to keep using the terminal.' : 'Grant lifetime VIP to ' . $client->email . '?' . ($client->subscribed('default') ? ' Their current Stripe subscription will be CANCELED IMMEDIATELY so they are not charged again.' : '')))">
                        @csrf
                        <button type="submit" class="os-btn {{ $client->is_vip ? 'os-btn-ghost' : 'os-btn-gold' }} os-btn-block">{{ $client->is_vip ? 'Remove VIP' : 'Grant lifetime VIP' }}</button>
                    </form>
                    @if (!$client->is_vip && $client->subscribed('default'))
                        <p class="text-muted" style="font-size:12.5px; margin:-4px 0 4px;">This customer has an active Stripe subscription: granting VIP cancels it immediately (no automatic refund — refund in Stripe if needed).</p>
                    @endif

                    <form method="POST" action="{{ route('admin.clients.toggle_ban', $client->id) }}"
                        onsubmit="return confirm(@json($client->status === 'denied' ? 'Unsuspend ' . $client->email . '?' : 'Suspend ' . $client->email . '? They will be logged out and blocked from logging in.'))">
                        @csrf
                        <button type="submit" class="os-btn {{ $client->status === 'denied' ? 'os-btn-primary' : 'os-btn-danger' }} os-btn-block">{{ $client->status === 'denied' ? 'Unsuspend account' : 'Suspend account' }}</button>
                    </form>

                    @unless ($client->email_verified_at)
                        <form method="POST" action="{{ route('admin.clients.resend_verification', $client->id) }}">
                            @csrf
                            <button type="submit" class="os-btn os-btn-ghost os-btn-block">Resend verification email</button>
                        </form>
                    @endunless

                    @if ($stripeUrl)
                        <a href="{{ $stripeUrl }}" target="_blank" rel="noopener" class="os-btn os-btn-ghost os-btn-block">Refund / change plan in Stripe ↗</a>
                    @endif

                    @if ($deletable)
                        <form method="POST" action="{{ route('admin.clients.destroy', $client->id) }}"
                            onsubmit="return confirm(@json('Permanently delete ' . $client->email . '? This cannot be undone.'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="os-btn os-btn-danger os-btn-block">Delete account</button>
                        </form>
                    @else
                        <p class="text-muted" style="font-size:12.5px; margin:4px 0 0;">Customers with payment history, a Stripe account or VIP can't be deleted — suspend them instead.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
