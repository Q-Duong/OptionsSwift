<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Đăng nhập / đăng ký / chặn truy cập terminal */
class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFakePrices();
    }

    private function login($client, string $password = 'Secret#123', ?string $intended = null)
    {
        $session = $intended ? ['url.intended' => $intended] : [];

        return $this->withSession($session)->post('/login', [
            'email' => $client->email, 'password' => $password, 'disclaimer' => '1',
        ]);
    }

    public function test_trial_customer_goes_to_terminal_even_with_old_intended_url(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'trialing');

        $this->login($client, intended: url('/pricing'))->assertRedirect('/dashboard');
    }

    public function test_vip_without_stripe_plan_goes_to_terminal(): void
    {
        $client = $this->makeClient(['is_vip' => true]);

        $this->login($client)->assertRedirect('/dashboard');
    }

    public function test_customer_without_plan_goes_to_pricing(): void
    {
        $this->login($this->makeClient())->assertRedirect('/pricing');
    }

    public function test_suspended_customer_cannot_log_in(): void
    {
        $client = $this->makeClient(['status' => 'denied']);

        $this->login($client)->assertRedirect('/login');
        $this->assertGuest('client');
    }

    public function test_wrong_password_is_rejected_and_throttled_after_10_attempts(): void
    {
        $client = $this->makeClient();
        for ($i = 0; $i < 10; $i++) {
            $this->login($client, 'wrong-password')->assertSessionHasErrors('email');
        }
        $this->login($client, 'wrong-password')->assertStatus(429);
    }

    public function test_register_rejects_weak_password(): void
    {
        $this->post('/register', [
            'name' => 'New Trader', 'email' => 'new@example.test',
            'password' => 'password1', 'password_confirmation' => 'password1', 'disclaimer' => '1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('clients', ['email' => 'new@example.test']);
    }

    public function test_register_with_strong_password_creates_account_and_sends_verification(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'New Trader', 'email' => 'new@example.test',
            'password' => 'Trading@2026', 'password_confirmation' => 'Trading@2026', 'disclaimer' => '1',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('clients', ['email' => 'new@example.test', 'status' => 'active']);
        $this->assertAuthenticated('client');
    }

    public function test_dashboard_requires_active_plan_and_cannot_be_bypassed_with_query_params(): void
    {
        $client = $this->makeClient();

        foreach (['/dashboard', '/dashboard?trial=1', '/dashboard?payment=1', '/dashboard?payment=success'] as $url) {
            $this->actingAs($client, 'client')->get($url)->assertRedirect('/pricing');
        }
    }

    public function test_dashboard_embeds_terminal_with_signed_token(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'trialing');

        $this->actingAs($client, 'client')->get('/dashboard')
            ->assertOk()
            ->assertSee('id="mainScannerIframe"', false)
            ->assertSee('https://terminal.test/?token=', false)
            ->assertSee('Free trial');
    }

    public function test_dashboard_sends_refreshed_terminal_tokens_only_to_terminal_origin(): void
    {
        $client = $this->makeClient(['is_vip' => true]);

        $this->actingAs($client, 'client')->get('/dashboard')
            ->assertOk()
            ->assertSee('"https:\/\/terminal.test"', false)   // targetOrigin của postMessage
            ->assertSee('phv:terminal-token', false);
    }

    public function test_terminal_token_endpoint_issues_fresh_single_use_tokens(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'active');

        $a = $this->actingAs($client, 'client')->getJson('/terminal/token')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->json();
        $b = $this->actingAs($client, 'client')->getJson('/terminal/token')->json();

        $this->assertNotSame($a['token'], $b['token']);
        $payload = json_decode(base64_decode(strtr(explode('.', $a['token'])[1], '-_', '+/')), true);
        $this->assertSame((string) $client->id, $payload['sub']);
        $this->assertSame('options-terminal', $payload['aud']);
    }

    public function test_terminal_token_endpoint_refuses_customers_who_lost_access(): void
    {
        $this->getJson('/terminal/token')->assertUnauthorized();

        $noPlan = $this->makeClient();
        $this->actingAs($noPlan, 'client')->get('/terminal/token')->assertRedirect(route('client.pricing'));

        $banned = $this->makeClient(['is_vip' => true, 'status' => 'denied']);
        $res = $this->actingAs($banned, 'client')->get('/terminal/token');
        $this->assertTrue($res->isRedirect(), 'suspended customer gets no token');
        $this->assertArrayNotHasKey('token', (array) json_decode($res->getContent(), true));
    }

    public function test_dashboard_shows_maintenance_while_terminal_server_is_unreachable(): void
    {
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory);
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('SSL connect error'));
        $client = $this->makeClient(['is_vip' => true]);

        $this->actingAs($client, 'client')->get('/dashboard')
            ->assertOk()
            ->assertSee('temporarily unavailable')
            ->assertDontSee('id="mainScannerIframe"', false);
    }

    public function test_dashboard_waits_until_terminal_allows_embedding_from_website(): void
    {
        $client = $this->makeClient(['is_vip' => true]);
        $fake = function ($response) {
            \Illuminate\Support\Facades\Cache::flush();
            \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory);
            \Illuminate\Support\Facades\Http::fake(['terminal.test/*' => $response]);
        };

        // Đang cài dở: sai host (421) hoặc frame-ancestors chưa có domain website -> vẫn bảo trì
        $fake(\Illuminate\Support\Facades\Http::response('', 421));
        $this->actingAs($client, 'client')->get('/dashboard')->assertDontSee('id="mainScannerIframe"', false);
        $fake(\Illuminate\Support\Facades\Http::response('', 401, ['Content-Security-Policy' => "default-src 'self'; frame-ancestors 'self' https://app.example.com"]));
        $this->actingAs($client, 'client')->get('/dashboard')->assertDontSee('id="mainScannerIframe"', false);

        // Làm xong: 401 khi chưa có token + cho phép website nhúng -> hiện terminal
        $fake(\Illuminate\Support\Facades\Http::response('', 401, ['Content-Security-Policy' => "frame-ancestors 'self' ".config('app.url')]));
        $this->actingAs($client, 'client')->get('/dashboard')->assertSee('id="mainScannerIframe"', false);
    }

    public function test_dashboard_shows_maintenance_instead_of_500_when_terminal_secret_missing(): void
    {
        config(['services.terminal.secret' => null]);
        $client = $this->makeClient(['is_vip' => true]);

        $this->actingAs($client, 'client')->get('/dashboard')
            ->assertOk()
            ->assertSee('temporarily unavailable');
    }

    public function test_reclicking_verification_link_with_active_plan_goes_to_terminal(): void
    {
        $client = $this->makeClient();
        $this->giveSubscription($client, 'trialing');
        $link = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $client->id, 'hash' => sha1($client->email),
        ]);

        $this->actingAs($client, 'client')->get($link)->assertRedirect('/dashboard');
    }
}
