<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Support\PlanChange;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Cashier\Cashier;
use Tests\TestCase;

/**
 * Luồng thanh toán thật với Stripe SANDBOX (thẻ test pm_card_visa).
 * Mặc định BỎ QUA. Chạy bằng:  RUN_STRIPE_TESTS=1 php artisan test --group=stripe
 * Chỉ chạy khi STRIPE_SECRET là key test (sk_test_...). Khách tạo ra được xoá khỏi Stripe sau mỗi test.
 *
 * @group stripe
 */
class StripeBillingTest extends TestCase
{
    use RefreshDatabase;

    private array $customers = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!getenv('RUN_STRIPE_TESTS')) {
            $this->markTestSkipped('Set RUN_STRIPE_TESTS=1 to run Stripe sandbox tests.');
        }
        if (!str_starts_with((string) config('cashier.secret'), 'sk_test_')) {
            $this->markTestSkipped('Stripe tests only run with a sk_test_ key.');
        }
        foreach (['price_monthly', 'price_semi_annual', 'price_annual', 'legacy_price_quarterly'] as $key) {
            if (!config("services.stripe.$key")) {
                $this->markTestSkipped("services.stripe.$key is not configured in .env");
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->customers as $id) {
            try {
                Cashier::stripe()->customers->delete($id);
            } catch (\Throwable $e) {
            }
        }
        parent::tearDown();
    }

    private function subscribedClient(string $price, ?int $trialDays = null): Client
    {
        $client = $this->makeClient();
        $client->createAsStripeCustomer();
        $this->customers[] = $client->stripe_id;

        $builder = $client->newSubscription('default', $price);
        if ($trialDays) {
            $builder->trialDays($trialDays);
        }
        $builder->create('pm_card_visa');

        return $client->fresh();
    }

    public function test_upgrade_charges_now_with_proration(): void
    {
        [$monthly, , $annual] = array_column(Plans::all(), 'id');
        $client = $this->subscribedClient($monthly);

        $preview = $this->actingAs($client, 'client')->getJson('/subscription/preview?plan_type=' . $annual)->assertOk()->json();
        $this->assertSame('upgrade', $preview['type']);
        $this->assertMatchesRegularExpression('/charged \$\d/', $preview['message']);

        $this->actingAs($client, 'client')->post('/subscription/change', ['plan_type' => $annual])->assertRedirect('/pricing');
        $this->assertSame($annual, $client->fresh()->subscription('default')->stripe_price);
    }

    public function test_downgrade_is_scheduled_at_renewal_and_can_be_cancelled(): void
    {
        [$monthly, , $annual] = array_column(Plans::all(), 'id');
        $client = $this->subscribedClient($annual);

        $this->actingAs($client, 'client')->post('/subscription/change', ['plan_type' => $monthly])->assertRedirect('/pricing');
        $sub = $client->fresh()->subscription('default');
        $this->assertSame($annual, $sub->stripe_price, 'current plan stays until renewal');
        $this->assertSame($monthly, PlanChange::pending($sub)['plan']['id'] ?? null);

        $this->actingAs($client, 'client')->post('/subscription/cancel-change')->assertRedirect('/pricing');
        $this->assertNull(PlanChange::pending($client->fresh()->subscription('default')));
    }

    public function test_granting_vip_cancels_subscription_with_scheduled_downgrade(): void
    {
        [$monthly, , $annual] = array_column(Plans::all(), 'id');
        $client = $this->subscribedClient($annual);
        $this->actingAs($client, 'client')->post('/subscription/change', ['plan_type' => $monthly]);
        $this->assertNotNull(PlanChange::pending($client->fresh()->subscription('default')));

        $admin = \App\Models\User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('Admin#2026')]);
        $this->actingAs($admin, 'web')->post("/admin/clients/{$client->id}/toggle-vip")->assertSessionHas('success');

        $client = $client->fresh();
        $this->assertTrue($client->is_vip);
        $this->assertFalse($client->subscribed('default'), 'subscription ended immediately');
        $this->assertSame('canceled', $client->subscription('default')->asStripeSubscription()->status);
    }

    public function test_cancel_with_scheduled_downgrade_then_resume(): void
    {
        [$monthly, , $annual] = array_column(Plans::all(), 'id');
        $client = $this->subscribedClient($annual);
        $this->actingAs($client, 'client')->post('/subscription/change', ['plan_type' => $monthly]);

        $this->actingAs($client, 'client')->post('/profile/cancel-subscription')->assertSessionHas('success');
        $this->assertTrue($client->fresh()->subscription('default')->onGracePeriod());

        $this->actingAs($client, 'client')->post('/subscription/resume')->assertSessionHas('success');
        $this->assertFalse($client->fresh()->subscription('default')->canceled());
    }

    public function test_trial_switch_keeps_trial_and_charges_nothing(): void
    {
        [$monthly, $semi] = array_column(Plans::all(), 'id');
        $client = $this->subscribedClient($monthly, 14);

        $this->actingAs($client, 'client')->post('/subscription/change', ['plan_type' => $semi])->assertRedirect('/pricing');
        $sub = $client->fresh()->subscription('default');
        $this->assertSame($semi, $sub->stripe_price);
        $this->assertTrue($sub->onTrial());
    }

    public function test_legacy_migration_schedules_new_price_at_renewal(): void
    {
        $legacy = config('services.stripe.legacy_price_quarterly');
        $client = $this->subscribedClient($legacy);

        Artisan::call('plans:migrate-legacy', ['--client' => $client->id, '--dry-run' => true]);
        $this->assertNull(PlanChange::pending($client->fresh()->subscription('default')), 'dry-run changes nothing');

        Artisan::call('plans:migrate-legacy', ['--client' => $client->id]);
        Artisan::call('plans:migrate-legacy', ['--client' => $client->id]); // chạy lại không trùng

        $sub = $client->fresh()->subscription('default');
        $this->assertSame($legacy, $sub->stripe_price);
        $this->assertSame(config('services.stripe.price_monthly'), PlanChange::pending($sub)['plan']['id'] ?? null);
    }
}
