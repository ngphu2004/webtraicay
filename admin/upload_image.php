<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    header("HTTP/1.1 400 Bad Request");
    exit;
}

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
    header("HTTP/1.1 400 Invalid extension.");
    exit;
}

$dir = __DIR__ . '/../assets/images/posts/';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$filename = 'inline_' . uniqid() . '.' . $ext;
if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
    echo json_encode(['location' => BASE_URL . 'assets/images/posts/' . $filename]);
} else {
    header("HTTP/1.1 500 Server Error");
}
