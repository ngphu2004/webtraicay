<?php
/*
 * ============================================================
 * FILE: checkout.php
 * MỤC ĐÍCH: Trang đặt hàng / thanh toán (Checkout).
 * LIÊN QUAN:
 *   - Yêu cầu đăng nhập và có hàng trong giỏ, nếu không → redirect phù hợp.
 *   - AJAX POST ?action=apply_coupon → kiểm tra và áp dụng mã giảm giá.
 *   - Xử lý form đặt hàng: tạo record trong bảng `orders` và `order_details`.
 *   - Tính giảm giá: hạng thành viên (member_tier) + mã giảm giá (discount_codes).
 *   - Miễn phí ship nếu tổng >= 500k, hoặc có mã free_shipping.
 *   - Sau khi đặt hàng thành công: xóa giỏ, cộng spin_slots nếu đủ mốc 1 triệu.
 *   - Hiển thị QR Agribank cho thanh toán chuyển khoản.
 *   - Dùng includes/header.php và includes/footer.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php?redirect=checkout.php'); exit;
}
if (empty($_SESSION['cart'])) {
    header('Location: ' . BASE_URL . 'cart.php'); exit;
}

$cart = [];
foreach ($_SESSION['cart'] ?? [] as $id => $item) {
    if (!isset($item['selected']) || $item['selected']) {
        $cart[$id] = $item;
    }
}

if (empty($cart)) {
    $_SESSION['flash_error'] = 'Bạn chưa chọn sản phẩm nào để thanh toán.';
    header('Location: ' . BASE_URL . 'cart.php'); exit;
}

// ── AJAX: validate coupon ────────────────────────────────────────────────────────
if (($_POST['action'] ?? '') === 'apply_coupon') {
    header('Content-Type: application/json; charset=utf-8');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $orderTotal = max(0, (float)($_POST['order_total'] ?? 0));
    if ($code === '') { echo json_encode(['ok'=>false,'msg'=>'Vui lòng nhập mã.']); exit; }

    $c = $pdo->prepare("SELECT * FROM discount_codes WHERE code=? AND status='active'");
    $c->execute([$code]); $c = $c->fetch();

    if (!$c) { echo json_encode(['ok'=>false,'msg'=>'Mã không tồn tại hoặc đã tắt.']); exit; }
    if ($c['valid_until'] && strtotime($c['valid_until']) < time()) { echo json_encode(['ok'=>false,'msg'=>'Mã đã hết hạn.']); exit; }
    if ($c['max_uses'] > 0 && $c['used_count'] >= $c['max_uses']) { echo json_encode(['ok'=>false,'msg'=>'Mã đã hết lượt sử dụng.']); exit; }
    if ($c['min_order'] > 0 && $orderTotal < $c['min_order']) {
        echo json_encode(['ok'=>false,'msg'=>'Đơn hàng tối thiểu '.number_format($c['min_order'],0,',','.').'đ để dùng mã này.']); exit;
    }
    if ($c['max_order'] > 0 && $orderTotal > $c['max_order']) {
        echo json_encode(['ok'=>false,'msg'=>'Mã này chỉ áp dụng cho đơn hàng tối đa '.number_format($c['max_order'],0,',','.').'đ.']); exit;
    }

    $discountAmt = $c['discount_type']==='percent'
        ? round($orderTotal * $c['discount_value'] / 100)
        : min($c['discount_value'], $orderTotal);

    echo json_encode(['ok'=>true,'discount'=>$discountAmt,'type'=>$c['discount_type'],
        'value'=>$c['discount_value'],'code'=>$c['code']]);
    exit;
}

$total = 0;
foreach ($cart as $item) $total += $item['price'] * $item['quantity'];

$isZeroTotal = ($total == 0);

$errors  = [];
$success = false;
$orderId = null;

// Pre-fill from user data
$userData = $pdo->prepare("SELECT * FROM users WHERE id=?");
$userData->execute([$_SESSION['user_id']]); $userData = $userData->fetch();

// ── Member tier ──────────────────────────────────────────────────────────────
$tierInfo = [
    'kim_cuong'=>['label'=>'Kim Cương','icon'=>'💎','pct'=>10,'color'=>'#06b6d4'],
    'bach_kim' =>['label'=>'Bạch Kim', 'icon'=>'🔮','pct'=>7, 'color'=>'#8b5cf6'],
    'vang'     =>['label'=>'Vàng',      'icon'=>'🥇','pct'=>5, 'color'=>'#f59e0b'],
    'bac'      =>['label'=>'Bạc',       'icon'=>'🥈','pct'=>3, 'color'=>'#94a3b8'],
    'dong'     =>['label'=>'Đồng',      'icon'=>'🥉','pct'=>1, 'color'=>'#b45309'],
    'none'     =>['label'=>'Thành viên','icon'=>'👤','pct'=>0, 'color'=>'#94a3b8'],
];
$userTier = $userData['member_tier'] ?? 'none';
$tierData = $tierInfo[$userTier] ?? $tierInfo['none'];
$memberPct = $tierData['pct'];
$memberDiscountAmt = round($total * $memberPct / 100);

// ── User vouchers (unspent, from spin wheel) ───────────────────────────────
$userVouchers = [];
$vStmt = $pdo->prepare("SELECT uv.id, dc.code, dc.discount_type, dc.discount_value, dc.min_order, dc.valid_until
    FROM user_vouchers uv
    JOIN discount_codes dc ON dc.id = uv.discount_code_id
    WHERE uv.user_id=? AND uv.is_used=0 AND dc.status='active'
    AND (dc.valid_until IS NULL OR dc.valid_until > NOW())
    AND (dc.max_uses=0 OR dc.used_count < dc.max_uses)
    ORDER BY uv.won_at DESC LIMIT 10");
$vStmt->execute([$_SESSION['user_id']]);
$userVouchers = $vStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['customer_name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $note    = trim($_POST['note'] ?? '');
    $payment = $_POST['payment_method'] ?? 'cod';
    $appliedCode = strtoupper(trim($_POST['applied_code'] ?? ''));
    $appliedDiscount = max(0, (float)($_POST['applied_discount'] ?? 0));
    $appliedShippingCode = strtoupper(trim($_POST['applied_shipping_code'] ?? ''));

    // Nếu tổng đơn 0đ → bắt buộc COD
    if ($isZeroTotal) {
        $payment = 'cod';
    }

    if ($name === '')    $errors[] = 'Vui lòng nhập họ tên.';
    if ($phone === '')   $errors[] = 'Vui lòng nhập số điện thoại.';
    if ($address === '') $errors[] = 'Vui lòng nhập địa chỉ giao hàng.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $itemCosts = [];
            foreach ($cart as $key => $item) {
                $itemType = $item['item_type'] ?? 'product';
                if ($itemType === 'accessory') {
                    $table = 'accessories';
                    $selectFields = 'stock, name, cost_price';
                } elseif ($itemType === 'accessory_item') {
                    $table = 'accessories_items';
                    $selectFields = 'stock, name, 0 AS cost_price';
                } else {
                    $table = 'products';
                    $selectFields = 'stock, name, cost_price';
                }
                $stockStmt = $pdo->prepare("SELECT $selectFields FROM `$table` WHERE id=? FOR UPDATE");
                $stockStmt->execute([$item['id']]); $row = $stockStmt->fetch();
                if ($row) $itemCosts[$key] = (float)$row['cost_price'];
                
                $stock = $row ? (int)$row['stock'] : 0;
                if ($stock <= 0) throw new Exception('Sản phẩm đã hết hàng: ' . htmlspecialchars($row['name'] ?? $item['name']));
                if ((int)$item['quantity'] > $stock) throw new Exception('Không đủ tồn kho: ' . htmlspecialchars($row['name'] ?? $item['name']));
            }

            // ─ Calculate final total ──────────────────────────────────────────
            $memberDiscountAmtFinal = round($total * $memberPct / 100);
            // Re-validate coupon server-side
            $codeRow = null; $codeDiscountAmt = 0;
            if ($appliedCode !== '') {
                $cRow = $pdo->prepare("SELECT * FROM discount_codes WHERE code=? AND status='active' FOR UPDATE");
                $cRow->execute([$appliedCode]); $codeRow = $cRow->fetch();
                if ($codeRow) {
                    $baseForCode = $total - $memberDiscountAmtFinal;
                    if ($codeRow['max_uses'] > 0 && $codeRow['used_count'] >= $codeRow['max_uses']) $codeRow = null;
                    elseif ($codeRow['valid_until'] && strtotime($codeRow['valid_until']) < time()) $codeRow = null;
                    elseif ($codeRow['min_order'] > 0 && $total < $codeRow['min_order']) $codeRow = null;
                    elseif ($codeRow['max_order'] > 0 && $total > $codeRow['max_order']) $codeRow = null;
                    else {
                        $codeDiscountAmt = $codeRow['discount_type']==='percent'
                            ? round($baseForCode * $codeRow['discount_value'] / 100)
                            : min($codeRow['discount_value'], $baseForCode);
                    }
                }
            }
            $finalTotal = max(0, $total - $memberDiscountAmtFinal - $codeDiscountAmt);
            
            // Re-validate free shipping code
            $shippingFee = ($total >= 500000) ? 0 : 30000;
            $shippingCodeRow = null;
            if ($appliedShippingCode !== '') {
                $sRow = $pdo->prepare("SELECT * FROM discount_codes WHERE code=? AND status='active' AND discount_type='free_shipping' FOR UPDATE");
                $sRow->execute([$appliedShippingCode]); $shippingCodeRow = $sRow->fetch();
                if ($shippingCodeRow) {
                    if ($shippingCodeRow['max_uses'] > 0 && $shippingCodeRow['used_count'] >= $shippingCodeRow['max_uses']) $shippingCodeRow = null;
                    elseif ($shippingCodeRow['valid_until'] && strtotime($shippingCodeRow['valid_until']) < time()) $shippingCodeRow = null;
                    elseif ($shippingCodeRow['min_order'] > 0 && $total < $shippingCodeRow['min_order']) $shippingCodeRow = null;
                    elseif ($shippingCodeRow['max_order'] > 0 && $total > $shippingCodeRow['max_order']) $shippingCodeRow = null;
                    else $shippingFee = 0;
                }
            }
            
            $finalTotal += $shippingFee;

            $pdo->prepare("INSERT INTO orders (user_id, customer_name, phone, address, note, total_amount, status, payment_method, discount_code, discount_amount, member_discount_pct, shipping_fee, free_shipping_code)
                           VALUES (?,?,?,?,?,?,'pending',?,?,?,?,?,?)")
                ->execute([$_SESSION['user_id'], $name, $phone, $address, $note, $finalTotal, $payment,
                           $codeRow ? $codeRow['code'] : null, $codeDiscountAmt, $memberPct, $shippingFee, $shippingCodeRow ? $shippingCodeRow['code'] : null]);
            $orderId = $pdo->lastInsertId();

            $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?")
                ->execute([$name, $phone, $address, $_SESSION['user_id']]);
            $_SESSION['user_name'] = $name;

            $dStmt = $pdo->prepare("INSERT INTO order_details (order_id, product_id, item_type, product_name, unit_price, cost_price, quantity, subtotal) VALUES (?,?,?,?,?,?,?,?)");
            foreach ($cart as $cartKey => $item) {
                $cPrice    = $itemCosts[$cartKey] ?? 0;
                $item_type = $item['item_type'] ?? 'product';
                $dStmt->execute([$orderId, $item['id'], $item_type, $item['name'], $item['price'], $cPrice, $item['quantity'], $item['price'] * $item['quantity']]);

                // Trừ tồn kho cho sản phẩm mua
                if ($item_type === 'accessory') {
                    $pdo->prepare("UPDATE accessories SET stock = stock - ? WHERE id = ? AND stock >= ?")
                        ->execute([$item['quantity'], $item['id'], $item['quantity']]);
                } elseif ($item_type === 'accessory_item') {
                    $pdo->prepare("UPDATE accessories_items SET stock = stock - ? WHERE id = ? AND stock >= ?")
                        ->execute([$item['quantity'], $item['id'], $item['quantity']]);
                } elseif ($item_type === 'product') {
                    $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?")
                        ->execute([$item['quantity'], $item['id'], $item['quantity']]);
                }
            }

            // Increment code used_count and mark user's voucher as used
            if ($codeRow) {
                $pdo->prepare("UPDATE discount_codes SET used_count=used_count+1 WHERE id=?")->execute([$codeRow['id']]);
                $pdo->prepare("UPDATE user_vouchers SET is_used=1 WHERE user_id=? AND discount_code_id=? AND is_used=0 LIMIT 1")
                    ->execute([$_SESSION['user_id'], $codeRow['id']]);
            }
            if ($shippingCodeRow) {
                $pdo->prepare("UPDATE discount_codes SET used_count=used_count+1 WHERE id=?")->execute([$shippingCodeRow['id']]);
                $pdo->prepare("UPDATE user_vouchers SET is_used=1 WHERE user_id=? AND discount_code_id=? AND is_used=0 LIMIT 1")
                    ->execute([$_SESSION['user_id'], $shippingCodeRow['id']]);
            }

            $pdo->commit();
            // Clear cart
            foreach ($cart as $key => $item) {
                unset($_SESSION['cart'][$key]);
            }
            $success = true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage();
            
            // Xử lý thông báo lỗi PDO thô thành tiếng Việt
            if (str_contains($msg, 'SQLSTATE[23000]') || str_contains($msg, 'Integrity constraint violation')) {
                $msg = "Lỗi dữ liệu: Một số sản phẩm trong giỏ hàng không còn tồn tại hoặc thông tin không chính xác. Vui lòng kiểm tra lại giỏ hàng.";
            } elseif (str_contains($msg, 'SQLSTATE')) {
                $msg = "Hệ thống đang gặp sự cố khi lưu đơn hàng. Vui lòng thử lại sau giây lát hoặc liên hệ hỗ trợ.";
            }
            
            $errors[] = $msg ?: 'Có lỗi xảy ra trong quá trình thanh toán. Vui lòng thử lại.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* ── Checkout ── */
.checkout-wrap { max-width: 1100px; margin: 0 auto; }

/* Breadcrumb steps */
.checkout-steps {
    display: flex; align-items: center; gap: 0;
    margin-bottom: 2rem; padding: 1.1rem 1.5rem;
    background: var(--bg-card); border-radius: 14px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}
.step-item {
    display: flex; align-items: center; gap: .5rem; flex: 1;
}
.step-num {
    width: 30px; height: 30px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .8rem; font-weight: 800; flex-shrink: 0;
}
.step-num.done { background: var(--primary); color: #fff; }
.step-num.active { background: linear-gradient(135deg, #22c55e, #16a34a); color: #fff; box-shadow: 0 0 0 3px rgba(34,197,94,.2); }
.step-num.pending { background: var(--bg-body); color: var(--text-muted); }
.step-label { font-size: .82rem; font-weight: 600; color: var(--text-muted); }
.step-label.active { color: var(--primary-dark); }
.step-sep { flex: 1; max-width: 60px; height: 2px; background: var(--border); margin: 0 .5rem; flex-shrink: 0; }
.step-sep.done { background: var(--primary); }

/* Form card */
.checkout-card {
    background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border);
    box-shadow: var(--shadow-sm); overflow: hidden;
}
.checkout-card-header {
    padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--border);
    font-size: .92rem; font-weight: 800; color: var(--text-heading);
    display: flex; align-items: center; gap: .5rem;
}
.checkout-card-header i { color: var(--primary); }
.checkout-card-body { padding: 1.5rem; }

/* Input styling */
.co-label { font-size: .8rem; font-weight: 700; color: var(--text-heading); margin-bottom: .4rem; }
.co-input {
    width: 100%; border: 1.5px solid var(--border); border-radius: 10px;
    padding: .65rem .9rem; font-family: 'Outfit', sans-serif; font-size: .92rem;
    outline: none; transition: border-color .2s, box-shadow .2s;
}
.co-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(34,197,94,.1); }
.co-input.error { border-color: #ef4444; }

/* Payment methods */
.pay-options { display: flex; flex-direction: column; gap: .75rem; }
.pay-option {
    display: flex; align-items: center; gap: .85rem;
    border: 1.5px solid var(--border); border-radius: 12px;
    padding: .85rem 1rem; cursor: pointer; transition: all .2s;
}
.pay-option:hover { border-color: var(--primary); background: var(--green-50); }
.pay-option.selected { border-color: var(--primary); background: var(--green-50); }
.pay-option input[type="radio"] { accent-color: var(--primary); width: 17px; height: 17px; flex-shrink: 0; }
.pay-icon {
    width: 42px; height: 42px; border-radius: 10px; display: flex;
    align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;
}
.pay-icon.cod { background: #fff7ed; color: #ea580c; }
.pay-icon.bank { background: #eff6ff; color: #3b82f6; }
.pay-label { font-weight: 700; font-size: .9rem; color: var(--text-heading); }
.pay-desc { font-size: .75rem; color: var(--text-muted); }

/* Order summary */
.order-summary-card {
    background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border);
    box-shadow: var(--shadow-sm); overflow: hidden;
    position: sticky; top: 80px;
}
.order-item {
    display: flex; align-items: center; justify-content: space-between;
    gap: .75rem; padding: .75rem 1.25rem; border-bottom: 1px solid var(--border);
}
.order-item:last-child { border-bottom: none; }
.order-item-img { width: 44px; height: 44px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
.order-item-name { font-size: .875rem; font-weight: 600; }
.order-item-qty { font-size: .78rem; color: var(--text-muted); }
.order-item-price { font-weight: 700; font-size: .875rem; white-space: nowrap; }

/* Submit btn */
.btn-place-order {
    display: flex; align-items: center; justify-content: center; gap: .5rem;
    width: 100%; padding: .95rem; border-radius: 12px; border: none;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #fff; font-family: 'Outfit', sans-serif;
    font-size: 1.05rem; font-weight: 800; cursor: pointer;
    box-shadow: 0 4px 18px rgba(34,197,94,.35);
    transition: all .22s;
}
.btn-place-order:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(34,197,94,.45); }

/* Success screen */
.success-screen {
    text-align: center; padding: 3rem 2rem;
    background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}
.success-check {
    width: 90px; height: 90px; border-radius: 50%;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.25rem; font-size: 2.5rem; color: #fff;
    box-shadow: 0 8px 32px rgba(34,197,94,.35);
    animation: popIn .5s cubic-bezier(0.175,0.885,0.32,1.275);
}
@keyframes popIn {
    from { transform: scale(0); opacity: 0; }
    to   { transform: scale(1); opacity: 1; }
}
.success-order-num {
    display: inline-flex; align-items: center; gap: .5rem;
    background: var(--green-50); border: 1px solid #bbf7d0;
    color: #166534; border-radius: 999px; padding: .35rem 1rem;
    font-size: .88rem; font-weight: 700; margin: .75rem auto 1.5rem;
}

/* Nút đã chuyển khoản */
.btn-transferred {
    display: inline-flex; align-items: center; gap: .6rem;
    background: linear-gradient(135deg, #7c3aed, #6d28d9);
    color: #fff; border: none; padding: .85rem 2rem;
    border-radius: 12px; font-size: 1rem; font-weight: 800;
    cursor: pointer; font-family: 'Outfit', sans-serif;
    box-shadow: 0 6px 24px rgba(124,58,237,.4);
    transition: all .25s; margin-top: .5rem;
}
.btn-transferred:hover { transform: translateY(-3px); box-shadow: 0 10px 32px rgba(124,58,237,.55); }
.btn-transferred:disabled { opacity: .65; cursor: not-allowed; transform: none; }

/* Modal cảm ơn */
.thanks-modal-overlay {
    position: fixed; inset: 0; z-index: 99999;
    background: rgba(0,0,0,.55); backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center;
    padding: 1.5rem;
    animation: fadeInBg .3s ease;
}
@keyframes fadeInBg { from { opacity:0; } to { opacity:1; } }
.thanks-modal {
    background: var(--bg-card); border-radius: 24px;
    padding: 2.5rem 2rem 2rem;
    max-width: 480px; width: 100%;
    text-align: center;
    box-shadow: 0 24px 80px rgba(0,0,0,.3);
    animation: modalPopIn .45s cubic-bezier(0.175,0.885,0.32,1.275);
    position: relative; overflow: hidden;
}
@keyframes modalPopIn { from { transform: scale(.7); opacity:0; } to { transform: scale(1); opacity:1; } }
.thanks-modal::before {
    content: '';
    position: absolute; top: -60px; right: -60px;
    width: 200px; height: 200px; border-radius: 50%;
    background: linear-gradient(135deg, rgba(124,58,237,.15), rgba(109,40,217,.08));
}
.thanks-modal-icon {
    width: 100px; height: 100px; border-radius: 50%;
    background: linear-gradient(135deg, #7c3aed, #6d28d9);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.5rem; font-size: 2.8rem; color: #fff;
    box-shadow: 0 12px 40px rgba(124,58,237,.45);
    animation: bounceIn .6s cubic-bezier(0.175,0.885,0.32,1.275) .1s both;
}
@keyframes bounceIn {
    0%   { transform: scale(0) rotate(-15deg); opacity:0; }
    60%  { transform: scale(1.15) rotate(5deg); }
    100% { transform: scale(1) rotate(0); opacity:1; }
}
.thanks-confetti-row {
    display: flex; justify-content: center; gap: .5rem;
    font-size: 1.5rem; margin-bottom: .75rem;
    animation: fadeSlideUp .5s ease .3s both;
}
@keyframes fadeSlideUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
.thanks-title {
    font-size: 1.45rem; font-weight: 900;
    background: linear-gradient(135deg, #7c3aed, #ec4899);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: .5rem;
    animation: fadeSlideUp .5s ease .35s both;
}
.thanks-subtitle {
    font-size: .9rem; color: var(--text-muted); line-height: 1.6;
    margin-bottom: 1.5rem;
    animation: fadeSlideUp .5s ease .4s both;
}
.thanks-badge {
    display: inline-flex; align-items: center; gap: .4rem;
    background: linear-gradient(135deg, #f3e8ff, #ede9fe);
    border: 1.5px solid #c4b5fd; color: #5b21b6;
    border-radius: 12px; padding: .65rem 1.1rem;
    font-size: .88rem; font-weight: 700;
    margin-bottom: 1.5rem;
    animation: fadeSlideUp .5s ease .45s both;
}
.thanks-steps {
    display: flex; flex-direction: column; gap: .6rem;
    background: var(--bg-body); border-radius: 14px;
    padding: 1rem 1.25rem; margin-bottom: 1.5rem; text-align: left;
    animation: fadeSlideUp .5s ease .5s both;
}
.thanks-step {
    display: flex; align-items: flex-start; gap: .75rem;
}
.thanks-step-dot {
    width: 28px; height: 28px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .75rem; font-weight: 800; flex-shrink: 0; margin-top: .1rem;
}
.thanks-modal-btns {
    display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap;
    animation: fadeSlideUp .5s ease .55s both;
}
</style>

<?php if ($success): ?>
<!-- SUCCESS SCREEN -->
<div class="checkout-wrap">
    <div class="success-screen" style="max-width:560px;margin:0 auto">
        <div class="success-check"><i class="bi bi-check-lg"></i></div>
        <h3 style="font-weight:900;margin-bottom:.4rem">Đặt hàng thành công! 🎉</h3>
        <p style="color:var(--text-muted);margin-bottom:.5rem">Cảm ơn bạn đã mua sắm tại Phú Trung Quả!<br>
           <strong style="color:var(--primary);font-size:1.05rem;display:inline-block;margin-top:.4rem">Vui lòng chờ xác nhận từ cửa hàng.</strong>
        </p>
        <div class="success-order-num">
            <i class="bi bi-receipt-cutoff"></i>
            Mã đơn hàng: <strong>HD-<?= str_pad($orderId,6,'0',STR_PAD_LEFT) ?></strong>
        </div>



        <!-- Process steps -->
        <div style="background:var(--bg-body);border-radius:14px;padding:1.25rem;text-align:left;margin-bottom:1.5rem">
            <?php 
            $confirmText = ($payment === 'bank_transfer')
                ? 'Đang kiểm tra giao dịch chuyển khoản. Hệ thống sẽ xác nhận ngay sau khi nhận được thanh toán.'
                : 'Chúng tôi sẽ xác nhận trong vòng 30 phút.';
            
            $steps = [
                ['bi-clock-fill','#f97316','Đơn hàng đang chờ xác nhận', $confirmText],
                ['bi-box-seam-fill','#3b82f6','Đóng gói & Chuẩn bị hàng','Sản phẩm tươi ngon được chọn lọc kỹ càng.'],
                ['bi-truck','#22c55e','Giao hàng tận nơi','Chúng tôi sẽ giao hàng sớm nhất có thể.']
            ];
            
            foreach($steps as [$icon,$color,$t,$d]): ?>
            <div style="display:flex;align-items:flex-start;gap:.75rem;padding:.6rem 0;border-bottom:1px solid var(--border)">
                <div style="width:36px;height:36px;border-radius:10px;background:<?= $color ?>1a;display:flex;align-items:center;justify-content:center;color:<?= $color ?>;font-size:1rem;flex-shrink:0">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <div>
                    <div style="font-weight:700;font-size:.88rem"><?= $t ?></div>
                    <div style="font-size:.78rem;color:var(--text-muted)"><?= $d ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
            <a href="<?= BASE_URL ?>history.php" class="btn-green" style="display:inline-flex">
                <i class="bi bi-clock-history"></i> Xem đơn hàng của tôi
            </a>
            <a href="<?= BASE_URL ?>" style="display:inline-flex;align-items:center;gap:.35rem;padding:.5rem 1rem;border-radius:8px;border:1.5px solid var(--border);text-decoration:none;color:var(--text-body);font-weight:600;font-size:.88rem">
                <i class="bi bi-house"></i> Tiếp tục mua sắm
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- CHECKOUT FORM -->
<div class="checkout-wrap">
    <div class="cart-page-title" style="font-size:1.4rem;font-weight:800;display:flex;align-items:center;gap:.6rem;margin-bottom:1.25rem">
        <i class="bi bi-bag-check" style="color:var(--primary)"></i> Thanh toán
    </div>

    <!-- Steps -->
    <div class="checkout-steps">
        <div class="step-item">
            <div class="step-num done"><i class="bi bi-check"></i></div>
            <span class="step-label done">Giỏ hàng</span>
        </div>
        <div class="step-sep done"></div>
        <div class="step-item">
            <div class="step-num active">2</div>
            <span class="step-label active">Thông tin đặt hàng</span>
        </div>
        <div class="step-sep"></div>
        <div class="step-item">
            <div class="step-num pending">3</div>
            <span class="step-label">Xác nhận</span>
        </div>
    </div>

    <?php if ($errors): ?>
        <div style="background:#fff1f2; border: 1px solid #fda4af; border-radius: 12px; padding: 1.25rem; margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(225, 29, 72, 0.08);">
            <div style="display:flex; align-items:center; gap:.75rem; margin-bottom: .5rem; color: #e11d48; font-weight: 800; font-size: 1rem;">
                <i class="bi bi-exclamation-triangle-fill"></i> Rất tiếc, đã có lỗi xảy ra!
            </div>
            <?php foreach ($errors as $e): ?>
                <div style="color:#4b5563; font-size:.9rem; line-height: 1.5; padding-left: 1.75rem; position: relative; margin-top: .25rem;">
                    <i class="bi bi-dot" style="position: absolute; left: .5rem; font-size: 1.2rem; top: 0;"></i> 
                    <?= htmlspecialchars($e) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" id="checkoutForm">
    <!-- ══ CÓ SẢN PHẨM THƯỜNG: Layout đầy đủ ══ -->
    <div class="row g-4 align-items-start">

        <!-- Left: Form -->
        <div class="col-lg-7">
            <!-- Shipping Info -->
            <div class="checkout-card mb-3">
                <div class="checkout-card-header">
                    <i class="bi bi-person-fill"></i> Thông tin giao hàng
                </div>
                <div class="checkout-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="co-label">Họ và tên <span style="color:#ef4444">*</span></label>
                            <input type="text" name="customer_name" class="co-input"
                                   value="<?= htmlspecialchars($_POST['customer_name'] ?? $userData['name'] ?? '') ?>"
                                   placeholder="Nguyễn Văn A" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="co-label">Số điện thoại <span style="color:#ef4444">*</span></label>
                            <input type="tel" name="phone" class="co-input"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? $userData['phone'] ?? '') ?>"
                                   placeholder="0987 654 321" required>
                        </div>
                        <div class="col-12">
                            <label class="co-label">Địa chỉ giao hàng <span style="color:#ef4444">*</span></label>
                            <textarea name="address" class="co-input" rows="2"
                                      placeholder="Số nhà, đường, phường, quận, thành phố..." required><?= htmlspecialchars($_POST['address'] ?? $userData['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="co-label">Ghi chú <span style="color:var(--text-muted)">(tuỳ chọn)</span></label>
                            <textarea name="note" class="co-input" rows="2"
                                      placeholder="Giao giờ hành chính / gọi trước khi giao..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment -->
            <div class="checkout-card">
                <div class="checkout-card-header">
                    <i class="bi bi-credit-card-2-front"></i> Phương thức thanh toán
                </div>
                <div class="checkout-card-body">

                    <div class="pay-options" id="payOptions">
                        <label class="pay-option selected" for="pay_cod" <?= $isZeroTotal ? 'style="opacity:.45;cursor:not-allowed;filter:grayscale(.6)"' : '' ?>>
                            <input type="radio" name="payment_method" id="pay_cod" value="cod" <?= $isZeroTotal ? 'disabled' : 'checked' ?>>
                            <div class="pay-icon cod"><i class="bi bi-cash-coin"></i></div>
                            <div>
                                <div class="pay-label">Thanh toán khi nhận hàng (COD)</div>
                                <div class="pay-desc">Trả tiền mặt khi nhận hàng. An toàn và tiện lợi.</div>
                            </div>
                        </label>
                        <label class="pay-option" for="pay_bank" <?= $isZeroTotal ? 'style="opacity:.45;cursor:not-allowed;filter:grayscale(.6)"' : '' ?>>
                            <input type="radio" name="payment_method" id="pay_bank" value="bank_transfer" <?= $isZeroTotal ? 'disabled' : '' ?>>
                            <div class="pay-icon bank"><i class="bi bi-bank2"></i></div>
                            <div>
                                <div class="pay-label">Chuyển khoản ngân hàng
                                    <?php if ($isZeroTotal): ?>
                                    <span style="font-size:.7rem;background:#f3f4f6;color:#6b7280;padding:.1rem .5rem;border-radius:999px;font-weight:600;margin-left:.4rem">🔒 Tạm khoá</span>
                                    <?php endif; ?>
                                </div>
                                <div class="pay-desc">Chuyển khoản trước. Đơn hàng được xử lý sau khi nhận thanh toán.</div>
                            </div>
                        </label>
                    </div>

                    <!-- Bank transfer details (shown when bank selected) -->
                    <div id="bankDetails" style="display:none;background:var(--dropdown-hover);border-radius:12px;padding:1rem 1.25rem;margin-top:.85rem;border:1px solid var(--border)">
                        <div style="font-size:.82rem;font-weight:700;color:#1d4ed8;margin-bottom:.6rem">
                            <i class="bi bi-info-circle me-1"></i> Quét mã QR để thanh toán nhanh
                        </div>
                        <div style="display:flex; gap:1.25rem; align-items:center; flex-wrap:wrap;">
                            <div style="background:var(--bg-card); border-radius:10px; padding:10px; box-shadow:var(--shadow-sm); flex-shrink:0;">
                                <img id="bankQrCode" src="https://img.vietqr.io/image/agribank-7903205140188-qr_only.png?amount=<?= $total ?>&addInfo=Thanh%20toan%20don%20hang%20BHQ&accountName=NGUYEN%20HOANG%20PHU" style="width:180px;height:180px;object-fit:contain;" alt="QR Chuyển khoản">
                            </div>
                            <div style="font-size:.85rem;line-height:2; min-width:200px;">
                                <div>🏦 <strong>Ngân hàng:</strong> Agribank</div>
                                <div>💳 <strong>Số tài khoản:</strong> 7903205140188</div>
                                <div>👤 <strong>Tên TK:</strong> NGUYEN HOANG PHU</div>
                                <div>💵 <strong>Số tiền:</strong> <span style="color:#ef4444;font-weight:800;font-size:1.05rem;"><?= number_format($total,0,',','.') ?>đ</span></div>
                                <div>📝 <strong>Nội dung CK:</strong> <span style="font-weight:800;color:#1d4ed8" id="qrMemoDisplay">SĐT + BHQ</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Order summary -->
        <div class="col-lg-5">
            <div class="order-summary-card">
                <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);font-size:.9rem;font-weight:800;color:var(--text-heading);display:flex;align-items:center;gap:.4rem">
                    <i class="bi bi-bag2" style="color:var(--primary)"></i>
                    Đơn hàng (<?= count($cart) ?> sản phẩm)
                </div>

                <!-- Items -->
                <div style="max-height:320px;overflow-y:auto">
                <?php foreach ($cart as $item): ?>
                    <div class="order-item">
                        <div style="display:flex;align-items:center;gap:.7rem;flex:1;min-width:0">
                            <?php if ($item['image']): ?>
                                <?= getMediaHtml($item['image'], 'order-item-img', '', '44', '44', true) ?>
                            <?php else: ?>
                                <div class="order-item-img" style="background:var(--green-50);display:flex;align-items:center;justify-content:center;color:var(--primary)">
                                    <i class="bi bi-apple"></i>
                                </div>
                            <?php endif; ?>
                            <div style="min-width:0">
                                <div class="order-item-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">#<?= $item['id'] ?> - <?= htmlspecialchars($item['name']) ?></div>
                                <div class="order-item-qty">x <?= $item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?></div>
                            </div>
                        </div>
                        <div class="order-item-price"><?= number_format($item['price'] * $item['quantity'],0,',','.') ?>đ</div>
                    </div>
                <?php endforeach; ?>
                </div>

                <!-- Member tier discount -->
                <?php if ($memberPct > 0): ?>
                <div style="margin:0 1.25rem .5rem;background:linear-gradient(135deg,<?= $tierData['color'] ?>22,<?= $tierData['color'] ?>11);border:1px solid <?= $tierData['color'] ?>44;border-radius:10px;padding:.6rem .85rem;display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:.8rem;font-weight:700;color:<?= $tierData['color'] ?>"><?= $tierData['icon'].' Hạng '.$tierData['label'] ?> (-<?= $memberPct ?>%)</span>
                    <span style="font-weight:800;color:<?= $tierData['color'] ?>" id="memberDiscDisplay">-<?= number_format($memberDiscountAmt,0,',','.') ?>đ</span>
                </div>
                <?php endif; ?>

                <!-- Vouchers từ vòng quay -->
                <?php if (!empty($userVouchers)): ?>
                <div style="margin:0 1.25rem .5rem;border:1px solid var(--border);border-radius:10px;overflow:hidden">
                    <div style="background:var(--bg-body);padding:.5rem .85rem;font-size:.75rem;font-weight:700;color:var(--text-heading);display:flex;align-items:center;gap:.35rem">
                        <i class="bi bi-gift-fill" style="color:#7c3aed"></i> Voucher của tôi
                    </div>
                    <?php foreach ($userVouchers as $v): ?>
                    <button type="button" class="voucher-quick-apply"
                            data-code="<?= htmlspecialchars($v['code']) ?>"
                            style="width:100%;display:flex;justify-content:space-between;align-items:center;padding:.5rem .85rem;border:none;background:var(--bg-card);color:var(--text-heading);cursor:pointer;border-top:1px solid var(--border);font-family:inherit;transition:background .15s"
                            onmouseenter="this.style.background='var(--dropdown-hover)'" onmouseleave="this.style.background='var(--bg-card)'">
                        <span style="font-family:monospace;font-weight:700;font-size:.82rem"><?= htmlspecialchars($v['code']) ?></span>
                        <span style="font-size:.78rem;color:#7c3aed;font-weight:700">
                            <?= $v['discount_type']==='percent' ? $v['discount_value'].'% OFF' : number_format($v['discount_value'],0,',','.').'đ OFF' ?>
                        </span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Coupon input -->
                <div style="padding:.85rem 1.25rem;border-top:1px solid var(--border)">
                    <div style="display:flex;gap:.5rem;margin-bottom:.6rem">
                        <input type="text" id="couponInput" placeholder="Nhập mã giảm giá..." maxlength="50"
                               style="flex:1;border:1.5px solid var(--border);border-radius:9px;padding:.55rem .8rem;font-family:'Outfit',sans-serif;font-size:.875rem;outline:none;transition:border-color .2s"
                               onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--border)'">
                        <button type="button" id="applyCouponBtn"
                                style="padding:.55rem 1rem;border-radius:9px;border:none;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;cursor:pointer;white-space:nowrap">
                            Áp dụng
                        </button>
                    </div>
                    <div id="couponMsg" style="font-size:.78rem;display:none"></div>
                </div>

                <!-- Totals -->
                <div style="padding:1rem 1.25rem;border-top:1px solid var(--border)">
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;padding:.3rem 0;color:var(--text-muted)">
                        <span>Tạm tính</span><span style="font-weight:600;color:var(--text-body)"><?= number_format($total,0,',','.') ?>đ</span>
                    </div>
                    <?php if ($memberPct > 0): ?>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;padding:.3rem 0;border-top:1px solid var(--border);color:<?= $tierData['color'] ?>">
                        <span><?= $tierData['icon'] ?> Hạng <?= $tierData['label'] ?></span>
                        <span style="font-weight:700" id="memberDiscRow">-<?= number_format($memberDiscountAmt,0,',','.') ?>đ</span>
                    </div>
                    <?php endif; ?>
                    <div id="couponDiscRow" style="display:none;justify-content:space-between;font-size:.875rem;padding:.3rem 0;border-top:1px solid var(--border);color:#8b5cf6">
                        <span>🎟 <span id="couponLabel">Mã giảm giá</span></span>
                        <span style="font-weight:700" id="couponDiscAmt"></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;padding:.3rem 0;border-top:1px solid var(--border)">
                        <span style="color:var(--text-muted)">Phí giao hàng</span>
                        <span id="checkoutShipping" style="font-weight:700;color:<?= ($total >= 500000) ? '#22c55e' : 'var(--text-muted)' ?>"><?= ($total >= 500000) ? '🎁 Miễn phí' : '30.000đ' ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:.75rem 0 .4rem;border-top:2px solid var(--border);margin-top:.4rem">
                        <span style="font-weight:800">Tổng cộng</span>
                        <span style="font-size:1.35rem;font-weight:900;color:#ef4444" id="checkoutTotal"><?= number_format($total - $memberDiscountAmt + (($total >= 500000) ? 0 : 30000),0,',','.') ?>đ</span>
                    </div>

                    <!-- Hidden fields for form submission -->
                    <input type="hidden" name="applied_code" id="appliedCodeInput" value="">
                    <input type="hidden" name="applied_discount" id="appliedDiscountInput" value="0">
                    <input type="hidden" name="applied_shipping_code" id="appliedShippingCodeInput" value="">

                    <button type="submit" class="btn-place-order" id="placeOrderBtn">
                        <i class="bi bi-bag-check-fill"></i>
                        Đặt hàng ngay
                        <i class="bi bi-arrow-right"></i>
                    </button>

                    <div style="text-align:center;margin-top:.75rem;font-size:.75rem;color:var(--text-muted);display:flex;align-items:center;justify-content:center;gap:.35rem">
                        <i class="bi bi-shield-lock-fill" style="color:var(--primary)"></i>
                        Thông tin được bảo mật tuyệt đối
                    </div>
                 </div>
            </div>
        </div>

    </div><!-- /.row -->
    </form>
</div>

<script>

// Payment option highlight
document.querySelectorAll('#payOptions .pay-option').forEach(label => {
    label.addEventListener('click', () => {
        const input = label.querySelector('input[type="radio"]');
        if (input && input.disabled) return; // Bỏ qua nếu đã bị khóa
        document.querySelectorAll('#payOptions .pay-option').forEach(l => l.classList.remove('selected'));
        label.classList.add('selected');
        const bankDetails = document.getElementById('bankDetails');
        const val = input?.value;
        bankDetails.style.display = val === 'bank_transfer' ? 'block' : 'none';
    });
});

// Form submission animation
document.getElementById('checkoutForm').addEventListener('submit', () => {
    const btn = document.getElementById('placeOrderBtn');
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Đang xử lý...';
    btn.disabled = true;
});

// Auto update QR Code with Phone Number
const phoneInput = document.querySelector('input[name="phone"]');
const qrMemoDisplay = document.getElementById('qrMemoDisplay');
const bankQrCode = document.getElementById('bankQrCode');

function updateQrCode() {
    if(!phoneInput) return;
    const phone = phoneInput.value.trim();
    const memo = phone ? (phone + ' BHQ') : 'SĐT + BHQ';
    if(qrMemoDisplay) qrMemoDisplay.innerText = memo;
    if(bankQrCode && phone) {
        bankQrCode.src = `https://img.vietqr.io/image/agribank-7903205140188-qr_only.png?amount=<?= $total ?>&addInfo=${encodeURIComponent(memo)}&accountName=NGUYEN%20HOANG%20PHU`;
    }
}

if(phoneInput) {
    phoneInput.addEventListener('input', updateQrCode);
    updateQrCode(); // init on load
}

// ── Coupon & total recalculation ──────────────────────────────────────────────
const SUBTOTAL = <?= $total ?>;
const MEMBER_PCT = <?= $memberPct ?>;
const MEMBER_DISC = Math.round(SUBTOTAL * MEMBER_PCT / 100);
let couponDiscount = 0;
let couponCode = '';
let hasFreeShippingCode = false;
let shippingCode = '';

function fmtVND(n) {
    try { return new Intl.NumberFormat('vi-VN').format(Math.round(n)) + 'đ'; } catch(e) { return Math.round(n)+'đ'; }
}

function recalcTotal() {
    let shippingFee = Math.max(0, SUBTOTAL) >= 500000 ? 0 : 30000;
    if (hasFreeShippingCode) shippingFee = 0;

    const base = SUBTOTAL - MEMBER_DISC - couponDiscount + shippingFee;
    const total = Math.max(0, base);
    const el = document.getElementById('checkoutTotal');
    if (el) el.textContent = fmtVND(total);

    const shipEl = document.getElementById('checkoutShipping');
    if (shipEl) {
        if (shippingFee === 0) {
            shipEl.style.color = '#22c55e';
            shipEl.innerHTML = '🎁 Miễn phí' + (hasFreeShippingCode ? ' ('+shippingCode+')' : '');
        } else {
            shipEl.style.color = 'var(--text-muted)';
            shipEl.textContent = fmtVND(shippingFee);
        }
    }
}

async function applyCoupon(code) {
    const btn = document.getElementById('applyCouponBtn');
    const msg = document.getElementById('couponMsg');
    if (!code) return;
    btn.textContent = '...'; btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('action','apply_coupon'); fd.append('code', code); fd.append('order_total', SUBTOTAL);
        const res = await fetch('<?= BASE_URL ?>checkout.php', {method:'POST', body:fd});
        const data = await res.json();
        msg.style.display = 'block';
        if (data.ok) {
            if (data.type === 'free_shipping') {
                hasFreeShippingCode = true;
                shippingCode = data.code;
                document.getElementById('appliedShippingCodeInput').value = code;
                msg.style.color = '#16a34a'; msg.innerHTML = '<i class="bi bi-check-circle-fill"></i> Nâng cấp giao hàng miễn phí!';
            } else {
                couponDiscount = data.discount; couponCode = data.code;
                document.getElementById('appliedCodeInput').value = code;
                document.getElementById('appliedDiscountInput').value = data.discount;
                document.getElementById('couponLabel').textContent = '🎟 ' + data.code;
                document.getElementById('couponDiscAmt').textContent = '-' + fmtVND(data.discount);
                document.getElementById('couponDiscRow').style.display = 'flex';
                msg.style.color = '#16a34a'; msg.innerHTML = '<i class="bi bi-check-circle-fill"></i> Áp dụng thành công!';
            }
            document.getElementById('couponInput').value = '';
            recalcTotal();
        } else {
            msg.style.color = '#ef4444'; msg.innerHTML = '<i class="bi bi-x-circle-fill"></i> ' + data.msg;
            recalcTotal();
        }
    } catch(e) { msg.style.color='#ef4444'; msg.textContent='Lỗi kết nối.'; msg.style.display='block'; }
    btn.textContent = 'Áp dụng'; btn.disabled = false;
}

document.getElementById('applyCouponBtn')?.addEventListener('click', () => {
    applyCoupon(document.getElementById('couponInput').value.trim());
});
document.getElementById('couponInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); applyCoupon(e.target.value.trim()); }
});

// Quick-apply from "Voucher của tôi"
document.querySelectorAll('.voucher-quick-apply').forEach(btn => {
    btn.addEventListener('click', () => {
        const code = btn.dataset.code;
        document.getElementById('couponInput').value = code;
        applyCoupon(code);
    });
});
</script>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
