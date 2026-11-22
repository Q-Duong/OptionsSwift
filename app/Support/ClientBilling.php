<?php

namespace App\Support;

use App\Models\Client;
use Carbon\Carbon;

/**
 * Tóm tắt trạng thái gói của 1 khách cho trang admin (chỉ đọc DB, không gọi Stripe).
 * key: vip | trial | paying | canceling | past_due | expired | none
 */
class ClientBilling
{
    public const FILTERS = [
        'trial' => 'On trial',
        'paying' => 'Paying',
        'canceling' => 'Canceling',
        'past_due' => 'Past due',
        'expired' => 'Expired',
        'none' => 'No plan',
        'vip' => 'VIP',
        'denied' => 'Suspended',
    ];

    public static function summary(Client $client): array
    {
        $sub = $client->relationLoaded('subscriptions')
            ? $client->subscriptions->where('type', 'default')->sortByDesc('created_at')->first()
            : $client->subscription('default');
        $plan = $sub ? Plans::find($sub->stripe_price) : null;

        $base = ['plan' => $plan, 'subscription' => $sub, 'until' => null];

        if ($client->is_vip) {
            return $base + ['key' => 'vip', 'label' => 'Lifetime VIP', 'badge' => 'os-badge-gold'];
        }
        if (! $sub) {
            return $base + ['key' => 'none', 'label' => 'No plan', 'badge' => ''];
        }
        if ($sub->onTrial()) {
            return array_merge($base, ['key' => 'trial', 'label' => 'On trial', 'badge' => 'os-badge-info', 'until' => $sub->trial_ends_at]);
        }
        if ($sub->onGracePeriod()) {
            return array_merge($base, ['key' => 'canceling', 'label' => 'Canceling', 'badge' => 'os-badge-warn', 'until' => $sub->ends_at]);
        }
        if (in_array($sub->stripe_status, ['past_due', 'unpaid', 'incomplete'], true)) {
            return $base + ['key' => 'past_due', 'label' => 'Past due', 'badge' => 'os-badge-bear'];
        }
        if ($sub->active()) {
            return $base + ['key' => 'paying', 'label' => 'Paying', 'badge' => 'os-badge-bull'];
        }

        return array_merge($base, ['key' => 'expired', 'label' => 'Expired', 'badge' => '', 'until' => $sub->ends_at]);
    }

    // Doanh thu quy ra mỗi tháng của 1 gói (vd $900/12 tháng = $75)
    public static function monthlyValue(?array $plan): float
    {
        if (! $plan || empty($plan['months'])) {
            return 0;
        }

        return round(((float) preg_replace('/[^0-9.]/', '', $plan['price'])) / $plan['months'], 2);
    }

    public static function stripeCustomerUrl(?string $stripeId): ?string
    {
        if (! $stripeId) {
            return null;
        }
        $test = str_starts_with((string) config('cashier.secret'), 'sk_test_') ? 'test/' : '';

        return "https://dashboard.stripe.com/{$test}customers/{$stripeId}";
    }

    public static function date(?Carbon $date): string
    {
        return $date ? $date->format('M d, Y') : '—';
    }
}
