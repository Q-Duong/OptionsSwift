# Tích hợp Terminal (terminal.phohoaviet.com → 45.90.223.91:3000) với website PhoHoaViet

> **Cập nhật 2026-11-25:** cấu hình nginx dựng sẵn (sửa COOP + micro-cache API + chịu tải 100+ khách, không sửa code app): file `docs/terminal-nginx-setup.md`.
>
> **Cập nhật 2026-11-24 (3):** mục **4d** — pop-up Chart đứng do header COOP cắt `window.opener`.
>
> **Cập nhật 2026-11-24 (2):** bật **HTTP/2** trên nginx (mục 2) — pop-up Chart bị đứng do giới hạn 6 kết nối của HTTP/1.1.
>
> **Cập nhật 2026-11-24:** thêm mục **4c** — chỉ cho xem bên trong website (chặn copy link mở tab mới).
>
> **Cập nhật 2026-11-22:** phiên terminal rút còn **15 phút** và được gia hạn bằng token mới website gửi vào iframe (mục 4 + 4b). Mục đích: khách bị khoá / hết gói / bị bỏ VIP mất quyền xem trong tối đa 15 phút thay vì 1 giờ.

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

Trong lúc khách xem, mỗi 5 phút:
website (trang cha) ──postMessage {type:'phv:terminal-token', token}──► trang terminal trong iframe
trang terminal ──POST /auth/refresh {token}──► server terminal: kiểm tra token, gia hạn phiên thêm 15 phút
(khách mất quyền → website ngừng gửi token → phiên tự hết sau ≤ 15 phút)
```

Trình duyệt của khách gọi **trực tiếp** server terminal (trang, `/app.js`, `/vendor/*`, `/api/v1/*`, SSE `/api/v1/stream`).
Vì vậy **bỏ chặn theo IP**, thay bằng kiểm tra token + cookie phiên như dưới.

## 2. Tên miền + HTTPS (bắt buộc)

- Gắn subdomain **cùng tên miền với website**, ví dụ website `https://phohoaviet.com` → terminal `https://terminal.phohoaviet.com`.
  (Cùng tên miền gốc thì cookie phiên trong iframe mới hoạt động ổn định, kể cả trên Safari.)
- Bật HTTPS (Let's Encrypt). Website chạy HTTPS sẽ không nhúng được iframe `http://`.
- Có thể đặt nginx trước app :3000 làm reverse proxy + SSL. Với SSE `/api/v1/stream` nhớ: `proxy_buffering off; proxy_read_timeout 1h;`.

### Cài đặt mẫu (Ubuntu/Debian + nginx + Let's Encrypt)

DNS: phía website đã tạo bản ghi `A  terminal.phohoaviet.com → 45.90.223.91`. Kiểm tra: `dig +short terminal.phohoaviet.com` ra đúng IP này rồi mới chạy certbot.

```bash
sudo apt update && sudo apt install -y nginx certbot python3-certbot-nginx
sudo ufw allow 80,443/tcp        # nếu dùng ufw; mở 80/443 ở firewall nhà cung cấp VPS
```

`/etc/nginx/sites-available/terminal.phohoaviet.com`:

```nginx
server {
    listen 80;
    server_name terminal.phohoaviet.com;

    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;     # nếu có WebSocket
        proxy_set_header Connection "upgrade";
    }

    # SSE: không buffer, giữ kết nối lâu
    location /api/v1/stream {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header Connection "";
        proxy_buffering off;
        proxy_cache off;
        proxy_read_timeout 1h;
        chunked_transfer_encoding on;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/terminal.phohoaviet.com /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d terminal.phohoaviet.com --redirect   # cấp SSL + tự chuyển http → https, tự gia hạn
```

**Bắt buộc bật HTTP/2** sau khi certbot chạy xong (nginx ≥ 1.25). Mở lại file site, trong khối `server { listen 443 ssl; ... }` do certbot thêm, thêm 1 dòng:

```nginx
    http2 on;
```

rồi `sudo nginx -t && sudo systemctl reload nginx`. Kiểm tra: `curl -sI --http2 https://terminal.phohoaviet.com/ | head -1` phải ra `HTTP/2 401`.

Lý do: với HTTP/1.1 trình duyệt chỉ mở **tối đa 6 kết nối** tới cùng 1 domain. Mỗi luồng SSE giữ 1 kết nối suốt thời gian xem. Iframe chính + cửa sổ Chart / Premium cùng domain → dễ chiếm hết 6 kết nối, các request còn lại phải xếp hàng → cửa sổ pop-up **đứng / lag**. HTTP/2 gộp tất cả vào 1 kết nối (≈100 luồng) nên hết lỗi này.

Sau khi `https://terminal.phohoaviet.com` chạy được:
- Cho app chỉ nghe `127.0.0.1:3000` (hoặc chặn cổng 3000 ở firewall) để không ai vào thẳng `http://45.90.223.91:3000`.
- App đứng sau proxy nên lấy IP / https từ header `X-Forwarded-*` (Express: `app.set('trust proxy', 1)`) — cần để cookie `Secure` hoạt động.
- Báo lại website để đổi `TERMINAL_URL=https://terminal.phohoaviet.com`.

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
   `Set-Cookie: ot_session=<id>; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=900`
   Phiên lưu ở server phải có hạn **15 phút** (không chỉ dựa vào Max-Age của cookie), kèm `sub` của khách.
2. **Redirect 302 về cùng URL nhưng bỏ `token`** (giữ các tham số khác). Việc này để token không nằm lại trên thanh địa chỉ và để cửa sổ pop-up (`?chartWindow=1`, Premium) dùng cookie thay vì token cũ.
3. Mọi request sau (`/`, `/app.js`, `/vendor/*`, `/api/v1/*`, `/api/v1/stream`) chỉ cho qua khi có cookie phiên hợp lệ; không có thì trả **401**.
4. Khi phiên hết hạn, khách chỉ cần tải lại trang dashboard trên website để nhận token mới.

## 4b. Gia hạn phiên (bắt buộc)

Website gửi token mới vào iframe mỗi 5 phút (lúc tab đang mở). Token mới có **cùng định dạng, cùng cách kiểm tra** như mục 3 (chữ ký, `aud`, `exp`, `jti` dùng 1 lần).

**Phía trình duyệt (JS của trang terminal):**

```js
const WEBSITE_ORIGINS = ["https://phohoaviet.com"]; // thêm origin website test nếu cần

window.addEventListener("message", async (e) => {
  if (!WEBSITE_ORIGINS.includes(e.origin) || e.source !== window.parent) return;
  if (!e.data || e.data.type !== "phv:terminal-token") return;
  await fetch("/auth/refresh", {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ token: e.data.token }),
  });
});

// Khi API / SSE trả 401 (phiên hết hạn): báo trang cha để nhận token mới ngay
function onSessionExpired() {
  if (window.parent !== window) {
    window.parent.postMessage({ type: "phv:terminal-expired" }, "https://phohoaviet.com");
  }
  // sau khi /auth/refresh thành công thì kết nối lại SSE / gọi lại API
}
```

**Phía server terminal — `POST /auth/refresh`:**
1. Kiểm tra token y như mục 3 (kể cả đánh dấu `jti` đã dùng).
2. Nếu đang có phiên hợp lệ: `sub` của token phải **bằng** `sub` của phiên (khác → 403). Gia hạn phiên thêm 15 phút kể từ bây giờ.
3. Nếu không có phiên (đã hết hạn): tạo phiên mới như mục 4.
4. Trả `204` kèm `Set-Cookie: ot_session=<id>; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=900`.
5. Token sai / hết hạn / đã dùng → `401`, không đụng phiên hiện tại.

Cửa sổ pop-up (`?chartWindow=1`) dùng chung cookie nên cũng được gia hạn theo iframe chính. Đóng dashboard thì pop-up sẽ hết phiên sau tối đa 15 phút.

Nếu website chạy ở địa chỉ khác (vd bản test) thì cần thêm origin đó vào `WEBSITE_ORIGINS` và `frame-ancestors`.

## 4c. Chỉ cho xem bên trong website (chặn mở link ở tab mới)

Mục tiêu: dù trình duyệt đã có cookie `ot_session`, copy link `https://terminal.phohoaviet.com/...` dán sang tab mới **không** xem được; chỉ xem được trong iframe ở phohoaviet.com (và cửa sổ pop-up mở từ chính terminal).

Dựa vào header trình duyệt tự gửi (JS không giả được): `Sec-Fetch-Dest`, `Sec-Fetch-Site`, `Sec-Fetch-Mode`.
Chỉ áp dụng cho request **mở trang** (`Sec-Fetch-Mode: navigate`); file tĩnh / API không đổi.

| Cách mở | Header | Xử lý |
|---|---|---|
| Iframe trong phohoaviet.com (kể cả lần đầu có `?token=` và redirect 302) | `Sec-Fetch-Dest: iframe` | cho qua |
| Pop-up / link mở từ bên trong terminal (`?chartWindow=1`...) | `Sec-Fetch-Dest: document` + `Sec-Fetch-Site: same-origin` | cho qua |
| Dán link vào thanh địa chỉ, bookmark, mở tab mới | `document` + `Sec-Fetch-Site: none` | **403** |
| Bấm link từ web khác | `document` + `cross-site` / `same-site` | **403** |
| Trình duyệt cũ không gửi `Sec-Fetch-*` (Safari < 16.4) | không có header | cho qua (tránh chặn nhầm khách thật) |

Thêm cho API (`/api/v1/*`, `/api/v1/stream`, `/auth/refresh`): nếu có `Sec-Fetch-Site` mà khác `same-origin` → **403**.

Ví dụ Express (đặt **trước** phần kiểm tra token / cookie):

```js
function onlyInsideWebsite(req, res, next) {
  const dest = req.get("sec-fetch-dest");
  const site = req.get("sec-fetch-site");
  const mode = req.get("sec-fetch-mode");

  // API: chỉ trang terminal (cùng origin) được gọi
  if (req.path.startsWith("/api/") || req.path === "/auth/refresh") {
    if (site && site !== "same-origin") return res.status(403).json({ error: "forbidden" });
    return next();
  }

  if (mode !== "navigate" || !dest) return next();            // file tĩnh, hoặc trình duyệt cũ
  if (dest === "iframe") return next();                        // nhúng trong phohoaviet.com (frame-ancestors đã giới hạn)
  if (dest === "document" && site === "same-origin") return next(); // pop-up mở từ trong terminal

  return res.status(403).type("html").send(
    '<p style="font-family:sans-serif">Please open the terminal from ' +
    '<a href="https://phohoaviet.com/dashboard" target="_top">phohoaviet.com</a>.</p>'
  );
}
app.use(onlyInsideWebsite);
```

Lưu ý:
- Bấm **F5 trong cửa sổ pop-up** có thể bị chặn (một số trình duyệt gửi `Sec-Fetch-Site: none` khi tải lại) → khách mở lại pop-up từ terminal. Chấp nhận được.
- Không chặn tuyệt đối người rành kỹ thuật tự lấy cookie trong DevTools rồi gọi bằng công cụ khác; mục này chặn việc copy / chia sẻ link thông thường. Phiên 15 phút (mục 4b) giới hạn thêm thời gian lạm dụng.

## 4d. Cửa sổ Chart (pop-up) bị đứng khi mở từ website

Khảo sát 2026-11-24 (app.js + header thật của server):

1. **Header `Cross-Origin-Opener-Policy: same-origin-allow-popups` cắt liên kết giữa pop-up và terminal.**
   Pop-up `?chartWindow=1` được mở từ iframe nằm trong trang `https://phohoaviet.com` (khác origin). Khi trang pop-up trả COOP `same-origin-allow-popups`,
   trình duyệt tách pop-up sang nhóm cửa sổ riêng → trong pop-up `window.opener === null`, còn phía terminal `chartExternalWindow.closed === true`.
   Hậu quả: `isChartWindowOpen()` trả false → `restoreEmbeddedChart()` dựng lại chart trong iframe; pop-up không nhận được
   `OPTIONS_SWIFT_CHART_SNAPSHOT` / `TICK` / `FLOW_SYNC`, phải tự tải dữ liệu như một terminal thứ hai → đứng / lag, nặng gấp đôi.
   (Lúc chạy thẳng `http://IP:3000` không bị vì pop-up và trang mở nó cùng origin.)

   **Sửa:** với trang HTML (ít nhất là `?chartWindow=1`), bỏ header COOP hoặc đặt
   ```
   Cross-Origin-Opener-Policy: unsafe-none
   ```
   Kiểm tra: mở Chart từ dashboard → F12 trong cửa sổ Chart → Console gõ `window.opener` phải **khác `null`**.
   **Đã xác nhận 2026-11-25** trên Chrome thật: mở Chart từ dashboard → trong pop-up `window.opener === null`, đồng thời iframe dựng lại chart nhúng
   → 2 chart chạy song song. Đo 10 giây trước giờ mở cửa: tab dashboard (iframe terminal) có tác vụ chặn luồng chính dài **410 ms**; khi thị trường
   sôi động sẽ nặng hơn nhiều → cả trang đứng.

2. **Gói tin gửi sang pop-up quá lớn, gửi quá dày.** `sendChartWindowFlowSync` gửi lại **toàn bộ** `largeOrders` + `candleContractTotals` + `flowForce`
   mỗi 300 ms khi có thay đổi (giờ mở cửa gần như luôn thay đổi), `chartWindowFlowDigest` duyệt tới 400 lệnh mỗi lần. `postMessage` phải sao chép
   toàn bộ dữ liệu trên luồng chính của **cả hai** cửa sổ → giật khi thị trường sôi động.
   **Nên:** chỉ gửi phần thay đổi (lệnh mới / lệnh cập nhật theo `chartFlowId`), giới hạn số lệnh gửi (vd 200 gần nhất), tăng nhịp lên 500–1000 ms.

3. **Đóng cửa sổ Chart → chart về lại iframe thì treo cứng cả trang (mới, đo 2026-11-27 trong phiên Mỹ).**
   Mục 1 (COOP) đã sửa xong: pop-up giữ được `window.opener`, chart nhúng tạm dừng ("The embedded renderer is paused"), mở pop-up rất mượt.
   Lỗi còn lại xảy ra **lúc đóng pop-up** (chart trả về iframe). Đo trên Chrome (macOS), 9:42–9:48 ET, dữ liệu live SPY:

   | Trạng thái | CPU tiến trình renderer | Trang |
   |---|---|---|
   | Tải mới, chỉ tab Imbalance | 20–35 % | mượt, 59 fps |
   | Mở Chart ra pop-up | 55–65 % (cả 2 cửa sổ) | mượt, 59 fps |
   | **Đóng pop-up → chart về iframe** | **100–130 % liên tục** | **treo**: luồng chính không phản hồi > 45 giây, không tự hồi |
   | Tải lại trang (F5) | ~25 % | bình thường lại |

   Như vậy pop-up chạy chart live thì nhẹ, còn chart nhúng **sau khi được khôi phục** (`restoreEmbeddedChart()` / bỏ trạng thái paused) thì chiếm trọn 1 nhân CPU.
   Nghi vấn (cần kiểm bằng DevTools → Performance, ghi 10 giây ngay sau khi đóng pop-up, trong giờ thị trường):
   - Lúc tạm dừng vẫn **dồn** tick / flow / candle vào hàng đợi, khi khôi phục thì xử lý / vẽ lại toàn bộ (hoặc vẽ lại theo từng tick tồn đọng).
   - Khôi phục **tạo chart mới mà không huỷ chart cũ** (2 instance, nhân đôi listener SSE / `setInterval` / `requestAnimationFrame`) — mỗi lần mở / đóng pop-up lại tăng thêm.
   - Vòng `requestAnimationFrame` hoặc `ResizeObserver` tự kích lại liên tục (resize canvas → vẽ → resize...).

   **Nên:** khi khôi phục, bỏ hàng đợi cũ và dựng chart 1 lần từ snapshot mới nhất (giống lần tải trang đầu, vốn mượt); huỷ hẳn instance / listener / timer cũ trước khi tạo mới;
   gộp vẽ lại tối đa 1 lần mỗi khung hình. Lưu ý `phohoaviet.com` và `terminal.phohoaviet.com` cùng site nên Chrome chạy dashboard, iframe và pop-up
   **chung 1 tiến trình / 1 luồng chính** — một phần treo là cả website treo.

   Kiểm tra: trong giờ thị trường mở Chart → đợi 1 phút → đóng pop-up → dashboard vẫn cuộn / bấm được ngay, Chrome Task Manager (Shift+Esc) CPU của tab < 50 %;
   lặp mở / đóng 5 lần, CPU không tăng dần.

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
- Để dashboard mở > 20 phút: terminal vẫn chạy liên tục (phiên được gia hạn, DevTools thấy `POST /auth/refresh` → 204 mỗi ~5 phút).
- Admin khoá tài khoản / bỏ VIP khi khách đang xem: trong ≤ 15 phút terminal bị 401 và trang website tự chuyển sang đăng nhập / chọn gói.
- Gọi `POST /auth/refresh` với token đã dùng hoặc token của khách khác → 401 / 403.
- Đang xem trong dashboard → copy link terminal dán sang tab mới (cùng trình duyệt) → **403** "Please open the terminal from phohoaviet.com".
- Nút mở Chart / pop-up từ trong terminal vẫn mở được.
- Trong giờ thị trường: mở Chart → đóng pop-up → dashboard không treo, CPU tab < 50 % (mục 4d.3).
- `curl -sI --http2 https://terminal.phohoaviet.com/ | head -1` ra `HTTP/2 ...`; mở dashboard + 2 cửa sổ Chart / Premium cùng lúc vẫn mượt.
- Mở `https://terminal.phohoaviet.com/` (chưa có token) → **401** (không phải 421).
- Header trả về có `frame-ancestors 'self' https://phohoaviet.com` (không còn `app.example.com`).
