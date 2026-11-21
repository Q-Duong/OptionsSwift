<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lịch sử thanh toán / hóa đơn của khách
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique(); // mã đơn hoặc mã invoice Stripe (in_...)
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('plan_type');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending'); // pending | paid | completed ...
            $table->string('payment_method')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
