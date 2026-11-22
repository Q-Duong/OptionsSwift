<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class Client extends Authenticatable implements MustVerifyEmail
{
    use Billable;
    use Notifiable;

    protected $guard = 'client';

    protected $fillable = [
        'name', 'email', 'password', 'stripe_id', 'pm_type', 'pm_last_four', 'trial_ends_at', 'status',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_vip' => 'boolean',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Email quên mật khẩu dùng giao diện riêng của PhoHoaViet
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ClientResetPassword($token));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Khách được phép XOÁ hẳn: chưa từng dính tới tiền (không stripe_id, không gói, không hoá đơn) và không phải VIP.
     * Khách đã từng trả tiền chỉ được khoá, để giữ lịch sử thanh toán.
     */
    public function scopeDeletable($query)
    {
        return $query->whereNull('stripe_id')
            ->where(fn ($q) => $q->where('is_vip', false)->orWhereNull('is_vip'))
            ->whereDoesntHave('subscriptions')
            ->whereDoesntHave('orders');
    }

    // Tài khoản rác: thuộc nhóm xoá được + chưa xác thực email + đăng ký quá $days ngày
    public function scopeJunk($query, int $days = 7)
    {
        return $query->deletable()
            ->whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays($days));
    }

    public function isDeletable(): bool
    {
        return static::deletable()->whereKey($this->getKey())->exists();
    }
}
