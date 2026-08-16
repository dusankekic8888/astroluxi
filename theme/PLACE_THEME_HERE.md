# Đặt file theme WoodMart tại đây

WoodMart là theme **trả phí** trên ThemeForest. Sau khi mua, bạn tải về và đặt file zip vào thư mục này:

```
theme/
 ├─ woodmart.zip            ← file theme chính (Theme Files / Installable WordPress file)
 └─ woodmart-child.zip      ← (tuỳ chọn) child theme đi kèm
```

## Khi đã có file zip

Cài theme bằng WP-CLI (chạy từ thư mục gốc dự án):

```bash
# Copy zip vào container rồi cài
docker compose cp ./theme/woodmart.zip wpcli:/tmp/woodmart.zip
docker compose run --rm wpcli theme install /tmp/woodmart.zip --activate
```

Hoặc qua giao diện: **Bảng điều khiển → Giao diện → Thêm mới → Tải lên giao diện**.

## Import demo "Hardware"

1. Vào **WoodMart → Setup Wizard** (hoặc **WoodMart → Theme Settings → Dashboard**).
2. Nhập **license key** (Purchase Code từ ThemeForest) để kích hoạt.
3. Cài các plugin bắt buộc khi được nhắc (WooCommerce, WPBakery/Elementor, WoodMart Core...).
4. Ở bước **Import Demo**, chọn demo **Hardware** → Import.

> Lưu ý: bước import demo cần kết nối Internet để tải nội dung mẫu từ máy chủ XTemplate,
> và cần license hợp lệ. Không thể import nếu chưa kích hoạt bản quyền.
