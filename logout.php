<?php
require __DIR__ . '/lib/bootstrap.php';

// A03: đăng xuất chỉ nhận POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

logout_user();
session_start();
session_regenerate_id(true);
flash('success', 'Bạn đã đăng xuất.');
redirect_to('login.php');
