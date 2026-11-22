<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Support\AdminStats;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Trang quản trị: số liệu, danh sách khách, thao tác */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakePrices();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make('Admin#2026')]);
    }

    private function seedClients(): array
    {
        $trial = $this->makeClient(['name' => 'Trial Trader', 'email' => 'trial@example.test']);
        $this->giveSubscription($trial, 'trialing', null, ['trial_ends_at' => now()->addDays(2)]);

        $paying = $this->makeClient(['name' => 'Paying Trader', 'email' => 'paying@example.test', 'stripe_id' => 'cus_pay']);
        $this->giveSubscription($paying, 'active', self::PRICE_ANNUAL);
        Order::create(['order_code' => 'in_1', 'client_id' => $paying->id, 'plan_type' => 'Annual Pro', 'amount' => 900, 'status' => 'paid']);
        Order::create(['order_code' => 'in_2-failed-1', 'client_id' => $paying->id, 'plan_type' => 'Annual Pro', 'amount' => 900, 'status' => 'failed']);

        $vip = $this->makeClient(['name' => 'Vip Trader', 'email' => 'vip@example.test', 'is_vip' => true]);
        $banned = $this->makeClient(['name' => 'Banned Trader', 'email' => 'banned@example.test', 'status' => 'denied']);
        $none = $this->makeClient(['name' => 'New Trader', 'email' => 'new@example.test', 'email_verified_at' => null]);

        return compact('trial', 'paying', 'vip', 'banned', 'none');
    }

    public function test_admin_area_requires_admin_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/clients/all')->assertRedirect('/admin/login');
        $this->post('/admin/clients/purge-junk')->assertRedirect('/admin/login');
        $this->delete('/admin/clients/1')->assertRedirect('/admin/login');

        // Khách hàng đăng nhập cũng không vào được admin
        $this->actingAs($this->makeClient(['is_vip' => true]), 'client')->get('/admin/dashboard')->assertRedirect('/admin/login');

        $this->get('/admin/login')->assertOk()->assertSee('Admin login');
    }

    public function test_dashboard_stats(): void
    {
        $this->seedClients();
        $s = AdminStats::overview();

        $this->assertSame(5, $s['total']);
        $this->assertSame(1, $s['trial']);
        $this->assertSame(1, $s['paying']);
        $this->assertSame(1, $s['vip']);
        $this->assertSame(1, $s['denied']);
        $this->assertSame(1, $s['unverified']);
        $this->assertEquals(75.0, $s['mrr'], 'annual $900 = $75/month');
        $this->assertEquals(900.0, $s['revenue_total'], 'failed orders are not revenue');
        $this->assertCount(1, $s['trials_ending']);
        $this->assertCount(1, $s['failed_orders']);

        $this->actingAs($this->admin, 'web')->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('trial@example.test')   // sắp hết dùng thử
            ->assertSee('$75');                  // MRR
    }

    public function test_client_list_filters_search_and_export(): void
    {
        $this->seedClients();
        $as = fn () => $this->actingAs($this->admin, 'web');

        $as()->get('/admin/clients/all')->assertOk()->assertSee('paying@example.test')->assertSee('trial@example.test');
        $as()->get('/admin/clients/all?filter=trial')->assertSee('trial@example.test')->assertDontSee('paying@example.test');
        $as()->get('/admin/clients/all?filter=denied')->assertSee('banned@example.test')->assertDontSee('vip@example.test');
        $as()->get('/admin/clients/all?q=paying')->assertSee('paying@example.test')->assertDontSee('trial@example.test');

        $csv = $as()->get('/admin/clients/export?filter=paying')->assertOk()->streamedContent();
        $this->assertStringContainsString('paying@example.test', $csv);
        $this->assertStringContainsString('900.00', $csv);
        $this->assertStringNotContainsString('trial@example.test', $csv);
    }

    public function test_client_detail_page(): void
    {
        ['paying' => $paying] = $this->seedClients();

        $this->actingAs($this->admin, 'web')->get("/admin/clients/{$paying->id}")
            ->assertOk()
            ->assertSee('Annual Pro')
            ->assertSee('$900.00')
            ->assertSee('dashboard.stripe.com', false);
    }

    public function test_ban_and_unban(): void
    {
        $client = $this->makeClient(['is_vip' => true]);

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$client->id}/toggle-ban")->assertSessionHas('success');
        $this->assertSame('denied', $client->fresh()->status);

        // Khách bị khoá bị đăng xuất ở request kế tiếp
        $this->actingAs($client->fresh(), 'client')->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$client->id}/toggle-ban");
        $this->assertSame('active', $client->fresh()->status);
    }

    public function test_grant_and_remove_vip(): void
    {
        $client = $this->makeClient();

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$client->id}/toggle-vip")->assertSessionHas('success');
        $this->assertTrue($client->fresh()->is_vip);
        $this->actingAs($client->fresh(), 'client')->get('/dashboard')->assertOk();

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$client->id}/toggle-vip");
        $this->assertFalse($client->fresh()->is_vip);
    }

    public function test_granting_vip_clears_past_due_but_not_suspension(): void
    {
        $pastDue = $this->makeClient(['status' => 'past_due']);
        $banned = $this->makeClient(['status' => 'denied']);

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$pastDue->id}/toggle-vip")->assertSessionHas('success');
        $this->assertTrue($pastDue->fresh()->is_vip);
        $this->assertSame('active', $pastDue->fresh()->status);

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$banned->id}/toggle-vip");
        $this->assertSame('denied', $banned->fresh()->status, 'VIP must not lift a suspension');
    }

    public function test_resend_verification_email(): void
    {
        Notification::fake();
        $client = $this->makeClient(['email_verified_at' => null]);

        $this->actingAs($this->admin, 'web')->post("/admin/clients/{$client->id}/resend-verification")->assertSessionHas('success');
        Notification::assertSentTo($client, VerifyEmail::class);
    }

    public function test_delete_only_customers_who_never_paid(): void
    {
        $spam = $this->makeClient(['email_verified_at' => null]);
        $paid = $this->makeClient(['stripe_id' => 'cus_test_1']);
        Order::create(['order_code' => 'in_x', 'client_id' => $paid->id, 'plan_type' => 'Monthly Pro', 'amount' => 100, 'status' => 'paid']);
        $subscribed = $this->makeClient();
        $this->giveSubscription($subscribed, 'canceled');
        $vip = $this->makeClient(['is_vip' => true]);

        $this->actingAs($this->admin, 'web')->get("/admin/clients/{$spam->id}")->assertSee('Delete account');
        $this->actingAs($this->admin, 'web')->get("/admin/clients/{$paid->id}")->assertDontSee('Delete account');

        $this->actingAs($this->admin, 'web')->delete("/admin/clients/{$spam->id}")->assertRedirect('/admin/clients/all');
        $this->assertNull($spam->fresh());

        foreach ([$paid, $subscribed, $vip] as $c) {
            $this->actingAs($this->admin, 'web')->delete("/admin/clients/{$c->id}")->assertSessionHas('error');
            $this->assertNotNull($c->fresh(), 'paying / Stripe / VIP customers are never deleted');
        }
        $this->assertSame(1, Order::where('order_code', 'in_x')->count());
    }

    public function test_purge_junk_accounts(): void
    {
        $old = $this->makeClient(['email_verified_at' => null, 'created_at' => now()->subDays(10)]);
        $recent = $this->makeClient(['email_verified_at' => null, 'created_at' => now()->subDays(2)]);
        $verified = $this->makeClient(['created_at' => now()->subDays(30)]);
        $oldPaid = $this->makeClient(['email_verified_at' => null, 'stripe_id' => 'cus_test_2', 'created_at' => now()->subDays(30)]);

        $this->actingAs($this->admin, 'web')->get('/admin/clients/all')->assertSee('Delete junk accounts (1)');
        $this->actingAs($this->admin, 'web')->post('/admin/clients/purge-junk')->assertSessionHas('success', 'Deleted 1 junk account(s).');

        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertNotNull($verified->fresh());
        $this->assertNotNull($oldPaid->fresh());

    }

    public function test_orders_page(): void
    {
        $this->seedClients();

        $this->actingAs($this->admin, 'web')->get('/admin/orders')->assertOk()->assertSee('in_1')->assertSee('in_2-failed-1');
        $this->actingAs($this->admin, 'web')->get('/admin/orders?status=failed')->assertSee('in_2-failed-1')->assertDontSee('>in_1<', false);
    }
}
