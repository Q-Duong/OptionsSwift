<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Support\AdminStats;
use App\Support\ClientBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Trang quản trị (guard web). Giao diện admin luôn tiếng Việt.
 */
class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            App::setLocale('vi');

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
        ]);
    }

    public function exportClients(Request $request): StreamedResponse
    {
        $rows = $this->filteredClients($request->query('filter'), trim((string) $request->query('q')));

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt
            fputcsv($out, ['ID', 'Họ tên', 'Email', 'Email đã xác thực', 'Ngày đăng ký', 'Trạng thái gói', 'Gói', 'Hạn', 'Tài khoản', 'Tổng đã trả (USD)']);
            foreach ($rows as $r) {
                $c = $r['client'];
                fputcsv($out, [
                    $c->id, $c->name, $c->email, $c->email_verified_at ? 'Có' : 'Chưa',
                    $c->created_at?->format('Y-m-d'), $r['label'], $r['plan']['name'] ?? '',
                    $r['until']?->format('Y-m-d') ?? '', $c->status === 'denied' ? 'Bị khoá' : 'Hoạt động',
                    number_format((float) $r['paid'], 2, '.', ''),
                ]);
            }
            fclose($out);
        }, 'khach-hang-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
        ]);
    }

    // Khoá / mở khoá tài khoản (khách bị khoá bị đăng xuất ở request kế tiếp — middleware client.banned)
    public function toggleBan(int $id)
    {
        $client = Client::findOrFail($id);
        $client->forceFill(['status' => $client->status === 'denied' ? 'active' : 'denied'])->save();

        return back()->with('success', $client->status === 'denied'
            ? "Đã khoá tài khoản {$client->email}."
            : "Đã mở khoá tài khoản {$client->email}.");
    }

    // Cấp / bỏ VIP. Cấp VIP cho khách đang có gói Stripe -> huỷ gói Stripe NGAY để không thu tiền nữa.
    public function toggleVip(int $id)
    {
        $client = Client::findOrFail($id);
        $makeVip = !$client->is_vip;

        if ($makeVip && $client->subscribed('default')) {
            try {
                $client->subscription('default')->cancelNow();
                Log::info("Huỷ gói Stripe của {$client->email} vì được cấp VIP.");
            } catch (\Throwable $e) {
                Log::error('Huỷ gói khi cấp VIP lỗi: ' . $e->getMessage());

                return back()->with('error', 'Không huỷ được gói Stripe hiện tại nên chưa cấp VIP. Vui lòng thử lại hoặc huỷ gói trên Stripe trước.');
            }
        }

        $client->forceFill(['is_vip' => $makeVip])->save();

        return back()->with('success', $makeVip
            ? "Đã cấp VIP trọn đời cho {$client->email}."
            : "Đã bỏ VIP của {$client->email}. Khách cần mua gói để tiếp tục dùng terminal.");
    }

    public function resendVerification(int $id)
    {
        $client = Client::findOrFail($id);
        if ($client->hasVerifiedEmail()) {
            return back()->with('warning', 'Email của khách này đã được xác thực.');
        }
        $client->sendEmailVerificationNotification();

        return back()->with('success', "Đã gửi lại email xác thực tới {$client->email}.");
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
                if (!$filter || !array_key_exists($filter, ClientBilling::FILTERS)) {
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
