# AstroLuxi Hardware — WordPress + WooCommerce

Website thương mại điện tử linh kiện / PC gaming dựng trên **WordPress + WooCommerce**,
chạy local bằng **Docker**. Giao diện là theme tùy chỉnh **`astroluxi-hardware`** (nền tối),
dựng lại layout của demo *WoodMart Hardware* mà **không cần mua theme trả phí**.

## Yêu cầu
- Docker + Docker Compose (đã có sẵn trên máy).
- (Tùy chọn) Nếu muốn dùng theme WoodMart gốc trả phí: đặt `woodmart.zip` vào `./theme/`
  — xem [`theme/PLACE_THEME_HERE.md`](theme/PLACE_THEME_HERE.md).

## Theme tùy chỉnh `astroluxi-hardware`
Nằm tại `wp-content/themes/astroluxi-hardware/`. Tái hiện trang chủ Hardware:
hero slider, danh mục, lưới sản phẩm (kéo từ WooCommerce), gói PC dựng sẵn,
gallery, testimonial, blog, newsletter, footer. Tương thích WooCommerce, responsive.

## Cấu trúc dự án
```
astroluxi/
├─ docker-compose.yml      # WordPress + MySQL + phpMyAdmin + WP-CLI
├─ .env                    # Credentials & cấu hình (ĐỔI mật khẩu!)
├─ config/uploads.ini      # Tăng giới hạn upload PHP (import demo nặng)
├─ scripts/setup.sh        # Tự động cài WordPress core + WooCommerce
├─ theme/                  # Đặt woodmart.zip ở đây
└─ wp-content/             # Themes, plugins, uploads (mount vào container)
```

## Khởi động nhanh

```bash
# 1) Bật các container
docker compose up -d

# 2) Đợi ~30s rồi cài WordPress + WooCommerce tự động
bash scripts/setup.sh
```

Truy cập (cổng 8090/8091 vì 8080/8081 đã bị project Docker khác chiếm):
- Trang chủ: http://localhost:8090
- Quản trị: http://localhost:8090/wp-admin
- phpMyAdmin: http://localhost:8091

> Tài khoản admin lấy từ `.env` (`ADMIN_USER` / `ADMIN_PASSWORD`).

## Cài theme WoodMart & import demo Hardware
Xem hướng dẫn chi tiết trong [`theme/PLACE_THEME_HERE.md`](theme/PLACE_THEME_HERE.md).

Tóm tắt:
```bash
docker compose cp ./theme/woodmart.zip wpcli:/tmp/woodmart.zip
docker compose run --rm wpcli theme install /tmp/woodmart.zip --activate
```
Sau đó vào **WoodMart → Setup Wizard**, nhập license, import demo **Hardware**.

## Lệnh thường dùng
```bash
docker compose ps                          # Trạng thái container
docker compose logs -f wordpress           # Xem log WordPress
docker compose run --rm wpcli plugin list  # Danh sách plugin
docker compose down                        # Dừng (giữ dữ liệu)
docker compose down -v                     # Dừng + XOÁ dữ liệu DB
```

## Lưu ý bảo mật
- Đổi toàn bộ mật khẩu trong `.env` trước khi dùng thật.
- `.env` và theme trả phí đã được `.gitignore` — không commit công khai.
- Cấu hình này dành cho **phát triển local**, chưa tối ưu cho production.
