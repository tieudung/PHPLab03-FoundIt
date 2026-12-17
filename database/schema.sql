-- FoundIt — Campus Lost & Found (PHPLab03)
-- Chạy toàn bộ file này trong phpMyAdmin (tab SQL) hoặc:
--   mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;

DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

-- Bảng người dùng: chỉ lưu password_hash, không lưu mật khẩu thô.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng tin nhặt được đồ (items)
CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description TEXT         NOT NULL,
  category    ENUM('electronics','documents','wallet','clothing','other') NOT NULL,
  location    VARCHAR(100) NOT NULL,
  found_date  DATE         NOT NULL,
  status      ENUM('open','returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_items_status_date (status, found_date),
  INDEX idx_items_category (category),
  INDEX idx_items_user (user_id),
  CONSTRAINT fk_items_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tài khoản mẫu (mỗi tài khoản có salt & bcrypt hash riêng biệt):
--   admin   / Admin@123    (role admin - Phòng Công tác Sinh viên)
--   student / Student@123  (role user  - Nguyễn Văn An)
--   lan     / Student@123  (role user  - Lê Thị Lan)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'admin@foundit.local',   'Phòng Công tác SV', '$2y$10$OtTZQpnIwc0XB6fdDQa4P.fhbCoRJLh087rhg7.c.qvTO3MC1fvoS', 'admin'),
 ('student', 'student@foundit.local', 'Nguyễn Văn An',     '$2y$10$KoZRav1uYTsw9A76guL5MO299B2oR4S2dI919ZTijbfml8nh7m0wq', 'user'),
 ('lan',     'lan@foundit.local',     'Lê Thị Lan',        '$2y$10$PUiDEsX8YI90DOOOWtmoZ.pVUfBgQL7HsdGxKDu7i3uJ8WuhcLK0K', 'user');

-- 10 tin mẫu (9 tin open để kiểm tra phân trang 8 tin/trang + 1 tin returned)
INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES
 (3, 'Tai nghe Bluetooth màu trắng', 'Hộp sạc tai nghe không dây màu trắng có vỏ silicon trong suốt, nhặt ở bàn tự học.',        'electronics', 'Thư viện tầng 2',    '2026-12-10', 'open',     'seed_airpods.jpg'),
 (3, 'Áo khoác nỉ màu xanh rêu',     'Áo khoác nỉ có mũ size M bị bỏ quên trên ghế đá sau tiết thể dục chiều thứ Năm.',           'clothing',    'Sân thể chất',       '2026-12-08', 'open',     'seed_hoodie.jpg'),
 (2, 'Cục sạc laptop Type-C 65W',    'Bộ sạc laptop màu đen chân dẹt còn cắm ở hàng máy thứ ba gần cửa sổ phòng thực hành.',      'electronics', 'Phòng máy F204',     '2026-12-07', 'open',     'seed_adapter.jpg'),
 (3, 'Bình giữ nhiệt xanh dương',    'Bình nước inox 500ml màu xanh dương đậm, trên thân có vết xước nhẹ gần đáy bình.',           'other',       'Giảng đường B1',     '2026-12-06', 'open',     'seed_thermos.jpg'),
 (2, 'Hộp kính cận gọng kim loại',   'Kính cận gọng tròn mảnh đựng trong hộp vải màu xám để quên ở hàng ghế giữa hội trường.',     'other',       'Hội trường I',       '2026-12-05', 'open',     'seed_glasses.jpg'),
 (2, 'Chùm chìa khoá xe máy Honda',  'Chìa khoá xe gắn kèm thẻ gửi xe và móc khoá dây vải màu xanh dương, nhặt gần lối ra.',       'other',       'Nhà xe cổng sau',    '2026-12-03', 'open',     'seed_keyring.jpg'),
 (3, 'Thẻ sinh viên khoa Toán-Tin',  'Thẻ sinh viên rơi cạnh máy photocopy, hiện em đã gửi lại quầy trực thư viện để bảo quản.',   'documents',   'Thư viện tầng 1',    '2026-12-01', 'open',     'seed_studentid.jpg'),
 (2, 'Ví da màu đen có thẻ ngân hàng','Ví da nam màu đen bên trong có thẻ ATM và giấy gửi xe, liên hệ đọc đúng thông tin nhận lại.','wallet',     'Căng tin toà C',     '2026-11-29', 'open',     'seed_wallet.jpg'),
 (3, 'Máy tính Casio FX-580VNX',     'Máy tính cầm tay Casio màu đen có nắp trượt, phía sau dán một mảnh giấy nhỏ ghi tên lớp.',   'electronics', 'Phòng học C302',     '2026-11-26', 'open',     'seed_casio.jpg'),
 (2, 'USB Sandisk 64GB màu đỏ đen',  'USB cắm quên ở máy tính số 12 sau buổi thực hành PHP, chủ nhân đã liên hệ nhận lại.',        'electronics', 'Phòng máy F202',     '2026-11-22', 'returned', 'seed_usb.jpg');
