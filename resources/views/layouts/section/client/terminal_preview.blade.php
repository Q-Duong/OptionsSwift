{{--
    Khung "terminal" MINH HOẠ (dữ liệu cố định, không phải dữ liệu thị trường thật).
    Dùng ở trang chủ (hero) và trang đăng nhập / đăng ký.
--}}
@php
    // Nến minh hoạ: [open, high, low, close]
    $candles = [
        [52, 55, 50, 54], [54, 56, 52, 53], [53, 54, 49, 50], [50, 52, 48, 51], [51, 55, 50, 54],
        [54, 58, 53, 57], [57, 59, 55, 56], [56, 57, 52, 53], [53, 56, 52, 55], [55, 60, 54, 59],
        [59, 61, 57, 58], [58, 59, 54, 55], [55, 57, 53, 56], [56, 61, 55, 60], [60, 64, 59, 63],
        [63, 65, 60, 61], [61, 62, 57, 58], [58, 61, 57, 60], [60, 66, 59, 65], [65, 68, 63, 67],
        [67, 69, 64, 65], [65, 66, 61, 62], [62, 65, 61, 64], [64, 70, 63, 69], [69, 72, 67, 71],
        [71, 73, 68, 69], [69, 71, 66, 70], [70, 75, 69, 74], [74, 77, 72, 76], [76, 78, 73, 77],
    ];
    $w = 560; $h = 220; $padT = 14; $padB = 14; $padL = 8; $padR = 64;
    $min = 46; $max = 80;
    $y = fn ($v) => round($padT + ($max - $v) / ($max - $min) * ($h - $padT - $padB), 1);
    $step = ($w - $padL - $padR) / count($candles);
    $bodyW = max(4, round($step * 0.56, 1));
    $vwap = []; $sum = 0;
    foreach ($candles as $i => $c) {
        $sum += ($c[1] + $c[2] + $c[3]) / 3;
        $vwap[] = round($padL + $step * $i + $step / 2, 1) . ',' . $y($sum / ($i + 1));
    }
    $callWall = $y(74.5);
    $putWall = $y(51);
@endphp
<div class="os-terminal" aria-hidden="true">
    <div class="os-terminal-bar">
        <i></i><i></i><i></i>
        <span class="title">SPY · 1m · Options flow</span>
        <span class="os-badge os-badge-bull"><span class="os-live-dot"></span> {{ __('Flow scanner') }}</span>
    </div>
    <div class="os-terminal-body">
        <svg class="os-chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img">
            @for ($g = 1; $g < 5; $g++)
                <line class="grid" x1="0" x2="{{ $w - $padR + 8 }}" y1="{{ round($h / 5 * $g) }}" y2="{{ round($h / 5 * $g) }}" />
            @endfor
            <line class="lvl" x1="0" x2="{{ $w - $padR + 4 }}" y1="{{ $callWall }}" y2="{{ $callWall }}" />
            <text class="lvl-label" x="{{ $w - $padR + 8 }}" y="{{ $callWall + 3 }}">CALL WALL</text>
            <line class="lvl" x1="0" x2="{{ $w - $padR + 4 }}" y1="{{ $putWall }}" y2="{{ $putWall }}" />
            <text class="lvl-label" x="{{ $w - $padR + 8 }}" y="{{ $putWall + 3 }}">PUT WALL</text>
            @foreach ($candles as $i => $c)
                @php
                    $x = $padL + $step * $i + $step / 2;
                    $up = $c[3] >= $c[0];
                    $top = $y(max($c[0], $c[3]));
                    $bh = max(1.5, $y(min($c[0], $c[3])) - $top);
                @endphp
                <line class="wick {{ $up ? 'up' : 'down' }}" x1="{{ $x }}" x2="{{ $x }}" y1="{{ $y($c[1]) }}" y2="{{ $y($c[2]) }}" />
                <rect class="{{ $up ? 'up' : 'down' }}" x="{{ round($x - $bodyW / 2, 1) }}" y="{{ $top }}" width="{{ $bodyW }}" height="{{ round($bh, 1) }}" rx="1" />
            @endforeach
            <polyline class="vwap" points="{{ implode(' ', $vwap) }}" />
            <text class="vwap-label" x="{{ $w - $padR + 8 }}" y="{{ explode(',', end($vwap))[1] + 3 }}">VWAP</text>
        </svg>

        <div class="os-flow">
            <div class="os-flow-row"><b>SPY</b><div class="os-flow-bar"><i style="width:78%; background:var(--bull)"></i></div><span class="text-bull">CALLS</span></div>
            <div class="os-flow-row"><b>QQQ</b><div class="os-flow-bar"><i style="width:56%; background:var(--bull)"></i></div><span class="text-bull">CALLS</span></div>
            <div class="os-flow-row"><b>TSLA</b><div class="os-flow-bar"><i style="width:64%; background:var(--bear)"></i></div><span class="text-bear">PUTS</span></div>
        </div>
    </div>
    <div class="os-terminal-foot">{{ __('Illustrative preview — not live market data') }}</div>
</div>
