<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dọn bảng settings cũ trên các DB đã có sẵn (chức năng admin sửa HTML widget đã bị gỡ).
// DB tạo mới từ đầu không có bảng này nên lệnh dưới không làm gì.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('settings');
    }

    public function down(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });
    }
};
