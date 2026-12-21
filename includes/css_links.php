<?php
// includes/css_links.php – danh sách file CSS của nhóm, nạp SAU Bootstrap.
// Dùng ở: includes/header.php, includes/admin_header.php, admin/login.php
//   $cssArea = 'admin' → khu quản trị; không đặt → trang công khai
// KHÔNG đổi thứ tự trong danh sách: file nạp sau sẽ ghi đè file nạp trước.
$cssFiles = ($cssArea ?? 'public') === 'admin'
    ? ['style', 'admin']
    : ['style', 'pages/home', 'pages/pests', 'pages/account', 'pages/calendar', 'pages/community', 'pages/article', 'garden-plus'];

// ?v=... là thời điểm sửa file: file thay đổi thì trình duyệt tự tải bản mới
foreach ($cssFiles as $cssFile): ?>
    <link rel="stylesheet" href="<?= url("assets/css/$cssFile.css?v=" . (int) filemtime(__DIR__ . "/../assets/css/$cssFile.css")) ?>">
<?php endforeach; ?>
