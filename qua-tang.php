<?php
/*
 * ============================================================
 * FILE: qua-tang.php
 * MỤC ĐÍCH: Chuyển hướng trang này sang accessories.php (canonical)
 *           để đồng nhất giao diện và các bộ lọc tìm kiếm.
 * ============================================================
 */
require_once __DIR__ . '/config.php';
$queryString = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ' . BASE_URL . 'accessories.php' . $queryString);
exit;
