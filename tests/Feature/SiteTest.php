<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Trang công khai, SEO, khu vực admin */
class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_with_brand_and_seo(): void
    {
        foreach (['/', '/about', '/contact', '/terms', '/privacy', '/refund-policy', '/login', '/register', '/forgot-password'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('PhoHoaViet', $html, $url);
            $this->assertStringNotContainsStringIgnoringCase('options swift', $html, $url);
            $this->assertSame(1, substr_count($html, '<title>'), "$url: one title");
            $this->assertStringContainsString('rel="canonical"', $html, $url);
        }
    }

    public function test_private_pages_are_noindex(): void
    {
        $this->get('/login')->assertSee('noindex, follow', false);

        $client = $this->makeClient(['is_vip' => true]);
        foreach (['/dashboard', '/pricing', '/profile'] as $url) {
            $this->actingAs($client, 'client')->get($url)->assertOk()->assertSee('noindex, nofollow', false);
        }
    }

    public function test_robots_and_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap:');

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($sitemap), 'sitemap must be valid XML');
        foreach (['/about', '/privacy', '/refund-policy', '/terms'] as $path) {
            $this->assertStringContainsString($path . '</loc>', $sitemap);
        }
    }

    public function test_cache_tools_are_admin_only(): void
    {
        foreach (['/clear-cache', '/clear/cache', '/clear/route'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make('Admin#2026')]);
        $this->actingAs($admin, 'web')->get('/clear/route')->assertOk();
    }

    public function test_removed_pages_are_gone(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make('Admin#2026')]);
        $this->actingAs($admin, 'web')->get('/admin/clients/pending')->assertNotFound();
        $this->actingAs($admin, 'web')->get('/admin/clients/all')->assertOk();
    }
}
