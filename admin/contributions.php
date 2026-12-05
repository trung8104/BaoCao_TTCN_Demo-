<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$me = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id > 0 && in_array($status, ['approved','rejected','pending'], true)) {
        q('UPDATE garden_contributions SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?', [$status, (int)$me['id'], $id]);
        flash('success', 'Đã cập nhật trạng thái đóng góp.');
    }
    redirect('admin/contributions.php');
}

$statusFilter = $_GET['status'] ?? '';
$params = [];
$where = '';
if (in_array($statusFilter, ['pending','approved','rejected'], true)) { $where = 'WHERE gc.status=?'; $params[] = $statusFilter; }
$items = q("SELECT gc.*, u.username, u.full_name FROM garden_contributions gc JOIN users u ON u.id=gc.user_id $where ORDER BY FIELD(gc.status,'pending','approved','rejected'), gc.created_at DESC LIMIT 200", $params)->fetchAll();
$page_title = 'Đóng góp người trồng';
$active = 'contributions';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h3 mb-1">Đóng góp người trồng</h1><p class="text-muted mb-0">Xem góp ý và kinh nghiệm canh tác trước khi duyệt.</p></div>
  <form method="get" class="d-flex gap-2"><label class="visually-hidden" for="status-filter">Lọc trạng thái</label><select class="form-select" id="status-filter" name="status"><option value="">Tất cả</option><?php foreach (['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Không đăng'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $statusFilter===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-outline-secondary">Lọc</button></form>
</div>
<div class="row g-3">
  <?php if (!$items): ?><div class="col-12"><div class="alert alert-light border">Chưa có nội dung trong mục này.</div></div><?php endif; ?>
  <?php foreach ($items as $item): ?>
    <article class="col-12 col-xl-6"><div class="card h-100"><div class="card-body">
      <div class="d-flex justify-content-between gap-2"><div><span class="badge text-bg-<?= $item['kind']==='feedback'?'secondary':'success' ?>"><?= $item['kind']==='feedback'?'Góp ý':'Kinh nghiệm' ?></span><h2 class="h5 mt-2"><?= e($item['title']) ?></h2></div><span class="badge text-bg-<?= $item['status']==='pending'?'warning':($item['status']==='approved'?'success':'secondary') ?>"><?= ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Không đăng'][$item['status']] ?></span></div>
      <p class="small text-muted mb-2">Bởi <?= e($item['full_name']) ?> (<?= e($item['username']) ?>) · <?= e(fmt_date($item['created_at'])) ?></p>
      <div class="p-3 rounded bg-light" style="white-space:pre-wrap"><?= e($item['body']) ?></div>
      <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach (['approved'=>'Duyệt','rejected'=>'Không đăng','pending'=>'Để chờ'] as $value=>$label): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="status" value="<?= e($value) ?>"><button class="btn btn-sm <?= $value==='approved'?'btn-success':($value==='rejected'?'btn-outline-danger':'btn-outline-secondary') ?>" <?= $item['status']===$value?'disabled':'' ?>><?= e($label) ?></button></form><?php endforeach; ?>
      </div>
    </div></div></article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
