<?php

namespace App\Providers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;
use App\Models\Client;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Hostinger: web root thật là ../public_html (bản copy của public/), không phải OptionsSwift/public.
        // Trỏ public_path() về đó để email nhúng logo, upload... dùng đúng file đang chạy trên web.
        $webRoot = dirname(base_path()) . '/public_html';
        if (is_file($webRoot . '/index.php')) {
            $this->app->usePublicPath($webRoot);
        }

        view()->composer('*',function($view) {
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Production: mọi URL (canonical, sitemap, og:image, link email...) luôn dùng APP_URL (https://phohoaviet.com)
        // dù khách vào bằng www. hay http://
        if ($this->app->environment('production')) {
            $appUrl = rtrim((string) config('app.url'), '/');
            URL::forceRootUrl($appUrl);
            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Quy tắc mật khẩu chung (đăng ký, đặt lại, đổi mật khẩu): >= 8 ký tự, chữ hoa + chữ thường, số, ký tự đặc biệt
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());

        Cashier::useCustomerModel(Client::class);
        try {
            Storage::extend('google', function ($app, $config) {
                $options = [];

                if (!empty($config['teamDriveId'] ?? null)) {
                    $options['teamDriveId'] = $config['teamDriveId'];
                }

                if (!empty($config['sharedFolderId'] ?? null)) {
                    $options['sharedFolderId'] = $config['sharedFolderId'];
                }

                $client = new \Google\Client();
                $client->setClientId($config['clientId']);
                $client->setClientSecret($config['clientSecret']);
                $client->refreshToken($config['refreshToken']);

                $service = new \Google\Service\Drive($client);
                $adapter = new \Masbug\Flysystem\GoogleDriveAdapter($service, $config['folder'] ?? '/', $options);
                $driver = new \League\Flysystem\Filesystem($adapter);

                return new \Illuminate\Filesystem\FilesystemAdapter($driver, $adapter);
            });
        } catch (\Exception $e) {
            // return $e->getMessage();
        }
    }
}
