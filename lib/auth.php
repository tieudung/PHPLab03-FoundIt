<?php
declare(strict_types=1);
// Authentication (xác thực người dùng) và Authorization (RBAC + Ownership).

/** Lưu trạng thái đăng nhập vào session và đổi session ID chống session fixation (A03). */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

/** Đăng xuất sạch ở cả hai phía: dữ liệu session trên server và cookie trình duyệt (A03). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 3600,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
}

/**
 * Lấy thông tin user đang đăng nhập từ DB mỗi request (có cache static trong 1 request)
 * để quyền hạn luôn đồng bộ nếu admin vừa nâng/hạ vai trò.
 */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];
    return $cache = $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/** Hiển thị trang lỗi HTTP chuẩn (403, 404) kèm giao diện thống nhất rồi dừng thực thi. */
function render_error_page(PDO $pdo, int $code, string $heading, string $message): never
{
    http_response_code($code);
    $pageTitle = $heading;
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel center error-box">'
       . '<h1>' . e((string)$code) . '</h1>'
       . '<p>' . e($message) . '</p>'
       . '<p><a class="btn" href="index.php">Về danh sách</a></p>'
       . '</section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}

/** Cửa 1: yêu cầu đăng nhập. Chưa đăng nhập -> redirect sang login.php. */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}

/** Cửa 2 (RBAC): yêu cầu đúng vai trò (ví dụ admin). Sai vai trò -> HTTP 403 (M01). */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        render_error_page(
            $pdo,
            403,
            '403 Forbidden',
            'Bạn đã đăng nhập nhưng không có quyền truy cập trang này.'
        );
    }
    return $user;
}

/** Kiểm tra quyền quản lý một tin đăng: chỉ chủ tin hoặc admin (O01). */
function can_manage_item(?array $user, array $item): bool
{
    if ($user === null) {
        return false;
    }
    if (is_admin($user)) {
        return true;
    }
    return (int)$item['user_id'] === (int)$user['id'];
}

/**
 * Hàm gác cửa cho sửa / xoá / đổi trạng thái tin:
 * 1) Bắt buộc đăng nhập (chưa đăng nhập -> login.php)
 * 2) Kiểm tra id hợp lệ và tìm tin trong DB (không tồn tại -> 404)
 * 3) Kiểm tra quyền sở hữu hoặc admin (không có quyền -> 403)
 *
 * @return array{user: array, item: array}
 */
function require_item_manager(PDO $pdo, mixed $rawId): array
{
    $user = require_login($pdo);

    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $item = false;
    if ($id !== false) {
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
    }

    if (!$item) {
        render_error_page(
            $pdo,
            404,
            '404 Không tìm thấy',
            'Tin đăng không tồn tại hoặc đã bị xoá.'
        );
    }

    if (!can_manage_item($user, $item)) {
        render_error_page(
            $pdo,
            403,
            '403 Forbidden',
            'Bạn chỉ được sửa hoặc xoá tin đăng của chính mình.'
        );
    }

    return ['user' => $user, 'item' => $item];
}
