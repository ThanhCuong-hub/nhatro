# 🏠 TrọSinhViên – Cổng thông tin tìm kiếm và đánh giá nhà trọ sinh viên

Đồ án chuyên ngành – Khoa Công nghệ Thông tin, Trường Đại học Công nghệ Sài Gòn (STU).

- **Giảng viên hướng dẫn:** ThS. Bùi Nhật Bằng
- **Sinh viên thực hiện (Nhóm 32):**
  1. **Phương Thanh Cường** – DH52300222 (Quản lý & Kiểm duyệt tin đăng, CSDL, bảo mật lõi)
  2. **Nguyễn Quốc Anh** – DH52300059 (Tìm kiếm, bản đồ bán kính, đánh giá, xác thực tài khoản)

---

## ✨ Tính năng chính

- **Người đi thuê / Khách vãng lai:**
  - Tìm kiếm & lọc phòng trọ đa tiêu chí (từ khóa, Tỉnh/Thành, Phường/Xã, mức giá, diện tích, sắp xếp).
  - Khoanh vùng tìm kiếm theo bán kính (1–20 km) trên bản đồ tương tác **Leaflet/OpenStreetMap** (kết hợp Bounding Box & công thức Haversine).
  - Xem chi tiết phòng trọ (Carousel ảnh, Lightbox phóng to, chỉ đường Google Maps).
  - Lưu/bỏ lưu tin yêu thích, chấm điểm 1–5 sao và viết đánh giá thực tế.
- **Chủ trọ:**
  - Đăng tin mới, chỉnh sửa, xóa tin kèm tải lên ảnh đại diện và bộ sưu tập ảnh chi tiết.
  - Chọn tọa độ phòng trực tiếp trên bản đồ hoặc lấy GPS hiện tại.
  - Chuyển đổi nhanh trạng thái **Còn trống / Đã cho thuê**.
- **Quản trị viên (Admin):**
  - Kiểm duyệt (Duyệt / Từ chối) tin đăng mới hoặc tin vừa chỉnh sửa.
  - Tra cứu và Khóa / Mở khóa tài khoản người dùng.

---

## 🛠️ Công nghệ sử dụng

- **Front-end:** HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons
- **Bản đồ số (GIS):** Leaflet.js 1.9.4 & OpenStreetMap
- **Back-end:** PHP 8.3 (PDO Prepared Statements, CSRF Token, `password_hash`)
- **Cơ sở dữ liệu:** MySQL 8.4 (WampServer, phpMyAdmin)

---

## 🚀 Hướng dẫn cài đặt và chạy trên Localhost

1. **Sao chép mã nguồn** vào thư mục web của WampServer (ví dụ: `D:\Wampserver\wamp64\www\nhatro`).
2. **Khởi động WampServer** (đảm bảo Apache và MySQL đều đang chạy).
3. **Tạo và nhập cơ sở dữ liệu:**
   - Mở **phpMyAdmin**.
   - Tạo database mới tên **`ql_nhatro`** (collation: `utf8mb4_unicode_ci`).
   - Chọn tab **Import (Nhập)** → chọn file **`ql_nhatro.sql`** trong thư mục dự án → bấm **Go (Nhập)**.
   - *(Lưu ý: Nếu import đè lên database đã có sẵn dữ liệu cũ, hãy bỏ tick mục "Cho phép kiểm tra khóa ngoại / Enable foreign key checks".)*
4. **Cấu hình kết nối MySQL (nếu cần):**
   - Mặc định hệ thống trong `config/db.php` tự động dò các cổng MySQL phổ biến (`3306`, `3309`, `3307`, `3308`).
   - Nếu máy bạn dùng cổng khác, hãy thêm cổng đó vào mảng `$ports` trong `config/db.php`.
5. **Mở trình duyệt** và truy cập: http://localhost/nhatro