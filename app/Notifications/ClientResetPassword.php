<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email đặt lại mật khẩu cho khách hàng (guard client), giao diện giống email xác thực.
 */
class ClientResetPassword extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('🔑 Reset your PhoHoaViet password'))
            ->view('emails.reset_password', [
                'user' => $notifiable,
                'resetUrl' => $url,
                'expireMinutes' => config('auth.passwords.clients.expire', 60),
            ]);
    }
}
