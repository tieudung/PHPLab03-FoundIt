<?php
declare(strict_types=1);

// Whitelist danh mục và trạng thái dùng chung toàn hệ thống
const CATEGORIES = [
    'electronics' => 'Đồ điện tử',
    'documents'   => 'Giấy tờ / thẻ',
    'wallet'      => 'Ví / tiền',
    'clothing'    => 'Quần áo / balo',
    'other'       => 'Khác',
];

const STATUSES = [
    'open'     => 'Đang chờ chủ',
    'returned' => 'Đã trả lại',
];

/** Escape dữ liệu trước khi in ra HTML để chống XSS (S01). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuyển hướng 303 See Other rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Đọc chuỗi an toàn từ mảng GET/POST, tránh warning nếu client truyền mảng. */
function input_string(array $source, string $key, string $default = ''): string
{
    $val = $source[$key] ?? $default;
    return is_string($val) ? trim($val) : $default;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Gọi ở đầu mọi nhánh POST. Thiếu hoặc sai token -> HTTP 403. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Flash message (hiển thị 1 lần sau redirect) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function format_date_vn(?string $date): string
{
    if (!$date) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', substr($date, 0, 10));
    return $dt ? $dt->format('d/m/Y') : $date;
}

/* ---------- Validation tin nhặt được đồ (dùng chung cho create & edit) ---------- */

function validate_item(array $input): array
{
    $errors = [];

    $title       = input_string($input, 'title');
    $description = input_string($input, 'description');
    $category    = input_string($input, 'category');
    $location    = input_string($input, 'location');
    $foundDate   = input_string($input, 'found_date');

    $titleLen = mb_strlen($title, 'UTF-8');
    if ($titleLen < 3 || $titleLen > 120) {
        $errors['title'] = 'Tiêu đề từ 3 đến 120 ký tự.';
    }

    if (!isset(CATEGORIES[$category])) {
        $errors['category'] = 'Vui lòng chọn danh mục hợp lệ.';
    }

    $locLen = mb_strlen($location, 'UTF-8');
    if ($locLen < 2 || $locLen > 100) {
        $errors['location'] = 'Nơi nhặt được từ 2 đến 100 ký tự.';
    }

    $descLen = mb_strlen($description, 'UTF-8');
    if ($descLen < 10 || $descLen > 1000) {
        $errors['description'] = 'Mô tả từ 10 đến 1000 ký tự.';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $foundDate);
    if ($foundDate === '' || !$dt || $dt->format('Y-m-d') !== $foundDate) {
        $errors['found_date'] = 'Ngày nhặt được phải đúng định dạng YYYY-MM-DD.';
    } elseif ($foundDate > date('Y-m-d')) {
        $errors['found_date'] = 'Ngày nhặt được không thể ở tương lai.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'title'       => $title,
            'description' => $description,
            'category'    => $category,
            'location'    => $location,
            'found_date'  => $foundDate,
        ],
    ];
}
