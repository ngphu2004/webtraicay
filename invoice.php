<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php?redirect=history.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: history.php'); exit; }

// Tải thông tin đơn hàng và kiểm tra quyền
$order = $pdo->prepare("SELECT o.*, u.email AS user_email FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=? AND o.user_id=?");
$order->execute([$id, $_SESSION['user_id']]); 
$order = $order->fetch();
if (!$order) { header('Location: history.php'); exit; }

// Tải danh sách sản phẩm trong đơn hàng
$items = $pdo->prepare("SELECT od.* FROM order_details od WHERE od.order_id=?");
$items->execute([$id]); $items = $items->fetchAll();
// Gán thêm ảnh từ bảng đúng
foreach ($items as &$od) {
    $itemType = $od['item_type'] ?? 'product';
    if ($itemType === 'accessory') {
        $tbl = 'accessories';
    } elseif ($itemType === 'accessory_item') {
        $tbl = 'accessories_items';
    } else {
        $tbl = 'products';
    }
    $imgRow = $pdo->prepare("SELECT image FROM `$tbl` WHERE id=?");
    $imgRow->execute([$od['product_id']]);
    $od['image'] = $imgRow->fetchColumn() ?: null;
}
unset($od);

// Số hóa đơn: mã đơn hàng được đệm số
$invoiceNo = 'HD-' . str_pad($id, 6, '0', STR_PAD_LEFT);
$invoiceDate = date('d/m/Y', strtotime($order['created_at']));
$invoiceTime = date('H:i', strtotime($order['created_at']));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hoa don <?= $invoiceNo ?> – PhuTrung Fruit</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --green: #16a34a;
            --green-light: #22c55e;
            --green-bg: #f0fdf4;
            --border: #e2e8f0;
            --text: #1e293b;
            --muted: #64748b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: #f1f5f9;
            color: var(--text);
            min-height: 100vh;
            padding: 0;
        }

        /* ── Action bar (hidden on print) ── */
        .action-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            padding: .9rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .action-bar-left {
            display: flex; align-items: center; gap: .75rem;
            color: rgba(255,255,255,.75); font-size: .88rem;
        }
        .action-bar-left strong { color: #fff; }
        .action-btns { display: flex; gap: .6rem; }
        .btn-print {
            display: inline-flex; align-items: center; gap: .4rem;
            background: var(--green-light); color: #fff; border: none;
            padding: .5rem 1.25rem; border-radius: 8px;
            font-size: .88rem; font-weight: 700; font-family: inherit;
            cursor: pointer; text-decoration: none;
            transition: all .2s;
        }
        .btn-print:hover { background: var(--green); }
        .btn-back {
            display: inline-flex; align-items: center; gap: .4rem;
            background: rgba(255,255,255,.1); color: rgba(255,255,255,.8);
            border: 1px solid rgba(255,255,255,.15);
            padding: .5rem 1.1rem; border-radius: 8px;
            font-size: .88rem; font-weight: 600; font-family: inherit;
            cursor: pointer; text-decoration: none;
            transition: all .2s;
        }
        .btn-back:hover { background: rgba(255,255,255,.18); color: #fff; }

        /* ── Paper wrapper ── */
        .paper-wrap {
            display: flex;
            justify-content: center;
            padding: 2rem 1rem 3rem;
        }

        /* ── Invoice card ── */
        .invoice {
            background: #fff;
            width: 794px; /* A4 */
            min-height: 1122px;
            box-shadow: 0 8px 48px rgba(0,0,0,.12);
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }

        /* ─── HEADER ─── */
        .inv-header {
            background: linear-gradient(135deg, #14532d 0%, #166534 55%, #15803d 100%);
            padding: 2.5rem 2.5rem 2rem;
            position: relative;
            overflow: hidden;
        }
        .inv-header::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(255,255,255,.06);
        }
        .inv-header::after {
            content: '';
            position: absolute;
            bottom: -60px; right: 120px;
            width: 160px; height: 160px;
            border-radius: 50%;
            background: rgba(255,255,255,.04);
        }

        .inv-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            z-index: 1;
        }

        .shop-info { color: #fff; }
        .shop-logo {
            display: flex; align-items: center; gap: .75rem;
            margin-bottom: 1rem;
        }
        .shop-logo-icon {
            width: 48px; height: 48px;
            background: rgba(255,255,255,.2);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,.3);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; color: #fff;
        }
        .shop-name { font-size: 1.3rem; font-weight: 900; color: #fff; line-height: 1.1; }
        .shop-tagline { font-size: .72rem; color: rgba(255,255,255,.6); font-weight: 500; }
        .shop-contact { font-size: .78rem; color: rgba(255,255,255,.75); line-height: 1.8; }
        .shop-contact i { width: 16px; }

        .inv-title-block { text-align: right; color: #fff; }
        .inv-label {
            font-size: .7rem; font-weight: 700; letter-spacing: .12em;
            text-transform: uppercase; color: rgba(255,255,255,.55);
            margin-bottom: .3rem;
        }
        .inv-title { font-size: 2.2rem; font-weight: 900; color: #fff; letter-spacing: -.02em; line-height: 1; }
        .inv-number {
            font-size: .95rem; font-weight: 700;
            background: rgba(255,255,255,.15);
            border: 1px solid rgba(255,255,255,.25);
            color: rgba(255,255,255,.9);
            padding: .3rem .9rem;
            border-radius: 999px;
            display: inline-block;
            margin-top: .6rem;
        }
        .inv-date { font-size: .8rem; color: rgba(255,255,255,.65); margin-top: .45rem; }

        /* status stamp */
        .inv-stamp {
            display: inline-flex; align-items: center; gap: .35rem;
            padding: .28rem .85rem;
            border-radius: 999px;
            font-size: .72rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: .06em;
            margin-top: .5rem;
        }
        .inv-stamp.approved { background: rgba(34,197,94,.2); color: #4ade80; border: 1px solid rgba(34,197,94,.4); }
        .inv-stamp.pending  { background: rgba(251,191,36,.2); color: #fbbf24; border: 1px solid rgba(251,191,36,.4); }
        .inv-stamp.cancelled{ background: rgba(239,68,68,.2);  color: #f87171; border: 1px solid rgba(239,68,68,.4); }

        /* ─── BODY ─── */
        .inv-body { padding: 2rem 2.5rem; }

        /* Customer + meta info */
        .inv-info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px dashed var(--border);
        }
        .inv-info-block {}
        .inv-info-label {
            font-size: .65rem; font-weight: 800; letter-spacing: .1em;
            text-transform: uppercase; color: var(--green); margin-bottom: .6rem;
            display: flex; align-items: center; gap: .35rem;
        }
        .inv-info-label::after {
            content: ''; flex: 1; height: 1px; background: var(--border);
        }
        .inv-info-row-inner { display: flex; flex-direction: column; gap: .3rem; }
        .inv-info-kv { display: flex; align-items: baseline; gap: .5rem; font-size: .85rem; }
        .inv-info-key { color: var(--muted); font-weight: 500; min-width: 90px; flex-shrink: 0; }
        .inv-info-val { color: var(--text); font-weight: 600; }

        /* ─── Table ─── */
        .inv-table-wrap { margin-bottom: 1.75rem; }
        .inv-table {
            width: 100%;
            border-collapse: collapse;
        }
        .inv-table thead tr {
            background: linear-gradient(90deg, var(--green) 0%, #15803d 100%);
        }
        .inv-table thead th {
            color: #fff;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: .75rem 1rem;
            text-align: left;
        }
        .inv-table thead th:first-child { border-radius: 6px 0 0 6px; padding-left: 1.25rem; }
        .inv-table thead th:last-child  { border-radius: 0 6px 6px 0; text-align: right; }

        .inv-table tbody tr { border-bottom: 1px solid #f1f5f9; }
        .inv-table tbody tr:hover { background: #fafafa; }
        .inv-table tbody tr:last-child { border-bottom: none; }
        .inv-table tbody td {
            padding: .85rem 1rem;
            font-size: .875rem;
            vertical-align: middle;
        }
        .inv-table tbody td:first-child { padding-left: 1.25rem; }
        .inv-table tbody td:last-child  { text-align: right; font-weight: 700; }

        .prod-img {
            width: 40px; height: 40px; border-radius: 8px;
            object-fit: cover; margin-right: .65rem;
            vertical-align: middle;
        }
        .prod-img-placeholder {
            width: 40px; height: 40px; border-radius: 8px;
            background: var(--green-bg); display: inline-flex;
            align-items: center; justify-content: center;
            color: var(--green-light); font-size: 1.1rem;
            margin-right: .65rem; vertical-align: middle; flex-shrink: 0;
        }
        .prod-name { font-weight: 600; }

        .row-idx {
            width: 28px; height: 28px; border-radius: 8px;
            background: var(--green-bg); color: var(--green);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: .75rem; font-weight: 800;
        }

        /* ─── Totals ─── */
        .inv-totals {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 2rem;
        }
        .inv-totals-box {
            width: 320px;
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.1rem 1.25rem;
            border: 1px solid var(--border);
        }
        .tot-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: .35rem 0;
            font-size: .875rem;
        }
        .tot-row + .tot-row { border-top: 1px solid var(--border); }
        .tot-label { color: var(--muted); }
        .tot-val { font-weight: 600; }
        .tot-grand {
            background: linear-gradient(135deg, #14532d, #15803d);
            color: #fff;
            border-radius: 10px;
            padding: .85rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: .75rem;
        }
        .tot-grand-label { font-weight: 700; font-size: .9rem; }
        .tot-grand-val { font-size: 1.3rem; font-weight: 900; letter-spacing: -.02em; }

        /* ─── Note ─── */
        .inv-note {
            background: var(--green-bg);
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: .85rem 1.1rem;
            font-size: .83rem;
            color: #166534;
            margin-bottom: 1.75rem;
            display: flex; gap: .6rem;
        }
        .inv-note i { flex-shrink: 0; margin-top: .1rem; }

        /* ─── Footer ─── */
        .inv-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-top: 1.5rem;
            border-top: 2px dashed var(--border);
        }
        .inv-footer-left { font-size: .78rem; color: var(--muted); line-height: 1.7; }
        .inv-footer-left strong { color: var(--text); }
        .inv-signature { text-align: center; }
        .inv-signature-line {
            width: 160px; height: 1px; background: var(--border);
            margin: 3.5rem auto .5rem;
        }
        .inv-signature-label { font-size: .75rem; color: var(--muted); font-weight: 600; }

        /* Watermark for cancelled */
        <?php if ($order['status'] === 'cancelled'): ?>
        .invoice::before {
            content: 'ĐÃ HỦY';
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%,-50%) rotate(-35deg);
            font-size: 7rem; font-weight: 900;
            color: rgba(239,68,68,.08);
            pointer-events: none;
            z-index: 0;
            white-space: nowrap;
        }
        <?php endif; ?>

        /* ── PRINT STYLES ── */
        @media print {
            body { background: #fff; padding: 0; }
            .action-bar { display: none !important; }
            .paper-wrap { padding: 0; }
            .invoice {
                width: 100%; min-height: unset;
                box-shadow: none; border-radius: 0;
            }
            @page { margin: 0; size: A4; }
        }
    </style>
</head>
<body>

<!-- Action Bar -->
<div class="action-bar">
    <div class="action-bar-left">
        <i class="bi bi-receipt" style="font-size:1rem;color:#22c55e"></i>
        Hóa đơn <strong><?= $invoiceNo ?></strong> — <?= htmlspecialchars($order['customer_name']) ?>
    </div>
    <div class="action-btns">
        <button class="btn-print" onclick="window.print()">
            <i class="bi bi-printer-fill"></i> In hóa đơn
        </button>
        <a href="javascript:history.back()" class="btn-back">
            <i class="bi bi-arrow-left"></i> Quay lại
        </a>
    </div>
</div>

<!-- Paper -->
<div class="paper-wrap">
<div class="invoice">

    <!-- HEADER -->
    <div class="inv-header">
        <div class="inv-header-row">
            <div class="shop-info">
                <div class="shop-logo">
                    <div class="shop-logo-icon"><i class="bi bi-basket2-fill"></i></div>
                    <div>
                        <div class="shop-name">PhuTrung Fruit</div>
                        <div class="shop-tagline">Tươi ngon – Uy tín – Chất lượng</div>
                    </div>
                </div>
                <div class="shop-contact">
                    <div><i class="bi bi-geo-alt-fill"></i> 123, Đường Lý Bôn, Tỉnh Hưng Yên</div>
                    <div><i class="bi bi-telephone-fill"></i> 0987 654 321</div>
                    <div><i class="bi bi-envelope-fill"></i> phuvanthen@gmail.com</div>
                </div>
            </div>

            <div class="inv-title-block">
                <div class="inv-label">Chứng từ bán hàng</div>
                <div class="inv-title">HÓA ĐƠN</div>
                <div class="inv-number"><?= $invoiceNo ?></div>
                <div class="inv-date">
                    <i class="bi bi-calendar3"></i>
                    Ngày <?= $invoiceDate ?> lúc <?= $invoiceTime ?>
                </div>
                <div>
                    <?php
                    if ($order['status'] === 'approved') echo "<span class='inv-stamp approved'><i class='bi bi-check-circle-fill'></i> Đã thanh toán</span>";
                    elseif ($order['status'] === 'cancelled') echo "<span class='inv-stamp cancelled'><i class='bi bi-x-circle-fill'></i> Đã hủy</span>";
                    else echo "<span class='inv-stamp pending'><i class='bi bi-clock-fill'></i> Chờ xử lý</span>";
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- BODY -->
    <div class="inv-body">

        <!-- Customer + Order info -->
        <div class="inv-info-row">
            <div class="inv-info-block">
                <div class="inv-info-label"><i class="bi bi-person-fill"></i> Thông tin khách hàng</div>
                <div class="inv-info-row-inner">
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Họ tên:</span>
                        <span class="inv-info-val"><?= htmlspecialchars($order['customer_name']) ?></span>
                    </div>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Điện thoại:</span>
                        <span class="inv-info-val"><?= htmlspecialchars($order['phone']) ?></span>
                    </div>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Địa chỉ:</span>
                        <span class="inv-info-val"><?= htmlspecialchars($order['address']) ?></span>
                    </div>
                    <?php if (!empty($order['user_email'])): ?>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Email:</span>
                        <span class="inv-info-val"><?= htmlspecialchars($order['user_email']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="inv-info-block">
                <div class="inv-info-label"><i class="bi bi-receipt-cutoff"></i> Thông tin đơn hàng</div>
                <div class="inv-info-row-inner">
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Số hóa đơn:</span>
                        <span class="inv-info-val" style="color:var(--green);font-weight:700"><?= $invoiceNo ?></span>
                    </div>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Ngày đặt:</span>
                        <span class="inv-info-val"><?= $invoiceDate ?> <?= $invoiceTime ?></span>
                    </div>
                    <?php if ($order['approved_at']): ?>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Ngày duyệt:</span>
                        <span class="inv-info-val" style="color:#16a34a"><?= date('d/m/Y H:i', strtotime($order['approved_at'])) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="inv-info-kv">
                        <span class="inv-info-key">Thanh toán:</span>
                        <span class="inv-info-val">
                            <?php 
                            if (isset($order['payment_method']) && $order['payment_method'] === 'bank_transfer') {
                                echo 'Chuyển khoản VietQR';
                            } else {
                                echo 'Tiền mặt khi nhận hàng (COD)';
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items table -->
        <div class="inv-table-wrap">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th style="width:40px">STT</th>
                        <th>Sản phẩm</th>
                        <th style="width:100px;text-align:center">Đơn giá</th>
                        <th style="width:80px;text-align:center">Số lượng</th>
                        <th style="width:120px">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td><span class="row-idx"><?= $i+1 ?></span></td>
                        <td>
                            <div style="display:flex;align-items:center">
                                <?php if (!empty($item['image'])): ?>
                                    <?php
                                    $imgSrc = $item['image'];
                                    if (!preg_match('/^https?:\/\//i', $imgSrc)) {
                                        if (($item['item_type'] ?? '') === 'accessory_item') {
                                            $imgSrc = BASE_URL . 'picture/accessories/' . $imgSrc;
                                        } else {
                                            $imgSrc = BASE_URL . 'assets/images/products/' . $imgSrc;
                                        }
                                    }
                                    ?>
                                    <img src="<?= htmlspecialchars($imgSrc) ?>" class="prod-img" width="40" height="40" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                <?php else: ?>
                                    <div class="prod-img-placeholder"><i class="bi bi-apple"></i></div>
                                <?php endif; ?>
                                <span class="prod-name">#<?= $item['product_id'] ?> - <?= htmlspecialchars($item['product_name']) ?></span>
                            </div>
                        </td>
                        <td style="text-align:center;color:var(--muted)"><?= number_format($item['unit_price'],0,',','.') ?>đ</td>
                        <td style="text-align:center;font-weight:700"><?= $item['quantity'] ?></td>
                        <td style="color:var(--green);font-weight:700;font-size:.95rem"><?= number_format($item['subtotal'],0,',','.') ?>đ</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals -->
        <div class="inv-totals">
            <div class="inv-totals-box">
                <?php
                $subtotal = array_sum(array_column($items, 'subtotal'));
                $shippingFee = (float)($order['shipping_fee'] ?? 30000);
                $freeShipCode = $order['free_shipping_code'] ?? '';
                
                $memberPct = (int)($order['member_discount_pct'] ?? 0);
                $memberDiscountAmt = $memberPct > 0 ? ($subtotal * $memberPct / 100) : 0;
                $discAmount = (float)($order['discount_amount'] ?? 0);
                $discCode = $order['discount_code'] ?? '';
                ?>
                <div class="tot-row">
                    <span class="tot-label">Tạm tính (<?= count($items) ?> sản phẩm)</span>
                    <span class="tot-val"><?= number_format($subtotal,0,',','.') ?>đ</span>
                </div>
                <div class="tot-row">
                    <span class="tot-label">Phí vận chuyển</span>
                    <?php if ($shippingFee == 0): ?>
                        <span class="tot-val" style="color:#22c55e">Miễn phí <?= $freeShipCode ? "(Mã " . htmlspecialchars($freeShipCode) . ")" : "" ?></span>
                    <?php else: ?>
                        <span class="tot-val" style="color:var(--text-muted)"><?= number_format($shippingFee,0,',','.') ?>đ</span>
                    <?php endif; ?>
                </div>
                <?php if ($memberDiscountAmt > 0): ?>
                <div class="tot-row">
                    <span class="tot-label">Hạng thành viên (-<?= $memberPct ?>%)</span>
                    <span class="tot-val" style="color:#f97316">-<?= number_format($memberDiscountAmt,0,',','.') ?>đ</span>
                </div>
                <?php endif; ?>
                <?php if ($discAmount > 0): ?>
                <div class="tot-row">
                    <span class="tot-label">Giảm giá (Mã <?= htmlspecialchars($discCode) ?>)</span>
                    <span class="tot-val" style="color:#ef4444">-<?= number_format($discAmount,0,',','.') ?>đ</span>
                </div>
                <?php endif; ?>
                <div class="tot-grand">
                    <span class="tot-grand-label">TỔNG CỘNG</span>
                    <span class="tot-grand-val"><?= number_format($order['total_amount'],0,',','.') ?>đ</span>
                </div>
            </div>
        </div>

        <!-- Note -->
        <?php if (!empty($order['note'])): ?>
        <div class="inv-note">
            <i class="bi bi-chat-left-text-fill"></i>
            <div><strong>Ghi chú của khách:</strong> <?= htmlspecialchars($order['note']) ?></div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="inv-footer">
            <div class="inv-footer-left">
                <div style="margin-bottom:.5rem;font-weight:700;color:var(--text)">Cảm ơn quý khách đã tin tưởng mua hàng! 🌿</div>
                <div>Mọi thắc mắc vui lòng liên hệ: <strong>0987 654 321</strong></div>
                <div>Hoặc email: <strong>phuvanthen@gmail.com</strong></div>
                <div style="margin-top:.5rem;color:#94a3b8;font-size:.75rem">
                    Hóa đơn được tạo tự động ngày <?= date('d/m/Y H:i:s') ?>
                </div>
            </div>

            <div style="display:flex;gap:3rem">
                <div class="inv-signature">
                    <div class="inv-signature-line"></div>
                    <div class="inv-signature-label">Người mua hàng</div>
                </div>
                <div class="inv-signature">
                    <div class="inv-signature-line" style="position:relative">
                        <!-- Signature stamp decoration -->
                        <div style="position:absolute;top:-45px;left:50%;transform:translateX(-50%);
                            width:80px;height:80px;border:3px solid var(--green);border-radius:50%;
                            display:flex;align-items:center;justify-content:center;opacity:.2">
                            <i class="bi bi-check-lg" style="font-size:2rem;color:var(--green)"></i>
                        </div>
                    </div>
                    <div class="inv-signature-label">Người bán hàng</div>
                </div>
            </div>
        </div>

    </div><!-- /.inv-body -->

    <!-- Bottom accent line -->
    <div style="height:6px;background:linear-gradient(90deg,#14532d,#22c55e,#86efac,#22c55e,#14532d)"></div>

</div><!-- /.invoice -->
</div><!-- /.paper-wrap -->

</body>
</html>
