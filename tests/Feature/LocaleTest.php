<?php

namespace Tests\Feature;

use App\Notifications\ClientResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Song ngữ: English mặc định, Tiếng Việt tại /vi/... và theo lựa chọn đã ghi nhớ */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_default(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Start free trial');
    }

    public function test_vietnamese_public_pages_have_own_urls_and_hreflang(): void
    {
        foreach (['/vi' => '/', '/vi/about' => '/about', '/vi/contact' => '/contact', '/vi/terms' => '/terms', '/vi/privacy' => '/privacy', '/vi/refund-policy' => '/refund-policy'] as $vi => $en) {
            $this->get($vi)->assertOk()
                ->assertSee('<html lang="vi">', false)
                ->assertSee('hreflang="en" href="' . url($en === '/' ? '' : $en) . '"', false)
                ->assertSee('hreflang="vi" href="' . url($vi) . '"', false)
                ->assertCookie('locale', 'vi');
        }

        $this->get('/vi')->assertSee('Dùng thử miễn phí')->assertSee('Bảng giá');
        $this->get('/vi/refund-policy')->assertSee('Hoàn tiền')->assertDontSee('Subscription payments are');
    }

    public function test_language_switch_redirects_to_matching_url(): void
    {
        $this->get('/about?lang=vi')->assertRedirect('/vi/about')->assertCookie('locale', 'vi');
        $this->get('/vi/about?lang=en')->assertRedirect('/about')->assertCookie('locale', 'en');
    }

    public function test_remembered_vietnamese_choice_is_applied(): void
    {
        // Trang công khai bản English -> chuyển sang bản /vi
        $this->withCookie('locale', 'vi')->get('/about')->assertRedirect('/vi/about');

        // Trang không có URL riêng (đăng nhập) -> hiện tiếng Việt luôn
        $this->withCookie('locale', 'vi')->get('/login')->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee('Quên mật khẩu?');
    }

    public function test_validation_errors_are_translated(): void
    {
        $this->withCookie('locale', 'vi')->post('/register', [
            'name' => 'A', 'email' => 'sai-email', 'password' => 'yeu', 'password_confirmation' => 'yeu', 'disclaimer' => '1',
        ])->assertSessionHasErrors(['email' => 'Email không đúng định dạng email.']);
    }

    public function test_password_reset_email_uses_vietnamese(): void
    {
        Notification::fake();
        $client = $this->makeClient();

        $this->withCookie('locale', 'vi')->post('/forgot-password', ['email' => $client->email]);

        Notification::assertSentTo($client, ClientResetPassword::class, function ($n) use ($client) {
            $mail = $n->toMail($client);
            $html = view($mail->view, $mail->viewData)->render();

            return str_contains($mail->subject, 'Đặt lại mật khẩu') && str_contains($html, 'Đặt lại mật khẩu của bạn');
        });
    }

    public function test_sitemap_lists_both_languages(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(url('/vi/about') . '</loc>', $xml);
        $this->assertStringContainsString(url('/about') . '</loc>', $xml);
    }
}
