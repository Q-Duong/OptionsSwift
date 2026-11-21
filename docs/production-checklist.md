# Checklist lên production — phohoaviet.com (Hostinger)

Làm lần lượt từ trên xuống. Đánh dấu `[x]` khi xong.

## 1. Stripe (live mode)

- [ ] Bấm **Switch to live account** trên Stripe Dashboard (các bước dưới đều làm ở live, không phải Sandbox).
- [ ] Tạo 3 gói giống Sandbox: **PhoHoaViet Monthly Pro** $100/month, **6-Month Pro** $500/6 months, **Annual Pro** $900/year → copy 3 mã `price_...` live.
- [ ] Ghi lại 3 mã giá **cũ** live (Quarterly $120, Semi-Annual $210, Annual $360) cho `STRIPE_LEGACY_PRICE_*`.
- [ ] **Developers → Webhooks → Add endpoint**:
  - URL: `https://phohoaviet.com/stripe/webhook`
  - Sự kiện cần bật:
    - `customer.subscription.created`
    - `customer.subscription.updated`
    - `customer.subscription.deleted`
    - `invoice.payment_succeeded`
    - `invoice.payment_failed`
    - `invoice.payment_action_required`
    - `customer.updated`
    - `customer.deleted`
  - Copy **Signing secret** (`whsec_...`) → `STRIPE_WEBHOOK_SECRET`.
- [ ] **Settings → Billing → Customer portal** (live): tắt *Let customers switch plans*, tắt *Let customers cancel*, bỏ tick cho sửa *Email address*. Bấm **Save changes**.
- [ ] **Settings → Business**: đổi tên hiển thị thành **PhoHoaViet** (hiện trên trang thanh toán và hoá đơn).

## 2. `.env` trên Hostinger

```
APP_NAME="PhoHoaViet"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://phohoaviet.com
VERSION_RESOURCE=2026112106

LOG_CHANNEL=daily

MAIL_FROM_NAME="${APP_NAME}"

STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_PRICE_MONTHLY=price_...        # live
STRIPE_PRICE_SEMI_ANNUAL=price_...    # live
STRIPE_PRICE_ANNUAL=price_...         # live
STRIPE_TRIAL_DAYS=14
STRIPE_LEGACY_PRICE_QUARTERLY=price_...    # giá cũ live
STRIPE_LEGACY_PRICE_SEMI_ANNUAL=price_...
STRIPE_LEGACY_PRICE_ANNUAL=price_...

TERMINAL_URL=https://terminal.phohoaviet.com      # khi bên terminal làm xong
TERMINAL_SHARED_SECRET=...                       # >= 32 ký tự, gửi riêng cho bên terminal
TERMINAL_TOKEN_TTL=120
```

## 3. Deploy code

- [ ] Upload code, chạy `composer install --no-dev --optimize-autoloader`.
- [ ] `php artisan migrate --force` (xoá bảng `settings` cũ).
- [ ] Xoá thư mục `storage/app/public/html` (widget HTML cũ, không nằm trong git).
- [ ] Xoá `storage/logs/laravel.log` cũ nếu còn (có chứa API key cũ).
- [ ] `php artisan config:clear` (hoặc mở `/clear-cache` sau khi đăng nhập admin).

## 4. Kiểm tra sau deploy

- [ ] Mở `http://www.phohoaviet.com` → tự chuyển sang `https://phohoaviet.com` (nếu báo "chuyển hướng quá nhiều lần": xoá khối "Domain chính" trong `public/.htaccess`).
- [ ] Đăng ký tài khoản mới → nhận mail xác thực (tên người gửi + logo PhoHoaViet) → dùng thử 14 ngày → vào terminal.
- [ ] Quên mật khẩu → nhận mail → đặt lại → đăng nhập được.
- [ ] Stripe → Webhooks → endpoint vừa tạo: các sự kiện gửi tới phải báo **200** (không có lỗi đỏ).
- [ ] Google Search Console: khai báo `https://phohoaviet.com/sitemap.xml`.

## 5. Chuyển khách giá cũ sang giá mới

- [ ] Gửi email báo khách trước (giá 6 tháng / năm mới cao hơn khoảng 2,4 lần).
- [ ] `php artisan plans:migrate-legacy --dry-run` → xem danh sách.
- [ ] `php artisan plans:migrate-legacy` → chạy thật.

## 6. Terminal (bên quản lý server 45.90.223.91)

- [ ] Gửi `docs/terminal-integration.md` + `TERMINAL_SHARED_SECRET` (kênh riêng).
- [ ] Khi họ xong: đổi `TERMINAL_URL` thành `https://terminal.phohoaviet.com`, kiểm tra dashboard hiện terminal.
