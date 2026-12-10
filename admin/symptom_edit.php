<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$symptom = $id ? q("SELECT * FROM symptoms WHERE id = ?", [$id])->fetch() : null;
if ($id && !$symptom) {
    flash('error', 'Không tìm thấy triệu chứng.');
    redirect('admin/symptoms.php');
}

$partLabels = ['leaf' => 'Lá', 'stem' => 'Thân', 'flower' => 'Hoa', 'fruit' => 'Quả', 'root' => 'Rễ', 'whole_plant' => 'Toàn cây'];
$errors = [];
$data = $symptom ?: ['name' => '', 'body_part' => 'leaf', 'description' => ''];
$chosenParts = $id
    ? q("SELECT body_part FROM symptom_body_parts WHERE symptom_id = ? ORDER BY FIELD(body_part,'leaf','stem','flower','fruit','root','whole_plant')", [$id])->fetchAll(PDO::FETCH_COLUMN)
    : [$data['body_part']];
if (!$chosenParts) $chosenParts = [$data['body_part']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data['name'] = trim($_POST['name'] ?? '');
    $data['description'] = trim($_POST['description'] ?? '');
    $chosenParts = array_values(array_unique(array_filter((array)($_POST['body_parts'] ?? []),
        fn($part) => isset($partLabels[$part]))));
    if ($chosenParts === []) $errors[] = 'Vui lòng chọn ít nhất một bộ phận biểu hiện.';
    if ($data['name'] === '') $errors[] = 'Tên không được để trống.';
    if (mb_strlen($data['name']) > 150) $errors[] = 'Tên tối đa 150 ký tự.';
    if (!$errors && q("SELECT id FROM symptoms WHERE name = ? AND id <> ?", [$data['name'], $id])->fetch()) {
        $errors[] = 'Tên triệu chứng này đã tồn tại.';
    }

    $uploaded = [];
    if (!$errors) {
        try {
            foreach (normalize_files($_FILES['images'] ?? []) as $file) {
                if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                $uploaded[] = save_uploaded_image($file);
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
            foreach ($uploaded as $file) delete_image_file($file);
            $uploaded = [];
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $primaryPart = $chosenParts[0];
            $description = $data['description'] !== '' ? $data['description'] : null;
            if ($symptom) {
                q("UPDATE symptoms SET name = ?, body_part = ?, description = ? WHERE id = ?",
                  [$data['name'], $primaryPart, $description, $id]);
            } else {
                q("INSERT INTO symptoms (name, body_part, description) VALUES (?, ?, ?)",
                  [$data['name'], $primaryPart, $description]);
                $id = (int)$pdo->lastInsertId();
            }

            q("DELETE FROM symptom_body_parts WHERE symptom_id = ?", [$id]);
            foreach ($chosenParts as $part) {
                q("INSERT INTO symptom_body_parts (symptom_id, body_part) VALUES (?, ?)", [$id, $part]);
            }
            foreach ($uploaded as $file) {
                q("INSERT INTO images (file_path, alt_text, symptom_id, uploaded_by) VALUES (?, ?, ?, ?)",
                  [$file, $data['name'], $id, current_user()['id']]);
            }

            $toDelete = [];
            foreach (array_map('intval', (array)($_POST['delete_images'] ?? [])) as $imageId) {
                $file = q("SELECT file_path FROM images WHERE id = ? AND symptom_id = ?", [$imageId, $id])->fetchColumn();
                if ($file) {
                    q("DELETE FROM images WHERE id = ?", [$imageId]);
                    $toDelete[] = $file;
                }
            }
            $pdo->commit();
            foreach ($toDelete as $file) delete_image_file_if_unused($file);
            flash('success', $symptom ? 'Đã cập nhật triệu chứng.' : 'Đã thêm triệu chứng.');
            redirect('admin/symptom_edit.php?id=' . $id);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            foreach ($uploaded as $file) delete_image_file($file);
            $errors[] = 'Lỗi lưu dữ liệu: ' . $ex->getMessage();
        }
    }
}

$images = $id ? q("SELECT * FROM images WHERE symptom_id = ? ORDER BY id", [$id])->fetchAll() : [];
$page_title = $symptom ? 'Sửa triệu chứng' : 'Thêm triệu chứng';
$active = 'symptoms';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= url('admin/symptoms.php') ?>">← Danh sách</a>
</div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="row g-4"><?= csrf_field() ?>
  <div class="col-lg-8">
    <div class="card"><div class="card-body">
      <div class="mb-3">
        <label class="form-label fw-semibold" for="name">Tên triệu chứng *</label>
        <input class="form-control" id="name" name="name" maxlength="150" required value="<?= e($data['name']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Bộ phận biểu hiện *</label>
        <div class="row g-2">
          <?php foreach ($partLabels as $part => $label): ?>
            <div class="col-6 col-md-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="body_parts[]" value="<?= e($part) ?>" id="part-<?= e($part) ?>" <?= in_array($part, $chosenParts, true) ? 'checked' : '' ?>>
                <label class="form-check-label" for="part-<?= e($part) ?>"><?= e($label) ?></label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="mb-0">
        <label class="form-label fw-semibold" for="description">Mô tả</label>
        <textarea class="form-control" id="description" name="description" rows="6"><?= e($data['description']) ?></textarea>
      </div>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card"><div class="card-body">
      <label class="form-label fw-semibold" for="images">Ảnh minh họa</label>
      <input class="form-control" type="file" id="images" name="images[]" accept="image/*" multiple data-preview="#symptomImgPrev">
      <div id="symptomImgPrev" class="mt-2"></div>
      <?php if ($images): ?>
        <div class="row g-2 mt-1">
          <?php foreach ($images as $image): ?>
            <div class="col-6 img-tile">
              <img src="<?= e(upload_url($image['file_path'])) ?>" alt="">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?= (int)$image['id'] ?>" id="delete-symptom-image-<?= (int)$image['id'] ?>">
                <label class="form-check-label small" for="delete-symptom-image-<?= (int)$image['id'] ?>">Xóa</label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="d-grid mt-3"><button class="btn btn-danger">Lưu triệu chứng</button></div>
    </div></div>
  </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
