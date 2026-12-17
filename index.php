<?php
require __DIR__ . '/lib/bootstrap.php';

// 1) GET (L01, L02, L03)
$q        = input_string($_GET, 'q');
$category = input_string($_GET, 'category');
$status   = input_string($_GET, 'status', 'open');
$page     = max(1, (int)(is_scalar($_GET['page'] ?? null) ? $_GET['page'] : 1));

// 2) Whitelist cho category và status
if ($category !== '' && !isset(CATEGORIES[$category])) {
    $category = '';
}
$allowedStatuses = ['open', 'returned', 'all'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'open';
}

// 3) ATTR_EMULATE_PREPARES = false
$conditions = [];
$params     = [];

if ($q !== '') {
    $escapedQ      = addcslashes($q, '\\_%');
    $conditions[]  = '(i.title LIKE :q1 OR i.location LIKE :q2)';
    $params[':q1'] = '%' . $escapedQ . '%';
    $params[':q2'] = '%' . $escapedQ . '%';
}
if ($category !== '') {
    $conditions[]       = 'i.category = :category';
    $params[':category'] = $category;
}
if ($status !== 'all') {
    $conditions[]     = 'i.status = :status';
    $params[':status'] = $status;
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

// 4) Đếm tổng số tin khớp bộ lọc để tính phân trang
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$perPage = (int)($config['per_page'] ?? 8);
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;

// 5) Lấy danh sách tin cho trang hiện tại (sắp xếp theo found_date mới nhất)
$sql = "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo, u.username
        FROM items i
        JOIN users u ON u.id = i.user_id
        $whereSql
        ORDER BY i.found_date DESC, i.id DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$hasFilter = ($q !== '' || $category !== '' || $status !== 'open');

$pageTitle = 'Đồ thất lạc trong campus';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted"><?= $total ?> tin đăng<?= $q !== '' ? ' khớp với “' . e($q) . '”' : '' ?></p>
  </div>
  <?php if ($me): ?>
    <a class="btn" href="item_create.php">+ Đăng tin mới</a>
  <?php endif; ?>
</section>

<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên món đồ hoặc nơi nhặt...">
  <select name="category">
    <option value="">Tất cả danh mục</option>
    <?php foreach (CATEGORIES as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Đang chờ chủ</option>
    <option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Đã trả lại</option>
    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Mọi trạng thái</option>
  </select>
  <button class="btn">Lọc</button>
  <?php if ($hasFilter): ?>
    <a class="btn ghost" href="index.php">Xoá lọc</a>
  <?php endif; ?>
</form>

<?php if (!$items): ?>
  <div class="panel empty">Không tìm thấy tin đăng nào phù hợp.</div>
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
            <span class="muted small">· đăng bởi <?= e($item['username']) ?></span>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Phân trang">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php
        $queryParams = ['page' => $i];
        if ($q !== '') {
            $queryParams['q'] = $q;
        }
        if ($category !== '') {
            $queryParams['category'] = $category;
        }
        if ($status !== 'open') {
            $queryParams['status'] = $status;
        }
        $url = 'index.php?' . http_build_query($queryParams);
        ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
