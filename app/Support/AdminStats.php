<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Số liệu tổng quan cho dashboard admin (tính từ DB: bảng clients, subscriptions, orders).
 * Doanh thu lấy từ bảng orders (webhook invoice.payment_succeeded ghi vào) — số tiền thực trừ thẻ.
 */
class AdminStats
{
    public static function overview(): array
    {
        $clients = Client::with('subscriptions')->get();
        $summaries = $clients->map(fn ($c) => ClientBilling::summary($c) + ['client' => $c]);
        $count = fn ($key) => $summaries->where('key', $key)->count();

        // MRR ước tính: khách đang trả phí (và đã huỷ nhưng còn trong kỳ thì không tính kỳ sau)
        $mrr = $summaries->where('key', 'paying')->sum(fn ($s) => ClientBilling::monthlyValue($s['plan']));

        $paidOrders = Order::whereIn('status', ['paid', 'completed', 'succeeded']);

        return [
            'total' => $clients->count(),
            'new_7d' => $clients->where('created_at', '>=', now()->subDays(7))->count(),
            'new_30d' => $clients->where('created_at', '>=', now()->subDays(30))->count(),
            'trial' => $count('trial'),
            'paying' => $count('paying'),
            'canceling' => $count('canceling'),
            'past_due' => $count('past_due'),
            'vip' => $count('vip'),
            'denied' => $clients->where('status', 'denied')->count(),
            'unverified' => $clients->whereNull('email_verified_at')->count(),
            'mrr' => $mrr,
            'revenue_month' => (float) (clone $paidOrders)->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'revenue_30d' => (float) (clone $paidOrders)->where('created_at', '>=', now()->subDays(30))->sum('amount'),
            'revenue_total' => (float) (clone $paidOrders)->sum('amount'),
            'by_plan' => self::byPlan($summaries->whereIn('key', ['paying', 'trial', 'canceling'])),
            'trials_ending' => $summaries->where('key', 'trial')
                ->filter(fn ($s) => $s['until'] && $s['until']->lte(now()->addDays(3)))
                ->sortBy(fn ($s) => $s['until'])->values(),
            'recent_clients' => $clients->sortByDesc('created_at')->take(6)->values(),
            'failed_orders' => Order::with('client')->where('status', 'failed')->where('created_at', '>=', now()->subDays(30))->latest()->take(6)->get(),
            'recent_orders' => Order::with('client')->latest()->take(6)->get(),
            'revenue_chart' => self::revenueByMonth(6),
        ];
    }

    private static function byPlan(Collection $summaries): array
    {
        return $summaries->groupBy(fn ($s) => $s['plan']['name'] ?? 'Không xác định')
            ->map(fn ($group) => $group->count())
            ->sortDesc()
            ->all();
    }

    // Doanh thu từng tháng (n tháng gần nhất, gồm tháng hiện tại)
    public static function revenueByMonth(int $months): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $rows = Order::whereIn('status', ['paid', 'completed', 'succeeded'])
            ->where('created_at', '>=', $start)
            ->get(['amount', 'created_at'])
            ->groupBy(fn ($o) => $o->created_at->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->copy()->addMonths($i);
            $out[] = ['label' => 'T' . $m->format('n/y'), 'value' => $rows[$m->format('Y-m')] ?? 0.0];
        }

        return $out;
    }
}
