<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $pdo = db();

    if ($action === 'delete_all') {
        $pdo->beginTransaction();
        try {
            $files = q("SELECT file_path FROM images WHERE symptom_id IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            $deleted = q("DELETE FROM symptoms")->rowCount();
            $pdo->commit();
            foreach ($files as $file) delete_image_file($file);
            flash($deleted ? 'success' : 'info', $deleted ? 'Đã xóa tất cả triệu chứng.' : 'Không có triệu chứng nào để xóa.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Không thể xóa tất cả triệu chứng.');
        }
        redirect('admin/symptoms.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        try {
            $files = q("SELECT file_path FROM images WHERE symptom_id = ?", [$id])->fetchAll(PDO::FETCH_COLUMN);
            q("DELETE FROM symptoms WHERE id = ?", [$id]);
            $pdo->commit();
            foreach ($files as $file) delete_image_file($file);
            flash('success', 'Đã xóa triệu chứng.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Không thể xóa triệu chứng.');
        }
        redirect('admin/symptoms.php');
    }
}

$page_title = 'Triệu chứng';
$active = 'symptoms';
$qs = trim($_GET['q'] ?? '');
$params = [];
$where = '1=1';
if ($qs !== '') {
    $where = '(s.name LIKE ? OR s.description LIKE ?)';
    $like = like_escape($qs);
    $params = [$like, $like];
}
$labels = ['leaf' => 'Lá', 'stem' => 'Thân', 'flower' => 'Hoa', 'fruit' => 'Quả', 'root' => 'Rễ', 'whole_plant' => 'Toàn cây'];
$rows = q("SELECT s.id, s.name, s.body_part, s.description,
                  COALESCE(GROUP_CONCAT(DISTINCT sb.body_part ORDER BY FIELD(sb.body_part,'leaf','stem','flower','fruit','root','whole_plant') SEPARATOR ','), s.body_part) AS body_parts
           FROM symptoms s LEFT JOIN symptom_body_parts sb ON sb.symptom_id = s.id
           WHERE $where
           GROUP BY s.id
           ORDER BY FIELD(s.body_part,'leaf','stem','flower','fruit','root','whole_plant'), s.name", $params)->fetchAll();
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Triệu chứng</h1>
  <a class="btn btn-danger" href="<?= url('admin/symptom_edit.php') ?>">+ Thêm triệu chứng</a>
</div>
<form class="row g-2 mb-3" method="get">
  <div class="col-12 col-md-5"><input class="form-control" name="q" placeholder="Tìm theo tên hoặc mô tả…" value="<?= e($qs) ?>"></div>
  <div class="col-6 col-md-2 d-grid"><button class="btn btn-outline-secondary">Tìm</button></div>
</form>
<div class="table-responsive card"><table class="table table-hover table-admin symptoms-table mb-0">
  <thead><tr><th>Tên</th><th>Bộ phận</th><th>Mô tả</th><th></th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <?php $parts = array_filter(explode(',', $r['body_parts'])); ?>
    <tr>
      <td><a class="fw-semibold" href="<?= url('admin/symptom_edit.php?id=' . (int)$r['id']) ?>"><?= e($r['name']) ?></a></td>
      <td><?= e(implode(', ', array_map(fn($part) => $labels[$part] ?? $part, $parts))) ?></td>
      <?php
        $description = trim($r['description'] ?? '');
        $descriptionPreview = mb_strlen($description) > 10
          ? mb_substr($description, 0, 10, 'UTF-8') . '...'
          : $description;
      ?>
      <td class="text-muted"><?= e($descriptionPreview) ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/symptom_edit.php?id=' . (int)$r['id']) ?>">Sửa</a>
        <form method="post" class="d-inline" data-confirm="Xóa triệu chứng này và các ảnh của nó?"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<div class="d-flex justify-content-end mt-3">
  <form method="post" data-confirm="Xóa tất cả triệu chứng và các ảnh của chúng? Thao tác này không thể hoàn tác."><?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_all">
    <button class="btn btn-danger">Xóa tất cả</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
