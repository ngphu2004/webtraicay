<?php
/*
 * ============================================================
 * FILE: cart.php
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function requireUserLogin(string $redirectPath): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode($redirectPath));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' && !empty($_POST['product_id'])) {
        requireUserLogin('cart.php');
        $product_id = (int)$_POST['product_id'];
        $item_type  = $_POST['item_type'] ?? 'product';
        if ($item_type === 'accessory') {
            $table = 'accessories';
            $cart_key = 'acc_' . $product_id;
        } elseif ($item_type === 'accessory_item') {
            $table = 'accessories_items';
            $cart_key = 'acc_item_' . $product_id;
        } else {
            $table = 'products';
            $cart_key = (string)$product_id;
        }

        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = :id");
        $stmt->execute([':id' => $product_id]);
        $product = $stmt->fetch();
        if ($product) {
            $stock = ($item_type === 'accessory' || $item_type === 'accessory_item') ? (int)$product['stock'] : get_product_effective_stock($product);
            if ($stock <= 0) {
                $_SESSION['flash_error'] = 'Sản phẩm đã hết hàng hoặc chưa tới mùa vụ.';
                header('Location: ' . ($item_type === 'accessory' ? 'accessories.php' : ($item_type === 'accessory_item' ? 'phu-kien.php' : 'product.php?id=' . $product_id)));
                exit;
            }
            if (!isset($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key] = [
                    'id'       => $product['id'],
                    'item_type'=> $item_type,
                    'name'     => $product['name'],
                    'price'    => (isset($product['sale_price']) && $product['sale_price'] > 0) ? $product['sale_price'] : $product['price'],
                    'image'    => $product['image'],
                    'unit'     => $product['unit'] ?? 'cái',
                    'quantity' => 1,
                    'selected' => true,
                ];
            } else {
                $nextQuantity = (int)$_SESSION['cart'][$cart_key]['quantity'] + 1;
                if ($nextQuantity > $stock) {
                    $_SESSION['flash_error'] = 'Số lượng trong giỏ vượt quá tồn kho hiện có.';
                } else {
                    $_SESSION['cart'][$cart_key]['quantity'] = $nextQuantity;
                    $_SESSION['cart'][$cart_key]['selected'] = true;
                }
            }
        }
        
        if (!empty($_POST['buy_now']) && isset($cart_key)) {
            foreach ($_SESSION['cart'] as $k => $item) {
                $_SESSION['cart'][$k]['selected'] = ((string)$k === (string)$cart_key);
            }
            header('Location: ' . BASE_URL . 'checkout.php');
        } else {
            header('Location: ' . BASE_URL . 'cart.php');
        }
        exit;
    }

    // AJAX add to cart
    if ($action === 'ajax_add' && !empty($_POST['product_id'])) {
        if (empty($_SESSION['user_id'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'not_logged_in', 'redirect' => BASE_URL . 'login.php']);
            exit;
        }
        $product_id = (int)$_POST['product_id'];
        $item_type  = $_POST['item_type'] ?? 'product';
        if ($item_type === 'accessory') {
            $table = 'accessories';
            $cart_key = 'acc_' . $product_id;
        } elseif ($item_type === 'accessory_item') {
            $table = 'accessories_items';
            $cart_key = 'acc_item_' . $product_id;
        } else {
            $table = 'products';
            $cart_key = (string)$product_id;
        }

        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = :id");
        $stmt->execute([':id' => $product_id]);
        $product = $stmt->fetch();
        if ($product) {
            $stock = ($item_type === 'accessory' || $item_type === 'accessory_item') ? (int)$product['stock'] : get_product_effective_stock($product);
            if ($stock <= 0) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Sản phẩm đã hết hàng hoặc chưa tới mùa vụ.']);
                exit;
            }
            if (!isset($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key] = [
                    'id'       => $product['id'],
                    'item_type'=> $item_type,
                    'name'     => $product['name'],
                    'price'    => (isset($product['sale_price']) && $product['sale_price'] > 0) ? $product['sale_price'] : $product['price'],
                    'image'    => $product['image'],
                    'unit'     => $product['unit'] ?? 'cái',
                    'quantity' => 1,
                    'selected' => true,
                ];
            } else {
                $nextQuantity = (int)$_SESSION['cart'][$cart_key]['quantity'] + 1;
                if ($nextQuantity > $stock) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => false, 'error' => 'Số lượng trong giỏ vượt quá tồn kho hiện có.']);
                    exit;
                }
                $_SESSION['cart'][$cart_key]['quantity'] = $nextQuantity;
                $_SESSION['cart'][$cart_key]['selected'] = true;
            }
            
            $totalCount = 0;
            foreach ($_SESSION['cart'] as $item) $totalCount += $item['quantity'];

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true, 'cartCount' => $totalCount]);
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Sản phẩm không tồn tại.']);
        exit;
    }

    if ($action === 'ajax_update' && isset($_POST['product_id'], $_POST['quantity'])) {
        requireUserLogin('cart.php');
        $id = $_POST['product_id'];
        $qty = max(1, (int)$_POST['quantity']);
        if (isset($_SESSION['cart'][$id])) {
            $itemType = $_SESSION['cart'][$id]['item_type'] ?? 'product';
            if ($itemType === 'accessory') {
                $table = 'accessories';
            } elseif ($itemType === 'accessory_item') {
                $table = 'accessories_items';
            } else {
                $table = 'products';
            }
            $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = :id");
            $stmt->execute([':id' => (int)$_SESSION['cart'][$id]['id']]);
            $row = $stmt->fetch();
            $stock = ($itemType === 'accessory' || $itemType === 'accessory_item') ? ($row ? (int)$row['stock'] : 0) : ($row ? get_product_effective_stock($row) : 0);
            if ($stock <= 0) { unset($_SESSION['cart'][$id]); $qty = 0; }
            else { $qty = min($qty, $stock); $_SESSION['cart'][$id]['quantity'] = $qty; }
        }
        $cart = $_SESSION['cart'];
        $total = 0;
        foreach ($cart as $item) {
            if (!isset($item['selected']) || $item['selected']) {
                $total += $item['price'] * $item['quantity'];
            }
        }
        $rowSubtotal = isset($cart[$id]) ? ($cart[$id]['price'] * $cart[$id]['quantity']) : 0;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'appliedQuantity' => $qty, 'rowSubtotal' => $rowSubtotal, 'total' => $total]);
        exit;
    }

    if ($action === 'update' && !empty($_POST['quantities']) && is_array($_POST['quantities'])) {
        requireUserLogin('cart.php');
        foreach ($_POST['quantities'] as $id => $qty) {
            $qty = max(1, (int)$qty);
            if (isset($_SESSION['cart'][$id])) {
                $itemType = $_SESSION['cart'][$id]['item_type'] ?? 'product';
                if ($itemType === 'accessory') {
                    $table = 'accessories';
                } elseif ($itemType === 'accessory_item') {
                    $table = 'accessories_items';
                } else {
                    $table = 'products';
                }
                $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = :id");
                $stmt->execute([':id' => (int)$_SESSION['cart'][$id]['id']]);
                $row = $stmt->fetch();
                $stock = ($itemType === 'accessory' || $itemType === 'accessory_item') ? ($row ? (int)$row['stock'] : 0) : ($row ? get_product_effective_stock($row) : 0);
                if ($stock <= 0) { unset($_SESSION['cart'][$id]); continue; }
                if ($qty > $stock) { $qty = $stock; }
                $_SESSION['cart'][$id]['quantity'] = $qty;
            }
        }
        header('Location: ' . BASE_URL . 'cart.php'); exit;
    }

    if ($action === 'ajax_remove' && isset($_POST['product_id'])) {
        requireUserLogin('cart.php');
        $id = $_POST['product_id'];
        unset($_SESSION['cart'][$id]);
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            if (!isset($item['selected']) || $item['selected']) {
                $total += $item['price'] * $item['quantity'];
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'total' => $total, 'cartEmpty' => empty($_SESSION['cart'])]);
        exit;
    }

    if ($action === 'ajax_toggle_select' && isset($_POST['product_id'], $_POST['selected'])) {
        $id = $_POST['product_id'];
        $selected = $_POST['selected'] === 'true' || $_POST['selected'] === '1';
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['selected'] = $selected;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'ajax_toggle_select_all' && isset($_POST['selected'])) {
        $selected = $_POST['selected'] === 'true' || $_POST['selected'] === '1';
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $id => $item) {
                $_SESSION['cart'][$id]['selected'] = $selected;
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'remove' && !empty($_POST['product_id'])) {
        requireUserLogin('cart.php');
        unset($_SESSION['cart'][$_POST['product_id']]);
        header('Location: ' . BASE_URL . 'cart.php'); exit;
    }

    if ($action === 'clear') {
        requireUserLogin('cart.php');
        $_SESSION['cart'] = [];
        header('Location: ' . BASE_URL . 'cart.php'); exit;
    }
}

include __DIR__ . '/includes/header.php';

$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$cart = $_SESSION['cart'];
$stocks = [];
$hasStockIssue = false;

if (!empty($cart)) {
    foreach ($cart as $key => $item) {
        $isSelected = !isset($item['selected']) || $item['selected'];
        if (!$isSelected) continue; // Bỏ qua nếu không được chọn

        $itemType = $item['item_type'] ?? 'product';
        if ($itemType === 'accessory') {
            $table = 'accessories';
        } elseif ($itemType === 'accessory_item') {
            $table = 'accessories_items';
        } else {
            $table = 'products';
        }
        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
        $stmt->execute([(int)$item['id']]);
        $row = $stmt->fetch();
        $stocks[$key] = ($itemType === 'accessory' || $itemType === 'accessory_item') ? ($row ? (int)$row['stock'] : 0) : ($row ? get_product_effective_stock($row) : 0);
        if ($stocks[$key] <= 0 || (int)$item['quantity'] > $stocks[$key]) { 
            $hasStockIssue = true; 
            // Không break ngay để lấy stocks cho tất cả các item khác hiển thị UI
        }
    }
}

$total = 0;
$cartCount = count($cart);
$selectedCount = 0;
foreach ($cart as $id => $item) {
    if (!isset($item['selected']) || $item['selected']) {
        $total += $item['price'] * $item['quantity'];
        $selectedCount++;
    }
}
?>

<style>
.cart-wrap { max-width: 1100px; margin: 0 auto; }
.cart-page-title {
    font-size: 1.55rem; font-weight: 800; color: var(--text-heading);
    display: flex; align-items: center; gap: .6rem; margin-bottom: 1.5rem;
}
.cart-page-title i { color: var(--primary); }
.cart-card {
    background: var(--bg-card); border-radius: 16px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.cart-table { width: 100%; border-collapse: collapse; }
.cart-table thead tr { background: var(--bg-body); border-bottom: 2px solid var(--border); }
.cart-table thead th {
    padding: .9rem 1.25rem; font-size: .72rem; font-weight: 800;
    text-transform: uppercase; letter-spacing: .07em; color: var(--text-muted);
}
.cart-table tbody tr { border-bottom: 1px solid var(--border); transition: background .15s; }
.cart-table tbody tr:last-child { border-bottom: none; }
.cart-table tbody tr:hover { background: var(--dropdown-hover); }
.cart-table tbody td { padding: 1rem 1.25rem; vertical-align: middle; }
.cart-prod-info { display: flex; flex-direction: column; gap: .15rem; }
.item-checkbox { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
.cart-prod-img {
    width: 68px; height: 68px; border-radius: 12px; object-fit: cover;
    border: 1px solid var(--border); flex-shrink: 0;
}
.cart-prod-img-ph {
    width: 68px; height: 68px; border-radius: 12px; background: var(--green-50);
    display: flex; align-items: center; justify-content: center;
    color: var(--primary); font-size: 1.6rem; flex-shrink: 0;
}
.cart-prod-name { font-weight: 700; font-size: .92rem; color: var(--text-heading); }
.cart-prod-unit { font-size: .78rem; color: var(--text-muted); margin-top: .15rem; }
.qty-wrap {
    display: inline-flex; align-items: center; border: 1.5px solid var(--border);
    border-radius: 10px; overflow: hidden;
}
.qty-btn {
    width: 34px; height: 36px; background: var(--bg-body); border: none;
    font-size: 1rem; color: var(--text-body); cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.qty-btn:hover { background: var(--green-50); color: var(--primary-dark); }
.qty-input {
    width: 48px; height: 36px; border: none; border-left: 1px solid var(--border);
    border-right: 1px solid var(--border); text-align: center;
    font-family: 'Outfit', sans-serif; font-size: .9rem; font-weight: 700;
    outline: none; background: var(--bg-card); color: var(--text-heading);
}
.btn-remove-item {
    width: 34px; height: 34px; border-radius: 8px;
    background: var(--danger-hover-bg); border: 1px solid #fecaca; color: #ef4444;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: .95rem; transition: all .2s;
}
.btn-remove-item:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
.cart-summary {
    background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border);
    box-shadow: var(--shadow-sm); padding: 1.5rem;
    position: sticky; top: 80px;
}
.summary-title {
    font-size: 1rem; font-weight: 800; color: var(--text-heading);
    margin-bottom: 1.25rem; padding-bottom: .75rem; border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: .4rem;
}
.summary-row {
    display: flex; justify-content: space-between; align-items: center;
    font-size: .88rem; padding: .38rem 0; color: var(--text-body);
}
.summary-row + .summary-row { border-top: 1px solid var(--border); }
.summary-total {
    margin-top: .75rem; padding-top: .75rem; border-top: 2px solid var(--border);
    display: flex; justify-content: space-between; align-items: center;
    font-size: 1rem; font-weight: 800;
}
.summary-total-val { font-size: 1.4rem; font-weight: 900; color: #ef4444; }
.btn-checkout {
    display: flex; align-items: center; justify-content: center; gap: .5rem;
    width: 100%; padding: .85rem; border-radius: 12px; border: none;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #fff; font-family: 'Outfit', sans-serif;
    font-size: 1rem; font-weight: 700; cursor: pointer;
    margin-top: 1rem; text-decoration: none;
    box-shadow: 0 4px 16px rgba(34,197,94,.3);
    transition: all .22s;
}
.btn-checkout:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(34,197,94,.4); color: #fff; }
.btn-checkout.disabled { background: #d1d5db; box-shadow: none; pointer-events: none; color: #9ca3af; }
.cart-empty { text-align: center; padding: 4rem 2rem; }
.cart-empty-icon {
    width: 100px; height: 100px; border-radius: 50%;
    background: var(--green-50); margin: 0 auto 1.25rem;
    display: flex; align-items: center; justify-content: center;
    font-size: 2.5rem; color: var(--primary);
}
</style>

<div class="cart-wrap">
    <?php if ($flash_error): ?>
        <div class="alert alert-warning alert-dismissible fade show mb-3">
            <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($flash_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="cart-page-title">
        <i class="bi bi-bag2"></i> Giỏ hàng của bạn
        <?php if ($cartCount > 0): ?>
            <span style="font-size:.85rem;font-weight:600;color:var(--text-muted);margin-left:.2rem">(<?= $cartCount ?> sản phẩm)</span>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['user_id']) === false): ?>
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.75rem">
            <i class="bi bi-info-circle-fill" style="color:#3b82f6;font-size:1.1rem;flex-shrink:0"></i>
            <span style="font-size:.9rem">Bạn cần <a href="<?= BASE_URL ?>login.php?redirect=cart.php" style="color:#2563eb;font-weight:700">đăng nhập</a> để tiếp tục mua hàng.</span>
        </div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="cart-empty">
            <div class="cart-empty-icon"><i class="bi bi-bag2"></i></div>
            <h5 style="font-weight:800;margin-bottom:.5rem">Giỏ hàng trống</h5>
            <p style="color:var(--text-muted);margin-bottom:1.5rem">Hãy thêm sản phẩm vào giỏ để bắt đầu mua sắm!</p>
            <a href="<?= BASE_URL ?>" class="btn-green" style="display:inline-flex">
                <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
            </a>
        </div>
    <?php else: ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="cart-card">
                <div style="display:flex;align-items:center;justify-content:space-between;padding:.85rem 1.25rem;border-bottom:1px solid var(--border)">
                    <span style="font-size:.85rem;font-weight:700;color:var(--text-heading)">
                        <i class="bi bi-bag2 me-1" style="color:var(--primary)"></i> <?= $cartCount ?> sản phẩm
                    </span>
                    <button id="clearCartBtn" style="background:none;border:none;color:#ef4444;font-size:.82rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:.3rem">
                        <i class="bi bi-trash3"></i> Xóa tất cả
                    </button>
                </div>

                <form method="post" id="updateCartForm">
                    <input type="hidden" name="action" value="update">
                    <div class="table-responsive">
                        <table class="cart-table" id="cartTable">
                            <thead>
                                <tr>
                                    <th style="width:40px;text-align:center">
                                        <input type="checkbox" id="selectAllCheckbox" class="item-checkbox" <?= $selectedCount === $cartCount && $cartCount > 0 ? 'checked' : '' ?>>
                                    </th>
                                    <th colspan="2">Sản phẩm</th>
                                    <th style="text-align:center">Đơn giá</th>
                                    <th style="text-align:center">Số lượng</th>
                                    <th style="text-align:right">Thành tiền</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($cart as $id => $item):
                                $type = $item['item_type'] ?? 'product';
                                $maxStock = $stocks[$id] ?? 0;
                                $isSelected = !isset($item['selected']) || $item['selected'];
                                $rowIssue = ($maxStock <= 0) || ((int)$item['quantity'] > $maxStock);
                            ?>
                                <tr data-id="<?= htmlspecialchars($id) ?>" data-stock="<?= (int)$maxStock ?>"
                                    style="<?= $rowIssue ? 'background:#fff7ed' : '' ?>">
                                    <td style="text-align:center">
                                        <input type="checkbox" class="item-checkbox row-checkbox" data-id="<?= htmlspecialchars($id) ?>" <?= $isSelected ? 'checked' : '' ?>>
                                    </td>
                                    <td style="width:80px; padding-right:0;">
                                        <?php if ($item['image']): ?>
                                            <?php
                                            $imgSrc = $item['image'];
                                            if (!preg_match('/^https?:\/\//i', $imgSrc)) {
                                                if ($type === 'accessory_item') {
                                                    $imgSrc = BASE_URL . 'picture/accessories/' . $imgSrc;
                                                } else {
                                                    $imgSrc = BASE_URL . 'assets/images/products/' . $imgSrc;
                                                }
                                            }
                                            ?>
                                            <img src="<?= htmlspecialchars($imgSrc) ?>" class="cart-prod-img" width="68" height="68" alt="<?= htmlspecialchars($item['name']) ?>">
                                        <?php else: ?>
                                            <div class="cart-prod-img-ph"><i class="bi bi-apple"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="cart-prod-info">
                                            <div class="cart-prod-name">#<?= $item['id'] ?> - <?= htmlspecialchars($item['name']) ?></div>
                                            <div class="cart-prod-unit">Đơn vị: <?= htmlspecialchars($item['unit']) ?></div>
                                            <?php if ($maxStock <= 0): ?>
                                                <span style="font-size:.7rem;background:#f3f4f6;color:var(--text-muted);padding:.12rem .5rem;border-radius:999px;font-weight:600">Hết hàng</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="text-align:center;font-weight:700;color:var(--text-muted)">
                                        <span class="unit-price" data-price="<?= (float)$item['price'] ?>">
                                            <?= number_format($item['price'],0,',','.') ?>đ
                                        </span>
                                    </td>
                                    <td style="text-align:center">
                                        <div class="qty-wrap">
                                            <button type="button" class="qty-btn qty-minus" data-id="<?= htmlspecialchars($id) ?>">−</button>
                                            <input type="number" min="1" max="<?= max(1,$maxStock) ?>"
                                                   name="quantities[<?= htmlspecialchars($id) ?>]"
                                                   value="<?= (int)$item['quantity'] ?>"
                                                   class="qty-input"
                                                   data-id="<?= htmlspecialchars($id) ?>"
                                                   data-price="<?= (float)$item['price'] ?>"
                                                   data-stock="<?= (int)$maxStock ?>"
                                                   <?= ($maxStock <= 0) ? 'disabled' : '' ?>>
                                            <button type="button" class="qty-btn qty-plus" data-id="<?= htmlspecialchars($id) ?>">+</button>
                                        </div>
                                        <?php if ($rowIssue): ?>
                                            <div class="stock-msg" style="font-size:.72rem;color:#ef4444;margin-top:.25rem">Vượt tồn kho (tối đa <?= $maxStock ?>)</div>
                                        <?php else: ?>
                                            <div class="stock-msg" style="font-size:.72rem;color:#ef4444;margin-top:.25rem;display:none"></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right">
                                        <span class="row-subtotal" style="font-weight:800;color:var(--accent)"
                                              data-subtotal="<?= (float)($item['price'] * $item['quantity']) ?>">
                                            <?= number_format($item['price'] * $item['quantity'],0,',','.') ?>đ
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-remove-item" type="button" data-id="<?= htmlspecialchars($id) ?>">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="padding:.85rem 1.25rem;border-top:1px solid var(--border);display:flex;gap:.75rem">
                        <a href="<?= BASE_URL ?>" style="display:inline-flex;align-items:center;gap:.35rem;padding:.45rem .9rem;border-radius:8px;border:1.5px solid var(--border);text-decoration:none;color:var(--text-body);font-size:.85rem;font-weight:600">
                            <i class="bi bi-arrow-left"></i> Tiếp tục mua
                        </a>
                    </div>
                </form>
                <form method="post" id="clearCartForm" class="d-none">
                    <input type="hidden" name="action" value="clear">
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="cart-summary">
                <div class="summary-title">
                    <i class="bi bi-receipt" style="color:var(--primary)"></i> Tóm tắt đơn hàng
                </div>

                <?php
                $subtotal = $total;
                $shipping = ($subtotal >= 500000) ? 0 : 30000;
                $grandTotal = $subtotal + $shipping;
                ?>
                <div class="summary-row">
                    <span style="color:var(--text-muted)">Tạm tính (<span id="summarySelectedCount"><?= $selectedCount ?></span> sản phẩm)</span>
                    <span id="cartSubtotal" data-subtotal="<?= (float)$subtotal ?>" style="font-weight:600"><?= number_format($subtotal,0,',','.') ?>đ</span>
                </div>
                <div class="summary-row">
                    <span style="color:var(--text-muted)">Phí giao hàng</span>
                    <span id="cartShipping" data-shipping="<?= (float)$shipping ?>" style="font-weight:700;<?= $shipping==0 ? 'color:#22c55e' : 'color:var(--text-muted)' ?>">
                        <?= $shipping==0 ? '🎁 Miễn phí' : number_format($shipping,0,',','.').'đ' ?>
                    </span>
                </div>
                <div class="summary-total">
                    <span>Tổng cộng</span>
                    <span class="summary-total-val" id="cartTotal" data-total="<?= (float)$grandTotal ?>">
                        <?= number_format($grandTotal,0,',','.') ?>đ
                    </span>
                </div>

                <?php if ($hasStockIssue): ?>
                    <div id="stockGlobalMsg" style="background:#fff7ed;border-radius:8px;padding:.65rem .85rem;font-size:.8rem;color:#ea580c;margin-top:.75rem;display:flex;align-items:flex-start;gap:.4rem">
                        <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;margin-top:.1rem"></i>
                        <span>Có sản phẩm vượt tồn kho. Vui lòng điều chỉnh số lượng.</span>
                    </div>
                <?php else: ?>
                    <div id="stockGlobalMsg" style="display:none"></div>
                <?php endif; ?>

                <?php $mustLogin = empty($_SESSION['user_id']); ?>
                <a href="<?= BASE_URL . ($mustLogin ? 'login.php?redirect=checkout.php' : 'checkout.php') ?>"
                   class="btn-checkout <?= ($hasStockIssue || $mustLogin) ? 'disabled' : '' ?>"
                   id="proceedCheckout">
                    <i class="bi bi-bag-check-fill"></i>
                    <?= $mustLogin ? 'Đăng nhập để đặt hàng' : 'Tiến hành thanh toán' ?>
                    <i class="bi bi-arrow-right"></i>
                </a>

                <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:.55rem">
                    <?php foreach([
                        ['bi-shield-check','Thanh toán bảo mật 100%'],
                        ['bi-truck','Giao hàng tận nơi'],
                        ['bi-arrow-counterclockwise','Đổi trả dễ dàng trong 7 ngày'],
                    ] as [$icon,$text]): ?>
                    <div style="display:flex;align-items:center;gap:.5rem;font-size:.78rem;color:var(--text-muted)">
                        <i class="bi <?= $icon ?>" style="color:var(--primary);font-size:.9rem;flex-shrink:0"></i> <?= $text ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    function fmtVND(n) {
        try { return new Intl.NumberFormat('vi-VN').format(Math.round(n)) + 'đ'; }
        catch(e) { return Math.round(n) + 'đ'; }
    }

    function recalcTotal() {
        let t = 0;
        let selectedCount = 0;
        document.querySelectorAll('#cartTable tbody tr').forEach(row => {
            const cb = row.querySelector('.row-checkbox');
            if (cb && cb.checked) {
                const sub = parseFloat(row.querySelector('.row-subtotal')?.dataset.subtotal || 0);
                t += sub;
                selectedCount += parseInt(row.querySelector('.qty-input')?.value || 1);
            }
        });
        
        const subtotalEl = document.getElementById('cartSubtotal');
        if(subtotalEl) { subtotalEl.dataset.subtotal = t; subtotalEl.textContent = fmtVND(t); }

        const countEl = document.getElementById('summarySelectedCount');
        if(countEl) countEl.textContent = selectedCount;

        const shippingEl = document.getElementById('cartShipping');
        let shipping = 30000;
        if(t >= 500000 || selectedCount === 0) shipping = 0; 
        if(shippingEl && selectedCount > 0) {
            shippingEl.dataset.shipping = shipping;
            if(shipping === 0) {
                shippingEl.style.color = '#22c55e';
                shippingEl.innerHTML = '🎁 Miễn phí';
            } else {
                shippingEl.style.color = 'var(--text-muted)';
                shippingEl.textContent = fmtVND(shipping);
            }
        } else if (shippingEl) {
            shippingEl.dataset.shipping = 0;
            shippingEl.style.color = 'var(--text-muted)';
            shippingEl.textContent = '0đ';
        }

        const el = document.getElementById('cartTotal');
        const grandTotal = t + (selectedCount > 0 ? shipping : 0);
        el.dataset.total = grandTotal;
        el.textContent = fmtVND(grandTotal);
    }

    function checkStock() {
        let ok = true;
        let anyChecked = false;
        document.querySelectorAll('#cartTable tbody tr').forEach(row => {
            const cb = row.querySelector('.row-checkbox');
            if (!cb || !cb.checked) return;
            anyChecked = true;
            const stock = parseInt(row.dataset.stock||0);
            const input = row.querySelector('.qty-input');
            if (!input) return;
            const qty = parseInt(input.value||0);
            if (stock <= 0 || qty > stock) ok = false;
        });
        const btn = document.getElementById('proceedCheckout');
        const msg = document.getElementById('stockGlobalMsg');
        if (!btn || !msg) return;
        const mustLogin = <?= empty($_SESSION['user_id']) ? 'true' : 'false' ?>;
        
        if (!anyChecked) {
            btn.classList.add('disabled');
            msg.style.display = 'none';
        } else if (!ok || mustLogin) {
            btn.classList.add('disabled');
            if (!ok && !mustLogin) {
                msg.style.display = 'flex';
                msg.innerHTML = '<i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;margin-top:.1rem"></i><span>Có sản phẩm vượt tồn kho. Vui lòng điều chỉnh.</span>';
            }
        } else {
            btn.classList.remove('disabled');
            msg.style.display = 'none';
        }
    }

    async function ajaxUpdate(id, qty) {
        const fd = new FormData();
        fd.append('action','ajax_update'); fd.append('product_id',id); fd.append('quantity',qty);
        const r = await fetch('<?= BASE_URL ?>cart.php',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}});
        return await r.json();
    }
    async function ajaxRemove(id) {
        const fd = new FormData();
        fd.append('action','ajax_remove'); fd.append('product_id',id);
        const r = await fetch('<?= BASE_URL ?>cart.php',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}});
        return await r.json();
    }

    function bindQtyInput(input) {
        let timer = null;
        input.addEventListener('input', () => {
            const id = input.dataset.id;
            const price = parseFloat(input.dataset.price||0);
            const maxStock = parseInt(input.dataset.stock||0);
            let qty = Math.max(1, parseInt(input.value||1));
            if (maxStock > 0 && qty > maxStock) qty = maxStock;
            input.value = qty;
            const row = input.closest('tr');
            const subtotalEl = row.querySelector('.row-subtotal');
            const sub = price * qty;
            subtotalEl.dataset.subtotal = sub;
            subtotalEl.textContent = fmtVND(sub);
            recalcTotal(); checkStock();
            if (timer) clearTimeout(timer);
            timer = setTimeout(async () => {
                try { await ajaxUpdate(id, qty); } catch(e) {}
            }, 280);
        });
    }

    document.querySelectorAll('.qty-plus').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            const input = document.querySelector(`.qty-input[data-id="${id}"]`);
            if (!input) return;
            const maxStock = parseInt(input.dataset.stock||0);
            let qty = parseInt(input.value||1);
            if (maxStock > 0 && qty < maxStock) { input.value = ++qty; input.dispatchEvent(new Event('input')); }
        });
    });
    document.querySelectorAll('.qty-minus').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            const input = document.querySelector(`.qty-input[data-id="${id}"]`);
            if (!input) return;
            let qty = parseInt(input.value||1);
            if (qty > 1) { input.value = --qty; input.dispatchEvent(new Event('input')); }
        });
    });

    document.querySelectorAll('.qty-input').forEach(input => bindQtyInput(input));

    const selectAllCb = document.getElementById('selectAllCheckbox');
    const rowCbs = document.querySelectorAll('.row-checkbox');

    function updateSelectAllState() {
        if (!selectAllCb) return;
        let allChecked = true;
        let anyChecked = false;
        rowCbs.forEach(cb => {
            if (cb.checked) anyChecked = true;
            else allChecked = false;
        });
        selectAllCb.checked = rowCbs.length > 0 && allChecked;
    }

    if (selectAllCb) {
        selectAllCb.addEventListener('change', async () => {
            const isChecked = selectAllCb.checked;
            rowCbs.forEach(cb => cb.checked = isChecked);
            recalcTotal(); checkStock();
            const fd = new FormData();
            fd.append('action', 'ajax_toggle_select_all');
            fd.append('selected', isChecked ? '1' : '0');
            fetch('<?= BASE_URL ?>cart.php', { method: 'POST', body: fd });
        });
    }

    rowCbs.forEach(cb => {
        cb.addEventListener('change', async () => {
            updateSelectAllState();
            recalcTotal(); checkStock();
            const id = cb.dataset.id;
            const isChecked = cb.checked;
            const fd = new FormData();
            fd.append('action', 'ajax_toggle_select');
            fd.append('product_id', id);
            fd.append('selected', isChecked ? '1' : '0');
            fetch('<?= BASE_URL ?>cart.php', { method: 'POST', body: fd });
        });
    });

    document.querySelectorAll('.btn-remove-item').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const row = btn.closest('tr');
            row.style.opacity = '.4'; row.style.pointerEvents = 'none';
            try {
                await ajaxRemove(id);
                row.remove();
                recalcTotal(); checkStock();
                if (document.querySelectorAll('#cartTable tbody tr').length === 0) {
                    window.location.href = '<?= BASE_URL ?>cart.php';
                }
            } catch(e) {
                const f = document.createElement('form');
                f.method = 'post';
                f.innerHTML = `<input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="${id}">`;
                document.body.appendChild(f); f.submit();
            }
        });
    });

    document.getElementById('clearCartBtn')?.addEventListener('click', () => {
        if (confirm('Xóa toàn bộ giỏ hàng?')) document.getElementById('clearCartForm').submit();
    });

    checkStock();
    </script>

    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
