# FoundIt — Campus Lost & Found (PHPLab03)

Ứng dụng web PHP thuần kết hợp MySQL (PDO) xây dựng hệ thống đăng tin đồ thất lạc trong khuôn viên trường, áp dụng Prepared Statements, Authentication (`password_hash`/`password_verify`), phân quyền 2 lớp (RBAC + Ownership) và Upload ảnh an toàn 5 cửa.

## 1. Cấu trúc thư mục
- `database/schema.sql`: Script tạo database `foundit`, 2 bảng `users`, `items` cùng dữ liệu mẫu (3 tài khoản, 10 tin đăng).
- `config.example.php`: File cấu hình mẫu (copy thành `config.php` trên máy local; `config.php` nằm trong `.gitignore`).
- `lib/`:
  - `bootstrap.php`: Khởi tạo session cookie (`httponly`, `samesite=Lax`), timezone và nạp các thư viện dùng chung.
  - `db.php`: Kết nối MySQL bằng PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false`).
  - `functions.php`: Hằng `CATEGORIES`, `STATUSES`, `e()`, `redirect_to()`, CSRF, flash message, `validate_item()`.
  - `auth.php`: `login_user()`, `logout_user()`, `current_user()`, `require_login()`, `require_role()`, `can_manage_item()`, `require_item_manager()`.
  - `upload.php`: Hàm `save_uploaded_image()` 5 cửa (`finfo`, `random_bytes`, `move_uploaded_file`) và `delete_upload()`.
- `partials/`: `header.php`, `footer.php`, `item_form.php`.
- Các trang chức năng: `index.php`, `item.php`, `item_create.php`, `item_edit.php`, `item_status.php`, `item_delete.php`, `my_items.php`, `register.php`, `login.php`, `logout.php`, `profile.php`, `admin_users.php`, `db_test.php`.
- `uploads/.htaccess`: Chặn thực thi PHP và ẩn danh sách file trong thư mục `uploads/`.
- `sample-images/`: Ảnh mẫu cho dữ liệu seed, ảnh test upload, file giả mạo `shell.jpg` và file quá dung lượng `big-photo.jpg`.

## 2. Hướng dẫn cài đặt và chạy trên Localhost (XAMPP)
1. Copy thư mục `foundit` vào thư mục `htdocs` của XAMPP:
   - macOS: `/Applications/XAMPP/xamppfiles/htdocs/foundit`
   - Windows: `C:\xampp\htdocs\foundit`
2. Bật **Apache** và **MySQL** trong XAMPP Manager / Control Panel.
3. Mở `http://localhost/phpmyadmin`, vào tab **SQL**, dán toàn bộ nội dung file `database/schema.sql` rồi bấm **Go**.
4. Tạo file `config.php` từ `config.example.php` (chỉnh lại `user`/`pass`/`port` nếu khác mặc định của XAMPP):
   ```bash
   cp config.example.php config.php
   ```
5. Copy các ảnh mẫu cho dữ liệu seed vào `uploads/items/` (nếu clone từ GitHub về vì `uploads/items/*` nằm trong `.gitignore`) và cấp quyền ghi cho thư mục `uploads/` trên macOS (chỉ dùng cho môi trường local):
   ```bash
   cp sample-images/seed_*.jpg uploads/items/
   chmod -R 777 uploads
   ```
6. Kiểm tra kết nối PDO tại `http://localhost/foundit/db_test.php`, sau đó truy cập ứng dụng tại `http://localhost/foundit/`.

## 3. Tài khoản mẫu để kiểm thử
| Username | Mật khẩu | Vai trò |
| :--- | :--- | :--- |
| `admin` | `Admin@123` | `admin` (Phòng Công tác SV) |
| `student` | `Student@123` | `user` (Nguyễn Văn An) |
| `lan` | `Student@123` | `user` (Lê Thị Lan) |
