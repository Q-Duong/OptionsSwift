@extends('layouts.default')
@section('title', __('Privacy Policy'))
@section('description', __('How PhoHoaViet collects, uses and protects your personal data, including account, billing and usage information.'))

@section('content')
    @include('layouts.section.client.header')

    <section class="os-page-hero">
        <div class="os-container">
            <span class="os-eyebrow">{{ __('Legal') }}</span>
            <h1>{{ __('Privacy Policy') }}</h1>
            <p class="mono" style="font-size:14px;">{{ __('Last updated: :date', ['date' => fmt_date('2026-11-21')]) }}</p>
        </div>
    </section>

    @if (is_vi())
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Tổng quan</h2>
                <p>Chính sách này giải thích PhoHoaViet ("chúng tôi") thu thập những dữ liệu cá nhân nào khi bạn sử dụng website và terminal giao dịch, lý do thu thập và các lựa chọn của bạn. Khi tạo tài khoản hoặc sử dụng dịch vụ, bạn đồng ý với chính sách này.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Thông tin chúng tôi thu thập</h2>
                <ul>
                    <li><strong>Thông tin tài khoản:</strong> họ tên, email và mật khẩu đã được mã hoá (hash). Chúng tôi không bao giờ lưu mật khẩu ở dạng đọc được.</li>
                    <li><strong>Thông tin thanh toán:</strong> thanh toán được xử lý bởi <strong>Stripe</strong>. Số thẻ đầy đủ được gửi thẳng tới Stripe và không bao giờ được lưu trên máy chủ của chúng tôi. Chúng tôi chỉ lưu mã khách hàng Stripe, gói đang dùng, trạng thái thanh toán, số tiền hoá đơn, loại thẻ và 4 số cuối.</li>
                    <li><strong>Dữ liệu sử dụng và kỹ thuật:</strong> địa chỉ IP, loại trình duyệt và cookie phiên đăng nhập, cần thiết để giữ bạn đăng nhập, bảo vệ tài khoản và chống lạm dụng (ví dụ giới hạn số lần đăng nhập sai).</li>
                    <li><strong>Liên lạc:</strong> email bạn gửi cho bộ phận hỗ trợ.</li>
                </ul>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Chúng tôi dùng thông tin để làm gì</h2>
                <ul>
                    <li>Tạo và bảo vệ tài khoản, xác thực email và cho phép bạn đặt lại mật khẩu.</li>
                    <li>Cung cấp terminal giao dịch và kiểm tra gói hoặc thời gian dùng thử của bạn còn hiệu lực.</li>
                    <li>Xử lý thanh toán, dùng thử, nâng gói, hạ gói, huỷ gói và gửi email liên quan đến thanh toán.</li>
                    <li>Trả lời yêu cầu hỗ trợ và gửi thông báo quan trọng về dịch vụ (như thay đổi giá hoặc chính sách).</li>
                    <li>Phát hiện, ngăn chặn và điều tra gian lận, lạm dụng và sự cố bảo mật.</li>
                </ul>
                <p>Chúng tôi không bán dữ liệu cá nhân của bạn và không dùng dữ liệu đó cho quảng cáo của bên thứ ba.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Chúng tôi chia sẻ với ai</h2>
                <p>Chúng tôi chỉ chia sẻ những gì cần thiết với các nhà cung cấp dịch vụ giúp vận hành PhoHoaViet:</p>
                <ul>
                    <li><strong>Stripe</strong> — xử lý thanh toán và thu phí định kỳ.</li>
                    <li><strong>Nhà cung cấp hosting</strong> — lưu trữ website và cơ sở dữ liệu một cách an toàn.</li>
                    <li><strong>Nhà cung cấp email</strong> — gửi email xác thực, đặt lại mật khẩu và thanh toán.</li>
                    <li><strong>Terminal dữ liệu thị trường</strong> — chỉ nhận một mã tài khoản ẩn danh và một mã truy cập ngắn hạn để bạn mở được terminal. Họ tên và email của bạn không được chia sẻ.</li>
                    <li><strong>Google Fonts</strong> — tải phông chữ dùng trên website.</li>
                </ul>
                <p>Chúng tôi cũng có thể cung cấp thông tin khi pháp luật yêu cầu hoặc để bảo vệ quyền lợi của chúng tôi, người dùng hay cộng đồng.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Cookie</h2>
                <p>Chúng tôi chỉ dùng cookie cần thiết: cookie phiên để giữ bạn đăng nhập, mã bảo mật bảo vệ biểu mẫu, và cookie ghi nhớ ngôn ngữ bạn chọn. Chúng tôi không dùng cookie quảng cáo.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Lưu trữ &amp; bảo mật dữ liệu</h2>
                <p>Chúng tôi lưu dữ liệu tài khoản trong thời gian tài khoản còn hoạt động. Hồ sơ thanh toán được lưu trong thời gian cần thiết cho mục đích kế toán và thuế. Mật khẩu được mã hoá, kết nối được mã hoá bằng HTTPS và quyền truy cập hệ thống được giới hạn.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Quyền của bạn</h2>
                <p>Bạn có thể xem và cập nhật họ tên, mật khẩu bất cứ lúc nào tại <strong>Tài khoản &amp; thanh toán</strong>, và quản lý thẻ, hoá đơn qua cổng thanh toán của Stripe. Bạn cũng có thể yêu cầu xem, sửa, xuất hoặc xoá dữ liệu cá nhân bằng cách liên hệ <a class="os-link" href="mailto:infophohoaviet@gmail.com">infophohoaviet@gmail.com</a>.</p>
            </section>
        </div>
        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Thay đổi chính sách</h2>
                <p>Chúng tôi có thể cập nhật chính sách này theo thời gian. Khi có thay đổi quan trọng, chúng tôi sẽ cập nhật ngày ở trên và thông báo cho bạn qua email khi phù hợp.</p>
            </section>
        </div>
    </div>
    @else
    <div class="os-container">
        <div class="os-card os-prose">
            <section>
                <h2>Overview</h2>
                <p>This Privacy Policy explains what personal data PhoHoaViet ("we", "us") collects when you use our website and trading terminal, why we collect it, and the choices you have. By creating an account or using our services, you agree to this policy.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Information we collect</h2>
                <ul>
                    <li><strong>Account information:</strong> your name, email address and an encrypted (hashed) password. We never store your password in readable form.</li>
                    <li><strong>Billing information:</strong> payments are processed by <strong>Stripe</strong>. Your full card number is sent directly to Stripe and is never stored on our servers. We only keep a reference to your Stripe customer, your plan, billing status, invoice amounts and the card brand and last four digits.</li>
                    <li><strong>Usage and technical data:</strong> IP address, browser type and session cookies needed to keep you logged in, protect your account and prevent abuse (for example, limiting repeated login attempts).</li>
                    <li><strong>Communications:</strong> emails you send to our support team.</li>
                </ul>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>How we use your information</h2>
                <ul>
                    <li>To create and secure your account, verify your email and let you reset your password.</li>
                    <li>To provide the trading terminal and check that your subscription or trial is active.</li>
                    <li>To process payments, trials, upgrades, downgrades, cancellations and to send billing-related emails.</li>
                    <li>To respond to support requests and send important service notices (such as price or policy changes).</li>
                    <li>To detect, prevent and investigate fraud, abuse and security incidents.</li>
                </ul>
                <p>We do not sell your personal data, and we do not use it for third-party advertising.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Who we share it with</h2>
                <p>We share only what is necessary with service providers that help us run PhoHoaViet:</p>
                <ul>
                    <li><strong>Stripe</strong> — payment processing and subscription billing.</li>
                    <li><strong>Our hosting provider</strong> — to store the website and database securely.</li>
                    <li><strong>Our email provider</strong> — to deliver verification, password reset and billing emails.</li>
                    <li><strong>Our market data terminal</strong> — receives only an anonymous account ID and a short-lived access token so you can open the terminal. Your name and email are not shared with it.</li>
                    <li><strong>Google Fonts</strong> — to load the fonts used on the website.</li>
                </ul>
                <p>We may also disclose information when required by law or to protect our rights, users or the public.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Cookies</h2>
                <p>We use essential cookies only: a session cookie to keep you logged in, a security token that protects forms, and a cookie that remembers your language. We do not use advertising cookies.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Data retention &amp; security</h2>
                <p>We keep your account data while your account is active. Billing records are kept for as long as required for accounting and tax purposes. Passwords are hashed, connections are encrypted with HTTPS, and access to our systems is restricted.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Your rights</h2>
                <p>You can view and update your name and password at any time from <strong>Account &amp; billing</strong>, and manage your card and invoices through the Stripe billing portal. You may also ask us to access, correct, export or delete your personal data by contacting us at <a class="os-link" href="mailto:infophohoaviet@gmail.com">infophohoaviet@gmail.com</a>.</p>
            </section>
        </div>

        <div class="os-card os-prose" style="margin-top:18px;">
            <section>
                <h2>Changes to this policy</h2>
                <p>We may update this policy from time to time. When we make significant changes, we will update the date above and, where appropriate, notify you by email.</p>
            </section>
        </div>
    </div>

    @endif

    @include('layouts.section.client.footer')
@endsection
