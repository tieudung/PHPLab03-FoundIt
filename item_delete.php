<?php
require __DIR__ . '/lib/bootstrap.php';

// O02: xoá tin bắt buộc dùng POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

// O01: kiểm tra đăng nhập -> tìm tin (404) -> kiểm tra quyền sở hữu hoặc admin (403)
$ctx  = require_item_manager($pdo, $_POST['id'] ?? null);
$item = $ctx['item'];

$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([(int)$item['id']]);

if ($stmt->rowCount() === 1) {
    // O03: xoá file ảnh cũ trong uploads/items/ sau khi xoá dòng DB thành công
    delete_upload('items', $item['photo']);
    flash('success', 'Đã xoá tin đăng #' . (int)$item['id'] . '.');
} else {
    flash('error', 'Không tìm thấy tin đăng để xoá.');
}

redirect_to('index.php');
