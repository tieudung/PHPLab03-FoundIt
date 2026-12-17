<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// Lấy các tin do chính người đang đăng nhập tạo (user_id từ session)
$stmt = $pdo->prepare(
    'SELECT id, title, category, location, found_date, status, photo
     FROM items
     WHERE user_id = ?
     ORDER BY found_date DESC, id DESC'
);
$stmt->execute([(int)$me['id']]);
$items = $stmt->fetchAll();

$totalCount    = count($items);
$openCount     = 0;
$returnedCount = 0;
foreach ($items as $it) {
    if ($it['status'] === 'returned') {
        $returnedCount++;
    } else {
        $openCount++;
    }
}

$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Tin của tôi</h1>
    <p class="muted"><?= $totalCount ?> tin · <?= $openCount ?> đang chờ chủ · <?= $returnedCount ?> đã trả lại</p>
  </div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>

<?php if (!$items): ?>
  <div class="panel empty">
    Bạn chưa đăng tin nào. <a href="item_create.php">Đăng tin đầu tiên ngay</a>.
  </div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $item): ?>
      <article class="card">
        <a class="thumb" href="item.php?id=<?= (int)$item['id'] ?>">
          <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
        </a>
        <div class="card-body">
          <span class="cat-label"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?></span>
          <h3><a href="item.php?id=<?= (int)$item['id'] ?>"><?= e($item['title']) ?></a></h3>
          <p class="muted small">📍 <?= e($item['location']) ?> · <?= e(format_date_vn($item['found_date'])) ?></p>
          <p class="card-meta">
            <span class="status status-<?= e($item['status']) ?>">
              <?= e(STATUSES[$item['status']] ?? $item['status']) ?>
            </span>
            <span class="muted small">· đăng bởi <?= e($me['username']) ?></span>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
