<?php
require_once __DIR__ . '/helpers.php';

function account_after_login_target() {
    $returnType = $_POST['return'] ?? $_GET['return'] ?? '';
    $returnSlug = $_POST['return_slug'] ?? $_GET['slug'] ?? '';
    if ($returnType === 'community') return 'public/community.php';
    if ($returnType === 'post' && is_string($returnSlug) && $returnSlug !== '') {
        $post = q("SELECT slug FROM posts WHERE slug=? AND status='published'", [$returnSlug])->fetch();
        if ($post) return 'public/post.php?slug=' . rawurlencode($post['slug']);
    }
    return 'public/calendar.php';
}
