<?php

namespace App\Http\Controllers;

/**
 * robots.txt + sitemap.xml tạo động để luôn dùng đúng domain theo APP_URL.
 * Thêm trang public mới thì thêm route name vào $publicRoutes.
 */
class SeoController extends Controller
{
    // Các trang công khai cho Google index
    private array $publicRoutes = [
        'home.index' => ['priority' => '1.0', 'changefreq' => 'weekly'],
        'about' => ['priority' => '0.8', 'changefreq' => 'monthly'],
        'register' => ['priority' => '0.7', 'changefreq' => 'monthly'],
        'contact' => ['priority' => '0.5', 'changefreq' => 'yearly'],
        'terms' => ['priority' => '0.3', 'changefreq' => 'yearly'],
        'privacy' => ['priority' => '0.3', 'changefreq' => 'yearly'],
        'refund' => ['priority' => '0.3', 'changefreq' => 'yearly'],
    ];

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /pricing',
            'Disallow: /checkout',
            'Disallow: /email/',
            'Disallow: /subscription/',
            'Disallow: /stripe/',
            'Disallow: /clear',
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        // Mỗi trang công khai có 2 bản: English (gốc) và Tiếng Việt (/vi/...)
        foreach ($this->publicRoutes as $name => $meta) {
            foreach ([$name, 'vi.' . $name] as $routeName) {
                if (!\Illuminate\Support\Facades\Route::has($routeName)) {
                    continue;
                }
                $xml .= "  <url>\n";
                $xml .= '    <loc>' . e(route($routeName)) . "</loc>\n";
                $xml .= "    <changefreq>{$meta['changefreq']}</changefreq>\n";
                $xml .= "    <priority>{$meta['priority']}</priority>\n";
                $xml .= "  </url>\n";
            }
        }
        $xml .= '</urlset>' . "\n";

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
