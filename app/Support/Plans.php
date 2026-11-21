<?php

namespace App\Support;

/**
 * Danh sách gói (nguồn duy nhất cho trang chủ, pricing, checkout, header, profile).
 * - all(): gói ĐANG BÁN. Chỉ các price ID này mới được mua / đổi sang.
 * - legacy(): gói GIÁ CŨ, không bán nữa. Chỉ để nhận diện khách cũ và chuyển họ sang gói mới (`migrate_to`).
 * `months` dùng để so sánh nâng gói (nhiều tháng hơn) hay đổi gói vào cuối kỳ.
 */
class Plans
{
    public static function all(): array
    {
        return [
            [
                'name' => 'Monthly Pro',
                'price' => '$100',
                'duration' => 'month',
                'months' => 1,
                'breakdown' => 'Billed monthly · Cancel anytime',
                'id' => config('services.stripe.price_monthly'),
            ],
            [
                'name' => '6-Month Pro',
                'price' => '$500',
                'duration' => '6 months',
                'months' => 6,
                'breakdown' => 'Save 17% - Just $83 per month',
                'id' => config('services.stripe.price_semi_annual'),
                'popular' => true,
            ],
            [
                'name' => 'Annual Pro',
                'price' => '$900',
                'duration' => 'year',
                'months' => 12,
                'breakdown' => 'Save 25% - Just $75 per month',
                'id' => config('services.stripe.price_annual'),
            ],
        ];
    }

    // Gói giá cũ -> gói mới tương ứng khi chuyển giá (xem lệnh `php artisan plans:migrate-legacy`)
    public static function legacy(): array
    {
        return [
            [
                'name' => 'Quarterly Flow',
                'price' => '$120',
                'duration' => '3 months',
                'months' => 3,
                'breakdown' => 'Legacy plan',
                'id' => config('services.stripe.legacy_price_quarterly'),
                'legacy' => true,
                'migrate_to' => config('services.stripe.price_monthly'),
            ],
            [
                'name' => 'Semi-Annual Flow',
                'price' => '$210',
                'duration' => '6 months',
                'months' => 6,
                'breakdown' => 'Legacy plan',
                'id' => config('services.stripe.legacy_price_semi_annual'),
                'legacy' => true,
                'migrate_to' => config('services.stripe.price_semi_annual'),
            ],
            [
                'name' => 'Annual Flow',
                'price' => '$360',
                'duration' => 'year',
                'months' => 12,
                'breakdown' => 'Legacy plan',
                'id' => config('services.stripe.legacy_price_annual'),
                'legacy' => true,
                'migrate_to' => config('services.stripe.price_annual'),
            ],
        ];
    }

    public static function features(): array
    {
        return [
            'Live Option Flow Scanner',
            'Gamma Levels & Block Alerts',
            'Institutional Data Feed',
            'Option Chain Imbalance, Pressure & GEX analysis',
            'Estimated Hedge Shares',
        ];
    }

    // Tìm gói theo price ID, gồm cả gói giá cũ (để hiển thị đúng tên cho khách cũ)
    public static function find(?string $priceId): ?array
    {
        if (!$priceId) {
            return null;
        }

        return collect(self::all())->firstWhere('id', $priceId)
            ?? collect(self::legacy())->firstWhere('id', $priceId);
    }

    // Chỉ gói đang bán mới được mua / đổi sang
    public static function isAllowed(?string $priceId): bool
    {
        return $priceId && collect(self::all())->contains('id', $priceId);
    }

    public static function isLegacy(?string $priceId): bool
    {
        return $priceId && collect(self::legacy())->contains('id', $priceId);
    }

    // Dùng thử: hết hạn tự chuyển thành gói tháng
    public static function trialPriceId(): ?string
    {
        return config('services.stripe.price_monthly') ?: null;
    }

    public static function trialDays(): int
    {
        return (int) config('services.stripe.trial_days', 14);
    }

    // Khách chỉ được dùng thử nếu CHƯA TỪNG có gói nào (kể cả gói đã hủy / hết hạn)
    public static function canStartTrial($client): bool
    {
        return $client && !$client->is_vip && $client->subscriptions()->doesntExist();
    }
}
