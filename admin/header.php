<?php
ob_start();
require_once __DIR__ . '/../config.php';
if (empty($_SESSION['admin_id']) || (int)($_SESSION['admin_role'] ?? 0) !== 1) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Pending orders count for badge
$pendingCount = 0;
try {
    $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
} catch(Exception $e) {}

$currentFile = basename($_SERVER['PHP_SELF']);

function navLink($file, $icon, $label, $current, $badge = 0) {
    $active = ($current === $file) ? 'active' : '';
    $badgeHtml = $badge > 0 ? "<span class='nav-badge'>$badge</span>" : '';
    echo "<li><a href='$file' class='nav-link $active'>
            <i class='bi $icon'></i>
            <span>$label</span>
            $badgeHtml
          </a></li>";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin – Bán Hoa Quả</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS – Animate On Scroll (CSS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            --sidebar-w: 240px;
            --sidebar-bg: #0f172a;
            --sidebar-border: rgba(255,255,255,.06);
            --sidebar-hover: rgba(255,255,255,.07);
            --accent: #22c55e;
            --accent-dark: #16a34a;
            --accent-glow: rgba(34,197,94,.25);
            --main-bg: #f1f5f9;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --radius: 14px;
            --shadow: 0 1px 3px rgba(0,0,0,.08), 0 4px 16px rgba(0,0,0,.05);
            --shadow-lg: 0 8px 32px rgba(0,0,0,.12);
        }

        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            background: var(--main-bg);
            color: var(--text-main);
            margin: 0;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .admin-sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar-w);
            background: var(--sidebar-bg);
            border-right: 1px solid var(--sidebar-border);
            display: flex;
            flex-direction: column;
            z-index: 100;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,.1) transparent;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: .7rem;
            padding: 1.5rem 1.25rem 1.25rem;
            border-bottom: 1px solid var(--sidebar-border);
        }
        .brand-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.15rem;
            box-shadow: 0 4px 12px var(--accent-glow);
            flex-shrink: 0;
        }
        .brand-text { line-height: 1.2; }
        .brand-name { font-size: .95rem; font-weight: 800; color: #fff; }
        .brand-sub { font-size: .68rem; color: rgba(255,255,255,.4); font-weight: 500; }

        .sidebar-section-label {
            font-size: .63rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: rgba(255,255,255,.28);
            padding: 1.2rem 1.25rem .4rem;
        }

        .sidebar-nav {
            list-style: none;
            margin: 0;
            padding: 0 .75rem;
        }
        .sidebar-nav li { margin-bottom: 2px; }
        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .6rem .85rem;
            border-radius: 9px;
            color: rgba(255,255,255,.6);
            text-decoration: none;
            font-size: .875rem;
            font-weight: 500;
            transition: all .2s;
            position: relative;
        }
        .sidebar-nav .nav-link i { font-size: 1.05rem; flex-shrink: 0; }
        .sidebar-nav .nav-link:hover {
            background: var(--sidebar-hover);
            color: rgba(255,255,255,.9);
        }
        .sidebar-nav .nav-link.active {
            background: linear-gradient(90deg, rgba(34,197,94,.18), rgba(34,197,94,.08));
            color: var(--accent);
            font-weight: 600;
        }
        .sidebar-nav .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0; top: 6px; bottom: 6px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: var(--accent);
        }

        .nav-badge {
            margin-left: auto;
            background: #ef4444;
            color: #fff;
            font-size: .65rem;
            font-weight: 700;
            padding: .1rem .42rem;
            border-radius: 999px;
            min-width: 18px;
            text-align: center;
        }

        /* ===== COLLAPSIBLE NAV GROUP ===== */
        .nav-group-toggle {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .6rem .85rem;
            border-radius: 9px;
            color: rgba(255,255,255,.6);
            font-size: .875rem;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
            transition: all .2s;
            position: relative;
            list-style: none;
        }
        .nav-group-toggle:hover {
            background: var(--sidebar-hover);
            color: rgba(255,255,255,.9);
        }
        .nav-group-toggle.group-active {
            color: var(--accent);
            font-weight: 600;
        }
        .nav-group-toggle i.group-icon { font-size: 1.05rem; flex-shrink: 0; }
        .nav-group-toggle .chevron {
            margin-left: auto;
            font-size: .75rem;
            transition: transform .25s cubic-bezier(0.4,0,0.2,1);
            color: rgba(255,255,255,.35);
        }
        .nav-group-toggle.open .chevron { transform: rotate(180deg); color: var(--accent); }

        .nav-sub {
            list-style: none;
            margin: 2px 0 2px 0;
            padding: 0;
            overflow: hidden;
            max-height: 0;
            transition: max-height .3s cubic-bezier(0.4,0,0.2,1);
        }
        .nav-sub.open { max-height: 200px; }
        .nav-sub li { margin-bottom: 1px; }
        .nav-sub .nav-link {
            padding: .5rem .85rem .5rem 2.6rem !important;
            font-size: .83rem !important;
            color: rgba(255,255,255,.5) !important;
            border-radius: 9px;
            position: relative;
        }
        .nav-sub .nav-link::before { display: none !important; }
        .nav-sub .nav-link.active {
            background: rgba(34,197,94,.12) !important;
            color: var(--accent) !important;
            font-weight: 600 !important;
        }
        .nav-sub .nav-link .sub-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: currentColor;
            flex-shrink: 0;
            opacity: .6;
        }
        .nav-sub .nav-link.active .sub-dot { opacity: 1; }

        .sidebar-footer {
            margin-top: auto;
            padding: 1rem .75rem;
            border-top: 1px solid var(--sidebar-border);
        }
        .sidebar-footer .nav-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .55rem .85rem;
            border-radius: 9px;
            color: rgba(255,255,255,.45);
            font-size: .85rem;
            text-decoration: none;
            transition: all .2s;
        }
        .sidebar-footer .nav-link:hover { background: rgba(239,68,68,.12); color: #f87171; }

        /* ===== MAIN WRAPPER ===== */
        .admin-main {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ===== TOP BAR ===== */
        .admin-topbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: .85rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .topbar-left { display: flex; align-items: center; gap: 1rem; }
        .topbar-left h5 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--text-main); }
        .breadcrumb { margin: 0; font-size: .78rem; color: var(--text-muted); }
        .breadcrumb-item + .breadcrumb-item::before { color: var(--text-muted); }

        .topbar-right { display: flex; align-items: center; gap: .75rem; }
        .topbar-time {
            font-size: .78rem;
            color: var(--text-muted);
            background: var(--main-bg);
            padding: .32rem .75rem;
            border-radius: 999px;
            border: 1px solid var(--border);
        }
        .topbar-btn {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: var(--main-bg);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 1rem;
            transition: all .2s;
        }
        .topbar-btn:hover { background: var(--accent); color: #fff; border-color: var(--accent); }

        .admin-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #16a34a);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: .85rem; font-weight: 700;
        }

        /* ===== PAGE CONTENT ===== */
        .admin-content {
            padding: 1.75rem;
            flex: 1;
        }

        /* ===== CARDS ===== */
        .stat-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 1.4rem 1.5rem;
            box-shadow: var(--shadow);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            border: 1px solid var(--border);
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); }
        .stat-icon {
            width: 52px; height: 52px; border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; flex-shrink: 0;
        }
        .stat-icon.green { background: rgba(34,197,94,.1); color: #22c55e; }
        .stat-icon.blue { background: rgba(59,130,246,.1); color: #3b82f6; }
        .stat-icon.orange { background: rgba(249,115,22,.1); color: #f97316; }
        .stat-icon.purple { background: rgba(168,85,247,.1); color: #a855f7; }
        .stat-icon.red { background: rgba(239,68,68,.1); color: #ef4444; }
        .stat-info { flex: 1; }
        .stat-label { font-size: .78rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; margin-bottom: .3rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: var(--text-main); line-height: 1; margin-bottom: .3rem; }
        .stat-change { font-size: .75rem; color: #22c55e; font-weight: 600; }
        .stat-change.down { color: #ef4444; }

        /* ===== TABLE ===== */
        .admin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .admin-table thead tr th {
            background: #f8fafc;
            font-size: .75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--text-muted);
            padding: .75rem 1rem;
            border-bottom: 1px solid var(--border);
        }
        .admin-table tbody tr td {
            padding: .9rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: .875rem;
            vertical-align: middle;
        }
        .admin-table tbody tr:hover td { background: #f8fafc; }
        .admin-table tbody tr:last-child td { border-bottom: none; }

        /* ===== PANEL ===== */
        .admin-panel {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            overflow: hidden;
        }
        .admin-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid var(--border);
        }
        .admin-panel-title {
            font-size: .95rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .admin-panel-title i { color: var(--accent); }
        .admin-panel-body { padding: 1.25rem 1.5rem; }

        /* ===== BUTTONS ===== */
        .btn-admin {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .48rem 1rem;
            border-radius: 8px;
            font-size: .83rem;
            font-weight: 600;
            font-family: inherit;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-admin-green { background: var(--accent); color: #fff; box-shadow: 0 2px 8px var(--accent-glow); }
        .btn-admin-green:hover { background: var(--accent-dark); color: #fff; transform: translateY(-1px); }
        .btn-admin-outline { background: transparent; color: var(--text-main); border: 1.5px solid var(--border); }
        .btn-admin-outline:hover { background: var(--main-bg); }
        .btn-admin-red { background: #fff0f0; color: #ef4444; border: 1px solid #fecaca; }
        .btn-admin-red:hover { background: #ef4444; color: #fff; }
        .btn-admin-blue { background: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe; }
        .btn-admin-blue:hover { background: #3b82f6; color: #fff; }
        .btn-admin-sm { padding: .3rem .65rem; font-size: .78rem; border-radius: 6px; }

        /* ===== BADGES ===== */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .28rem .7rem;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 700;
        }
        .badge-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .badge-pending { background: #fff7ed; color: #ea580c; }
        .badge-approved { background: #f0fdf4; color: #16a34a; }
        .badge-cancelled { background: #fef2f2; color: #dc2626; }
        .badge-in-stock { background: #f0fdf4; color: #16a34a; }
        .badge-out-stock { background: #fef2f2; color: #dc2626; }

        /* ===== FORM ===== */
        .form-control, .form-select {
            border: 1.5px solid var(--border);
            border-radius: 9px;
            padding: .55rem .85rem;
            font-size: .875rem;
            font-family: inherit;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(34,197,94,.1);
            outline: none;
        }
        .form-label { font-size: .8rem; font-weight: 600; color: var(--text-main); margin-bottom: .35rem; }

        /* ===== SEARCH BAR ===== */
        .search-wrap {
            position: relative;
        }
        .search-wrap i {
            position: absolute;
            left: .8rem; top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: .95rem;
        }
        .search-wrap input {
            padding-left: 2.3rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); transition: transform .3s; }
            .admin-sidebar.open { transform: translateX(0); }
            .admin-main { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-basket2-fill"></i></div>
        <div class="brand-text">
            <div class="brand-name">Bán Hoa Quả</div>
            <div class="brand-sub">Admin Panel</div>
        </div>
    </div>

    <div class="sidebar-section-label">Tổng quan</div>
    <ul class="sidebar-nav">
        <?php navLink('index.php', 'bi-speedometer2', 'Dashboard', $currentFile); ?>
    </ul>

    <div class="sidebar-section-label">Quản lý</div>
    <ul class="sidebar-nav">
        <?php
        // Auto-expand group if current page is one of the sub-items
        $khoHangPages = ['products.php','accessories.php','accessories_items.php'];
        $khoHangActive = in_array($currentFile, $khoHangPages);
        ?>
        <li class="nav-group-toggle <?= $khoHangActive ? 'open group-active' : '' ?>" id="navGroupKho">
            <i class="bi bi-boxes group-icon"></i>
            <span>Kho hàng</span>
            <i class="bi bi-chevron-down chevron"></i>
        </li>
        <ul class="nav-sub <?= $khoHangActive ? 'open' : '' ?>" id="navSubKho">
            <li>
                <a href="products.php" class="nav-link <?= $currentFile==='products.php'?'active':'' ?>">
                    <span class="sub-dot"></span><span>Sản phẩm</span>
                </a>
            </li>
            <li>
                <a href="accessories.php" class="nav-link <?= $currentFile==='accessories.php'?'active':'' ?>">
                    <span class="sub-dot"></span><span>Quà tặng trái cây</span>
                </a>
            </li>
            <li>
                <a href="accessories_items.php" class="nav-link <?= $currentFile==='accessories_items.php'?'active':'' ?>">
                    <span class="sub-dot"></span><span>Phụ kiện</span>
                </a>
            </li>
        </ul>
        <?php navLink('categories.php', 'bi-grid-3x3-gap', 'Danh mục', $currentFile); ?>
        <?php navLink('orders.php', 'bi-receipt-cutoff', 'Đơn hàng', $currentFile, $pendingCount); ?>
        <?php navLink('users.php', 'bi-people', 'Khách hàng', $currentFile); ?>
        <?php navLink('posts.php', 'bi-file-earmark-text', 'Bài viết / Tin tức', $currentFile); ?>
        <?php navLink('discount_codes.php', 'bi-tag-fill', 'Mã giảm giá', $currentFile); ?>
        <?php navLink('spin_wheel.php', 'bi-arrow-clockwise', 'Vòng quay', $currentFile); ?>
        <?php navLink('banners.php', 'bi-images', 'Quản lý Banner', $currentFile); ?>
    </ul>

    <div class="sidebar-section-label">Phân tích</div>
    <ul class="sidebar-nav">
        <?php navLink('reports.php', 'bi-bar-chart-line', 'Báo cáo', $currentFile); ?>
    </ul>

    <div class="sidebar-section-label">Hệ thống</div>
    <ul class="sidebar-nav">
        <?php navLink('settings.php', 'bi-gear', 'Cài đặt', $currentFile); ?>
    </ul>

    <div class="sidebar-footer">
        <a href="logout.php" class="nav-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Đăng xuất</span>
        </a>
    </div>
</aside>

<!-- ===== MAIN ===== -->
<div class="admin-main">
    <!-- Top Bar -->
    <header class="admin-topbar">
        <div class="topbar-left">
            <h5><?php
                $titles = [
                    'index.php' => 'Dashboard',
                    'products.php' => 'Quản lý sản phẩm',
                    'accessories.php' => 'Quản lý quà tặng trái cây',
                    'categories.php' => 'Quản lý danh mục',
                    'orders.php' => 'Quản lý đơn hàng',
                    'users.php' => 'Khách hàng',
                    'posts.php' => 'Quản lý Tin Tức / Blog',
                    'discount_codes.php' => 'Mã giảm giá',
                    'spin_wheel.php' => 'Cấu hình vòng quay',
                    'accessories_items.php' => 'Quản lý Phụ kiện',
                    'banners.php' => 'Quản lý Banner',
                    'reports.php' => 'Báo cáo & Thống kê',
                    'settings.php' => 'Cài đặt hệ thống',
                ];
                echo $titles[$currentFile] ?? 'Admin';
            ?></h5>
        </div>
        <div class="topbar-right">
            <span class="topbar-time">
                <i class="bi bi-clock me-1"></i>
                <?php echo date('H:i, d/m/Y'); ?>
            </span>
            <a href="<?= BASE_URL ?>" target="_blank" class="topbar-btn" title="Xem trang web">
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <div class="admin-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page Content starts below -->
    <div class="admin-content">
