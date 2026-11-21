# Tích hợp Terminal (server 45.90.223.91:3000) với website PhoHoaViet

Tài liệu gửi người quản lý server terminal. Phía website (Laravel) đã làm xong; phần dưới là việc cần làm ở server terminal.

## 1. Luồng tổng quát

```
Khách đăng nhập website  ──►  /dashboard (website kiểm tra: đăng nhập, không bị khóa, còn gói / VIP)
                                   │
                                   ▼
           <iframe src="https://terminal.phohoaviet.com/?token=<JWT>">
                                   │
                                   ▼
Server terminal: kiểm tra token ──► đúng: tạo cookie phiên, redirect bỏ ?token ──► hiển thị terminal
                                └► sai / hết hạn: trả 401
```

Trình duyệt của khách gọi **trực tiếp** server terminal (trang, `/app.js`, `/vendor/*`, `/api/v1/*`, SSE `/api/v1/stream`).
Vì vậy **bỏ chặn theo IP**, thay bằng kiểm tra token + cookie phiên như dưới.

## 2. Tên miền + HTTPS (bắt buộc)

- Gắn subdomain **cùng tên miền với website**, ví dụ website `https://phohoaviet.com` → terminal `https://terminal.phohoaviet.com`.
  (Cùng tên miền gốc thì cookie phiên trong iframe mới hoạt động ổn định, kể cả trên Safari.)
- Bật HTTPS (Let's Encrypt). Website chạy HTTPS sẽ không nhúng được iframe `http://`.
- Có thể đặt nginx trước app :3000 làm reverse proxy + SSL. Với SSE `/api/v1/stream` nhớ: `proxy_buffering off; proxy_read_timeout 1h;`.

## 3. Token website gửi sang

Tham số `?token=` là **JWT HS256**, ký bằng secret dùng chung `TERMINAL_SHARED_SECRET` (website gửi riêng cho bạn, ≥ 32 ký tự, không public).

Payload:

| Trường | Ý nghĩa |
|---|---|
| `iss` | URL website (vd `https://phohoaviet.com`) |
| `aud` | luôn là `"options-terminal"` |
| `sub` | ID khách hàng trên website (chuỗi) |
| `iat` | thời điểm tạo (giây, Unix) |
| `exp` | hết hạn, mặc định `iat + 120` giây |
| `jti` | mã ngẫu nhiên, **chỉ được dùng 1 lần** |

Kiểm tra bắt buộc:
1. Thuật toán đúng `HS256` (từ chối `none` và thuật toán khác).
2. Chữ ký đúng với `TERMINAL_SHARED_SECRET`.
3. `aud === "options-terminal"`, `exp` chưa qua (cho lệch đồng hồ tối đa ~30s).
4. `jti` chưa từng dùng (lưu tạm trong bộ nhớ / Redis đến khi `exp`), chống gửi lại link.

Ví dụ Node.js (thư viện `jsonwebtoken`):

```js
const payload = jwt.verify(token, process.env.TERMINAL_SHARED_SECRET, {
  algorithms: ["HS256"],
  audience: "options-terminal",
  clockTolerance: 30,
});
// kiểm tra payload.jti chưa dùng, rồi đánh dấu đã dùng
```

## 4. Sau khi token hợp lệ

1. Tạo phiên riêng của terminal, set cookie:
   `Set-Cookie: ot_session=<id>; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=3600`
2. **Redirect 302 về cùng URL nhưng bỏ `token`** (giữ các tham số khác). Việc này để token không nằm lại trên thanh địa chỉ và để cửa sổ pop-up (`?chartWindow=1`, Premium) dùng cookie thay vì token cũ.
3. Mọi request sau (`/`, `/app.js`, `/vendor/*`, `/api/v1/*`, `/api/v1/stream`) chỉ cho qua khi có cookie phiên hợp lệ; không có thì trả **401**.
4. Khi phiên hết hạn, khách chỉ cần tải lại trang dashboard trên website để nhận token mới.

## 5. Header cần sửa

Hiện server đang trả:

```
Content-Security-Policy: ... frame-ancestors 'self' https://app.example.com
```

Phải đổi `https://app.example.com` thành domain website thật, ví dụ:

```
frame-ancestors 'self' https://phohoaviet.com https://www.phohoaviet.com
```

Không cần CORS vì terminal tự gọi API trên chính domain của nó.

## 6. Kiểm tra sau khi làm

- Mở thẳng `https://terminal.phohoaviet.com/` không có token / cookie → phải bị **401**.
- Dùng lại một link có token cũ (đã mở 1 lần hoặc quá 2 phút) → **401**.
- Đăng nhập website bằng tài khoản còn gói → `/dashboard` hiện terminal đầy đủ, dữ liệu realtime chạy.
- Nút mở Chart / Premium ra cửa sổ riêng vẫn hoạt động.
