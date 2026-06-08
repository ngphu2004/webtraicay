<?php
/*
 * ============================================================
 * FILE: linh-kien-cart.php
 * MỤC ĐÍCH: AJAX handler – thêm sản phẩm linh kiện vào giỏ hàng.
 * ============================================================
 */
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'add_lk') {
    echo json_encode(['ok' => false, 'msg' => 'Yêu cầu không hợp lệ.']);
    exit;
}

$itemId  = (int)($_POST['item_id'] ?? 0);
$qty     = max(1, (int)($_POST['quantity'] ?? 1));

if ($itemId <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Sản phẩm không hợp lệ.']);
    exit;
}

// Kiểm tra sản phẩm tồn tại và còn hàng
$stmt = $pdo->prepare("SELECT * FROM accessories_items WHERE id=? AND status='active'");
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['ok' => false, 'msg' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.']);
    exit;
}
if ($item['stock'] <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Sản phẩm đã hết hàng.']);
    exit;
}

// Thêm vào session cart (dùng key đặc biệt cho linh kiện: lk_<id>)
$cartKey = 'lk_' . $itemId;
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if (isset($_SESSION['cart'][$cartKey])) {
    $newQty = $_SESSION['cart'][$cartKey]['quantity'] + $qty;
    $newQty = min($newQty, $item['stock']);
    $_SESSION['cart'][$cartKey]['quantity'] = $newQty;
} else {
    $_SESSION['cart'][$cartKey] = [
        'id'       => $itemId,
        'type'     => 'accessory',
        'name'     => $item['name'],
        'price'    => (float)$item['price'],
        'image'    => $item['image'],
        'quantity' => min($qty, $item['stock']),
    ];
}

$cartCount = 0;
foreach ($_SESSION['cart'] as $c) $cartCount += $c['quantity'];

echo json_encode(['ok' => true, 'cart_count' => $cartCount, 'msg' => 'Đã thêm vào giỏ hàng!']);
