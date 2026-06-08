<?php
/*
 * ============================================================
 * FILE: logout.php
 * MỤC ĐÍCH: Xử lý đăng xuất cho người dùng (khách hàng).
 * LIÊN QUAN:
 *   - Được gọi khi bấm nút "Đăng xuất" trên header website.
 *   - Sau khi đăng xuất → chuyển hướng về trang chủ (BASE_URL).
 *   - File tương tự cho admin: admin/logout.php
 * ============================================================
 */
require_once __DIR__ . '/config.php';

// Hủy toàn bộ session để tránh rò rỉ dữ liệu
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL);
exit;

