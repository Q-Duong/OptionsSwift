<?php

namespace App\Console\Commands;

use App\Support\PlanChange;
use App\Support\Plans;
use Illuminate\Console\Command;
use Laravel\Cashier\Subscription;

/**
 * Chuyển khách đang dùng gói giá cũ sang gói mới tương ứng (Plans::legacy()['migrate_to']).
 * - Đang trả phí: hẹn đổi vào NGÀY GIA HẠN TIẾP THEO (không trừ / hoàn tiền giữa kỳ).
 * - Đang dùng thử: đổi ngay, giữ ngày hết dùng thử, chưa trừ tiền.
 * - Đã hủy (chờ hết kỳ) hoặc đã tự hẹn đổi sang gói mới: bỏ qua.
 *
 * Chạy thử trước:   php artisan plans:migrate-legacy --dry-run
 * Chạy thật:        php artisan plans:migrate-legacy
 * Một khách:        php artisan plans:migrate-legacy --client=42
 */
class MigrateLegacyPlans extends Command
{
    protected $signature = 'plans:migrate-legacy {--dry-run : Chỉ liệt kê, không thay đổi gì} {--client= : Chỉ chạy cho 1 client ID}';

    protected $description = 'Chuyển khách gói giá cũ sang gói giá mới vào kỳ gia hạn tiếp theo';

    public function handle(): int
    {
        $legacyIds = collect(Plans::legacy())->pluck('id')->filter()->all();
        if (empty($legacyIds)) {
            $this->error('Chưa cấu hình STRIPE_LEGACY_PRICE_* trong .env');
            return self::FAILURE;
        }

        $query = Subscription::query()
            ->where('type', 'default')
            ->whereIn('stripe_price', $legacyIds)
            ->whereNotIn('stripe_status', ['canceled', 'incomplete_expired']);
        if ($this->option('client')) {
            $query->where('client_id', $this->option('client'));
        }

        $dry = (bool) $this->option('dry-run');
        $rows = [];

        foreach ($query->with('owner')->get() as $subscription) {
            $old = Plans::find($subscription->stripe_price);
            $new = Plans::find($old['migrate_to'] ?? null);
            $email = $subscription->owner?->email ?? ('client #' . $subscription->client_id);

            if (!$new) {
                $rows[] = [$email, $old['name'], '-', 'LỖI: chưa cấu hình gói mới'];
                continue;
            }
            if (!$subscription->valid()) {
                $rows[] = [$email, $old['name'], $new['name'], 'bỏ qua: gói đã hết hạn'];
                continue;
            }
            if ($subscription->onGracePeriod()) {
                $rows[] = [$email, $old['name'], $new['name'], 'bỏ qua: khách đã hủy, gói tự dừng cuối kỳ'];
                continue;
            }

            $pending = PlanChange::pending($subscription);
            if ($pending && !Plans::isLegacy($pending['plan']['id'])) {
                $rows[] = [$email, $old['name'], $pending['plan']['name'], 'bỏ qua: khách đã tự hẹn đổi ngày ' . $pending['date']->format('Y-m-d')];
                continue;
            }

            if ($subscription->onTrial()) {
                $action = 'đổi ngay (đang dùng thử, chưa trừ tiền)';
                if (!$dry) {
                    PlanChange::releaseSchedule($subscription);
                    $subscription->noProrate()->swap($new['id']);
                }
            } else {
                $date = PlanChange::currentPeriodEnd($subscription);
                $action = 'hẹn đổi ngày ' . ($date ? $date->format('Y-m-d') : 'gia hạn tiếp theo') . " ({$old['price']} -> {$new['price']})";
                if (!$dry) {
                    PlanChange::releaseSchedule($subscription);
                    PlanChange::scheduleAtPeriodEnd($subscription, $new['id']);
                }
            }

            $rows[] = [$email, $old['name'], $new['name'], ($dry ? '[dry-run] ' : '') . $action];
        }

        $this->table(['Khách', 'Gói cũ', 'Gói mới', 'Xử lý'], $rows);
        $this->info(count($rows) . ' gói giá cũ' . ($dry ? ' (dry-run, chưa thay đổi gì)' : ''));

        return self::SUCCESS;
    }
}
