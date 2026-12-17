<?php
declare(strict_types=1);
// Nhận ảnh từ người dùng qua 5 cửa kiểm tra an toàn (C03, O03):
// 1) Lỗi upload & is_uploaded_file  2) Dung lượng <= 2 MB
// 3) MIME thật bằng finfo trong whitelist  4) Tên file mới ngẫu nhiên bằng random_bytes
// 5) Di chuyển vào thư mục uploads/<folder>/ bằng move_uploaded_file

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * @return array{ok: bool, name: ?string, error: ?string}
 */
function save_uploaded_image(?array $file, string $folder, int $maxBytes, bool $required = false): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'name' => null, 'error' => 'Vui lòng chọn ảnh món đồ (JPG, PNG hoặc WEBP).'];
        }
        return ['ok' => true, 'name' => null, 'error' => null];
    }

    // Cửa 1: kiểm tra mã lỗi upload (kể cả vượt giới hạn trong php.ini)
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'name' => null, 'error' => 'Ảnh vượt quá giới hạn dung lượng của server.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        return ['ok' => false, 'name' => null, 'error' => 'Upload thất bại (mã lỗi ' . (int)$file['error'] . ').'];
    }

    // Cửa 2: kiểm tra dung lượng thực tế server đo được
    if ((int)$file['size'] > $maxBytes) {
        $mb = round($maxBytes / (1024 * 1024), 1);
        return ['ok' => false, 'name' => null, 'error' => "Ảnh vượt quá giới hạn {$mb} MB."];
    }

    // Cửa 3: đọc MIME thật từ nội dung file bằng finfo (không tin $_FILES['type'] hay đuôi file)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!is_string($mime) || !isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return ['ok' => false, 'name' => null, 'error' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'];
    }

    // Cửa 4: tạo tên file mới ngẫu nhiên + đuôi từ whitelist
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];

    // Cửa 5: di chuyển file vào thư mục đích
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không tạo được thư mục lưu ảnh.'];
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không lưu được file ảnh.'];
    }

    return ['ok' => true, 'name' => $name, 'error' => null];
}

/** Xoá file ảnh cũ trong uploads/<folder>/. Dùng basename() tránh path traversal. */
function delete_upload(string $folder, ?string $name): void
{
    if ($name === null || $name === '') {
        return;
    }
    $path = __DIR__ . '/../uploads/' . $folder . '/' . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}

function upload_url(string $folder, ?string $name): ?string
{
    return $name ? 'uploads/' . $folder . '/' . rawurlencode(basename($name)) : null;
}
