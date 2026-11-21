<?php

namespace Tests\Feature;

use App\Http\Controllers\Client\StripeWebhookController;
use App\Models\Order;
use App\Support\PlanChange;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Luật gói / checkout / webhook — không gọi Stripe */
class BillingRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakePrices();
    }

    public function test_only_current_plans_can_be_bought(): void
    {
        $this->assertTrue(Plans::isAllowed(self::PRICE_MONTHLY));
        $this->assertTrue(Plans::isAllowed(self::PRICE_ANNUAL));
        $this->assertFalse(Plans::isAllowed(self::PRICE_LEGACY_QUARTERLY), 'legacy price must not be sold');
        $this->assertFalse(Plans::isAllowed('price_random'));
        $this->assertSame('Quarterly Flow', Plans::find(self::PRICE_LEGACY_QUARTERLY)['name']);
    }

    public function test_checkout_rejects_unknown_price(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client, 'client')->get('/checkout?plan_type=price_random')
            ->assertRedirect('/pricing')
            ->assertSessionHas('error');
    }

    public function test_trial_only_once_per_customer(): void
    {
        $fresh = $this->makeClient();
        $this->assertTrue(Plans::canStartTrial($fresh));

        $returning = $this->makeClient();
        $this->giveSubscription($returning, 'canceled');
        $this->assertFalse(Plans::canStartTrial($returning->fresh()));

        $this->actingAs($returning, 'client')->get('/checkout')
            ->assertRedirect('/pricing')
            ->assertSessionHas('warning');
    }

    public function test_subscribed_customer_opening_checkout_goes_to_terminal_or_pricing(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'trialing');

        $this->actingAs($client, 'client')->get('/checkout')->assertRedirect('/dashboard');
        $this->actingAs($client, 'client')->get('/checkout?plan_type=' . self::PRICE_ANNUAL)->assertRedirect('/pricing');
    }

    public function test_vip_never_reaches_checkout(): void
    {
        $this->actingAs($this->makeClient(['is_vip' => true]), 'client')->get('/checkout')->assertRedirect('/dashboard');
    }

    public function test_plan_change_type(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'active', self::PRICE_SEMI);
        $sub = $client->fresh()->subscription('default');

        $this->assertSame(PlanChange::UPGRADE, PlanChange::type($sub, self::PRICE_ANNUAL));
        $this->assertSame(PlanChange::DOWNGRADE, PlanChange::type($sub, self::PRICE_MONTHLY));

        $trial = $this->makeClient();
        $this->giveSubscription($trial, 'trialing');
        $this->assertSame(PlanChange::TRIAL_SWITCH, PlanChange::type($trial->fresh()->subscription('default'), self::PRICE_ANNUAL));
    }

    public function test_home_page_never_charges_directly_for_subscribed_customer(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'active', self::PRICE_MONTHLY);

        $this->actingAs($client, 'client')->get('/')
            ->assertOk()
            ->assertSee('CURRENT PLAN')
            ->assertSee('MANAGE PLAN')
            ->assertDontSee('SWITCH TO THIS PLAN');
    }

    public function test_failed_payment_webhook_is_idempotent_and_success_clears_past_due(): void
    {
        $client = $this->makeClient(['stripe_id' => 'cus_test_1']);
        $wh = app(StripeWebhookController::class);
        $failed = new \ReflectionMethod($wh, 'handleInvoicePaymentFailed');
        $payload = ['data' => ['object' => [
            'id' => 'in_test_1', 'customer' => 'cus_test_1', 'amount_due' => 10000, 'attempt_count' => 1,
            'lines' => ['data' => [['description' => '1 × Monthly Pro']]],
        ]]];

        $failed->invoke($wh, $payload);
        $response = $failed->invoke($wh, $payload); // Stripe gửi lại cùng webhook

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, Order::where('client_id', $client->id)->where('status', 'failed')->count());
        $this->assertSame('past_due', $client->fresh()->status);

        $ok = new \ReflectionMethod($wh, 'handleInvoicePaymentSucceeded');
        $ok->invoke($wh, ['data' => ['object' => [
            'id' => 'in_test_2', 'customer' => 'cus_test_1', 'total' => 0, 'lines' => ['data' => []], 'subscription' => null,
        ]]]);
        $this->assertSame('active', $client->fresh()->status);
    }

    public function test_sync_subscription_from_checkout_creates_it_once(): void
    {
        $client = $this->makeClient(['stripe_id' => 'cus_test_2']);
        $stripeSub = [
            'id' => 'sub_test_sync', 'customer' => 'cus_test_2', 'status' => 'trialing', 'quantity' => 1,
            'trial_end' => now()->addDays(14)->timestamp, 'cancel_at_period_end' => false,
            'items' => ['data' => [[
                'id' => 'si_test_1', 'quantity' => 1,
                'price' => ['id' => self::PRICE_MONTHLY, 'product' => 'prod_test'],
            ]]],
        ];

        app(StripeWebhookController::class)->syncSubscription($stripeSub);
        app(StripeWebhookController::class)->syncSubscription($stripeSub);

        $this->assertSame(1, $client->subscriptions()->count());
        $this->assertTrue($client->fresh()->subscribed('default'));
    }
}
