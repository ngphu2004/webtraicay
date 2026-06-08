<?php
require_once __DIR__ . '/../config.php';

// Kiểm tra quyền admin
if (empty($_SESSION['admin_id']) || (int)($_SESSION['admin_role'] ?? 0) !== 1) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

