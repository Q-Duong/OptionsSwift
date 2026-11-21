<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;

/**
 * Logic đổi gói:
 * - TRIAL_SWITCH: đang dùng thử -> đổi gói, giữ ngày hết dùng thử, chưa trừ tiền.
 * - UPGRADE: gói dài hơn -> trừ tiền ngay (có proration).
 * - DOWNGRADE: gói ngắn hơn hoặc cùng thời hạn (vd gói giá cũ -> gói mới) -> hẹn đổi ở cuối kỳ bằng Stripe Subscription Schedule.
 */
class PlanChange
{
    public const TRIAL_SWITCH = 'trial_switch';
    public const UPGRADE = 'upgrade';
    public const DOWNGRADE = 'downgrade';

    public static function type(Subscription $subscription, string $newPriceId): string
    {
        if ($subscription->onTrial()) {
            return self::TRIAL_SWITCH;
        }

        $current = Plans::find($subscription->stripe_price);
        $new = Plans::find($newPriceId);

        // Gói hiện tại không nằm trong danh sách bán (gói cũ) -> coi như nâng gói
        if (!$current || !$new) {
            return self::UPGRADE;
        }

        return $new['months'] > $current['months'] ? self::UPGRADE : self::DOWNGRADE;
    }

    // Ngày kết thúc kỳ thanh toán hiện tại (lấy từ Stripe)
    public static function currentPeriodEnd(Subscription $subscription): ?Carbon
    {
        try {
            $stripeSub = $subscription->asStripeSubscription();
            // Từ API 2025 (basil), current_period_end nằm ở từng item
            $end = $stripeSub->items->data[0]->current_period_end ?? $stripeSub->current_period_end ?? null;

            return $end ? Carbon::createFromTimestamp($end) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // Hẹn đổi sang gói khác vào cuối kỳ hiện tại (hạ gói, hoặc chuyển khách giá cũ sang giá mới)
    public static function scheduleAtPeriodEnd(Subscription $subscription, string $newPriceId): void
    {
        // Gói đang chờ hủy (cancel_at_period_end) thì Stripe không cho tạo lịch -> kích hoạt lại trước
        if ($subscription->onGracePeriod()) {
            $subscription->resume();
        }

        $stripe = Cashier::stripe();
        $schedule = $stripe->subscriptionSchedules->create(['from_subscription' => $subscription->stripe_id]);
        $current = $schedule->current_phase ?? $schedule->phases[0];

        $stripe->subscriptionSchedules->update($schedule->id, [
            'end_behavior' => 'release', // sau khi đổi xong thì gói chạy bình thường, không còn lịch
            'phases' => [
                [
                    'items' => [['price' => $subscription->stripe_price, 'quantity' => $subscription->quantity ?: 1]],
                    'start_date' => $current->start_date,
                    'end_date' => $current->end_date,
                    'proration_behavior' => 'none',
                ],
                [
                    'items' => [['price' => $newPriceId, 'quantity' => 1]],
                    'iterations' => 1,
                    'proration_behavior' => 'none',
                ],
            ],
        ]);
    }

    // Gỡ lịch hạ gói (nếu có). Gói vẫn chạy bình thường với giá hiện tại.
    public static function releaseSchedule(Subscription $subscription): void
    {
        try {
            $scheduleId = $subscription->asStripeSubscription()->schedule;
            if ($scheduleId) {
                Cashier::stripe()->subscriptionSchedules->release($scheduleId);
            }
        } catch (\Throwable $e) {
            Log::warning('Gỡ lịch đổi gói lỗi: ' . $e->getMessage());
        }
    }

    /**
     * Lịch hạ gói đang chờ (để hiển thị ở trang Pricing).
     * @return array{plan: array, date: Carbon}|null
     */
    public static function pending(Subscription $subscription): ?array
    {
        try {
            $scheduleId = $subscription->asStripeSubscription()->schedule;
            if (!$scheduleId) {
                return null;
            }

            $schedule = Cashier::stripe()->subscriptionSchedules->retrieve($scheduleId);
            foreach ($schedule->phases as $phase) {
                if ($phase->start_date > time()) {
                    $priceId = is_string($phase->items[0]->price) ? $phase->items[0]->price : $phase->items[0]->price->id;
                    $plan = Plans::find($priceId);

                    return $plan ? ['plan' => $plan, 'date' => Carbon::createFromTimestamp($phase->start_date)] : null;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Đọc lịch đổi gói lỗi: ' . $e->getMessage());
        }

        return null;
    }
}
