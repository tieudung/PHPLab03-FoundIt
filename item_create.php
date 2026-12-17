<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo); // C01

$data = [
    'title'       => '',
    'category'    => '',
    'found_date'  => date('Y-m-d'),
    'location'    => '',
    'description' => '',
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $photo = null;
    if (!$errors) {
        // C03
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes'], true);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } else {
            $photo = $up['name'];
        }
    }

    if (!$errors) {
        try {
            // user_id luon lay tu session ($me['id']), cam lay tu $_POST (C02)
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, description, category, location, found_date, status, photo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int)$me['id'],
                $data['title'],
                $data['description'],
                $data['category'],
                $data['location'],
                $data['found_date'],
                'open',
                $photo,
            ]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', 'Đã đăng tin. Cảm ơn bạn đã giúp tìm lại đồ!');
            redirect_to('item.php?id=' . $newId);
        } catch (PDOException $ex) {
            error_log('Create item failed: ' . $ex->getMessage());
            delete_upload('items', $photo); // DB bug -> clear file vua upload de tranh file mo coi
            $errors['form'] = 'Không lưu được tin đăng. Vui lòng thử lại.';
        }
    }
}

$pageTitle     = 'Đăng tin nhặt được đồ';
$submitLabel   = 'Đăng tin';
$photoRequired = true;
$cancelUrl     = 'index.php';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Đăng tin nhặt được đồ</h1></div>
</section>
<?php if (isset($errors['form'])): ?>
  <div class="alert alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
