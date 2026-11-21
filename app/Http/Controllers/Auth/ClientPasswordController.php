<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Quên mật khẩu cho khách hàng (broker 'clients', bảng password_resets).
 * 1. GET  /forgot-password        -> nhập email
 * 2. POST /forgot-password        -> gửi link (luôn báo cùng một câu, không lộ email nào có tài khoản)
 * 3. GET  /reset-password/{token} -> nhập mật khẩu mới
 * 4. POST /reset-password         -> đổi mật khẩu, quay về trang đăng nhập
 */
class ClientPasswordController extends Controller
{
    public function showForgotForm()
    {
        return view('auth.client.forgot_password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::broker('clients')->sendResetLink($request->only('email'));

        // Gửi lại quá nhanh (dưới 60 giây) -> báo chờ
        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => __('Please wait a minute before requesting another reset link.')]);
        }

        // Có tài khoản hay không đều báo giống nhau, tránh bị dò email khách
        return back()->with('status', __('If an account exists for that email, we have sent a password reset link. Please check your inbox and spam folder.'));
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.client.reset_password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $status = Password::broker('clients')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Client $client, string $password) {
                $client->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60), // đăng xuất các phiên "ghi nhớ" cũ
                ])->save();

                event(new PasswordReset($client));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('verified_status', __('Your password has been reset. You can now log in with your new password.'));
        }

        // Token sai / hết hạn / email không khớp
        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __('This password reset link is invalid or has expired. Please request a new one.')]);
    }
}
