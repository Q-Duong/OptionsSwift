<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ClientAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.client.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'disclaimer' => ['accepted'],
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::guard('client')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $client = Auth::guard('client')->user();

            // 1. CHỐT CHẶN DENIED: Vừa đăng nhập thành công là kiểm tra ngay (Giữ nguyên nếu bác có tính năng ban acc)
            if ($client->status === 'denied') {
                Auth::guard('client')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', __('SYSTEM ALERT: Your account has been suspended.'));
            }

            // 2. CHƯA CÓ QUYỀN XEM TERMINAL (không VIP, không có gói đang dùng / dùng thử / chờ hết kỳ) -> trang chọn gói
            if (! $client->is_vip && ! $client->subscribed('default')) {
                return redirect()->route('client.pricing');
            }

            // 3. CÓ QUYỀN -> LUÔN VÀO TERMINAL.
            // Không dùng redirect()->intended(): trang "định vào" lưu từ trước (vd /pricing, /checkout, link xác thực email)
            // sẽ kéo khách đang dùng thử / đã trả tiền sang trang chọn gói thay vì terminal.
            $request->session()->forget('url.intended');

            return redirect()->route('dashboard');
        }

        return back()->withErrors(['email' => __('The provided credentials do not match our records.')])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegisterForm()
    {
        return view('auth.client.register');
    }

    public function register(Request $request)
    {
        // 1. Validate dữ liệu đầu vào
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:clients'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'plan_type' => ['nullable', 'string'], // Chứa mã Price ID từ form (VD: price_123xxx)
            'disclaimer' => ['accepted'],
        ]);

        // 2. Tạo tài khoản cục bộ (Chỉ lưu thông tin định danh)
        $client = Client::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => 'active',
        ]);

        if (! empty($validated['plan_type'])) {
            session(['pending_plan_type' => $validated['plan_type']]);
        }

        // 3. Gửi email xác thực đi ngay lập tức
        event(new Registered($client));

        // 4. Đăng nhập tự động
        Auth::guard('client')->login($client);

        return redirect()->route('verification.notice');
    }

    public function dashboard()
    {
        $user = Auth::guard('client')->user();

        // Thiếu / sai cấu hình terminal (vd chưa đặt TERMINAL_SHARED_SECRET) -> báo lỗi thân thiện thay vì trang 500
        try {
            // Server terminal chưa chạy (chưa có HTTPS...) -> hiện bảo trì, không nhúng iframe trắng
            $terminalUrl = \App\Services\TerminalToken::isReachable() ? \App\Services\TerminalToken::iframeUrl($user) : null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Không tạo được link terminal: '.$e->getMessage());
            $terminalUrl = null;
        }

        $terminalOrigin = \App\Services\TerminalToken::origin();
        $refreshMs = max(60, (int) config('services.terminal.refresh_interval', 300)) * 1000;

        return view('pages.client.dashboard.index', compact('user', 'terminalUrl', 'terminalOrigin', 'refreshMs'));
    }

    /**
     * Cấp token terminal mới (JSON) để dashboard gửi vào iframe qua postMessage, giúp server terminal gia hạn phiên.
     * Route nằm trong client.approved: khách bị khoá / hết gói / đăng xuất sẽ không nhận được token nữa
     * -> phiên bên terminal tự hết hạn sau tối đa 15 phút.
     */
    public function terminalToken()
    {
        try {
            $token = \App\Services\TerminalToken::make(Auth::guard('client')->user());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Không tạo được token terminal: '.$e->getMessage());

            return response()->json(['message' => 'Terminal unavailable'], 503);
        }

        return response()->json([
            'token' => $token,
            'expires_in' => (int) config('services.terminal.token_ttl', 120),
        ])->header('Cache-Control', 'no-store, private');
    }
}
