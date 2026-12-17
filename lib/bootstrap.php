<?php
declare(strict_types=1);
// Mọi trang require file này ở dòng đầu tiên, trước khi in bất kỳ HTML nào.

$config = require __DIR__ . '/../config.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Ho_Chi_Minh');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
require __DIR__ . '/db.php';            // khởi tạo $pdo
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
