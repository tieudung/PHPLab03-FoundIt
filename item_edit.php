<?php
require __DIR__ . '/lib/bootstrap.php';

// Hàm gác cửa: kiểm tra đăng nhập -> tìm tin (404) -> kiểm tra chủ tin hoặc admin (403) (O01)
$ctx  = require_item_manager($pdo, $_GET['id'] ?? null);
$me   = $ctx['user'];
$item = $ctx['item'];

$data = [
    'title'       => $item['title'],
    'category'    => $item['category'],
    'found_date'  => $item['found_date'],
    'location'    => $item['location'],
    'description' => $item['description'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $photo    = $item['photo'];
    $newPhoto = null;
    if (!$errors) {
        // Khi sửa tin, thay ảnh là không bắt buộc
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes'], false);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $newPhoto = $up['name'];
            $photo    = $newPhoto;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE items
                 SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['category'],
                $data['location'],
                $data['found_date'],
                $photo,
                (int)$item['id'],
            ]);

            // Chỉ xoá file ảnh cũ sau khi UPDATE thành công (O03)
            if ($newPhoto !== null && $newPhoto !== $item['photo']) {
                delete_upload('items', $item['photo']);
            }

            flash('success', 'Đã cập nhật tin đăng #' . (int)$item['id'] . '.');
            redirect_to('item.php?id=' . (int)$item['id']);
        } catch (PDOException $ex) {
            error_log('Update item failed: ' . $ex->getMessage());
            delete_upload('items', $newPhoto); // DB lỗi -> dọn file mới vừa lưu
            $errors['form'] = 'Không cập nhật được tin đăng. Vui lòng thử lại.';
        }
    }
}

$pageTitle     = 'Sửa tin đăng #' . (int)$item['id'];
$submitLabel   = 'Lưu thay đổi';
$photoRequired = false;
$currentPhoto  = $item['photo'];
$cancelUrl     = 'item.php?id=' . (int)$item['id'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Sửa tin đăng #<?= (int)$item['id'] ?></h1></div>
</section>
<?php if (isset($errors['form'])): ?>
  <div class="alert alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
