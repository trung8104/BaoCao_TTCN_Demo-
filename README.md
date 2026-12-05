# Sổ tay hướng dẫn canh tác cà chua (PHP + MySQL)

Website thông tin về canh tác cà chua, gồm trang người xem và trang quản trị. Viết bằng PHP thuần (PDO) + MySQL, giao diện Bootstrap 5.

## Cài đặt (XAMPP)
1. Giải nén vào `C:\xampp\htdocs\tomato-guide` (đúng tên thư mục, nếu đổi tên thì sửa `base_url` trong `config/config.php`).
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Mở http://localhost/phpmyadmin → tab **Nhập (Import)** → chọn `database.sql` → Thực hiện.
4. Import tiếp `database_personalization_migration.sql` để tạo tài khoản người trồng, hồ sơ vườn, lịch sử canh tác và dữ liệu 5 nhóm giống.
5. Import `database_comments_migration.sql` để bật bình luận dưới bài viết.
6. (Tùy chọn) Import `sample_data.sql` để thêm bài viết, sâu bệnh và triệu chứng mẫu cho phần gợi ý theo giai đoạn và bảng hỏi.
7. Đăng nhập quản trị bằng `admin` / `Tomato@123`. Với CSDL đã tồn tại, import lại `database.sql` một lần để đặt mật khẩu admin về mặc định. Xem `docs/admin-login.md`, rồi **xóa file `setup_admin.php`** sau cài đặt.
8. Xem website: http://localhost/tomato-guide/ — Quản trị: http://localhost/tomato-guide/admin/login.php

Cần internet khi chạy vì Bootstrap tải từ CDN. Mật khẩu MySQL mặc định của XAMPP là rỗng; nếu khác, sửa `config/config.php`.

## Chức năng
**Người xem:** trang chủ; danh sách bài viết có tìm kiếm, lọc theo chuyên mục và giai đoạn sinh trưởng, phân trang; trang chi tiết bài viết (ảnh, bài liên quan, đếm lượt xem); xem bình luận đã duyệt và gửi bình luận sau khi đăng nhập; tra cứu sâu bệnh theo tên, loại và nhiều triệu chứng; tìm kiếm tổng hợp; góc kinh nghiệm đã duyệt.

**Quản trị:** đăng nhập/đăng xuất, phân quyền admin/editor/người trồng; tổng quan thống kê; CRUD bài viết (nháp/đăng, ảnh đại diện, nhiều ảnh), sâu bệnh (gắn triệu chứng, ảnh), triệu chứng, chuyên mục, giai đoạn sinh trưởng; thư viện ảnh; quản lý tài khoản, duyệt đóng góp và bình luận (chỉ admin).

**Cá nhân hóa:** tài khoản người trồng; hồ sơ vùng trồng/cách trồng; lịch nhiều vụ lưu trong MySQL; đánh dấu công việc; theo dõi giai đoạn cây; lưu ngày thu hoạch và sản lượng để so sánh các vụ cùng giống; gợi ý bài viết và sâu bệnh từ CSDL theo giai đoạn; bảng hỏi triệu chứng nhiều bước; nhật ký dấu hiệu sâu bệnh; góp ý/kinh nghiệm có bước duyệt quản trị viên. Danh mục giống chỉ gồm Savior/VT3, CVR9, Cherry NT10, Beef và Trang Nông TN30/TN24. Các mốc chín thiếu dữ liệu riêng được gắn nhãn ước tính.

## Cấu trúc thư mục
| Thư mục / file | Phụ trách | Nội dung |
|---|---|---|
| `database.sql`, `database_personalization_migration.sql`, `database_comments_migration.sql`, `config/`, `includes/db.php` | Trung | CSDL gốc và phần mở rộng cá nhân hóa/bình luận, kết nối, cấu hình |
| `admin/`, `includes/auth.php`, `includes/simple_crud.php`, `includes/admin_*.php`, `uploads/` | Dũng | Trang quản trị, đăng nhập, upload |
| `public/` (trừ giao diện trang chủ), `includes/functions_public.php` | Quang Anh | Trang người xem, truy vấn, tìm kiếm |
| `assets/`, `includes/header.php`, `includes/footer.php`, `public/calendar.php` | Vũ | CSS, JS, layout, khu vườn cá nhân |
| `docs/`, `sample_data.sql` | Giang | Báo cáo, test case, nội dung, ERD (`docs/erd.mmd`) |
| `includes/helpers.php` | Cả nhóm | Hàm dùng chung (CSRF, slug, upload, phân trang) |

## Cách nhập nội dung bài viết
Trong ô Nội dung: dòng bắt đầu bằng `## ` là tiêu đề mục; dòng bắt đầu bằng `- ` là gạch đầu dòng; để trống một dòng để xuống đoạn mới. Nội dung luôn được escape, không chèn được HTML hay script.

## Bảo mật đã áp dụng
- PDO prepared statement cho mọi truy vấn (chống SQL injection); từ khóa LIKE được escape ký tự đặc biệt.
- `htmlspecialchars` khi in dữ liệu ra HTML (chống XSS); nội dung bài viết qua `render_content()`.
- CSRF token cho mọi form POST; mật khẩu băm bằng `password_hash`; `session_regenerate_id` khi đăng nhập; khóa 5 phút sau 5 lần đăng nhập sai.
- Upload ảnh: kiểm tra nội dung thật bằng `getimagesize` (không tin phần mở rộng), giới hạn dung lượng, đổi tên ngẫu nhiên; `uploads/.htaccess` chặn chạy PHP.

## Quy ước làm việc nhóm
- Tên bảng, cột: tiếng Anh, `snake_case`. Chỉ Trung được đổi cấu trúc bảng; cần thêm cột thì báo Trung.
- Mỗi người một nhánh: `dung-admin`, `quanganh-public`, `vu-ui`. Chỉ Trung gộp vào `main`.
- Không commit `config/config.php` và ảnh trong `uploads/`. Đẩy code lên GitHub cuối mỗi buổi làm.

## Lưu ý
- `sample_data.sql` chỉ là nội dung khái quát để minh họa. Giang cần thay bằng tài liệu có nguồn rõ ràng trước khi nộp báo cáo.
- Khi triển khai lên hosting: đổi `base_url`, `db_*` trong `config/config.php`, xóa `setup_admin.php`, đổi mật khẩu admin.
