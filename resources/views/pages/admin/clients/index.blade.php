@extends('layouts.admin')
@section('title', 'Khách hàng')
@section('eyebrow', 'Quản lý khách')

@section('actions')
    <a href="{{ route('admin.clients.export', request()->only('filter', 'q')) }}" class="os-btn os-btn-ghost os-btn-sm">Xuất CSV ({{ $rows->total() }})</a>
@endsection

@section('content')
    <div class="os-toolbar">
        <form method="GET" action="{{ route('admin.clients.index') }}">
            @if ($filter)
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input class="os-input" type="search" name="q" value="{{ $search }}" placeholder="Tìm theo tên hoặc email…" autocomplete="off">
            <button type="submit" class="os-btn os-btn-primary os-btn-sm" style="height:40px;">Tìm</button>
            @if ($search)
                <a href="{{ route('admin.clients.index', array_filter(['filter' => $filter])) }}" class="os-btn os-btn-ghost os-btn-sm" style="height:40px;">Xoá tìm</a>
            @endif
        </form>
    </div>

    <div class="os-chips">
        <a href="{{ route('admin.clients.index', array_filter(['q' => $search])) }}" class="os-chip {{ !$filter ? 'active' : '' }}">Tất cả<b>{{ $counts['all'] ?? 0 }}</b></a>
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.clients.index', array_filter(['filter' => $key, 'q' => $search])) }}" class="os-chip {{ $filter === $key ? 'active' : '' }}">{{ $label }}<b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
    </div>

    <div class="os-card" style="padding:0;">
        <div class="os-table-wrap" style="margin:0;">
            <table class="os-table">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th>Trạng thái gói</th>
                        <th>Gói</th>
                        <th>Hạn</th>
                        <th>Đã trả</th>
                        <th>Tài khoản</th>
                        <th>Ngày đăng ký</th>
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
                                        · <span style="color:var(--warn)">chưa xác thực</span>
                                    @endunless
                                </div>
                            </td>
                            <td><span class="os-badge {{ $r['badge'] }}">{{ $r['label'] }}</span></td>
                            <td>
                                {{ $r['plan']['name'] ?? '—' }}
                                @if (!empty($r['plan']['legacy']))
                                    <span class="os-badge" style="margin-left:4px;">giá cũ</span>
                                @endif
                            </td>
                            <td class="mono">{{ \App\Support\ClientBilling::date($r['until']) }}</td>
                            <td class="amt">${{ number_format($r['paid'], 2) }}</td>
                            <td>
                                @if ($c->status === 'denied')
                                    <span class="os-badge os-badge-bear">Bị khoá</span>
                                @elseif ($c->status === 'past_due')
                                    <span class="os-badge os-badge-warn">Nợ tiền</span>
                                @else
                                    <span class="text-muted">Hoạt động</span>
                                @endif
                            </td>
                            <td class="mono">{{ $c->created_at?->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="os-empty">Không có khách nào phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($rows->lastPage() > 1)
        <div class="os-pager">
            <span>Hiển thị {{ $rows->firstItem() }}–{{ $rows->lastItem() }} / {{ $rows->total() }} khách</span>
            <nav>
                @if (!$rows->onFirstPage())
                    <a href="{{ $rows->previousPageUrl() }}">← Trước</a>
                @endif
                <span class="cur">{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
                @if ($rows->hasMorePages())
                    <a href="{{ $rows->nextPageUrl() }}">Sau →</a>
                @endif
            </nav>
        </div>
    @endif
@endsection
