<?php
require __DIR__ . '/lib/bootstrap.php';

// O02: chỉ chấp nhận POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

// O01: chỉ chủ tin hoặc admin mới được đổi trạng thái
$ctx  = require_item_manager($pdo, $_POST['id'] ?? null);
$item = $ctx['item'];

$newStatus = $item['status'] === 'open' ? 'returned' : 'open';
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$newStatus, (int)$item['id']]);

flash(
    'success',
    $newStatus === 'returned'
        ? 'Đã đánh dấu món đồ là Đã trả lại.'
        : 'Đã mở lại tin đăng (Đang chờ chủ).'
);
redirect_to('item.php?id=' . (int)$item['id']);
