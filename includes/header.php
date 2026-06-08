<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

// Auto map admin to user to allow purchasing without re-logging in
if (!empty($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
    $stmtAdmin = $pdo->prepare('SELECT email, name FROM admin WHERE id = ?');
    $stmtAdmin->execute([$_SESSION['admin_id']]);
    $adminRow = $stmtAdmin->fetch();
    if ($adminRow) {
        $stmtUser = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
        $stmtUser->execute([$adminRow['email']]);
        $userRow = $stmtUser->fetch();
        if (!$userRow) {
            $stmtInsert = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $stmtInsert->execute([$adminRow['name'], $adminRow['email'], md5(rand())]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $adminRow['name'];
        } else {
            $_SESSION['user_id'] = $userRow['id'];
            $_SESSION['user_name'] = $userRow['name'];
        }
    }
}

// Cart count
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}


// Lấy danh sách danh mục cho dropdown ở header (bỏ Giỏ quà và Phụ kiện ở danh mục hoa quả)
$stmtCatHeader = $pdo->query("SELECT * FROM categories WHERE id NOT IN (3, 4, 6) ORDER BY id ASC");
$headerCategories = $stmtCatHeader->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>PhuTrung Fruit - Trai Cay Tuoi Ngon</title>
    <meta name="description" content="Cửa hàng trái cây tươi sạch, nhập khẩu và nội địa chuẩn VietGAP. Giao hàng tận nơi.">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS – Animate On Scroll (CSS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" />
    <script>
        const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        if (savedTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.documentElement.setAttribute('data-bs-theme', 'dark');
        }
    </script>
    <style>
        /* ===== DESIGN TOKENS ===== */
        :root {
            --green-50:  #f0fdf4;
            --green-400: #4ade80;
            --green-500: #22c55e;
            --green-600: #16a34a;
            --green-700: #15803d;
            --orange-400: #fb923c;
            --orange-500: #f97316;
            --amber-400: #fbbf24;

            --primary: var(--green-500);
            --primary-dark: var(--green-700);
            --accent: var(--orange-500);

            --bg-body: #f8faf8;
            --bg-card: #ffffff;
            --text-heading: #0d1f12;
            --text-body: #374151;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.07), 0 1px 2px rgba(0,0,0,.04);
            --shadow-md: 0 4px 16px rgba(0,0,0,.08), 0 2px 4px rgba(0,0,0,.04);
            --shadow-lg: 0 10px 40px rgba(0,0,0,.12);
            --radius: 14px;
            --radius-sm: 8px;
            --radius-pill: 999px;
            --transition: 0.22s cubic-bezier(0.4,0,0.2,1);

            --nav-bg: rgba(255,255,255,0.88);
            --nav-border: rgba(34,197,94,.15);
            --search-bg: var(--green-50);
            --search-focus-bg: #ffffff;
            --dropdown-bg: #ffffff;
            --dropdown-hover: var(--green-50);
            --danger-hover-bg: #fff1f2;
            --badge-stock-in-bg: #dcfce7;
            --badge-stock-in-text: #166534;
            --badge-stock-out-bg: #f3f4f6;
            --suggestion-bg: #ffffff;
            --suggestion-hover: #f1f5f9;
        }

        [data-theme="dark"] {
            --green-50:  #062c16;
            --green-400: #4ade80;
            --green-500: #22c55e;
            --green-600: #16a34a;
            --green-700: #15803d;
            --orange-400: #fb923c;
            --orange-500: #f97316;
            --amber-400: #fbbf24;

            --primary: var(--green-500);
            --primary-dark: var(--green-400);
            --accent: var(--orange-400);

            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-heading: #f1f5f9;
            --text-body: #cbd5e1;
            --text-muted: #94a3b8;
            --border: #334155;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.3);
            --shadow-md: 0 4px 16px rgba(0,0,0,.3);
            --shadow-lg: 0 10px 40px rgba(0,0,0,.4);

            --nav-bg: rgba(30,41,59,0.88);
            --nav-border: rgba(34,197,94,.3);
            --search-bg: #0f172a;
            --search-focus-bg: #0f172a;
            --dropdown-bg: #1e293b;
            --dropdown-hover: #334155;
            --danger-hover-bg: #4c0519;
            --badge-stock-in-bg: #064e3b;
            --badge-stock-in-text: #6ee7b7;
            --badge-stock-out-bg: #334155;
            --suggestion-bg: #1e293b;
            --suggestion-hover: #334155;
        }

        /* ===== GLOBAL ===== */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg-body);
            color: var(--text-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .form-control, .form-select {
            background-color: var(--bg-card);
            color: var(--text-body);
            border-color: var(--border);
        }
        .form-control:focus, .form-select:focus {
            background-color: var(--bg-card);
            color: var(--text-body);
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(34,197,94,.25);
        }

        /* ===== NAVBAR ===== */
        .site-navbar {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: var(--nav-bg);
            backdrop-filter: blur(18px) saturate(180%);
            -webkit-backdrop-filter: blur(18px) saturate(180%);
            border-bottom: 1px solid var(--nav-border);
            box-shadow: 0 2px 20px rgba(0,0,0,.06);
            padding: 0;
            transition: box-shadow var(--transition);
        }
        .site-navbar .container {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding-top: .75rem;
            padding-bottom: .75rem;
        }

        /* Brand */
        .navbar-brand-logo {
            display: flex;
            align-items: center;
            gap: .6rem;
            text-decoration: none;
            flex-shrink: 0;
        }
        .brand-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(145deg, #16a34a 0%, #22c55e 45%, #f97316 100%);
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            color: #fff;
            box-shadow: 0 4px 16px rgba(34,197,94,.45), inset 0 1px 0 rgba(255,255,255,.25);
            transition: transform var(--transition), box-shadow var(--transition);
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }
        .brand-icon::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 50%;
            background: rgba(255,255,255,.15);
            border-radius: inherit;
            pointer-events: none;
        }
        .navbar-brand-logo:hover .brand-icon {
            transform: rotate(-8deg) scale(1.12);
            box-shadow: 0 8px 24px rgba(34,197,94,.55), inset 0 1px 0 rgba(255,255,255,.25);
        }
        .brand-text-wrap {
            display: flex;
            flex-direction: column;
            gap: 1px;
        }
        .brand-text {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1;
            color: var(--text-heading);
        }
        .brand-text span {
            background: linear-gradient(90deg, var(--orange-500), var(--orange-400));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .brand-sub {
            font-size: .6rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: .05em;
            text-transform: uppercase;
            line-height: 1;
        }

        /* Search */
        .navbar-search {
            flex: 1;
            max-width: 380px;
            position: relative;
        }
        .navbar-search input {
            width: 100%;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-pill);
            padding: .5rem 1rem .5rem 2.6rem;
            font-size: .92rem;
            font-family: 'Outfit', sans-serif;
            background: var(--search-bg);
            transition: border-color var(--transition), box-shadow var(--transition);
            outline: none;
            color: var(--text-body);
        }
        .navbar-search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(34,197,94,.15);
            background: var(--search-focus-bg);
        }
        .navbar-search .search-icon {
            position: absolute;
            left: .9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
            font-size: .9rem;
        }
        .navbar-search button {
            position: absolute;
            right: .35rem;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, var(--green-500), var(--green-600));
            border: none;
            border-radius: var(--radius-pill);
            color: #fff;
            padding: .28rem .75rem;
            font-size: .82rem;
            cursor: pointer;
            transition: opacity var(--transition);
        }
        .navbar-search button:hover { opacity: .85; }

        /* Nav links */
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-left: auto;
        }
        .nav-icon-btn {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            color: var(--text-body);
            text-decoration: none;
            font-size: 1.15rem;
            transition: background var(--transition), color var(--transition), transform var(--transition);
        }
        .nav-icon-btn:hover {
            background: var(--green-50);
            color: var(--primary-dark);
            transform: translateY(-1px);
        }
        .cart-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: #fff;
            font-size: .62rem;
            font-weight: 700;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--nav-bg);
            line-height: 1;
        }
        .btn-login-nav {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .45rem 1.1rem;
            border-radius: var(--radius-pill);
            border: 1.5px solid var(--primary);
            color: var(--primary-dark);
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
            font-size: .88rem;
            text-decoration: none;
            background: transparent;
            transition: background var(--transition), color var(--transition), transform var(--transition);
        }
        .btn-login-nav:hover {
            background: var(--primary);
            color: #fff;
            transform: translateY(-1px);
        }

        /* User dropdown */
        .user-dropdown > a {
            display: flex;
            align-items: center;
            gap: .4rem;
            padding: .4rem .9rem;
            border-radius: var(--radius-pill);
            text-decoration: none;
            color: var(--text-body);
            font-weight: 500;
            font-size: .9rem;
            border: 1.5px solid var(--border);
            background: var(--bg-card);
            transition: border-color var(--transition), box-shadow var(--transition);
        }
        .user-dropdown > a:hover {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(34,197,94,.1);
        }
        .user-dropdown .avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--green-400), var(--orange-400));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .dropdown-menu {
            background: var(--dropdown-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            padding: .5rem;
            min-width: 180px;
            animation: dropIn .18s ease;
        }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .dropdown-item {
            border-radius: var(--radius-sm);
            padding: .48rem .8rem;
            font-size: .9rem;
            display: flex;
            align-items: center;
            gap: .5rem;
            color: var(--text-body);
            transition: background var(--transition);
        }
        .dropdown-item:hover { background: var(--dropdown-hover); color: var(--primary-dark); }
        .dropdown-item.text-danger:hover { background: var(--danger-hover-bg); }
        .dropdown-divider { margin: .35rem 0; border-color: var(--border); }
        .dropdown-header {
            font-size: .78rem;
            font-weight: 700;
            color: var(--text-muted);
            padding: .3rem .8rem;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        /* Hover Dropdown */
        @media (min-width: 768px) {
            .hover-dropdown:hover > .dropdown-menu {
                display: block;
            }
            .hover-dropdown .dropdown-menu::before {
                content: '';
                position: absolute;
                top: -12px;
                left: 0;
                right: 0;
                height: 12px;
            }
        }

        /* ===== BUTTONS ===== */
        .btn-green {
            background: linear-gradient(135deg, var(--green-500), var(--green-600));
            border: none;
            color: #fff;
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
            border-radius: var(--radius-sm);
            padding: .5rem 1rem;
            font-size: .88rem;
            transition: transform var(--transition), box-shadow var(--transition), opacity var(--transition);
            display: inline-flex;
            align-items: center;
            gap: .35rem;
        }
        .btn-green:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34,197,94,.35);
            color: #fff;
        }
        .btn-green:active:not(:disabled) { transform: translateY(0); }
        .btn-green:disabled { opacity: .55; cursor: not-allowed; }

        /* ===== PRODUCT CARD ===== */
        .product-card {
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: var(--bg-card);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: transform var(--transition), box-shadow var(--transition);
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        .product-card .card-img-wrap {
            position: relative;
            overflow: hidden;
            background: var(--green-50);
        }
        .product-card img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            transition: transform .4s ease;
        }
        .product-card:hover img { transform: scale(1.06); }
        .product-card .card-body { padding: 1rem; }
        .product-card .card-title {
            font-weight: 700;
            font-size: .97rem;
            color: var(--text-heading);
            margin-bottom: .2rem;
            line-height: 1.3;
        }
        .product-card .category-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .7rem;
            font-weight: 600;
            letter-spacing: .02em;
            color: var(--primary-dark);
            background: var(--green-50);
            border-radius: var(--radius-pill);
            padding: .2rem .55rem;
            margin-bottom: .6rem;
            white-space: nowrap;
            flex-shrink: 0;
            line-height: 1.2;
        }
        .tags-scroll-wrap {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
            overflow-x: auto;
            margin-bottom: 0.6rem;
            padding-bottom: 2px;
            margin-left: -1rem;
            margin-right: -1rem;
            padding-left: 1rem;
            
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .tags-scroll-wrap::-webkit-scrollbar {
            display: none;
        }
        .tags-scroll-wrap::after {
            content: '';
            flex: 0 0 calc(1rem - 6px); /* padding right minus gap to ensure spacing is exactly 1rem at the end */
        }
        .product-card .price-main {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--accent);
        }
        .product-card .price-original {
            font-size: .82rem;
            color: var(--text-muted);
            text-decoration: line-through;
            margin-left: .4rem;
        }
        .product-card .price-normal {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary-dark);
        }
        .badge-stock-in {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            font-size: .72rem;
            font-weight: 600;
            background: var(--badge-stock-in-bg);
            color: var(--badge-stock-in-text);
            border-radius: var(--radius-pill);
            padding: .18rem .65rem;
        }
        .badge-stock-out {
            display: inline-flex;
            align-items: center;
            font-size: .72rem;
            font-weight: 600;
            background: var(--badge-stock-out-bg);
            color: var(--text-muted);
            border-radius: var(--radius-pill);
            padding: .18rem .65rem;
        }

        /* ===== CATEGORY SIDEBAR ===== */
        .category-sidebar .sidebar-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        .sidebar-card .sidebar-header {
            padding: .85rem 1rem;
            background: linear-gradient(135deg, var(--green-500), var(--green-600));
            color: #fff;
            font-weight: 700;
            font-size: .95rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .sidebar-card .cat-list { padding: .5rem; }
        .sidebar-card .cat-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .55rem .8rem;
            border-radius: var(--radius-sm);
            font-size: .9rem;
            color: var(--text-body);
            text-decoration: none;
            transition: background var(--transition), color var(--transition);
            font-weight: 500;
        }
        .sidebar-card .cat-item:hover,
        .sidebar-card .cat-item.active {
            background: var(--green-50);
            color: var(--primary-dark);
        }
        .sidebar-card .cat-item.active { font-weight: 700; }
        .sidebar-card .cat-item i { color: var(--primary); font-size: .85rem; }

        /* ===== SECTION TITLES ===== */
        .section-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: -.02em;
            position: relative;
            padding-left: .9rem;
        }
        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 15%;
            height: 70%;
            width: 4px;
            background: linear-gradient(180deg, var(--green-500), var(--orange-400));
            border-radius: var(--radius-pill);
        }
        .btn-view-all {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            font-size: .85rem;
            font-weight: 600;
            color: var(--primary-dark);
            text-decoration: none;
            border: 1.5px solid var(--green-500);
            border-radius: var(--radius-pill);
            padding: .38rem 1rem;
            transition: background var(--transition), color var(--transition), transform var(--transition);
        }
        .btn-view-all:hover {
            background: var(--green-500);
            color: #fff;
            transform: translateY(-1px);
        }

        /* ===== MISC ===== */
        .main-container { flex: 1; }
        .list-group-item { border-radius: var(--radius-sm) !important; }

        /* ===== SEARCH SUGGESTIONS ===== */
        .search-suggestions {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            right: 0;
            background: var(--suggestion-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-lg);
            z-index: 1050;
            max-height: 320px;
            overflow-y: auto;
            display: none;
        }
        .search-suggestion-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--suggestion-hover);
            text-decoration: none;
            color: var(--text-heading);
            transition: background 0.2s;
        }
        .search-suggestion-item:last-child {
            border-bottom: none;
        }
        .search-suggestion-item:hover {
            background: var(--green-50);
            color: var(--primary-dark);
        }
        .search-suggestion-img {
            width: 40px;
            height: 40px;
            border-radius: 6px;
            object-fit: cover;
            background: var(--green-50);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            flex-shrink: 0;
        }
        .search-suggestion-info {
            flex: 1;
            min-width: 0;
        }
        .search-suggestion-name {
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .search-suggestion-price {
            font-size: 0.8rem;
            color: var(--accent);
            font-weight: 700;
        }

        /* ===== VIEW TRANSITION – circle reveal ===== */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;          /* we drive it ourselves */
            mix-blend-mode: normal;
        }
        ::view-transition-old(root) { z-index: 1; }
        ::view-transition-new(root) { z-index: 9999; }
    </style>
</head>
<body>

<nav class="site-navbar">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand-logo" href="<?php echo BASE_URL; ?>">
            <div class="brand-icon"><i class="bi bi-tree-fill"></i></div>
            <div class="brand-text-wrap">
                <div class="brand-text">PhuTrung <span>Fruit</span></div>
                <div class="brand-sub">Trai cay tuoi – sach – ngon</div>
            </div>
        </a>

        <!-- Search -->
        <form class="navbar-search d-none d-md-block" method="get" action="<?php echo BASE_URL; ?>products.php">
            <i class="bi bi-search search-icon"></i>
            <input type="search" class="live-search-input" name="q" placeholder="Tìm kiếm trái cây..." autocomplete="off">
            <button type="submit">Tìm</button>
            <div class="search-suggestions"></div>
        </form>

        <div class="dropdown hover-dropdown d-none d-md-block ms-3">
            <button class="btn-login-nav dropdown-toggle" type="button" style="border-radius: var(--radius-pill); border-color: var(--border); color: var(--text-body); cursor: pointer;">
                Danh mục
            </button>
            <ul class="dropdown-menu shadow-sm border-0" style="border-radius: var(--radius-sm); margin-top: 8px;">
                <li><a class="dropdown-item fw-semibold text-success ms-2" href="<?php echo BASE_URL; ?>products.php">Tất cả sản phẩm</a></li>
                <li><hr class="dropdown-divider"></li>
                <?php foreach ($headerCategories as $cat): ?>
                    <?php if (in_array((int)$cat['id'], [6, 7])) continue; ?>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>products.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
                <?php endforeach; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>accessories.php"><i class="bi bi-basket2 text-success"></i> Quà tặng trái cây</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>phu-kien.php"><i class="bi bi-tools" style="color:#0ea5e9"></i> Phụ kiện</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>blog.php"><i class="bi bi-journal-text" style="color:#f97316"></i> Blog &amp; Tin tức</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/about.php"><i class="bi bi-info-circle" style="color:#3b82f6"></i> Về chúng tôi</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>contact.php"><i class="bi bi-chat-dots" style="color:#8b5cf6"></i> Liên hệ</a></li>
            </ul>
        </div>

        <!-- Actions -->
        <div class="navbar-actions">
            <button class="nav-icon-btn theme-toggle-btn" title="Chuyển đổi giao diện" style="border:none;background:transparent;cursor:pointer;">
                <i class="bi bi-moon-fill dark-icon" style="display:none;"></i>
                <i class="bi bi-brightness-high-fill light-icon"></i>
            </button>

            <!-- Giỏ hàng (Cart) icon -->
            <a class="nav-icon-btn" href="<?php echo BASE_URL; ?>cart.php" title="Giỏ hàng"
               style="color:var(--green-600);font-size:1.4rem;position:relative">
                <i class="bi bi-cart-fill"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <?php if (!empty($_SESSION['user_id']) || (!empty($_SESSION['admin_id']) && (int)($_SESSION['admin_role'] ?? 0) === 1)): ?>
                <div class="dropdown user-dropdown">
                    <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar">
                            <?php
                            $uname = '';
                            if (!empty($_SESSION['user_id'])) {
                                $uname = $_SESSION['user_name'] ?? 'U';
                            } else {
                                $uname = $_SESSION['admin_name'] ?? 'A';
                            }
                            echo strtoupper(mb_substr($uname, 0, 1));
                            ?>
                        </div>
                        <span class="d-none d-lg-inline" style="max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?php echo htmlspecialchars($uname); ?>
                        </span>
                        <i class="bi bi-chevron-down" style="font-size:.7rem;color:var(--text-muted)"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header"><?php echo htmlspecialchars($uname); ?></li>
                        <?php if (!empty($_SESSION['user_id'])): ?>
                            <li>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">
                                    <i class="bi bi-person-lines-fill"></i> Thông tin tài khoản
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>cart.php" style="position:relative">
                                    <i class="bi bi-cart-fill" style="color:var(--green-600)"></i> Giỏ hàng
                                    <?php if ($cart_count > 0): ?>
                                    <span style="margin-left:auto;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;font-size:.62rem;font-weight:800;min-width:18px;height:18px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;padding:0 4px;line-height:1"><?php echo $cart_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>history.php">
                                    <i class="bi bi-clock-history"></i> Lịch sử đơn hàng
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($_SESSION['admin_id']) && (int)($_SESSION['admin_role'] ?? 0) === 1): ?>
                            <li>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/index.php">
                                    <i class="bi bi-speedometer2"></i> Vào Admin
                                </a>
                            </li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?><?php echo (!empty($_SESSION['admin_id']) && (int)($_SESSION['admin_role'] ?? 0) === 1) ? 'admin/logout.php' : 'logout.php'; ?>">
                                <i class="bi bi-box-arrow-right"></i> Đăng xuất
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="btn-login-nav" href="<?php echo BASE_URL; ?>login.php">
                    <i class="bi bi-person"></i> Đăng nhập
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mobile search -->
    <div class="d-md-none px-3 pb-2">
        <form method="get" action="<?php echo BASE_URL; ?>products.php" style="position:relative;">
            <i class="bi bi-search" style="position:absolute;left:.9rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:.85rem;pointer-events:none;"></i>
            <input class="form-control live-search-input" style="padding-left:2.4rem;border-radius:999px;border:1.5px solid var(--border);font-family:'Outfit',sans-serif;font-size:.88rem;" type="search" name="q" placeholder="Tìm kiếm trái cây..." autocomplete="off">
            <div class="search-suggestions"></div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInputs = document.querySelectorAll('.live-search-input');
        
        searchInputs.forEach(input => {
            const suggContainer = input.parentElement.querySelector('.search-suggestions');
            let debounceTimer;

            input.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                const q = e.target.value.trim();
                if (q.length < 2 && (q.length === 0 || isNaN(q))) {
                    suggContainer.style.display = 'none';
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetch(`<?= BASE_URL ?>ajax_search.php?q=${encodeURIComponent(q)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.length > 0) {
                                suggContainer.innerHTML = data.map(p => `
                                    <a href="${p.url}" class="search-suggestion-item">
                                        ${p.image ? p.image_html : `<div class="search-suggestion-img"><i class="bi bi-apple"></i></div>`}
                                        <div class="search-suggestion-info">
                                            <div class="search-suggestion-name">${p.name}</div>
                                            <div class="search-suggestion-price">${new Intl.NumberFormat('vi-VN').format(p.sale_price > 0 ? p.sale_price : p.price)}đ</div>
                                        </div>
                                    </a>
                                `).join('');
                                suggContainer.style.display = 'block';
                            } else {
                                suggContainer.innerHTML = '<div style="padding:10px;text-align:center;font-size:0.85rem;color:var(--text-muted)">Không tìm thấy sản phẩm.</div>';
                                suggContainer.style.display = 'block';
                            }
                        })
                        .catch(err => console.error(err));
                }, 300);
            });

            // Hide when clicking outside
            document.addEventListener('click', (e) => {
                if (!input.parentElement.contains(e.target)) {
                    suggContainer.style.display = 'none';
                }
            });
            
            // Show again when focused if there's text
            input.addEventListener('focus', () => {
                const val = input.value.trim();
                if ((val.length >= 2 || (val.length > 0 && !isNaN(val))) && suggContainer.innerHTML !== '') {
                    suggContainer.style.display = 'block';
                }
            });

            // Enter key: hide suggestions and submit form
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    suggContainer.style.display = 'none';
                    // Let the form submit normally
                }
            });
        });

        // ===== THEME TOGGLE – View Transitions API (circle reveal) =====
        (function () {
            let animating = false;

            const themeBtn = document.querySelector('.theme-toggle-btn');
            if (!themeBtn) return;

            const darkIcon  = themeBtn.querySelector('.dark-icon');
            const lightIcon = themeBtn.querySelector('.light-icon');

            function updateThemeIcon(isDark) {
                darkIcon.style.display  = isDark ? 'none'         : 'inline-block';
                lightIcon.style.display = isDark ? 'inline-block' : 'none';
            }

            // Sync icon on load
            updateThemeIcon(document.documentElement.getAttribute('data-theme') === 'dark');

            themeBtn.addEventListener('click', function () {
                if (animating) return;

                const currentTheme = document.documentElement.getAttribute('data-theme');
                const targetTheme  = currentTheme === 'dark' ? 'light' : 'dark';
                const isDark       = targetTheme === 'dark';

                // Button centre – ripple origin
                const rect = themeBtn.getBoundingClientRect();
                const cx   = Math.round(rect.left + rect.width  / 2);
                const cy   = Math.round(rect.top  + rect.height / 2);

                // Radius to reach the farthest screen corner
                const maxR = Math.ceil(Math.hypot(
                    Math.max(cx, window.innerWidth  - cx),
                    Math.max(cy, window.innerHeight - cy)
                )) + 10;

                function applyTheme() {
                    document.documentElement.setAttribute('data-theme',    targetTheme);
                    document.documentElement.setAttribute('data-bs-theme', targetTheme);
                    localStorage.setItem('theme', targetTheme);
                    updateThemeIcon(isDark);
                }

                // ── Modern path: View Transitions API ──────────────────────
                if (document.startViewTransition) {
                    animating = true;

                    const t = document.startViewTransition(applyTheme);

                    // Once both snapshots are ready, drive the clip-path animation
                    t.ready.then(function () {
                        document.documentElement.animate(
                            {
                                clipPath: [
                                    `circle(0px at ${cx}px ${cy}px)`,
                                    `circle(${maxR}px at ${cx}px ${cy}px)`
                                ]
                            },
                            {
                                duration : 700,
                                easing   : 'cubic-bezier(0.22, 1, 0.36, 1)',
                                pseudoElement: '::view-transition-new(root)'
                            }
                        );
                    });

                    t.finished.then(function () { animating = false; });

                } else {
                    // ── Fallback: instant switch ────────────────────────────
                    applyTheme();
                }
            });
        })();
    });
    </script>
</nav>

<div class="container main-container py-4">
