<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

/**
 * Chọn ngôn ngữ cho mỗi request (English mặc định, Tiếng Việt tuỳ chọn).
 * Thứ tự ưu tiên:
 *   1. ?lang=en|vi (nút chuyển ngôn ngữ) -> theo tham số, ghi nhớ vào cookie
 *   2. URL bắt đầu bằng /vi              -> vi (trang công khai bản tiếng Việt)
 *   3. cookie "locale" đã ghi nhớ
 *   4. en
 * Trang công khai có 2 URL: English (/about) và tiếng Việt (/vi/about, route name "vi.about").
 */
class SetLocale
{
    public const SUPPORTED = ['en', 'vi'];
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $routeName = $route?->getName();
        $query = $request->query('lang');
        $query = in_array($query, self::SUPPORTED, true) ? $query : null;
        $fromUrl = $request->segment(1) === 'vi';
        $cookie = $request->cookie(self::COOKIE);

        if ($query) {
            $locale = $query;
        } elseif ($fromUrl) {
            $locale = 'vi';
        } else {
            $locale = in_array($cookie, self::SUPPORTED, true) ? $cookie : 'en';
        }

        // Ghi nhớ khi khách chủ động chọn (bấm nút, hoặc mở URL /vi)
        if ($query || ($fromUrl && $cookie !== 'vi')) {
            Cookie::queue(self::COOKIE, $locale, 60 * 24 * 365);
        }

        if ($request->isMethod('GET') && $routeName) {
            // Chỉ lấy tham số thật trên URL (Route::view có thêm 'view', 'status' ẩn — không được đưa vào link)
            $params = array_intersect_key($route->parameters(), array_flip($route->parameterNames()));

            // Đang ở bản /vi mà chọn English -> sang URL English tương ứng
            if ($fromUrl && $locale === 'en' && str_starts_with($routeName, 'vi.')) {
                return redirect()->route(substr($routeName, 3), $params);
            }

            // Đang ở bản English mà ngôn ngữ là vi -> sang URL /vi tương ứng
            if (!$fromUrl && $locale === 'vi' && Route::has('vi.' . $routeName)) {
                return redirect()->route('vi.' . $routeName, $params);
            }
        }

        App::setLocale($locale);
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }
}
