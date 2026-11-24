<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Tạo token ký (JWT HS256) cho phép khách mở terminal ở server ngoài (TERMINAL_URL).
 *
 * Luồng: dashboard (đã qua middleware client.approved) -> iframe TERMINAL_URL?token=...
 * Server terminal kiểm tra chữ ký bằng TERMINAL_SHARED_SECRET + hạn exp, rồi tự tạo cookie phiên riêng.
 * Chi tiết phía server terminal: docs/terminal-integration.md
 */
class TerminalToken
{
    public static function make(Client $client): string
    {
        $secret = (string) config('services.terminal.secret');
        if (strlen($secret) < 32) {
            throw new RuntimeException('TERMINAL_SHARED_SECRET chưa cấu hình hoặc quá ngắn (tối thiểu 32 ký tự).');
        }

        $now = time();
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = [
            'iss' => config('app.url'),
            'aud' => 'options-terminal',
            'sub' => (string) $client->getKey(),
            'iat' => $now,
            'exp' => $now + (int) config('services.terminal.token_ttl', 120),
            'jti' => (string) Str::uuid(), // mã dùng 1 lần, server terminal nên chặn dùng lại
        ];

        $segments = [
            self::base64Url(json_encode($header)),
            self::base64Url(json_encode($payload)),
        ];
        $segments[] = self::base64Url(hash_hmac('sha256', implode('.', $segments), $secret, true));

        return implode('.', $segments);
    }

    // URL đầy đủ để nhúng vào iframe ở dashboard
    public static function iframeUrl(Client $client): string
    {
        $base = rtrim((string) config('services.terminal.url'), '/').'/';

        return $base.'?'.http_build_query(['token' => self::make($client)]);
    }

    /**
     * Server terminal đã sẵn sàng cho website nhúng chưa:
     *  - trả lời qua HTTPS với mã 2xx / 3xx / 401 / 403 (chưa có token thì 401 là đúng spec);
     *  - nếu có header CSP frame-ancestors thì phải cho phép domain website (APP_URL), không thì trình duyệt chặn iframe.
     * Lỗi kết nối / SSL / timeout / mã khác (vd 421, 5xx) -> false: dashboard hiện bảo trì thay vì khung iframe lỗi.
     * Nhờ vậy có thể đặt TERMINAL_SHARED_SECRET trước; khi bên terminal xong, dashboard tự hiện terminal.
     * Kết quả lưu cache 60 giây để không gọi sang terminal ở mỗi lượt xem trang.
     */
    public static function isReachable(): bool
    {
        $url = rtrim((string) config('services.terminal.url'), '/').'/';

        return (bool) \Illuminate\Support\Facades\Cache::remember('terminal_reachable:'.md5($url), 60, function () use ($url) {
            try {
                $res = \Illuminate\Support\Facades\Http::timeout(3)->connectTimeout(3)->withoutRedirecting()->head($url);
                $status = $res->status();
                if (! ($status < 400 || in_array($status, [401, 403], true))) {
                    return 0;
                }

                $csp = (string) $res->header('Content-Security-Policy');
                if (preg_match('/frame-ancestors([^;]*)/i', $csp, $m)) {
                    $site = rtrim((string) config('app.url'), '/');

                    return str_contains($m[1], $site) || str_contains($m[1], '*') ? 1 : 0;
                }

                return 1;
            } catch (\Throwable $e) {
                return 0;
            }
        });
    }

    // Origin của server terminal (scheme://host[:port]) — dùng làm targetOrigin cho postMessage
    public static function origin(): string
    {
        $parts = parse_url((string) config('services.terminal.url'));
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');

        return isset($parts['port']) ? $origin.':'.$parts['port'] : $origin;
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
