<?php

namespace App\Http\Controllers;

use App\Support\Plans;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct() {}

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $plans = Plans::all();
        $features = Plans::features();

        /** @var \App\Models\Client|null $client */
        $client = Auth::guard('client')->user();
        // Chỉ tính gói còn hiệu lực (đang trả phí / dùng thử / đã hủy nhưng chưa hết kỳ)
        $hasSubscription = $client && $client->subscribed('default');
        $currentPlanId = $hasSubscription ? $client->subscription('default')->stripe_price : null;
        $isVip = $client && $client->is_vip;
        $canStartTrial = !$client || Plans::canStartTrial($client);

        return view('pages.client.home', compact('plans', 'features', 'currentPlanId', 'hasSubscription', 'isVip', 'canStartTrial'));
    }
}
