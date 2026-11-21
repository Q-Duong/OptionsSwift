<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        // Khu vực admin (và công cụ xoá cache) -> trang đăng nhập admin; còn lại -> đăng nhập khách
        return $request->is('admin', 'admin/*', 'clear-cache', 'clear/*')
            ? route('admin.login')
            : route('login');
    }
}
