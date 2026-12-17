<?php
// Form dùng chung cho item_create.php và item_edit.php.
// Cần có: $data (title, category, found_date, location, description), $errors, $submitLabel, $photoRequired, $cancelUrl.
// Tuỳ chọn: $currentPhoto.
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label>Tiêu đề
    <input name="title" value="<?= e($data['title']) ?>" placeholder="VD: Tai nghe không dây màu trắng" required maxlength="120">
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>

  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category" required>
          <option value="">— Chọn —</option>
          <?php foreach (CATEGORIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $data['category'] === $key ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt được
        <input name="found_date" type="date" value="<?= e($data['found_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>

  <label>Nơi nhặt được
    <input name="location" value="<?= e($data['location']) ?>" placeholder="VD: Thư viện tầng 2" required maxlength="100">
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>

  <label>Mô tả (đặc điểm nhận dạng, cách liên hệ nhận lại)
    <textarea name="description" rows="4" required maxlength="1000" placeholder="Mô tả đặc điểm món đồ và nơi đang gửi giữ..."><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>

  <label>Ảnh món đồ (<?= !empty($photoRequired) ? 'bắt buộc' : 'không bắt buộc — để trống nếu giữ ảnh cũ' ?>) — JPG/PNG/WEBP, tối đa 2 MB
    <input type="file" name="photo" accept="image/*" <?= !empty($photoRequired) ? 'required' : '' ?>>
  </label>
  <?php if (isset($errors['photo'])): ?><p class="err"><?= e($errors['photo']) ?></p><?php endif; ?>

  <?php if (!empty($currentPhoto)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('items', $currentPhoto)) ?>" alt="Ảnh hiện tại">
      <span class="muted small">Ảnh hiện tại (chọn ảnh mới ở trên nếu muốn thay thế)</span>
    </div>
  <?php endif; ?>

  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="<?= e($cancelUrl ?? 'index.php') ?>">Huỷ</a>
  </div>
</form>
