<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Khách hàng (guard `client`) + các cột Stripe của Laravel Cashier
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            // Cashier
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            // Trạng thái tài khoản: active | denied (admin khóa)
            $table->string('status')->nullable();
            // VIP: được dùng mà không cần gói Stripe
            $table->boolean('is_vip')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
