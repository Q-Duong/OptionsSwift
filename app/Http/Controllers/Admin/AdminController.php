<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Support\AdminStats;
use App\Support\ClientBilling;
use App\Support\PlanChange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Trang quản trị (guard web). Giao diện admin luôn tiếng Anh.
 */
class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            App::setLocale('en');

            return $next($request);
        });
    }

    // ====================== TỔNG QUAN ======================
    public function dashboard()
    {
        return view('pages.admin.dashboard', ['stats' => AdminStats::overview()]);
    }

    // ====================== KHÁCH HÀNG ======================
    public function clients(Request $request)
    {
        $filter = $request->query('filter');
        $search = trim((string) $request->query('q'));

        $rows = $this->filteredClients($filter, $search);
        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => route('admin.clients.index'), 'query' => $request->query()]
        );

        return view('pages.admin.clients.index', [
            'rows' => $paginator,
            'filter' => $filter,
            'search' => $search,
            'filters' => ClientBilling::FILTERS,
            'counts' => $this->filterCounts(),
            'junkCount' => Client::junk(self::JUNK_DAYS)->count(),
            'junkDays' => self::JUNK_DAYS,
        ]);
    }

    // Tài khoản rác: chưa xác thực email, chưa từng trả tiền, đăng ký quá N ngày
    private const JUNK_DAYS = 7;

    public function destroyClient(int $id)
    {
        $client = Client::findOrFail($id);

        if (! $client->isDeletable()) {
            return back()->with('error', 'This customer has payment history, a Stripe account or VIP, so they cannot be deleted. Suspend the account instead.');
        }

        $email = $client->email;
        $this->deleteClients(Client::whereKey($client->getKey()));
        Log::info("Admin xoá khách {$email} (#{$id}).");

        return redirect()->route('admin.clients.index')->with('success', "Deleted {$email}.");
    }

    public function purgeJunkClients()
    {
        $count = $this->deleteClients(Client::junk(self::JUNK_DAYS));
        Log::info("Admin dọn {$count} tài khoản rác.");

        return redirect()->route('admin.clients.index')->with('success', $count
            ? "Deleted {$count} junk account(s)."
            : 'No junk accounts to delete.');
    }

    // Xoá khách + token đặt lại mật khẩu của họ. Chỉ gọi với query đã lọc deletable().
    private function deleteClients($query): int
    {
        $count = 0;
        $query->select('id', 'email')->chunkById(200, function ($clients) use (&$count) {
            \Illuminate\Support\Facades\DB::table('password_resets')->whereIn('email', $clients->pluck('email'))->delete();
            $count += Client::whereIn('id', $clients->pluck('id'))->deletable()->delete();
        });

        return $count;
    }

    public function exportClients(Request $request): StreamedResponse
    {
        $rows = $this->filteredClients($request->query('filter'), trim((string) $request->query('q')));

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng UTF-8 (tên khách có dấu)
            fputcsv($out, ['ID', 'Name', 'Email', 'Email verified', 'Signed up', 'Plan status', 'Plan', 'Until', 'Account', 'Total paid (USD)']);
            foreach ($rows as $r) {
                $c = $r['client'];
                fputcsv($out, [
                    $c->id, $c->name, $c->email, $c->email_verified_at ? 'Yes' : 'No',
                    $c->created_at?->format('Y-m-d'), $r['label'], $r['plan']['name'] ?? '',
                    $r['until']?->format('Y-m-d') ?? '', $c->status === 'denied' ? 'Suspended' : 'Active',
                    number_format((float) $r['paid'], 2, '.', ''),
                ]);
            }
            fclose($out);
        }, 'customers-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function showClient(int $id)
    {
        $client = Client::with(['subscriptions' => fn ($q) => $q->latest()])->findOrFail($id);
        $orders = $client->orders()->latest()->get();

        return view('pages.admin.clients.show', [
            'client' => $client,
            'billing' => ClientBilling::summary($client),
            'orders' => $orders,
            'paid' => $orders->whereIn('status', ['paid', 'completed', 'succeeded'])->sum('amount'),
            'stripeUrl' => ClientBilling::stripeCustomerUrl($client->stripe_id),
            'deletable' => $client->isDeletable(),
        ]);
    }

    // Khoá / mở khoá tài khoản (khách bị khoá bị đăng xuất ở request kế tiếp — middleware client.banned)
    public function toggleBan(int $id)
    {
        $client = Client::findOrFail($id);
        $client->forceFill(['status' => $client->status === 'denied' ? 'active' : 'denied'])->save();

        return back()->with('success', $client->status === 'denied'
            ? "Suspended {$client->email}."
            : "Unsuspended {$client->email}.");
    }

    // Cấp / bỏ VIP. Cấp VIP cho khách đang có gói Stripe -> huỷ gói Stripe NGAY để không thu tiền nữa.
    public function toggleVip(int $id)
    {
        $client = Client::findOrFail($id);
        $makeVip = ! $client->is_vip;

        if ($makeVip && $client->subscribed('default')) {
            try {
                $subscription = $client->subscription('default');
                // Gỡ lịch hạ gói đang chờ (nếu có) trước khi huỷ, giống luồng khách tự huỷ gói
                PlanChange::releaseSchedule($subscription);
                $subscription->cancelNow();
                Log::info("Huỷ gói Stripe của {$client->email} vì được cấp VIP.");
            } catch (\Throwable $e) {
                Log::error('Huỷ gói khi cấp VIP lỗi: '.$e->getMessage());

                return back()->with('error', 'Could not cancel the current Stripe subscription, so VIP was not granted. Please try again or cancel it in Stripe first.');
            }
        }

        $data = ['is_vip' => $makeVip];
        // Cấp VIP thì không còn nợ tiền gói nữa: bỏ trạng thái past_due (giữ nguyên nếu đang bị khoá)
        if ($makeVip && $client->status === 'past_due') {
            $data['status'] = 'active';
        }
        $client->forceFill($data)->save();

        return back()->with('success', $makeVip
            ? "Granted lifetime VIP to {$client->email}."
            : "Removed VIP from {$client->email}. They need to buy a plan to keep using the terminal.");
    }

    public function resendVerification(int $id)
    {
        $client = Client::findOrFail($id);
        if ($client->hasVerifiedEmail()) {
            return back()->with('warning', 'This customer\'s email is already verified.');
        }
        $client->sendEmailVerificationNotification();

        return back()->with('success', "Verification email resent to {$client->email}.");
    }

    // ====================== THANH TOÁN ======================
    public function orders(Request $request)
    {
        $status = $request->query('status');
        $query = Order::with('client')->latest();
        if ($status === 'failed') {
            $query->where('status', 'failed');
        } elseif ($status === 'paid') {
            $query->whereIn('status', ['paid', 'completed', 'succeeded']);
        }

        return view('pages.admin.orders', [
            'orders' => $query->paginate(30)->withQueryString(),
            'status' => $status,
            'chart' => AdminStats::revenueByMonth(12),
        ]);
    }

    // ====================== Hỗ trợ ======================
    private function filteredClients(?string $filter, string $search)
    {
        $query = Client::with('subscriptions')
            ->withSum(['orders as paid' => fn ($q) => $q->whereIn('status', ['paid', 'completed', 'succeeded'])], 'amount')
            ->latest();
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
        }

        return $query->get()
            ->map(fn ($c) => ClientBilling::summary($c) + ['client' => $c, 'paid' => (float) $c->paid])
            ->filter(function ($r) use ($filter) {
                if (! $filter || ! array_key_exists($filter, ClientBilling::FILTERS)) {
                    return true;
                }

                return $filter === 'denied' ? $r['client']->status === 'denied' : $r['key'] === $filter;
            })
            ->values();
    }

    private function filterCounts(): array
    {
        $all = Client::with('subscriptions')->get();
        $keys = $all->map(fn ($c) => ClientBilling::summary($c)['key'])->countBy()->all();
        $keys['denied'] = $all->where('status', 'denied')->count();
        $keys['all'] = $all->count();

        return $keys;
    }
}
