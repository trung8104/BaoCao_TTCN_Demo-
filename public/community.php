<?php
require_once __DIR__ . '/../includes/auth.php';
$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contribute') {
    csrf_verify();
    if (!$user) {
        flash('info', 'Đăng nhập để gửi góp ý hoặc chia sẻ kinh nghiệm.');
        redirect('public/account.php?return=community');
    }
    $kind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
    $title = is_string($_POST['contribution_title'] ?? null) ? trim($_POST['contribution_title']) : '';
    $body = is_string($_POST['contribution_body'] ?? null) ? trim($_POST['contribution_body']) : '';
    if (!in_array($kind, ['feedback','cultivation_tip'], true)) $error = 'Loại nội dung chưa hợp lệ.';
    elseif ($title === '' || mb_strlen($title, 'UTF-8') > 160) $error = 'Tiêu đề cần có từ 1 đến 160 ký tự.';
    elseif ($body === '' || mb_strlen($body, 'UTF-8') > 5000) $error = 'Nội dung cần có từ 1 đến 5.000 ký tự.';
    else {
        q('INSERT INTO garden_contributions (user_id,kind,title,body) VALUES (?,?,?,?)', [(int)$user['id'],$kind,$title,$body]);
        flash('success', 'Đã gửi nội dung. Quản trị viên sẽ xem trước khi duyệt.');
        redirect('public/community.php#contribute');
    }
}

$page_title = 'Kinh nghiệm cộng đồng';
$active = '';
$tips = q("SELECT gc.title,gc.body,gc.created_at
           FROM garden_contributions gc JOIN users u ON u.id=gc.user_id
           WHERE gc.kind='cultivation_tip' AND gc.status='approved'
           ORDER BY gc.reviewed_at DESC,gc.created_at DESC LIMIT 100")->fetchAll();
$myContributions = $user ? q('SELECT kind,title,status,created_at FROM garden_contributions WHERE user_id=? ORDER BY created_at DESC LIMIT 5', [(int)$user['id']])->fetchAll() : [];
require __DIR__ . '/../includes/header.php';
?>
<section class="community-intro">
  <span class="eyebrow">CHIA SẺ KINH NGHIỆM</span>
  <h1>Góc canh tác cộng đồng</h1>
  <p>Kinh nghiệm canh tác được quản trị viên xem trước trước khi hiển thị. Nội dung chia sẻ công khai không hiện tên tài khoản.</p>
</section>

<section class="community-submit" id="contribute" aria-labelledby="community-submit-title">
  <div><span class="eyebrow">CÙNG CẢI THIỆN SỔ TAY</span><h2 id="community-submit-title">Góp ý hoặc chia sẻ kinh nghiệm</h2><p>Nội dung sẽ ở trạng thái chờ duyệt cho đến khi admin xem xét.</p></div>
  <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php if ($user): ?>
    <div class="contribution-grid">
      <form method="post" class="contribution-form"><?= csrf_field() ?><input type="hidden" name="action" value="contribute"><div class="row g-3"><div class="col-md-4"><label class="form-label" for="contribution-kind">Loại nội dung</label><select class="form-select" id="contribution-kind" name="kind"><option value="feedback">Góp ý hệ thống</option><option value="cultivation_tip">Kinh nghiệm canh tác</option></select></div><div class="col-md-8"><label class="form-label" for="contribution-title">Tiêu đề</label><input class="form-control" id="contribution-title" name="contribution_title" maxlength="160" required></div><div class="col-12"><label class="form-label" for="contribution-body">Nội dung</label><textarea class="form-control" id="contribution-body" name="contribution_body" rows="4" maxlength="5000" required></textarea></div><div class="col-12"><button class="btn-forest" type="submit">Gửi nội dung <b>→</b></button></div></div></form>
      <div class="contribution-history"><h3>Trạng thái nội dung của bạn</h3><?php if (!$myContributions): ?><p class="empty-state">Bạn chưa gửi nội dung nào.</p><?php endif; ?><?php foreach ($myContributions as $item): ?><div class="contribution-row"><strong><?= e($item['title']) ?></strong><span class="contribution-status contribution-status--<?= e($item['status']) ?>"><?= ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Không đăng'][$item['status']] ?></span><small><?= e(fmt_date($item['created_at'])) ?></small></div><?php endforeach; ?></div>
    </div>
  <?php else: ?>
    <div class="post-comment-login"><p>Đăng nhập để gửi góp ý hoặc chia sẻ kinh nghiệm.</p><a class="btn-forest" href="<?= url('public/account.php?return=community') ?>">Đăng nhập / tạo tài khoản <b>→</b></a></div>
  <?php endif; ?>
</section>

<section class="community-list" aria-labelledby="community-list-title">
  <div class="section-heading"><div><span class="eyebrow">NỘI DUNG ĐÃ DUYỆT</span><h2 id="community-list-title">Kinh nghiệm từ người trồng</h2></div></div>
  <div class="community-grid">
    <?php if (!$tips): ?><div class="empty-state">Chưa có kinh nghiệm nào được duyệt. Bạn có thể gửi chia sẻ từ biểu mẫu phía trên.</div><?php endif; ?>
    <?php foreach ($tips as $tip): ?><article class="community-card"><span class="eyebrow">NGƯỜI TRỒNG CHIA SẺ</span><h3><?= e($tip['title']) ?></h3><p><?= nl2br(e($tip['body'])) ?></p><small>Người trồng · <?= e(fmt_date($tip['created_at'])) ?></small></article><?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
