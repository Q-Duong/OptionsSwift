<?php

namespace Tests\Feature;

use App\Notifications\ClientResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Quên mật khẩu, trang tài khoản, email */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.test'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_full_password_reset_flow(): void
    {
        Notification::fake();
        $client = $this->makeClient([], 'OldPass#123');

        $this->post('/forgot-password', ['email' => $client->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($client, ClientResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        // gửi lại ngay -> bị chặn
        $this->post('/forgot-password', ['email' => $client->email])->assertSessionHasErrors('email');

        $this->get("/reset-password/{$token}?email=" . urlencode($client->email))->assertOk()->assertSee('Choose a new password');

        // mật khẩu yếu bị từ chối
        $this->post('/reset-password', ['token' => $token, 'email' => $client->email, 'password' => 'weakpass', 'password_confirmation' => 'weakpass'])
            ->assertSessionHasErrors('password');

        $this->post('/reset-password', ['token' => $token, 'email' => $client->email, 'password' => 'NewPass#2026', 'password_confirmation' => 'NewPass#2026'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));

        // link chỉ dùng 1 lần
        $this->post('/reset-password', ['token' => $token, 'email' => $client->email, 'password' => 'Again#2026x', 'password_confirmation' => 'Again#2026x'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));
    }

    public function test_emails_embed_logo_and_use_brand(): void
    {
        config(['mail.default' => 'array']);
        $client = $this->makeClient();

        $client->sendPasswordResetNotification('tok');
        $client->notify(new VerifyEmail);

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        foreach ($messages as $sent) {
            $email = $sent->getOriginalMessage();
            $this->assertStringContainsString('PhoHoaViet', $email->getSubject());
            $this->assertStringContainsString('cid:', $email->getHtmlBody(), 'logo must be embedded (CID)');
            $this->assertStringNotContainsString('localhost/assets/images', $email->getHtmlBody());
        }
    }

    public function test_update_name(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client, 'client')->post('/profile/update', ['name' => '  New Name  '])
            ->assertRedirect('/profile');
        $this->assertSame('New Name', $client->fresh()->name);

        $this->actingAs($client, 'client')->post('/profile/update', ['name' => ''])
            ->assertSessionHasErrorsIn('profile', 'name');
    }

    public function test_change_password_rules(): void
    {
        $client = $this->makeClient([], 'OldPass#123');
        $as = fn () => $this->actingAs($client->fresh(), 'client');

        $as()->post('/profile/password', ['current_password' => 'wrong', 'password' => 'NewPass#2026', 'password_confirmation' => 'NewPass#2026'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $as()->post('/profile/password', ['current_password' => 'OldPass#123', 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrorsIn('password', 'password');
        $as()->post('/profile/password', ['current_password' => 'OldPass#123', 'password' => 'OldPass#123', 'password_confirmation' => 'OldPass#123'])
            ->assertSessionHasErrorsIn('password', 'password');

        $as()->post('/profile/password', ['current_password' => 'OldPass#123', 'password' => 'NewPass#2026', 'password_confirmation' => 'NewPass#2026'])
            ->assertRedirect('/profile')->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewPass#2026', $client->fresh()->password));
    }

    public function test_profile_page_shows_account_sections(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client, 'client')->get('/profile')
            ->assertOk()
            ->assertSee('Member since')
            ->assertSee('Payment method')
            ->assertSee('Change password')
            ->assertSee('data-pw-rules="new_password"', false);
    }
}
