<?php
/*
 * ============================================================
 * FILE: ajax_search.php
 * MỤC ĐÍCH: API endpoint tìm kiếm sản phẩm nhanh từ cả 3 bảng (trả về JSON).
 * ============================================================
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

// Nếu không phải số thì yêu cầu ít nhất 2 ký tự
if (!is_numeric($q) && mb_strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $results = [];
    $search = '%' . $q . '%';
    
    // 1. Tìm trong products — loại trừ Giỏ quà (category_id=3) và Phụ kiện (4,6)
    if (is_numeric($q)) {
        $stmt = $pdo->prepare("SELECT id, name, price, sale_price, image, slug, 'product' as item_type FROM products WHERE CAST(id AS CHAR) LIKE ? AND is_deleted = 0 AND category_id NOT IN (3,4,6) ORDER BY id ASC LIMIT 5");
        $stmt->execute([$q . '%']);
    } else {
        $stmt = $pdo->prepare("SELECT id, name, price, sale_price, image, slug, 'product' as item_type FROM products WHERE name LIKE ? AND is_deleted = 0 AND category_id NOT IN (3,4,6) LIMIT 5");
        $stmt->execute([$search]);
    }
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // 2. Tìm trong accessories (Quà tặng trái cây)
    if (is_numeric($q)) {
        $stmt = $pdo->prepare("SELECT id, name, price, 0 as sale_price, image, '' as slug, 'accessory' as item_type FROM accessories WHERE CAST(id AS CHAR) LIKE ? ORDER BY id ASC LIMIT 3");
        $stmt->execute([$q . '%']);
    } else {
        $stmt = $pdo->prepare("SELECT id, name, price, 0 as sale_price, image, '' as slug, 'accessory' as item_type FROM accessories WHERE name LIKE ? LIMIT 3");
        $stmt->execute([$search]);
    }
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // 3. Tìm trong accessories_items (Phụ kiện)
    if (is_numeric($q)) {
        $stmt = $pdo->prepare("SELECT id, name, price, 0 as sale_price, image, '' as slug, 'accessory_item' as item_type FROM accessories_items WHERE CAST(id AS CHAR) LIKE ? AND status='active' ORDER BY id ASC LIMIT 3");
        $stmt->execute([$q . '%']);
    } else {
        $stmt = $pdo->prepare("SELECT id, name, price, 0 as sale_price, image, '' as slug, 'accessory_item' as item_type FROM accessories_items WHERE name LIKE ? AND status='active' LIMIT 3");
        $stmt->execute([$search]);
    }
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    foreach ($results as &$r) {
        if ($r['item_type'] === 'accessory_item') {
            $imgSrc = $r['image'];
            if (!empty($imgSrc) && !preg_match('/^https?:\/\//i', $imgSrc)) {
                $imgSrc = BASE_URL . 'picture/accessories/' . $imgSrc;
            }
            $r['image_html'] = getMediaHtml($imgSrc, 'search-suggestion-img', '', '', '', true);
            $r['url'] = BASE_URL . "phu-kien.php?q=" . urlencode($r['name']);
        } else {
            $r['image_html'] = getMediaHtml($r['image'] ?? '', 'search-suggestion-img', '', '', '', true);
            if ($r['item_type'] === 'product') {
                $r['url'] = BASE_URL . "product.php?id=" . $r['id'];
            } elseif ($r['item_type'] === 'accessory') {
                $r['url'] = BASE_URL . "product.php?id=" . $r['id'] . "&type=accessory";
            }
        }
    }
    
    echo json_encode(array_slice($results, 0, 10));
} catch (Exception $e) {
    echo json_encode([]);
}
