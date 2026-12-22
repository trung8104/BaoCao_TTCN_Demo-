<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_helpers.php';

$page_title = 'Đăng ký tài khoản';
$active = '';
$error = '';
$user = current_user();
$postedUsername = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
$postedFullName = is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '';
$postedEmail = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
$returnTypeValue = $_POST['return'] ?? $_GET['return'] ?? '';
$returnType = is_string($returnTypeValue) && in_array($returnTypeValue, ['post','community','community_new','calendar'], true) ? $returnTypeValue : '';
$returnSlugValue = $_POST['return_slug'] ?? $_GET['slug'] ?? '';
$returnSlug = is_string($returnSlugValue) ? $returnSlugValue : '';

if ($user) {
    redirect(account_after_login_target());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($postedUsername);
    $fullName = trim($postedFullName);
    $email = trim($postedEmail);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = 'Tên đăng nhập cần có 3–50 ký tự, gồm chữ, số, dấu gạch dưới hoặc dấu chấm.';
    } elseif ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 100) {
        $error = 'Hãy nhập tên hiển thị (tối đa 100 ký tự).';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email chưa đúng định dạng.';
    } elseif (strlen($password) < 8) {
        $error = 'Mật khẩu cần có ít nhất 8 ký tự.';
    } elseif (q('SELECT id FROM users WHERE username = ?', [$username])->fetch()) {
        $error = 'Tên đăng nhập này đã được sử dụng.';
    } elseif ($email !== '' && q('SELECT id FROM users WHERE email = ?', [$email])->fetch()) {
        $error = 'Email này đã được sử dụng.';
    } else {
        $role = q("SELECT id FROM roles WHERE name = 'farmer'")->fetch();
        if (!$role) {
            $error = 'Chưa khởi tạo cơ sở dữ liệu. Hãy import database.sql trước.';
        } else {
            try {
                q(
                    'INSERT INTO users (role_id, username, password_hash, full_name, email) VALUES (?,?,?,?,?)',
                    [(int)$role['id'], $username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email ?: null]
                );
                session_regenerate_id(true);
                $_SESSION['farmer_user_id'] = (int)db()->lastInsertId();
                $_SESSION['auth_context'] = 'farmer';
                unset($_SESSION['admin_user_id'], $_SESSION['user_id']);
                redirect(account_after_login_target());
            } catch (PDOException $exception) {
                $error = 'Không tạo được tài khoản. Hãy kiểm tra lại tên đăng nhập và email.';
            }
        }
    }
}

$loginUrl = url('public/account.php?return=' . rawurlencode($returnType) . '&slug=' . rawurlencode($returnSlug));
require __DIR__ . '/../includes/header.php';
?>
<section class="account-page">
  <!-- Khung đăng ký: ảnh minh họa bên trái + thẻ form bên phải (CSS: mục .auth-* trong pages/account.css) -->
  <div class="auth-shell">
    <div class="auth-panel">
      <img src="<?= e(url('assets/img/Tomato_tree.png')) ?>" alt="" width="864" height="1152" loading="lazy">
    </div>
    <div class="account-card account-register-card auth-card">
      <!-- Nút chuyển Đăng nhập / Đăng ký: hai liên kết thường, không cần JavaScript -->
      <nav class="auth-switch" id="auth-switch" data-active="register" aria-label="Chọn đăng nhập hoặc đăng ký">
        <a class="auth-switch__link" href="<?= e($loginUrl) ?>#auth-switch">Đăng nhập</a>
        <a class="auth-switch__link" href="<?= e(url('public/register.php?return=' . rawurlencode($returnType) . '&slug=' . rawurlencode($returnSlug))) ?>" aria-current="page">Đăng ký</a>
      </nav>
      <span class="eyebrow">KHU VƯỜN CỦA BẠN</span>
      <h1 class="auth-title">Bắt đầu khu vườn của bạn</h1>
      <p class="account-lead auth-lead">Tạo tài khoản để theo dõi lịch canh tác, ghi nhận tình trạng cây và trao đổi với cộng đồng.</p>

      <?php if ($error !== ''): ?><div class="alert alert-danger auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>

      <form class="auth-form" method="post" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="return" value="<?= e($returnType) ?>"><input type="hidden" name="return_slug" value="<?= e($returnSlug) ?>">
        <div class="mb-3 auth-field"><label class="form-label auth-label" for="register-name">Tên hiển thị</label><div class="auth-input auth-input--user"><input class="form-control auth-control" id="register-name" name="full_name" maxlength="100" required autocomplete="name" value="<?= e($postedFullName) ?>"></div></div>
        <div class="mb-3 auth-field"><label class="form-label auth-label" for="register-username">Tên đăng nhập</label><div class="auth-input auth-input--at"><input class="form-control auth-control" id="register-username" name="username" minlength="3" maxlength="50" required autocomplete="username" aria-describedby="register-username-hint" value="<?= e($postedUsername) ?>"></div><p class="auth-hint" id="register-username-hint">3–50 ký tự: chữ không dấu, số, dấu chấm hoặc gạch dưới.</p></div>
        <div class="mb-3 auth-field"><label class="form-label auth-label" for="register-email">Email <span class="auth-optional">không bắt buộc</span></label><div class="auth-input auth-input--mail"><input class="form-control auth-control" id="register-email" type="email" name="email" maxlength="120" autocomplete="email" value="<?= e($postedEmail) ?>"></div></div>
        <div class="mb-3 auth-field"><label class="form-label auth-label" for="register-password">Mật khẩu</label><div class="auth-input auth-input--lock"><input class="form-control auth-control" id="register-password" type="password" name="password" minlength="8" required autocomplete="new-password" aria-describedby="register-password-hint"></div><p class="auth-hint" id="register-password-hint">Ít nhất 8 ký tự.</p></div>
        <!-- Ô nhập lại mật khẩu: hiện chỉ kiểm tra ở trình duyệt; máy chủ (register.php) chưa đọc trường password_confirm -->
        <div class="mb-3 auth-field"><label class="form-label auth-label" for="register-password-confirm">Nhập lại mật khẩu</label><div class="auth-input auth-input--lock"><input class="form-control auth-control" id="register-password-confirm" type="password" name="password_confirm" required autocomplete="new-password"></div></div>
        <button class="btn-forest auth-submit" type="submit">Tạo tài khoản <b>→</b></button>
      </form>
      <p class="account-register-prompt auth-foot">Đã có tài khoản? <a href="<?= e($loginUrl) ?>#auth-switch">Đăng nhập</a></p>
    </div>
  </div>
  <!-- Kiểm tra nhanh các ô ngay trên trình duyệt (máy chủ vẫn kiểm tra lại) -->
  <script defer src="<?= e(url('assets/js/auth.js?v=' . filemtime(__DIR__ . '/../assets/js/auth.js'))) ?>"></script>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
