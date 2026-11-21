<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\Plans;
use App\Support\PlanChange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Exceptions\IncompletePayment;

/**
 * Luồng thanh toán:
 * - Mua mới / dùng thử: GET /checkout -> Stripe Checkout -> /checkout/success?session_id=... (xác minh với Stripe rồi đồng bộ gói)
 * - Đổi gói (đang có gói): POST /subscription/change
 *     + Nâng gói: trừ tiền ngay, có tính tiền thừa của kỳ cũ (proration). Đang dùng thử thì chỉ đổi gói, chưa trừ tiền.
 *     + Hạ gói: hẹn đổi vào cuối kỳ hiện tại (Stripe Subscription Schedule), không trừ / hoàn tiền.
 */
class SubscriptionController extends Controller
{
    public function pricing()
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $plans = Plans::all();
        $features = Plans::features();

        $subscription = $client->subscribed('default') ? $client->subscription('default') : null;
        $currentPlanId = $subscription?->stripe_price;
        $pendingChange = $subscription ? PlanChange::pending($subscription) : null;
        $canStartTrial = Plans::canStartTrial($client);

        return view('pages.client.pricing', compact('plans', 'features', 'currentPlanId', 'pendingChange', 'canStartTrial'));
    }

    // Mua mới (chưa có gói hoặc gói đã hết hạn) hoặc bắt đầu dùng thử
    public function checkout(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        // VIP không cần mua gói -> vào thẳng terminal
        if ($client->is_vip) {
            return redirect()->route('dashboard');
        }

        $planId = $request->query('plan_type') ?: session()->pull('pending_plan_type');

        // Đang có gói (kể cả đang dùng thử):
        // - không chọn gói (vd đi từ link xác thực email / nút dùng thử) -> vào thẳng terminal
        // - có chọn gói -> sang Pricing để đổi gói (có bước xác nhận), không mua chồng gói mới
        if ($client->subscribed('default')) {
            if (!$planId) {
                return redirect()->route('dashboard');
            }

            return redirect()->route('client.pricing')
                ->with('warning', __('You already have an active plan. Choose a plan below to change it.'));
        }

        $successUrl = route('client.checkout.success') . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('client.pricing');

        if ($planId) {
            // Chỉ cho phép đúng các gói đang bán
            if (!Plans::isAllowed($planId)) {
                return redirect()->route('client.pricing')->with('error', __('Invalid plan selected.'));
            }

            return $client->newSubscription('default', $planId)
                ->checkout([
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                ]);
        }

        // Không chọn gói -> dùng thử (STRIPE_TRIAL_DAYS ngày, bắt nhập thẻ, hết hạn tự trừ gói tháng), chỉ cho khách chưa từng có gói
        $trialPriceId = Plans::trialPriceId();
        if (!$trialPriceId || !Plans::canStartTrial($client)) {
            return redirect()->route('client.pricing')
                ->with('warning', __('The free trial is only available for new accounts. Please choose a plan to continue.'));
        }

        return $client->newSubscription('default', $trialPriceId)
            ->trialDays(Plans::trialDays())
            ->checkout([
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);
    }

    // Stripe Checkout trả về đây: tự hỏi lại Stripe xem phiên thanh toán đã xong chưa rồi đồng bộ gói ngay
    // (không phụ thuộc webhook về nhanh hay chậm, và không tin tham số tự gõ trên URL)
    public function checkoutSuccess(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $sessionId = (string) $request->query('session_id');

        if (!str_starts_with($sessionId, 'cs_')) {
            return redirect()->route('client.pricing');
        }

        try {
            $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId, ['expand' => ['subscription']]);
        } catch (\Throwable $e) {
            Log::warning('Checkout success: không lấy được session ' . $sessionId . ': ' . $e->getMessage());
            return redirect()->route('client.pricing')->with('error', __('We could not verify your payment. Please contact support if you were charged.'));
        }

        // Phiên thanh toán phải thuộc đúng khách đang đăng nhập
        if (!$client->stripe_id || $session->customer !== $client->stripe_id) {
            abort(403);
        }

        $paid = $session->status === 'complete'
            && in_array($session->payment_status, ['paid', 'no_payment_required'], true);

        if ($paid && $session->subscription) {
            app(StripeWebhookController::class)->syncSubscription($session->subscription->toArray());

            return redirect()->route('dashboard')->with('success', __('Payment confirmed! Welcome to PhoHoaViet.'));
        }

        return redirect()->route('client.pricing')
            ->with('warning', __('Your payment is still being processed. Please refresh this page in a moment.'));
    }

    // Xem trước số tiền khi đổi gói (cho hộp xác nhận ở trang Pricing)
    public function previewChange(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $planId = (string) $request->query('plan_type');
        $subscription = $client->subscription('default');

        if (!$client->subscribed('default') || !Plans::isAllowed($planId) || $subscription->stripe_price === $planId) {
            return response()->json(['error' => __('Invalid plan change.')], 422);
        }

        $type = PlanChange::type($subscription, $planId);
        $newPlan = Plans::find($planId);

        if ($type === PlanChange::TRIAL_SWITCH) {
            return response()->json([
                'type' => $type,
                'message' => __('Switch to :plan. No charge today — your first payment of :price will be taken when your free trial ends on :date.', [
                    'plan' => $newPlan['name'], 'price' => $newPlan['price'], 'date' => fmt_date($subscription->trial_ends_at),
                ]),
            ]);
        }

        if ($type === PlanChange::DOWNGRADE) {
            $date = PlanChange::currentPeriodEnd($subscription);

            return response()->json([
                'type' => $type,
                'message' => __('Your plan will change to :plan (:price) on :date. No charge today and you keep your current plan until then.', [
                    'plan' => $newPlan['name'], 'price' => $newPlan['price'], 'date' => $date ? fmt_date($date) : __('your next renewal date'),
                ]),
            ]);
        }

        try {
            $invoice = $subscription->alwaysInvoice()->previewInvoice($planId);
            $amount = $invoice ? $invoice->total() : null;
        } catch (\Throwable $e) {
            Log::warning('Preview đổi gói lỗi: ' . $e->getMessage());
            $amount = null;
        }

        return response()->json([
            'type' => $type,
            'message' => $amount
                ? __('Upgrade to :plan now. You will be charged :amount today (credit for the unused time of your current plan is already deducted). Your new billing period starts today.', ['plan' => $newPlan['name'], 'amount' => $amount])
                : __('Upgrade to :plan now. You will be charged today, with credit for the unused time of your current plan deducted.', ['plan' => $newPlan['name']]),
        ]);
    }

    // Đổi gói cho khách đang có gói (POST, có CSRF, đã xác nhận ở hộp thoại)
    public function change(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $planId = (string) $request->input('plan_type');

        if ($client->is_vip) {
            return redirect()->route('client.pricing');
        }
        if (!$client->subscribed('default')) {
            return redirect()->route('client.checkout', ['plan_type' => $planId]);
        }
        if (!Plans::isAllowed($planId)) {
            return redirect()->route('client.pricing')->with('error', __('Invalid plan selected.'));
        }

        $subscription = $client->subscription('default');
        if ($subscription->stripe_price === $planId) {
            // Chọn lại đúng gói đang dùng = hủy lịch hạ gói (nếu có)
            PlanChange::releaseSchedule($subscription);
            return redirect()->route('client.pricing')->with('warning', __('You are already using this plan.'));
        }

        $newPlan = Plans::find($planId);
        $type = PlanChange::type($subscription, $planId);

        try {
            PlanChange::releaseSchedule($subscription);

            if ($type === PlanChange::DOWNGRADE) {
                PlanChange::scheduleAtPeriodEnd($subscription, $planId);
                $date = PlanChange::currentPeriodEnd($subscription);

                return redirect()->route('client.pricing')->with('success', __('Your plan will change to :plan on :date.', [
                    'plan' => $newPlan['name'], 'date' => $date ? fmt_date($date) : __('your next renewal date'),
                ]));
            }

            if ($type === PlanChange::TRIAL_SWITCH) {
                // Đang dùng thử: chỉ đổi gói, giữ nguyên ngày hết dùng thử, chưa trừ tiền
                $subscription->noProrate()->swap($planId);

                return redirect()->route('client.pricing')->with('success',
                    __('Your plan has been switched to :plan. Billing starts when your free trial ends.', ['plan' => $newPlan['name']]));
            }

            // Nâng gói: trừ tiền ngay, có trừ phần chưa dùng của gói cũ
            $subscription->swapAndInvoice($planId);

            return redirect()->route('client.pricing')->with('success',
                __('Upgraded to :plan! Your billing history will be updated shortly.', ['plan' => $newPlan['name']]));
        } catch (IncompletePayment $e) {
            // Thẻ cần xác thực 3D Secure
            return redirect()->route('cashier.payment', [$e->payment->id, 'redirect' => route('client.pricing')]);
        } catch (\Throwable $e) {
            Log::error('Đổi gói lỗi: ' . $e->getMessage());

            return redirect()->route('client.pricing')
                ->with('error', __('Transaction failed. Please check your payment card or balance again.'));
        }
    }

    // Hủy lịch hạ gói đã hẹn
    public function cancelChange()
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        if ($client->subscribed('default')) {
            PlanChange::releaseSchedule($client->subscription('default'));
        }

        return redirect()->route('client.pricing')->with('success', __('The scheduled plan change has been canceled.'));
    }

    // Cổng Stripe để khách tự đổi thẻ / xem hóa đơn
    public function billingPortal()
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();

        if (!$client->stripe_id) {
            return redirect()->route('client.pricing');
        }

        return $client->redirectToBillingPortal(route('client.profile'));
    }

    public function cancel(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $subscription = $client->subscription('default');

        // Kiểm tra xem khách có gói đang Active không và chưa bấm hủy trước đó
        if ($subscription && $subscription->active() && !$subscription->canceled()) {
            // Gói đang có lịch hạ gói thì phải gỡ lịch trước, Stripe mới cho hủy
            PlanChange::releaseSchedule($subscription);

            // Dừng gia hạn, nhưng cho dùng nốt đến cuối kỳ
            $subscription->cancel();

            return back()->with('success', __('Your subscription has been canceled. You can still access your Pro features until the end of your billing period.'));
        }

        return back()->with('error', __('No active subscription found to cancel.'));
    }

    public function resume(Request $request)
    {
        /** @var \App\Models\Client $client */
        $client = Auth::guard('client')->user();
        $subscription = $client->subscription('default');

        if ($subscription && $subscription->canceled() && $subscription->onGracePeriod()) {
            $subscription->resume();

            return redirect()->back()->with('success', __('Great! Your subscription has been resumed successfully.'));
        }

        return redirect()->back()->with('error', __('Unable to resume subscription at this time.'));
    }
}
