#!/usr/bin/env bash
# Đẩy code từ máy local lên Hostinger bằng rsync (server không dùng git).
#   DRY=1 scripts/deploy.sh   -> chỉ xem trước file sẽ gửi / xoá, không đổi gì trên server
#   scripts/deploy.sh         -> đẩy thật
# Chỉ hỏi mật khẩu SSH 1 lần (dùng chung kết nối).
#
# Giữ nguyên trên server: .env, vendor, node_modules, storage, bootstrap/cache,
# public_html/index.php (đã sửa đường dẫn sang ../OptionsSwift) và symlink public_html/storage.
# Sau khi đẩy: chạy các lệnh composer / migrate / cache trên server (docs/production-checklist.md).
set -euo pipefail

HOST="u355882793@76.13.200.232"
PORT=65002
REMOTE="domains/phohoaviet.com"

cd "$(dirname "$0")/.."

if [ -n "$(git status --porcelain)" ]; then
    echo "Còn thay đổi chưa commit. Commit trước rồi deploy." >&2
    exit 1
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
    --exclude='/index.php' --exclude='/storage' --exclude='.DS_Store' \
    public/ "$HOST:$REMOTE/public_html/"

echo "Xong. Tiếp theo: SSH vào server chạy composer / migrate / cache."
