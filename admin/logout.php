<?php
/*
 * ============================================================
 * FILE: admin/logout.php
 * MỤC ĐÍCH: Xử lý đăng xuất cho admin.
 * LIÊN QUAN:
 *   - Được gọi từ nút "Đăng xuất" trên admin panel (admin/header.php).
 *   - Sau khi đăng xuất admin → chuyển về trang login.php (frontend).
 *   - File tương tự cho user thường: /logout.php
 * ============================================================
 */
require_once __DIR__ . '/../config.php';

// Hủy toàn bộ session để tránh rò rỉ dữ liệu admin
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL . 'login.php');
exit;

