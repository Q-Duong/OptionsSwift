# CLAUDE.md — OptionsSwift

Quy tắc làm việc cho Claude trong dự án này. Đọc file này trước khi sửa code.

## Giao tiếp
- Trả lời bằng **tiếng Việt**. Comment trong code PHP/JS cũng viết tiếng Việt (giống code hiện có).
- Text hiển thị cho khách hàng (client) viết **tiếng Anh**; trang admin viết **toàn bộ tiếng Anh** (đổi ngày 2026-11-21).
- Không tự commit / push khi chưa được yêu cầu.

## Tổng quan
- **Tên thương hiệu hiển thị: `PhoHoaViet`** (đã đổi từ "Options Swift" ngày 2026-11-21). Mọi text khách thấy dùng tên này; tên repo / DB `options_swift` / `aud: options-terminal` của token vẫn giữ tên cũ (nội bộ). Logo: `public/assets/images/logo/phohoaviet-logo.png` (PHV). Email liên hệ hiển thị cho khách: `infophohoaviet@gmail.com` (trang contact, privacy, refund; đổi 2026-11-24). Email gửi mail (MAIL_FROM trong .env) vẫn là `optionsswift85@gmail.com`; tên người gửi lấy theo `APP_NAME`.
- Domain production: **https://phohoaviet.com** (không www). `public/.htaccess` redirect 301 www/http → https://phohoaviet.com; `AppServiceProvider` ép URL theo `APP_URL` khi `APP_ENV=production`.
- Laravel 10 (PHP 8.1+). Local chạy XAMPP (MySQL, DB `options_swift`); production trên **Hostinger Cloud Startup Hosting** (LiteSpeed, hPanel, không có root / nginx).
- Blade thuần, **không dùng jQuery / Bootstrap** ở trang client. Asset trong layout dùng `versionResource('path')` để cache-bust (version lấy từ `VERSION_RESOURCE`, tăng số này mỗi khi sửa CSS/JS).

## Giao diện client
- Toàn bộ CSS client nằm trong **một file** `public/assets/client/styles/app.css` (design system: biến màu `--bull` / `--bear` / `--info` / `--gold`, font Inter + JetBrains Mono). Không thêm file CSS riêng cho từng trang, không viết style inline dài.
- Class đều có tiền tố `os-` (`os-btn`, `os-card`, `os-badge`, `os-alert`, `os-input`, `os-plan-row`...). Dùng lại component có sẵn trước khi tạo mới.
- Partial dùng chung: `layouts/section/client/header` (nav công khai), `dashboard_header` (appbar đã đăng nhập), `footer`, `terminal_preview` (biểu đồ MINH HOẠ, không phải dữ liệu thật), `auth_aside`, `retention_modal`.
- JS: `home.js` (nạp mọi trang: menu mobile, spinner nút gói) và `main.js` (dropdown user, huỷ / resume gói, resend email). Giữ nguyên các id mà 2 file này dùng (`formLogin`, `btnLogin`, `formRegister`, `profileDropdown`, `userMenuBtn`, `userDropdownMenu`, `retentionModal`, `btnTriggerCancel`, `btnKeepPlan`, `btnConfirmCancel`, `formCancelSubscription`, `formResumeSubscription`, `btnResumeSubscription`, `formResendEmail`, `formResendVerify`...).
- Trang pháp lý: `/terms`, `/privacy`, `/refund-policy` (footer + sitemap). Đổi luật dùng thử / hoàn tiền / giá thì sửa cả `refund.blade.php`.
- Không hiển thị số liệu thị trường bịa ra (giá, % tăng giảm...) trên trang marketing.
- Sản phẩm: terminal phân tích quyền chọn (options) bán theo gói thuê bao Stripe (Laravel Cashier). Nội dung terminal nằm ở **server ngoài do người khác quản lý**, không nằm trong repo này.

## Kiến trúc chính
- **2 guard đăng nhập**: `client` (khách hàng, model `Client`) và `web` (admin, model `User`). Route admin nằm dưới prefix `admin.`.
- **Admin** (`/admin`, guard `web`, luôn tiếng Anh (ép locale `en`), layout `layouts/admin.blade.php`, controller `Admin\AdminController`):
  - Tổng quan: số khách, dùng thử, trả phí, MRR ước tính, doanh thu (từ bảng `orders`), biểu đồ 6 tháng, sắp hết dùng thử, thanh toán lỗi (`App\Support\AdminStats`).
  - Khách hàng: tìm kiếm, lọc theo trạng thái gói (`App\Support\ClientBilling::summary`), xuất CSV, trang chi tiết (lịch sử gói + thanh toán), khoá/mở, cấp/bỏ VIP (cấp VIP = huỷ ngay gói Stripe), gửi lại email xác thực, link sang Stripe.
  - Thanh toán: danh sách hoá đơn, lọc thất bại, doanh thu 12 tháng.
  - Xoá khách: chỉ khách **chưa từng dính tiền** (`Client::deletable()`: không `stripe_id`, không gói, không hoá đơn, không VIP). Nút "Delete junk accounts" xoá hàng loạt `Client::junk()` (thêm điều kiện chưa xác thực email + đăng ký quá 7 ngày). Khách đã trả tiền chỉ được khoá.
  - Hoàn tiền / sửa gói thủ công làm trên Stripe Dashboard (admin chỉ có link).
- **Phân lớp middleware cho client** (`routes/web.php`):
  1. `auth:client` + `client.banned`: bắt buộc đăng nhập, chưa bị khóa (`status = denied`).
  2. `client.verified`: đã xác thực email (chỉ cho `/checkout`).
  3. `client.approved`: có gói `subscribed('default')` hoặc `is_vip`. `/dashboard` nằm trong lớp này.

## Terminal (server ngoài)
- `/dashboard` nhúng iframe tới `TERMINAL_URL` kèm `?token=<JWT>` (`App\Services\TerminalToken::iframeUrl`).
- Token là JWT HS256 ký bằng `TERMINAL_SHARED_SECRET` (≥ 32 ký tự, dùng chung với server terminal), hạn `TERMINAL_TOKEN_TTL` giây (mặc định 120), có `jti` dùng 1 lần. Payload chỉ gồm `iss, aud="options-terminal", sub=<client id>, iat, exp, jti`; không đưa email hay thông tin cá nhân vào.
- Server terminal tự kiểm tra token, tạo cookie phiên riêng, và gọi API/SSE trên domain của nó. Laravel **không proxy** dữ liệu terminal.
- **Tự bật khi terminal sẵn sàng**: `TerminalToken::isReachable()` (cache 60s) gọi HEAD tới `TERMINAL_URL`; chỉ nhúng iframe khi trả 2xx/3xx/401/403 và CSP `frame-ancestors` cho phép `APP_URL`, không thì dashboard hiện bảo trì. Test fake HTTP trong `tests/TestCase.php`.
- **Gia hạn phiên**: phiên bên terminal sống 15 phút. Dashboard gọi `GET /terminal/token` (route `terminal.token`, trong `client.approved`) mỗi `TERMINAL_REFRESH_INTERVAL` giây (300) rồi `postMessage({type:'phv:terminal-token'})` vào iframe; mất quyền → trang tự reload. Terminal báo hết phiên bằng `phv:terminal-expired`.
- Đặc tả gửi người quản lý server terminal: `docs/terminal-integration.md`. Đổi format token thì phải cập nhật file này và báo họ.
- `TERMINAL_URL=https://terminal.phohoaviet.com` (DNS A `terminal` → 45.90.223.91 tạo trên hPanel 2026-11-22; HTTPS/nginx do bên terminal cài). IP cũ `http://45.90.223.91:3000` sẽ bị đóng.

## Song ngữ (EN / VI)
- **English mặc định**, Tiếng Việt tuỳ chọn. Middleware `SetLocale` (nhóm web): `?lang=` → URL `/vi` → cookie `locale` → `en`.
- Trang công khai có 2 URL: `/about` và `/vi/about` (route `about` / `vi.about`, đăng ký trong `$publicPages` ở `routes/web.php`). Có `hreflang` + sitemap cả 2 bản. Trang sau đăng nhập không có URL riêng, đổi theo cookie.
- **Luôn** dùng `lroute('about')` thay `route('about')` cho trang công khai, `fmt_date($date)` cho ngày, `is_vi()`, `locale_switch_url()` (app/Helpers/Helper.php). Nút chuyển: partial `lang_switch`.
- Chữ ngắn: viết tiếng Anh trong `__('...')` và thêm bản dịch vào `resources/lang/vi.json` (giữ nguyên `:placeholder`). Câu báo lỗi form: `resources/lang/vi/*.php`. Trang nội dung dài (about, terms, privacy, refund): khối `@if (is_vi()) ... @else ... @endif`.
- Chữ trong JS: `window.OS_I18N` (layout) hoặc `@json($biến)` — KHÔNG viết `@json([...])` nhiều dòng (Blade lỗi).
- Email gửi theo ngôn ngữ của request lúc gửi. Tên gói (Monthly Pro...) giữ nguyên tiếng Anh.

## SEO
- `<head>` nằm trong `layouts/default.blade.php`. Mỗi trang chỉ khai báo:
  - `@section('title', 'Tên trang')`: **không** thêm hậu tố `- PhoHoaViet`, layout tự ghép thành `Tên trang | PhoHoaViet`. Trang chủ bỏ trống để dùng tiêu đề mặc định.
  - `@section('description', '...')`: khoảng 120–160 ký tự, tiếng Anh. Bỏ trống thì dùng mô tả mặc định.
  - `@section('robots', 'noindex, nofollow')` cho trang cần đăng nhập hoặc trang riêng tư.
  - Thẻ riêng (JSON-LD...) đặt trong `@push('seo')`.
- Layout admin (`default_auth`) luôn `noindex, nofollow`.
- `robots.txt` và `sitemap.xml` tạo động trong `SeoController`. Thêm trang public mới thì thêm route name vào `$publicRoutes`; thêm khu vực riêng tư thì thêm `Disallow`.

## Database / migration
- Mỗi bảng có đúng 1 migration tạo bảng, mô tả schema cuối cùng (đã đối chiếu khớp 100% với dump `options_swift.sql` ngày 2026-11-20). Bảng: `clients`, `users`, `password_resets`, `subscriptions`, `subscription_items`, `failed_jobs`, `personal_access_tokens`, `temp_files`, `orders`.
- Tên file các migration tạo bảng giữ nguyên như cũ để DB production (đã chạy chúng) không chạy lại. **Không đổi tên** các file này.
- Thay đổi schema mới: tạo migration mới (`php artisan make:migration`), không sửa migration đã chạy trên production.

## Stripe / thanh toán
- Dùng Cashier 16, tên subscription luôn là `'default'`. Webhook: `POST stripe/webhook` → `StripeWebhookController`.
- **Danh sách gói duy nhất**: `App\Support\Plans` (trang chủ, pricing, checkout, header, profile đều đọc từ đây).
  - `Plans::all()` = gói đang bán: Monthly Pro $100, 6-Month Pro $500, Annual Pro $900 (`STRIPE_PRICE_MONTHLY / _SEMI_ANNUAL / _ANNUAL`). Chỉ các price này được mua / đổi sang.
  - `Plans::legacy()` = gói giá cũ (Quarterly $120, Semi-Annual $210, Annual $360, `STRIPE_LEGACY_PRICE_*`): không bán, chỉ để nhận diện khách cũ; `migrate_to` là gói mới tương ứng.
  - Dùng thử `STRIPE_TRIAL_DAYS` ngày (14), bắt nhập thẻ, hết hạn tự trừ gói tháng. Chỉ cho khách **chưa từng** có gói (`Plans::canStartTrial`).
- **Chuyển khách giá cũ sang giá mới**: `php artisan plans:migrate-legacy --dry-run` (xem trước) rồi bỏ `--dry-run`. Đang trả phí: hẹn đổi vào ngày gia hạn; đang dùng thử: đổi ngay; đã huỷ: bỏ qua. Chạy lại nhiều lần không tạo trùng.
- **Mua mới / dùng thử**: `GET /checkout` → Stripe Checkout → `GET /checkout/success?session_id=...` (hỏi Stripe xác minh session thuộc đúng khách, rồi `syncSubscription`). Không được cho qua middleware bằng tham số URL.
- **Đổi gói** (đang có gói): chỉ ở trang `/pricing`, `POST /subscription/change` sau hộp xác nhận số tiền (`GET /subscription/preview`). Logic trong `App\Support\PlanChange`:
  - Đang dùng thử: đổi gói, giữ ngày hết dùng thử, chưa trừ tiền.
  - Nâng gói (nhiều tháng hơn): `swapAndInvoice`, trừ ngay, có proration.
  - Hạ gói: hẹn đổi vào cuối kỳ bằng Stripe Subscription Schedule, không trừ / hoàn tiền. Huỷ gói hoặc đổi gói khác thì phải `releaseSchedule` trước.
- Đăng nhập: khách có quyền (VIP / đang có gói / dùng thử) **luôn vào `/dashboard`**, không dùng `redirect()->intended()`. Giới hạn: login khách 10 lần/phút, đăng ký 5 lần/phút, login admin 5 lần/phút.
- Trang chủ **không bao giờ** trừ tiền trực tiếp: khách đang có gói thấy CURRENT PLAN / MANAGE PLAN (dẫn sang /pricing).
- Cashier 16 **không có** `handleInvoicePaymentFailed` ở lớp cha → handler của mình phải `return $this->successMethod()`.
- Khi admin bật VIP cho khách đang có gói Stripe thì gói Stripe bị hủy ngay (xem `UserAuthController::updateStatus`) — đụng vào logic này phải cẩn thận vì liên quan tiền khách.

## Lên production
- Checklist đầy đủ: `docs/production-checklist.md`. **Khi user nói tới deploy / lên production: luôn nhắc cấu hình Stripe Webhook (live) trước tiên.**
- Quên mật khẩu khách: `ClientPasswordController` + broker `clients` (bảng `password_resets`), email `emails/reset_password`.
- **Quy tắc mật khẩu**: `Password::defaults()` (AppServiceProvider) = >= 8 ký tự, chữ hoa + thường, số, ký tự đặc biệt. Mọi chỗ đặt mật khẩu (đăng ký, đặt lại, đổi mật khẩu) dùng `Password::defaults()`, kèm partial `password_rules` (danh sách tự tích xanh, home.js). Câu báo lỗi nằm trong `resources/lang/{en,vn}/validation.php` → `password`.
- Trang tài khoản (`/profile`): sửa tên (đồng bộ Stripe), đổi mật khẩu (`/profile/password`, cần mật khẩu hiện tại), xem thẻ và ngày tham gia. Chưa có đổi email.
- Email: logo nhúng CID (`$message->embed(...)`, file `phohoaviet-logo-email.png`), không dùng URL ảnh vì APP_URL local là localhost.

## Lệnh hay dùng
- Xóa cache: `php artisan optimize:clear`, hoặc mở `/clear-cache`, `/clear/cache`, `/clear/route` (**chỉ admin đã đăng nhập** `/admin/login`).
- Chạy local: `PHP_CLI_SERVER_WORKERS=8 php artisan serve --no-reload`. **Bắt buộc `--no-reload`**: không có cờ này, mỗi lần sửa `.env` artisan khởi động lại server nhưng bỏ lại 8 worker cũ giữ cổng 8000 → nhiều server chồng nhau, trang lúc treo lúc không. Sửa `.env` xong **bắt buộc** Ctrl+C và chạy lại (worker giữ giá trị `.env` cũ, kể cả `VERSION_RESOURCE`).
- Format PHP: `./vendor/bin/pint` (chỉ chạy trên file mình sửa).
- **Test**: `php artisan test` — 57 test offline (gồm `LocaleTest`, `AdminTest`) (đăng nhập, chặn lách gói, checkout, webhook, quên mật khẩu, tài khoản, SEO, token terminal), chạy trên **SQLite in-memory** (phpunit.xml), không bao giờ đụng DB thật. `tests/TestCase.php` có `makeClient()`, `giveSubscription()`, `useFakePrices()`.
- Test với Stripe Sandbox: `RUN_STRIPE_TESTS=1 php artisan test --group=stripe` (nâng / hạ / huỷ / resume / chuyển giá cũ; chỉ chạy với `sk_test_`, tự xoá khách trên Stripe).
- **Sửa phần thanh toán / đăng nhập thì chạy lại cả 2 lệnh trên trước khi commit.**

## Lưu ý khi làm
- Sửa tối thiểu, đúng phạm vi yêu cầu; giữ style code xung quanh.
- Không đọc / in ra giá trị bí mật trong `.env`.
