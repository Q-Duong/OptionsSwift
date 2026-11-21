<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Carbon\Carbon;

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
            if (!$client->is_vip && !$client->subscribed('default')) {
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

        if (!empty($validated['plan_type'])) {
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
            $terminalUrl = \App\Services\TerminalToken::iframeUrl($user);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Không tạo được link terminal: ' . $e->getMessage());
            $terminalUrl = null;
        }

        return view('pages.client.dashboard.index', compact('user', 'terminalUrl'));
    }
}
