<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Đăng nhập quản trị · PhoHoaViet</title>
    <link rel="icon" href="{{ versionResource('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ versionResource('assets/client/styles/app.css') }}">
</head>

<body class="os-bg-grid">
    <div class="os-admin-login">
        <div class="os-card" style="width:100%; max-width:420px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:22px;">
                <img src="{{ versionResource('assets/images/logo/phohoaviet-logo.png') }}" alt="PhoHoaViet" width="44" height="44">
                <div>
                    <div class="os-brand-name">PhoHoa<span>Viet</span></div>
                    <span class="os-badge os-badge-bear" style="margin-top:4px;">Quản trị</span>
                </div>
            </div>
            <h1 style="font-size:24px; font-weight:800; margin-bottom:6px;">Đăng nhập quản trị</h1>
            <p class="text-muted" style="margin-bottom:22px; font-size:14px;">Chỉ dành cho quản trị viên.</p>

            @if (session('error'))
                <div class="os-alert os-alert-error"><span>{{ session('error') }}</span></div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf
                <div class="os-field">
                    <label class="os-label" for="email">Email</label>
                    <input class="os-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')
                        <span class="os-error">{{ $message }}</span>
                    @enderror
                </div>
                <div class="os-field">
                    <label class="os-label" for="password">Mật khẩu</label>
                    <input class="os-input" type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <label class="os-check" style="margin-bottom:18px;">
                    <input type="checkbox" name="remember" value="1"> <span>Ghi nhớ đăng nhập</span>
                </label>
                <button type="submit" class="os-btn os-btn-primary os-btn-lg os-btn-block">Đăng nhập</button>
            </form>
        </div>
    </div>
</body>

</html>
