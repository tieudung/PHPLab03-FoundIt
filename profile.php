<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

$fullName = $me['full_name'];
$errors   = [];

if (is_post()) {
    verify_csrf();
    $fullName = input_string($_POST, 'full_name');
    $nameLen  = mb_strlen($fullName, 'UTF-8');
    if ($nameLen < 2 || $nameLen > 100) {
        $errors['full_name'] = 'Họ tên từ 2 đến 100 ký tự.';
    }

    $avatar    = $me['avatar'];
    $newAvatar = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['avatar'] ?? null, 'avatars', $config['upload_max_bytes'], false);
        if (!$up['ok']) {
            $errors['avatar'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $newAvatar = $up['name'];
            $avatar    = $newAvatar;
        }
    }

    if (!$errors) {
        try {
            // Chỉ cập nhật hồ sơ của chính user đang đăng nhập (id lấy từ session)
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, avatar = ? WHERE id = ?');
            $stmt->execute([$fullName, $avatar, (int)$_SESSION['user_id']]);
            if ($newAvatar !== null && $newAvatar !== $me['avatar']) {
                delete_upload('avatars', $me['avatar']);
            }
            flash('success', 'Đã cập nhật hồ sơ.');
            redirect_to('profile.php');
        } catch (PDOException $ex) {
            error_log('Update profile failed: ' . $ex->getMessage());
            delete_upload('avatars', $newAvatar);
            $errors['form'] = 'Không cập nhật được hồ sơ. Vui lòng thử lại.';
        }
    }
}

$pageTitle = 'Hồ sơ của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Hồ sơ của tôi</h1></section>
<?php if (isset($errors['form'])): ?>
  <div class="alert alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>
<div class="profile">
  <aside class="panel center">
    <?php if ($me['avatar']): ?>
      <img class="avatar lg" src="<?= e(upload_url('avatars', $me['avatar'])) ?>" alt="Avatar">
    <?php else: ?>
      <span class="avatar lg initial"><?= e(mb_substr($me['full_name'], 0, 1, 'UTF-8')) ?></span>
    <?php endif; ?>
    <h2><?= e($me['full_name']) ?></h2>
    <p class="muted">@<?= e($me['username']) ?> · <?= e($me['email']) ?></p>
    <span class="role role-<?= e($me['role']) ?>"><?= e($me['role']) ?></span>
  </aside>
  <form class="panel form" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <label>Họ và tên <input name="full_name" value="<?= e($fullName) ?>"></label>
    <?php if (isset($errors['full_name'])): ?><p class="err"><?= e($errors['full_name']) ?></p><?php endif; ?>
    <label>Ảnh đại diện (JPG/PNG/WEBP, tối đa 2 MB)
      <input type="file" name="avatar" accept="image/*">
    </label>
    <?php if (isset($errors['avatar'])): ?><p class="err"><?= e($errors['avatar']) ?></p><?php endif; ?>
    <div class="actions"><button class="btn">Lưu hồ sơ</button></div>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
