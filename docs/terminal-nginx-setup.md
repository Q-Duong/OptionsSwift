# Cấu hình nginx cho terminal.phohoaviet.com (không sửa code app)

_PhoHoaViet gửi team terminal — 2026-11-25._

File này chứa sẵn toàn bộ cấu hình (mục 2). Chỉ cần copy từng lệnh chạy trên server terminal.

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

## 2. Tạo 2 file cấu hình

Copy **nguyên khối lệnh** (từ `sudo tee` tới dòng `PHV_EOF`) dán vào terminal server.

**2a. Vùng cache** → `/etc/nginx/conf.d/phv-cache.conf`

```bash
sudo mkdir -p /var/cache/nginx/phv_api && sudo chown www-data:www-data /var/cache/nginx/phv_api
sudo tee /etc/nginx/conf.d/phv-cache.conf > /dev/null <<'PHV_EOF'
# /etc/nginx/conf.d/phv-cache.conf
# Nằm trong khối http {} (file trong conf.d/ được nginx tự nạp vào http {}).
# Vùng micro-cache cho API terminal + map cho WebSocket.

proxy_cache_path /var/cache/nginx/phv_api levels=1:2 keys_zone=phv_api:20m
                 max_size=200m inactive=10m use_temp_path=off;

map $http_upgrade $phv_connection_upgrade {
    default upgrade;
    ''      '';
}
PHV_EOF
```

**2b. Site terminal** → `/etc/nginx/sites-available/terminal.phohoaviet.com` (thay file cũ đã sao lưu ở bước 1)

```bash
sudo tee /etc/nginx/sites-available/terminal.phohoaviet.com > /dev/null <<'PHV_EOF'
# /etc/nginx/sites-available/terminal.phohoaviet.com
# Thay toàn bộ file site cũ. Không cần sửa code app (Node :3000).
#
# Làm 2 việc:
#  (1) Ghi đè header COOP -> cửa sổ Chart giữ liên kết với terminal (hết cảnh 2 chart chạy song song, đứng trang).
#  (2) Micro-cache 2 giây cho /api/v1/bootstrap và /api/v1/candles -> 100 khách gọi cùng dữ liệu
#      chỉ còn ~1 request/giây đi vào app (và nguồn dữ liệu), vẫn kiểm tra phiên từng khách bằng auth_request.
#
# LƯU Ý nginx: nếu một location có proxy_set_header / add_header riêng thì nó KHÔNG thừa hưởng
# các dòng cùng loại ở khối server -> vì vậy mỗi location dưới đây ghi đủ header của nó.

server {
    listen 80;
    listen [::]:80;
    server_name terminal.phohoaviet.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    http2 on;
    server_name terminal.phohoaviet.com;

    # --- SSL do certbot tạo (giữ nguyên đường dẫn như file cũ nếu khác) ---
    ssl_certificate     /etc/letsencrypt/live/terminal.phohoaviet.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/terminal.phohoaviet.com/privkey.pem;
    include             /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam         /etc/letsencrypt/ssl-dhparams.pem;

    # (1) COOP: app đang trả "same-origin-allow-popups" -> bỏ đi, thay bằng unsafe-none
    proxy_hide_header Cross-Origin-Opener-Policy;

    # ------------------------------------------------------------------
    # Kiểm tra phiên cho request lấy từ cache (gọi endpoint có sẵn của app, rất nhẹ)
    # 2xx = cho qua; 401/403 = trả nguyên mã đó cho trình duyệt
    # ------------------------------------------------------------------
    location = /_phv_auth {
        internal;
        proxy_pass http://127.0.0.1:3000/api/v1/session;
        proxy_http_version 1.1;
        proxy_pass_request_body off;
        proxy_set_header Content-Length "";
        proxy_set_header Accept "application/json";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # ------------------------------------------------------------------
    # (2) Micro-cache: dữ liệu chung cho mọi khách, giữ 2 giây
    # ------------------------------------------------------------------
    location ~ ^/api/v1/(bootstrap|candles)$ {
        auth_request /_phv_auth;

        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        proxy_cache phv_api;
        proxy_cache_key "$request_method|$uri?$args";   # KHÔNG gồm cookie: mọi khách dùng chung
        proxy_cache_valid 200 2s;
        proxy_cache_lock on;                            # 100 request cùng lúc -> chỉ 1 vào app
        proxy_cache_lock_timeout 5s;
        proxy_cache_lock_age 5s;
        proxy_cache_use_stale updating error timeout http_500 http_502 http_503 http_504;
        proxy_cache_background_update on;
        proxy_ignore_headers Cache-Control Expires Set-Cookie Vary X-Accel-Expires;
        proxy_hide_header Set-Cookie;                   # không bao giờ phát cookie của khách này cho khách khác
        proxy_hide_header Cache-Control;
        proxy_hide_header Cross-Origin-Opener-Policy;

        add_header Cache-Control "private, no-store" always;
        add_header X-Cache-Status $upstream_cache_status always;
        add_header Cross-Origin-Opener-Policy "unsafe-none" always;
    }

    # ------------------------------------------------------------------
    # Realtime SSE: không buffer, giữ kết nối lâu, không cache
    # ------------------------------------------------------------------
    location /api/v1/stream {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Connection "";
        proxy_buffering off;
        proxy_cache off;
        proxy_read_timeout 1h;
        proxy_send_timeout 1h;
        add_header X-Accel-Buffering no always;
        add_header Cross-Origin-Opener-Policy "unsafe-none" always;
    }

    # ------------------------------------------------------------------
    # Mọi thứ còn lại: trang HTML, app.js, /auth/refresh, API khác
    # ------------------------------------------------------------------
    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection $phv_connection_upgrade;
        add_header Cross-Origin-Opener-Policy "unsafe-none" always;
    }
}
PHV_EOF
```

- Mở file site, kiểm tra 4 dòng `ssl_*` / `include /etc/letsencrypt/...` đúng như file cũ (certbot tạo). Khác thì sửa theo file cũ.
- Nếu app không chạy ở `127.0.0.1:3000` thì sửa các dòng `proxy_pass`.
- Nếu nginx chạy bằng user khác `www-data` (xem dòng `user` trong `/etc/nginx/nginx.conf`) thì `chown` thư mục cache theo user đó.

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
