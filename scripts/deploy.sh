#!/usr/bin/env bash
# Đẩy code từ máy local lên Hostinger bằng rsync (server không dùng git).
#   DRY=1 scripts/deploy.sh   -> chỉ xem trước file sẽ gửi / xoá, không đổi gì trên server
#   scripts/deploy.sh         -> đẩy thật
# Chỉ hỏi mật khẩu SSH 1 lần (dùng chung kết nối).
#
# Giữ nguyên trên server: .env, vendor, node_modules, storage, bootstrap/cache,
# public_html/index.php (đã sửa đường dẫn sang ../OptionsSwift) và symlink public_html/storage.
# Không đẩy public/hot (file của Vite dev server, lên server sẽ làm @vite trỏ về localhost).
# Hostinger TẮT proc_open -> KHÔNG chạy được composer trên server. vendor trên server khớp composer.lock (07/2026).
# Nếu đổi composer.json/lock: chạy `composer install --no-dev -o` ở local vào thư mục tạm rồi rsync vendor/ lên.
# Sau khi đẩy, trên server (cd ~/domains/phohoaviet.com/OptionsSwift):
#   php artisan down --retry=60   (trước khi đẩy, nếu có migration)
#   php artisan package:discover && php artisan migrate --force && php artisan optimize:clear \
#     && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan up
# Đổi CSS/JS thì tăng VERSION_RESOURCE trong .env server rồi config:cache.
set -euo pipefail

HOST="u355882793@76.13.200.232"
PORT=65002
REMOTE="domains/phohoaviet.com"

cd "$(dirname "$0")/.."

if [ -n "$(git status --porcelain)" ]; then
    echo "Còn thay đổi chưa commit. Commit trước rồi deploy." >&2
    exit 1
fi

# Hai máy code trên hai nhánh riêng (may-windows, may-mac) và rsync --delete ghi đè cả server,
# nên chỉ đẩy từ nhánh chính đã gộp và trùng GitHub. DRY=1 chỉ cảnh báo.
BRANCH="phohoaviet-relaunch"
refuse() {
    echo "$1" >&2
    [ -n "${DRY:-}" ] || exit 1
}
CURRENT="$(git rev-parse --abbrev-ref HEAD)"
if [ "$CURRENT" != "$BRANCH" ]; then
    refuse "Đang ở nhánh $CURRENT. Gộp vào $BRANCH rồi deploy từ $BRANCH."
elif ! git fetch --quiet origin "+refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"; then
    refuse "Không kiểm tra được GitHub nên chưa biết máy kia có code mới không."
elif [ "$(git rev-parse HEAD)" != "$(git rev-parse "refs/remotes/origin/$BRANCH")" ]; then
    refuse "$BRANCH trên máy này khác GitHub. Pull / push cho khớp rồi deploy."
fi

SOCK="/tmp/phv-deploy-$$"
SSH="ssh -p $PORT -o ControlMaster=auto -o ControlPath=$SOCK -o ControlPersist=120"
trap '$SSH -O exit "$HOST" 2>/dev/null || true' EXIT

FLAGS=(-rlptz --delete --itemize-changes)
[ -n "${DRY:-}" ] && FLAGS+=(--dry-run) && echo "=== DRY RUN: không thay đổi gì trên server ==="

echo "=== 1/2 Code Laravel -> $REMOTE/OptionsSwift ==="
rsync "${FLAGS[@]}" -e "$SSH" \
    --exclude='/.git/' --exclude='/.env' --exclude='/.env.backup' --exclude='/.env.production' \
    --exclude='/vendor/' --exclude='/node_modules/' --exclude='/storage/' --exclude='/bootstrap/cache/' \
    --exclude='/public/' --exclude='/.phpunit.result.cache' --exclude='/.phpunit.cache/' \
    --exclude='/.idea/' --exclude='/.vscode/' --exclude='/.claude/' --exclude='*.sql' --exclude='.DS_Store' \
    ./ "$HOST:$REMOTE/OptionsSwift/"

echo "=== 2/2 public/ -> $REMOTE/public_html ==="
rsync "${FLAGS[@]}" -e "$SSH" \
    --exclude='/index.php' --exclude='/storage' --exclude='/hot' --exclude='.DS_Store' \
    public/ "$HOST:$REMOTE/public_html/"

echo "Xong. Tiếp theo: SSH vào server chạy package:discover / migrate / cache (xem đầu file)."
