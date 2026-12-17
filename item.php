<?php
require __DIR__ . '/lib/bootstrap.php';

// D01: kiểm tra id hợp lệ; sai định dạng hoặc không tồn tại -> HTTP 404
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare(
        'SELECT i.*, u.username, u.full_name, u.email
         FROM items i
         JOIN users u ON u.id = i.user_id
         WHERE i.id = ?'
    );
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}

if (!$item) {
    render_error_page($pdo, 404, '404 Không tìm thấy', 'Tin đăng không tồn tại hoặc đã bị xoá.');
}

$me = current_user($pdo);
$canManage = can_manage_item($me, $item);

$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<p class="back-link"><a href="index.php">← Danh sách tin</a></p>

<section class="detail-grid">
  <div class="detail-photo panel">
    <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
  </div>

  <div class="detail-info panel">
    <span class="cat-label"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?></span>
    <h1 class="detail-title"><?= e($item['title']) ?></h1>
    <p>
      <span class="status status-<?= e($item['status']) ?>">
        <?= e(STATUSES[$item['status']] ?? $item['status']) ?>
      </span>
    </p>

    <dl class="meta-list">
      <dt>Nơi nhặt được</dt>
      <dd><?= e($item['location']) ?></dd>

      <dt>Ngày nhặt được</dt>
      <dd><?= e(format_date_vn($item['found_date'])) ?></dd>

      <dt>Người đăng</dt>
      <dd><?= e($item['full_name']) ?> (@<?= e($item['username']) ?>)</dd>

      <?php if ($me): ?>
        <dt>Liên hệ</dt>
        <dd><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></dd>
      <?php endif; ?>
    </dl>

    <div class="desc-box"><?= nl2br(e($item['description'])) ?></div>

    <?php if (!$me): ?>
      <div class="guest-notice">
        <a href="login.php">Đăng nhập</a> để xem email liên hệ của người nhặt được.
      </div>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <div class="detail-actions">
        <a class="btn ghost sm" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>

        <form method="post" action="item_status.php" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn sm">
            <?= $item['status'] === 'open' ? '✓ Đánh dấu đã trả' : '↺ Mở lại tin' ?>
          </button>
        </form>

        <form method="post" action="item_delete.php" class="inline"
              onsubmit="return confirm('Bạn chắc chắn muốn xoá tin đăng này?');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn danger sm">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
