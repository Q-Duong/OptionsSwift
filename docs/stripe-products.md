# Tạo 3 gói PhoHoaViet trên Stripe (live)

Làm ở **live mode**: Stripe Dashboard → góc trên trái chọn tài khoản thật (không phải Sandbox / Test mode).
Vào **Product catalog → + Add product**, tạo lần lượt 3 sản phẩm dưới đây.

Lưu ý chung:
- **Không** bật trial trong sản phẩm. Dùng thử 14 ngày do website tự cài lúc khách đăng ký (`STRIPE_TRIAL_DAYS=14`).
- Chọn **Recurring** (không phải One-off), tiền tệ **USD**.
- Tên gói phải giữ đúng chữ như dưới (khớp tên hiển thị trên website và email).
- Mỗi gói chỉ 1 price. Sau khi lưu, mở sản phẩm → mục **Pricing** → copy **Price ID** (`price_...`, không phải `prod_...`).

---

## Gói 1: Monthly Pro

| Trường | Nội dung |
|---|---|
| Name | `Monthly Pro` |
| Description | `Full access to the PhoHoaViet options flow terminal. Billed monthly, cancel anytime.` |
| Pricing model | Standard pricing |
| Price | `100.00` USD |
| Billing period | **Monthly** |

## Gói 2: 6-Month Pro

| Trường | Nội dung |
|---|---|
| Name | `6-Month Pro` |
| Description | `Full access to the PhoHoaViet options flow terminal. Billed every 6 months ($83/month).` |
| Pricing model | Standard pricing |
| Price | `500.00` USD |
| Billing period | **Custom** → every **6 months** |

## Gói 3: Annual Pro

| Trường | Nội dung |
|---|---|
| Name | `Annual Pro` |
| Description | `Full access to the PhoHoaViet options flow terminal. Billed yearly ($75/month).` |
| Pricing model | Standard pricing |
| Price | `900.00` USD |
| Billing period | **Yearly** |

---

## Tuỳ chọn nên kiểm tra (Settings, live mode)

- **Settings → Business → Public details**: Public business name `PhoHoaViet`, website `https://phohoaviet.com`, support email.
- **Settings → Payments → Statement descriptor** (chữ hiện trên sao kê thẻ, tối đa 22 ký tự): `PHOHOAVIET`.
- **Settings → Billing → Customer portal**: tắt phần cho khách **tự đổi gói** (đổi gói chỉ làm ở trang `/pricing` của website). Có thể giữ: cập nhật thẻ, xem hoá đơn.
- **Gói giá cũ** (Quarterly $120, Semi-Annual $210, Annual $360): **chưa archive** cho tới khi chạy xong `php artisan plans:migrate-legacy` trên production. Ghi lại 3 price ID cũ để đặt vào `STRIPE_LEGACY_PRICE_*`.

---

## Ghi lại ID (đã tạo live 2026-11-22)

```env
# Gói mới (live)
STRIPE_PRICE_MONTHLY=price_1UeaaSQlBm9eWyRYQM63MXxd       # Monthly Pro $100
STRIPE_PRICE_SEMI_ANNUAL=price_1UeabKQlBm9eWyRY9r82uC3h   # 6-Month Pro $500
STRIPE_PRICE_ANNUAL=price_1UeacIQlBm9eWyRYB0FitUuz        # Annual Pro $900
STRIPE_TRIAL_DAYS=14

# Gói giá cũ (live) — lấy giá trị đang nằm trong .env production ở các biến cũ
STRIPE_LEGACY_PRICE_QUARTERLY=price_1TmQZXQlBm9eWyRYuBXqNN3j     # Quarterly $120 (cũ: STRIPE_PRICE_QUARTERLY = STRIPE_PRICE_ID)
STRIPE_LEGACY_PRICE_SEMI_ANNUAL=price_1TmQbRQlBm9eWyRYKngjaqav   # Semi-Annual $210
STRIPE_LEGACY_PRICE_ANNUAL=price_1TmQdfQlBm9eWyRYEKDjcRag        # Annual $360
```

Price ID không phải bí mật, nhưng **key `sk_live_...` và `whsec_...` thì có** — không dán vào file này hay chat.

Bước tiếp theo sau khi có ID: tạo Webhook (live) theo `docs/production-checklist.md` mục 1.
