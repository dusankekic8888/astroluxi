#!/usr/bin/env bash
# ============================================================
#  Tự động cài WordPress + WooCommerce qua WP-CLI
#  Chạy: bash scripts/setup.sh
#  (Yêu cầu: đã `docker compose up -d` và WordPress đang chạy)
# ============================================================
set -euo pipefail

cd "$(dirname "$0")/.."

# Nạp biến từ .env
set -a; source .env; set +a

WP="docker compose run --rm wpcli"

echo "==> Chờ database sẵn sàng..."
until docker compose exec -T db mysqladmin ping -h localhost -p"${MYSQL_ROOT_PASSWORD}" --silent >/dev/null 2>&1; do
  sleep 2
done

echo "==> Kiểm tra WordPress đã cài chưa..."
if $WP core is-installed 2>/dev/null; then
  echo "    WordPress đã được cài. Bỏ qua bước core install."
else
  echo "==> Cài WordPress core..."
  $WP core install \
    --url="${SITE_URL}" \
    --title="${SITE_TITLE}" \
    --admin_user="${ADMIN_USER}" \
    --admin_password="${ADMIN_PASSWORD}" \
    --admin_email="${ADMIN_EMAIL}" \
    --skip-email
fi

echo "==> Cài & kích hoạt WooCommerce..."
$WP plugin install woocommerce --activate

echo "==> Thiết lập ngôn ngữ tiếng Việt (tuỳ chọn)..."
$WP language core install vi || true
$WP site switch-language vi || true

echo "==> Đặt permalink dạng đẹp..."
$WP rewrite structure '/%postname%/' --hard || true

echo ""
echo "============================================================"
echo " HOÀN TẤT!"
echo "   Trang chủ : ${SITE_URL}"
echo "   Quản trị  : ${SITE_URL}/wp-admin  (user: ${ADMIN_USER})"
echo "   phpMyAdmin: http://localhost:${PHPMYADMIN_PORT}"
echo ""
echo " Bước tiếp theo: đặt woodmart.zip vào thư mục ./theme/"
echo " rồi xem theme/PLACE_THEME_HERE.md để cài theme & import demo Hardware."
echo "============================================================"
