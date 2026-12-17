<?php
// Thông số cấu hình của ứng dụng FoundIt.
// File config.php chứa mật khẩu DB nên nằm trong .gitignore, không đẩy lên GitHub.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'foundit',
        'user' => 'root',
        'pass' => '',          // XAMPP mặc định: user root, mật khẩu rỗng
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page'         => 8,                 // 8 tin mỗi trang (L03)
    'timezone'         => 'Asia/Ho_Chi_Minh',
];
