<?php

namespace Tests;

use App\Models\Client;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    // Mã giá giả cho test offline (không gọi Stripe)
    protected const PRICE_MONTHLY = 'price_test_monthly';

    protected const PRICE_SEMI = 'price_test_semi';

    protected const PRICE_ANNUAL = 'price_test_annual';

    protected const PRICE_LEGACY_QUARTERLY = 'price_test_legacy_q';

    protected function setUp(): void
    {
        parent::setUp();

        // Không gọi mạng thật tới server terminal: mặc định coi như đang chạy (trả 401 khi chưa có token)
        \Illuminate\Support\Facades\Http::fake(['terminal.test/*' => \Illuminate\Support\Facades\Http::response('', 401)]);

        // An toàn: chỉ cho phép test chạy trên SQLite (phpunit.xml), tránh xoá nhầm DB thật
        if (config('database.default') !== 'sqlite') {
            $this->fail('Tests must run on the sqlite test database (see phpunit.xml).');
        }
    }

    protected function useFakePrices(): void
    {
        config([
            'services.stripe.price_monthly' => self::PRICE_MONTHLY,
            'services.stripe.price_semi_annual' => self::PRICE_SEMI,
            'services.stripe.price_annual' => self::PRICE_ANNUAL,
            'services.stripe.legacy_price_quarterly' => self::PRICE_LEGACY_QUARTERLY,
            'services.stripe.trial_days' => 14,
        ]);
    }

    protected function makeClient(array $attrs = [], string $password = 'Secret#123'): Client
    {
        $client = Client::create(array_merge([
            'name' => 'Test Trader',
            'email' => 'trader'.uniqid().'@example.test',
            'password' => Hash::make($password),
            'status' => 'active',
        ], array_intersect_key($attrs, array_flip(['name', 'email', 'status']))));

        $client->forceFill(array_merge(['email_verified_at' => now()], array_diff_key($attrs, array_flip(['name', 'email', 'status']))))->save();

        return $client->fresh();
    }

    // Gói giả trong DB (không có trên Stripe): 'trialing' | 'active' | 'canceled'
    protected function giveSubscription(Client $client, string $status = 'active', ?string $price = null, array $extra = []): void
    {
        $client->subscriptions()->create(array_merge([
            'type' => 'default',
            'stripe_id' => 'sub_test_'.uniqid(),
            'stripe_status' => $status,
            'stripe_price' => $price ?? self::PRICE_MONTHLY,
            'quantity' => 1,
            'trial_ends_at' => $status === 'trialing' ? now()->addDays(14) : null,
            'ends_at' => $status === 'canceled' ? now()->subDay() : null,
        ], $extra));
    }
}
