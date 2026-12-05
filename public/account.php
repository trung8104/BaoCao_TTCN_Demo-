<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_helpers.php';

$page_title = 'Đăng nhập';
$active = '';
$error = '';
$user = current_user();
$postedUsername = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
$returnTypeValue = $_POST['return'] ?? $_GET['return'] ?? '';
$returnType = is_string($returnTypeValue) && in_array($returnTypeValue, ['post','community'], true) ? $returnTypeValue : '';
$returnSlugValue = $_POST['return_slug'] ?? $_GET['slug'] ?? '';
$returnSlug = is_string($returnSlugValue) ? $returnSlugValue : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'logout') {
        do_logout('farmer');
        redirect('public/index.php');
    }
    if ($action === 'login') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = attempt_farmer_login($postedUsername, $password) ?? '';
        if ($error === '') redirect(account_after_login_target());
    }
}

$registerUrl = url('public/register.php?return=' . rawurlencode($returnType) . '&slug=' . rawurlencode($returnSlug));
require __DIR__ . '/../includes/header.php';
?>
<section class="account-page">
  <span class="eyebrow">KHU VƯỜN CỦA BẠN</span>
  <h1>Tài khoản người trồng</h1>
  <p class="account-lead">Đăng nhập để lưu hồ sơ vườn, theo dõi lịch canh tác và xem gợi ý dựa trên các vụ trước.</p>

  <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

  <?php if ($user): ?>
    <div class="account-card account-login-card">
      <h2>Xin chào, <?= e($user['full_name']) ?></h2>
      <p>Vai trò: <strong><?= e($user['role']) ?></strong>. Hồ sơ và lịch vườn của bạn được lưu trong CSDL.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn-forest" href="<?= url('public/calendar.php') ?>">Mở khu vườn <b>→</b></a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline-secondary">Đăng xuất</button></form>
      </div>
    </div>
  <?php else: ?>
    <div class="account-card account-login-card">
      <h2>Đăng nhập</h2>
      <form method="post" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="action" value="login"><input type="hidden" name="return" value="<?= e($returnType) ?>"><input type="hidden" name="return_slug" value="<?= e($returnSlug) ?>">
        <div class="mb-3"><label class="form-label" for="login-username">Tên đăng nhập</label><input class="form-control" id="login-username" name="username" required autocomplete="username" value="<?= e($postedUsername) ?>"></div>
        <div class="mb-3"><label class="form-label" for="login-password">Mật khẩu</label><input class="form-control" id="login-password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn-forest" type="submit">Vào khu vườn <b>→</b></button>
      </form>
      <p class="account-register-prompt">Chưa có tài khoản? <a href="<?= e($registerUrl) ?>">Đăng ký</a></p>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
