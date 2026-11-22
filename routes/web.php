<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\UserAuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\ClientAuthController;
use App\Http\Controllers\Auth\ClientPasswordController;
use App\Http\Controllers\Client\ClientProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\Client\SubscriptionController;
use App\Http\Controllers\Client\StripeWebhookController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//-------------------------------------------- Frontend --------------------------------------------

// SEO
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Route nhận tín hiệu thanh toán tự động (Webhook)
Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook']);

// ==========================================
// KHU VỰC 1: CLIENT (KHÁCH HÀNG)
// ==========================================
// Trang công khai: 2 bản ngôn ngữ. English ở gốc (/about), Tiếng Việt có tiền tố (/vi/about, route "vi.about").
// Trong view dùng lroute('about') để tự chọn đúng bản theo ngôn ngữ hiện tại.
$publicPages = function () {
    Route::get('/', [HomeController::class, 'index'])->name('home.index');
    Route::view('/about', 'pages.client.about')->name('about');
    Route::view('/contact', 'pages.client.contact')->name('contact');
    Route::view('/terms', 'pages.client.terms')->name('terms');
    Route::view('/privacy', 'pages.client.privacy')->name('privacy');
    Route::view('/refund-policy', 'pages.client.refund')->name('refund');
};
Route::group([], $publicPages);
Route::prefix('vi')->name('vi.')->group($publicPages);

// 1.1 Khách vãng lai (Guest)
Route::middleware('guest:client')->group(function () {
    Route::get('/login', [ClientAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [ClientAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::get('/register', [ClientAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [ClientAuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');

    // Quên mật khẩu (khách hàng)
    Route::get('/forgot-password', [ClientPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [ClientPasswordController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [ClientPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ClientPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// 1.2 Khách đã đăng nhập (Được phép xem giá & Mua hàng, chưa cần duyệt)
// =================================================================
// LỚP 1: VÒNG NGOÀI (BẮT BUỘC ĐĂNG NHẬP + TÀI KHOẢN KHÔNG BỊ KHÓA)
// =================================================================
Route::middleware(['auth:client', 'client.banned'])->group(function () {
    // --- KHU VỰC XÁC THỰC EMAIL ---
    Route::prefix('email')->group(function () {
        //Trang thông báo yêu cầu kiểm tra email
        Route::get('/verify', function () {
            return view('pages.client.auth.verify');
        })->name('verification.notice');

        Route::get('/verify/{id}/{hash}', function (\Illuminate\Http\Request $request, $id, $hash) {
            $client = \App\Models\Client::findOrFail($id);

            // Kiểm tra xem link có hợp lệ không (chống fake link)
            if (! hash_equals((string) $hash, sha1($client->getEmailForVerification()))) {
                abort(403, __('The verification link is invalid or has expired.'));
            }

            // Nếu đã xác thực rồi thì cho qua luôn
            // Đã xác thực rồi (bấm lại link cũ): đã có quyền thì vào terminal, chưa thì sang thanh toán
            if ($client->hasVerifiedEmail()) {
                return ($client->is_vip || $client->subscribed('default'))
                    ? redirect()->route('dashboard')
                    : redirect()->route('client.checkout');
            }

            // Đánh dấu thành công và bắn Event
            $client->markEmailAsVerified();
            event(new \Illuminate\Auth\Events\Verified($client));

            // Xác nhận xong đẩy thẳng sang trang thanh toán
            return redirect()->route('client.checkout')->with('success', __('Email has been verified! Please proceed with payment.'));
        })->middleware('signed')->name('verification.verify');

        //Nút bấm gửi lại email (nếu khách không nhận được)
        Route::post('/verification-notification', function (\Illuminate\Http\Request $request) {
            $request->user('client')->sendEmailVerificationNotification();
            return back()->with('success', __('Email verification link has been sent. Please check your inbox.'));
        })->middleware('throttle:6,1')->name('verification.send');
    });

    // --- KHU VỰC TỰ DO (Khách chưa check mail / chưa có gói vẫn vào được) ---
    Route::get('/pricing', [SubscriptionController::class, 'pricing'])->name('client.pricing');
    Route::get('/profile', [ClientProfileController::class, 'profile'])->name('client.profile');
    Route::post('/profile/update', [ClientProfileController::class, 'updateProfile'])->name('client.profile.update');
    Route::post('/profile/password', [ClientProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('client.profile.password');
    Route::post('/profile/cancel-subscription', [SubscriptionController::class, 'cancel'])->name('client.subscription.cancel');
    Route::post('/subscription/resume', [SubscriptionController::class, 'resume'])->name('client.subscription.resume');
    // Đổi gói khi đang có gói: xem trước số tiền -> xác nhận -> POST
    Route::get('/subscription/preview', [SubscriptionController::class, 'previewChange'])->name('client.subscription.preview');
    Route::post('/subscription/change', [SubscriptionController::class, 'change'])->name('client.subscription.change');
    Route::post('/subscription/cancel-change', [SubscriptionController::class, 'cancelChange'])->name('client.subscription.cancel_change');
    Route::get('/billing-portal', [SubscriptionController::class, 'billingPortal'])->name('client.billing_portal');
    // Stripe Checkout trả về: xác minh session_id với Stripe rồi đồng bộ gói
    Route::get('/checkout/success', [SubscriptionController::class, 'checkoutSuccess'])->name('client.checkout.success');
    Route::post('/logout', [ClientAuthController::class, 'logout'])->name('logout');

    // --- KHU VỰC CHỜ MUA HÀNG (Bắt buộc phải Check Email xong mới được quẹt thẻ) ---
    Route::get('/checkout', [SubscriptionController::class, 'checkout'])->middleware('client.verified')->name('client.checkout');

    // =================================================================
    // LỚP 2: VÒNG TRONG - KHÁCH VIP (CÒN HẠN SỬ DỤNG / ĐANG DÙNG THỬ)
    // =================================================================
    Route::middleware(['client.approved'])->group(function () {
        Route::get('/dashboard', [ClientAuthController::class, 'dashboard'])->name('dashboard');
        // Token mới cho iframe terminal (dashboard gọi định kỳ để gia hạn phiên bên terminal)
        Route::get('/terminal/token', [ClientAuthController::class, 'terminalToken'])->middleware('throttle:20,1')->name('terminal.token');
    });
});


// ==========================================
// KHU VỰC 2: ADMIN (QUẢN TRỊ VIÊN)
// ==========================================
Route::prefix('admin')->name('admin.')->group(function () {

    // 2.1 Khách vãng lai cố vào Admin
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [UserAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [UserAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    });

    // 2.2 Đã đăng nhập Admin (Tuyệt mật)
    Route::middleware('auth:web')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        // Khách hàng
        Route::prefix('clients')->name('clients.')->group(function () {
            Route::get('/all', [AdminController::class, 'clients'])->name('index');
            Route::get('/export', [AdminController::class, 'exportClients'])->name('export');
            Route::get('/{id}', [AdminController::class, 'showClient'])->whereNumber('id')->name('show');
            Route::post('/{id}/toggle-ban', [AdminController::class, 'toggleBan'])->whereNumber('id')->name('toggle_ban');
            Route::post('/{id}/toggle-vip', [AdminController::class, 'toggleVip'])->whereNumber('id')->name('toggle_vip');
            Route::post('/{id}/resend-verification', [AdminController::class, 'resendVerification'])->whereNumber('id')->name('resend_verification');
            Route::delete('/{id}', [AdminController::class, 'destroyClient'])->whereNumber('id')->name('destroy');
            Route::post('/purge-junk', [AdminController::class, 'purgeJunkClients'])->name('purge_junk');
        });

        // Thanh toán
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');

        Route::post('/logout', [UserAuthController::class, 'logout'])->name('logout');
    });
});



// Công cụ xoá cache (dùng trên Hostinger khi không có SSH) — CHỈ admin đã đăng nhập (/admin/login)
Route::middleware('auth:web')->group(function () {
    Route::get('/clear-cache', function () {
        Artisan::call('optimize:clear');
        echo ('View clear succcess');
        Artisan::call('route:clear');
        echo ('route clear is available for configuration ');
    });

    Route::prefix('clear')->group(function () {
        Route::get('route', [ConfigController::class, 'clearRoute']);
        Route::get('cache', [ConfigController::class, 'clearCache']);
    });
});
