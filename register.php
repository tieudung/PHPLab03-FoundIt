<?php
require __DIR__ . '/lib/bootstrap.php';
if (current_user($pdo)) {
    redirect_to('index.php');
}

$data   = ['username' => '', 'email' => '', 'full_name' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    $data['username']  = input_string($_POST, 'username');
    $data['email']     = input_string($_POST, 'email');
    $data['full_name'] = input_string($_POST, 'full_name');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    // A01
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $data['username'])) {
        $errors['username'] = 'Username 3–30 ký tự: chữ không dấu, số hoặc dấu _.';
    }
    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || strlen($data['email']) > 120) {
        $errors['email'] = 'Email không hợp lệ (tối đa 120 ký tự).';
    }
    $nameLen = mb_strlen($data['full_name'], 'UTF-8');
    if ($nameLen < 2 || $nameLen > 100) {
        $errors['full_name'] = 'Họ tên từ 2 đến 100 ký tự.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Mật khẩu tối thiểu 8 ký tự.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Xác nhận mật khẩu không khớp.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$data['username'], $data['email']]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $data['username']) === 0) {
                $errors['username'] = 'Username đã được sử dụng.';
            }
            if (strcasecmp($row['email'], $data['email']) === 0) {
                $errors['email'] = 'Email đã được sử dụng.';
            }
        }
    }

    // A01 & A02:password_hash(), role 'user'
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['username'],
                $data['email'],
                $data['full_name'],
                password_hash($password, PASSWORD_DEFAULT),
                'user',
            ]);
            flash('success', 'Đăng ký thành công. Mời bạn đăng nhập.');
            redirect_to('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors['username'] = 'Username hoặc email vừa được người khác sử dụng.';
            } else {
                error_log('Register failed: ' . $ex->getMessage());
                $errors['form'] = 'Không tạo được tài khoản. Vui lòng thử lại.';
            }
        }
    }
}

$pageTitle = 'Đăng ký';
require __DIR__ . '/partials/header.php';
?>
<section class="auth-box panel">
  <h1>Tạo tài khoản</h1>
  <?php if (isset($errors['form'])): ?>
    <div class="alert alert-error"><?= e($errors['form']) ?></div>
  <?php endif; ?>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($data['username']) ?>" autocomplete="username"></label>
    <?php if (isset($errors['username'])): ?><p class="err"><?= e($errors['username']) ?></p><?php endif; ?>

    <label>Email <input name="email" type="email" value="<?= e($data['email']) ?>"></label>
    <?php if (isset($errors['email'])): ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?>

    <label>Họ và tên <input name="full_name" value="<?= e($data['full_name']) ?>"></label>
    <?php if (isset($errors['full_name'])): ?><p class="err"><?= e($errors['full_name']) ?></p><?php endif; ?>

    <label>Mật khẩu <input name="password" type="password" autocomplete="new-password"></label>
    <?php if (isset($errors['password'])): ?><p class="err"><?= e($errors['password']) ?></p><?php endif; ?>

    <label>Nhập lại mật khẩu <input name="password_confirm" type="password" autocomplete="new-password"></label>
    <?php if (isset($errors['password_confirm'])): ?><p class="err"><?= e($errors['password_confirm']) ?></p><?php endif; ?>

    <button class="btn block" style="margin-top:16px">Đăng ký</button>
  </form>
  <p class="muted center" style="margin-top:14px">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
