<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    @php
        // ===== SEO: mỗi trang khai báo @section('title'), @section('description'), @section('robots') nếu cần =====
        $siteName = 'PhoHoaViet';
        // @section('x', '...') dạng ngắn đã escape sẵn -> decode lại để {{ }} bên dưới chỉ escape 1 lần
        $section = fn ($name) => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageTitle = $section('title');
        $fullTitle = $pageTitle !== '' ? "{$pageTitle} | {$siteName}" : "{$siteName} | " . __('Real-Time Institutional Options Flow');
        $metaDescription = $section('description') ?: __('PhoHoaViet delivers real-time institutional options flow, live option scanners, gamma levels, block alerts and GEX analysis to help traders make confident, data-driven decisions.');
        $robots = $section('robots') ?: 'index, follow';
        $canonical = url()->current();
        // Bản ngôn ngữ còn lại của trang công khai (cho hreflang)
        $routeName = \Illuminate\Support\Facades\Route::currentRouteName();
        $baseName = $routeName ? preg_replace('/^vi\./', '', $routeName) : null;
        $hasVi = $baseName && \Illuminate\Support\Facades\Route::has('vi.' . $baseName);
        $ogImage = asset('assets/images/logo/phohoaviet-logo.png');
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <meta name="author" content="{{ $siteName }}">
    <meta name="theme-color" content="#05080a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if ($hasVi)
        <link rel="alternate" hreflang="en" href="{{ route($baseName) }}">
        <link rel="alternate" hreflang="vi" href="{{ route('vi.' . $baseName) }}">
        <link rel="alternate" hreflang="x-default" href="{{ route($baseName) }}">
    @endif

    <!-- Favicons -->
    <link rel="icon" href="{{ versionResource('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ versionResource('assets/images/logo/favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ versionResource('assets/images/logo/apple-touch-icon.png') }}">

    <!-- Open Graph (Facebook, Zalo, LinkedIn...) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="320">
    <meta property="og:image:height" content="320">
    <meta property="og:image:alt" content="{{ $siteName }} logo">
    <meta property="og:locale" content="{{ is_vi() ? 'vi_VN' : 'en_US' }}">
    <meta property="og:locale:alternate" content="{{ is_vi() ? 'en_US' : 'vi_VN' }}">

    <!-- Twitter / X -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    @stack('seo')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Giao diện client: toàn bộ design system nằm trong app.css -->
    <link rel="stylesheet" href="{{ versionResource('assets/client/styles/app.css') }}" type="text/css">
    @stack('css')
</head>

<body class="os-bg-grid @yield('body_class')">
    <main role="main">
        @yield('content')
    </main>

    {{-- Chữ "đang xử lý" cho home.js / main.js theo ngôn ngữ hiện tại --}}
@php $osI18n = [
            'authenticating' => __('Authenticating...'),
            'creating' => __('Creating...'),
            'sending' => __('Sending...'),
            'saving' => __('Saving...'),
            'processing' => __('PROCESSING...'),
            'canceling' => __('Canceling...'),
            'resuming' => __('Resuming...'),
]; @endphp
    <script>
        window.OS_I18N = @json($osI18n);
    </script>
    <script src="{{ versionResource('assets/client/js/home.js') }}"></script>
    @stack('js')
</body>

</html>
