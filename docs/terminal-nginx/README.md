# Cấu hình nginx cho terminal.phohoaviet.com (không sửa code app)

Gồm 2 file:

| File | Đặt vào | Tác dụng |
|---|---|---|
| `phv-cache.conf` | `/etc/nginx/conf.d/phv-cache.conf` | Khai báo vùng cache + map WebSocket |
| `terminal.phohoaviet.com.conf` | `/etc/nginx/sites-available/terminal.phohoaviet.com` (thay file cũ) | Site terminal: HTTPS + HTTP/2, sửa COOP, micro-cache API, SSE |

Kết quả mong đợi:
1. **Hết lag / đứng khi mở Chart**: cửa sổ Chart giữ liên kết với terminal (`window.opener` khác `null`), trang chính hiện nút quay về thay vì chạy song song 2 chart.
2. **Giảm tải gọi dữ liệu**: `/api/v1/bootstrap` (mỗi khách gọi mỗi 3 giây) và `/api/v1/candles` được nginx giữ 2 giây và dùng chung.
   100 khách cùng xem 1 ngày đáo hạn → khoảng **1 request/giây** vào app thay vì ~33. Vẫn kiểm tra phiên **từng khách** (`auth_request` → `/api/v1/session`).
3. Luồng realtime `/api/v1/stream` (SSE) **không đổi** (nginx không gộp được luồng này).

---

## 0. Kiểm tra trước (bắt buộc)

```bash
# nginx có module auth_request không (phải in ra "auth_request")
nginx -V 2>&1 | grep -o with-http_auth_request_module

# Dữ liệu bootstrap có giống nhau cho mọi khách không?
# -> Nếu app trả dữ liệu KHÁC nhau theo từng khách (vd theo gói / quyền), KHÔNG được bật cache, báo lại website.
```

Nếu lệnh đầu không in gì: cài bản nginx đầy đủ (`sudo apt install nginx-full` hoặc gói nginx.org) rồi làm tiếp.

## 1. Sao lưu cấu hình đang chạy

```bash
sudo cp /etc/nginx/sites-available/terminal.phohoaviet.com /root/terminal.phohoaviet.com.bak-$(date +%Y%m%d-%H%M)
```

## 2. Cài 2 file

```bash
sudo mkdir -p /var/cache/nginx/phv_api && sudo chown www-data:www-data /var/cache/nginx/phv_api
sudo cp phv-cache.conf /etc/nginx/conf.d/phv-cache.conf
sudo cp terminal.phohoaviet.com.conf /etc/nginx/sites-available/terminal.phohoaviet.com
```

- Mở file site, kiểm tra 4 dòng `ssl_*` / `include /etc/letsencrypt/...` đúng như file cũ (certbot tạo). Khác thì sửa theo file cũ.
- Nếu app không chạy ở `127.0.0.1:3000` thì sửa các dòng `proxy_pass`.
- Nếu user chạy nginx không phải `www-data` (xem dòng `user` trong `/etc/nginx/nginx.conf`) thì `chown` theo user đó.

## 3. Tăng số kết nối (cho 100+ khách giữ SSE)

Trong `/etc/nginx/nginx.conf`:

```nginx
worker_rlimit_nofile 16384;          # đặt ở ngoài cùng (cạnh dòng "user ...")

events {
    worker_connections 4096;          # mỗi luồng SSE dùng 2 kết nối (khách <-> nginx <-> app)
}
```

## 4. Kiểm tra cú pháp rồi nạp lại (không làm rớt khách đang xem)

```bash
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` báo lỗi thì **đừng reload**, sửa theo thông báo (hoặc quay về bước 7).

## 5. Kiểm tra từ bên ngoài

```bash
# HTTP/2 + COOP mới
curl -sI https://terminal.phohoaviet.com/ | grep -iE "^HTTP|cross-origin-opener"
#   -> HTTP/2 401   và   cross-origin-opener-policy: unsafe-none

# Chưa đăng nhập vẫn bị chặn ở API có cache
curl -s -o /dev/null -w "%{http_code}\n" "https://terminal.phohoaviet.com/api/v1/bootstrap?expiry=2026-11-25"
#   -> 401  (KHÔNG được ra 200)
```

Trên trình duyệt (đăng nhập phohoaviet.com → /dashboard):
- F12 → Network → lọc `bootstrap` → header phản hồi `X-Cache-Status`: lần đầu `MISS`, các lần sau `HIT` / `UPDATING`.
- Bấm **CHART ↗** → F12 trong cửa sổ Chart → Console gõ `window.opener` → **khác `null`**; trang chính hiện khung thông báo + nút quay về.
- Đóng cửa sổ Chart → trang chính tự hiện lại chart.

## 6. Theo dõi khi có đông khách

```bash
# Tỉ lệ request được phục vụ từ cache (cần log_format có $upstream_cache_status nếu muốn thống kê)
sudo tail -f /var/log/nginx/access.log | grep bootstrap
# Số kết nối đang mở
ss -s
```

## 7. Gỡ ra nếu có sự cố

```bash
sudo cp /root/terminal.phohoaviet.com.bak-<thời điểm> /etc/nginx/sites-available/terminal.phohoaviet.com
sudo rm /etc/nginx/conf.d/phv-cache.conf
sudo nginx -t && sudo systemctl reload nginx
```
