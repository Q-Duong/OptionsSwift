<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ClientProfileController extends Controller
{
    public function profile()
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        $orders = Order::where('client_id', $client->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Thẻ đang dùng để thanh toán (loại + 4 số cuối). Ưu tiên cột Cashier, thiếu thì hỏi Stripe.
        $card = null;
        if ($client->pm_last_four) {
            $card = ['brand' => $client->pm_type, 'last4' => $client->pm_last_four];
        } elseif ($client->hasStripeId() && $client->subscription('default')) {
            try {
                $pm = $client->subscription('default')
                    ->asStripeSubscription(['default_payment_method'])
                    ->default_payment_method;
                if ($pm && isset($pm->card)) {
                    $card = ['brand' => $pm->card->brand, 'last4' => $pm->card->last4];
                }
            } catch (\Throwable $e) {
                // Bỏ qua nếu lỗi API, trang vẫn hiển thị
            }
        }

        return view('pages.client.profile.index', compact('client', 'orders', 'card'));
    }

    // Sửa tên hiển thị (đồng bộ sang Stripe để tên trên hoá đơn đúng)
    public function updateProfile(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
        ]);

        $client->forceFill(['name' => trim($data['name'])])->save();

        if ($client->hasStripeId()) {
            try {
                $client->updateStripeCustomer(['name' => $client->name]);
            } catch (\Throwable $e) {
                Log::warning('Không đồng bộ được tên sang Stripe: ' . $e->getMessage());
            }
        }

        return redirect()->route('client.profile')->with('success', __('Your name has been updated.'));
    }

    // Đổi mật khẩu khi đang đăng nhập (phải nhập đúng mật khẩu hiện tại)
    public function updatePassword(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'password.different' => __('Your new password must be different from your current password.'),
        ]);

        if (!Hash::check($request->input('current_password'), $client->password)) {
            return back()->withErrors(['current_password' => __('Your current password is incorrect.')], 'password');
        }

        $client->forceFill([
            'password' => Hash::make($request->input('password')),
            'remember_token' => Str::random(60), // đăng xuất các phiên "ghi nhớ" ở thiết bị khác
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('client.profile')->with('success', __('Your password has been changed.'));
    }
}
