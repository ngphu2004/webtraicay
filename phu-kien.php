<?php
/*
 * ============================================================
 * FILE: phu-kien.php
 * MỤC ĐÍCH: Trang danh sách Phụ kiện (dao gọt, thớt, hộp đựng…)
 *           Dữ liệu từ bảng accessories_items.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

$perPage = 9;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// Tìm kiếm & lọc danh mục
$q         = trim($_GET['q'] ?? '');
$catFilter = trim($_GET['cat'] ?? '');
$priceMin  = (isset($_GET['price_min']) && $_GET['price_min'] !== '') ? (int)$_GET['price_min'] : null;
$priceMax  = (isset($_GET['price_max']) && $_GET['price_max'] !== '') ? (int)$_GET['price_max'] : null;
$inStock   = !empty($_GET['in_stock']);
$sort      = $_GET['sort'] ?? '';

$where  = ["status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = "(name LIKE :q OR description LIKE :q2)";
    $params[':q'] = "%$q%";
    $params[':q2'] = "%$q%";
}
if ($catFilter !== '') {
    $where[] = "category = :category";
    $params[':category'] = $catFilter;
}
if ($priceMin !== null) {
    $where[] = "price >= :price_min";
    $params[':price_min'] = $priceMin;
}
if ($priceMax !== null) {
    $where[] = "price <= :price_max";
    $params[':price_max'] = $priceMax;
}
if ($inStock) {
    $where[] = "stock > 0";
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

// Tổng số
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM accessories_items $whereSql");
$stmtTotal->execute($params);
$total = (int)$stmtTotal->fetchColumn();

$pages = max(1, ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

// Sắp xếp
$orderBy = "ORDER BY display_order ASC, id ASC";
if ($sort === 'price_asc') {
    $orderBy = "ORDER BY price ASC, id ASC";
} elseif ($sort === 'price_desc') {
    $orderBy = "ORDER BY price DESC, id ASC";
} elseif ($sort === 'latest') {
    $orderBy = "ORDER BY id DESC";
}

// Lấy sản phẩm
$sql = "SELECT * FROM accessories_items $whereSql $orderBy LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Danh sách danh mục để filter
$categories = $pdo->query("SELECT DISTINCT category FROM accessories_items WHERE status='active' AND category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

$hasFilter = ($q !== '' || $catFilter !== '' || $priceMin !== null || $priceMax !== null || $inStock);

include __DIR__ . '/includes/header.php';
?>

<!-- ===== PAGE HERO ===== -->
<div class="pk-hero mb-5">
    <div class="pk-hero-bg"></div>
    <div class="pk-hero-content">
        <div class="pk-hero-icon"><i class="bi bi-tools"></i></div>
        <h1 class="pk-hero-title">Phụ Kiện</h1>
        <p class="pk-hero-desc">Dao gọt, thớt, hộp đựng trái cây, túi bảo quản và nhiều dụng cụ tiện ích khác cho nhà bếp của bạn.</p>
    </div>
</div>

<div class="products-layout">

    <!-- ===== SIDEBAR LỌC ===== -->
    <aside class="filter-sidebar" id="filterSidebar">
        <form method="get" action="phu-kien.php" id="filterForm">
            <?php if ($sort): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>

            <!-- Header -->
            <div class="filter-sidebar-header">
                <span><i class="bi bi-sliders"></i> Bộ lọc</span>
                <?php if ($hasFilter): ?>
                    <a href="phu-kien.php<?= $sort ? '?sort='.htmlspecialchars($sort) : '' ?>" class="filter-clear-all">
                        <i class="bi bi-x-circle"></i> Xóa tất cả
                    </a>
                <?php endif; ?>
            </div>

            <!-- Tìm kiếm -->
            <div class="filter-section" style="padding: 0 1.1rem 1rem;">
                <label class="filter-label" style="padding-left: 0;"><i class="bi bi-search"></i> Tìm kiếm</label>
                <input type="text" name="q" class="filter-search-input"
                       placeholder="Tên phụ kiện…"
                       value="<?= htmlspecialchars($q) ?>"
                       onkeypress="if(event.key === 'Enter'){ this.form.submit(); }">
            </div>

            <!-- Danh mục -->
            <?php if (!empty($categories)): ?>
            <div class="filter-section">
                <label class="filter-label"><i class="bi bi-grid-3x3-gap"></i> Danh mục</label>
                <?php
                $selectedCatName = 'Tất cả';
                if (!empty($catFilter)) {
                    $selectedCatName = $catFilter;
                }
                ?>
                <div class="filter-dropdown-select <?= !empty($catFilter) ? 'has-value' : '' ?>" id="dropdown-category">
                    <button type="button" class="filter-select-btn">
                        <span><?= htmlspecialchars($selectedCatName) ?></span>
                        <i class="bi bi-chevron-down select-chevron"></i>
                    </button>
                    <div class="filter-dropdown-menu">
                        <div class="filter-options">
                            <label class="filter-option <?= empty($catFilter) ? 'checked' : '' ?>">
                                <input type="radio" name="cat" value="" <?= empty($catFilter) ? 'checked' : '' ?>>
                                <span class="filter-radio-dot"></span> Tất cả
                            </label>
                            <?php foreach ($categories as $cat):
                                $isActive = ($catFilter === $cat);
                            ?>
                                <label class="filter-option <?= $isActive ? 'checked' : '' ?>">
                                    <input type="radio" name="cat" value="<?= htmlspecialchars($cat) ?>" <?= $isActive ? 'checked' : '' ?>>
                                    <span class="filter-radio-dot"></span> <?= htmlspecialchars($cat) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Khoảng giá -->
            <?php $hasPriceFilter = $priceMin !== null || $priceMax !== null; ?>
            <div class="filter-section">
                <label class="filter-label"><i class="bi bi-cash-stack"></i> Khoảng giá</label>
                <?php
                $selectedPriceLabel = 'Chọn khoảng giá';
                if ($priceMin !== null && $priceMax !== null) {
                    $selectedPriceLabel = number_format($priceMin,0,',','.').'đ - '.number_format($priceMax,0,',','.').'đ';
                } elseif ($priceMin !== null) {
                    $selectedPriceLabel = 'Từ '.number_format($priceMin,0,',','.').'đ';
                } elseif ($priceMax !== null) {
                    $selectedPriceLabel = 'Dưới '.number_format($priceMax,0,',','.').'đ';
                }
                ?>
                <div class="filter-dropdown-select <?= $hasPriceFilter ? 'has-value' : '' ?>" id="dropdown-price">
                    <button type="button" class="filter-select-btn">
                        <span><?= htmlspecialchars($selectedPriceLabel) ?></span>
                        <i class="bi bi-chevron-down select-chevron"></i>
                    </button>
                    <div class="filter-dropdown-menu price-dropdown-menu">
                        <div class="filter-price-inputs">
                            <input type="number" name="price_min" class="filter-price-input"
                                   placeholder="Từ" min="0" step="1000"
                                   value="<?= $priceMin !== null ? $priceMin : '' ?>">
                            <span class="filter-price-sep">—</span>
                            <input type="number" name="price_max" class="filter-price-input"
                                   placeholder="Đến" min="0" step="1000"
                                   value="<?= $priceMax !== null ? $priceMax : '' ?>">
                        </div>
                        <div class="filter-price-presets mb-2">
                            <button type="button" class="price-preset" onclick="setPrice(0,50000)">Dưới 50k</button>
                            <button type="button" class="price-preset" onclick="setPrice(50000,200000)">50–200k</button>
                            <button type="button" class="price-preset" onclick="setPrice(200000,500000)">200–500k</button>
                            <button type="button" class="price-preset" onclick="setPrice(500000,'')">Trên 500k</button>
                        </div>
                        <button type="submit" class="filter-apply-small-btn">Áp dụng</button>
                    </div>
                </div>
            </div>

            <!-- Tình trạng kho -->
            <div class="filter-section" style="padding: 0 1.1rem 1rem; border-bottom: none;">
                <label class="filter-label" style="padding-left: 0;"><i class="bi bi-box-seam"></i> Tình trạng</label>
                <label class="filter-toggle-wrap">
                    <input type="checkbox" name="in_stock" value="1" id="chkInStock"
                           <?= $inStock ? 'checked' : '' ?>
                           onchange="this.form.submit()">
                    <span class="filter-toggle"></span>
                    <span class="filter-toggle-label" style="font-size: .85rem; font-weight: 600;">Chỉ hiện còn hàng</span>
                </label>
            </div>
        </form>
    </aside>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="products-main">

        <!-- Topbar -->
        <div class="products-topbar">
            <!-- Mobile toggle -->
            <button class="filter-sidebar-toggle d-md-none" onclick="toggleSidebar()">
                <i class="bi bi-sliders"></i> Lọc
                <?php if ($hasFilter): ?><span class="filter-active-dot"></span><?php endif; ?>
            </button>

            <div class="products-topbar-info">
                <h5 class="products-title mb-0">
                    <?php if ($q): ?>
                        Kết quả: "<strong><?= htmlspecialchars($q) ?></strong>"
                    <?php else: ?>
                        Danh sách phụ kiện
                    <?php endif; ?>
                    <span class="products-count"><?= $total ?> sp</span>
                </h5>

                <!-- Active filter tags -->
                <?php if ($hasFilter): ?>
                <div class="filter-tags mt-1">
                    <?php if ($q): ?>
                        <span class="filter-tag">
                            <?= htmlspecialchars($q) ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['q'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($catFilter): ?>
                        <span class="filter-tag">
                            <?= htmlspecialchars($catFilter) ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['cat'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($priceMin !== null || $priceMax !== null): ?>
                        <span class="filter-tag"><i class="bi bi-cash"></i>
                            <?= $priceMin !== null ? number_format($priceMin,0,',','.').'đ' : '' ?>
                            <?= ($priceMin !== null && $priceMax !== null) ? ' – ' : '' ?>
                            <?= $priceMax !== null ? number_format($priceMax,0,',','.').'đ' : '' ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['price_min'=>'','price_max'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($inStock): ?>
                        <span class="filter-tag"><i class="bi bi-check-circle"></i> Còn hàng
                            <a href="?<?= http_build_query(array_merge($_GET,['in_stock'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sort -->
            <div class="dropdown ms-auto flex-shrink-0">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" style="font-weight:600;white-space:nowrap;">
                    <i class="bi bi-sort-down"></i> Sắp xếp
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="font-size:.85rem;">
                    <?php
                    $qsP = $_GET;
                    $mkSort = function($s) use ($qsP) { $qsP['sort']=$s; $qsP['page']=1; return 'phu-kien.php?'.http_build_query($qsP); };
                    ?>
                    <li><a class="dropdown-item <?= $sort===''?'active fw-bold':'' ?>" href="<?= $mkSort('') ?>">Mặc định</a></li>
                    <li><a class="dropdown-item <?= $sort==='latest'?'active fw-bold':'' ?>" href="<?= $mkSort('latest') ?>">Mới nhất</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item <?= $sort==='price_asc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_asc') ?>">Giá: Thấp → Cao</a></li>
                    <li><a class="dropdown-item <?= $sort==='price_desc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_desc') ?>">Giá: Cao → Thấp</a></li>
                </ul>
            </div>
        </div>

        <!-- Grid 3 cột -->
        <div class="row g-3">
            <?php if (empty($items)): ?>
                <div class="col-12">
                    <div class="products-empty">
                        <div class="products-empty-icon"><i class="bi bi-search"></i></div>
                        <h5>Không tìm thấy phụ kiện phù hợp</h5>
                        <p class="text-muted">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm.</p>
                        <?php if ($hasFilter): ?>
                            <a href="phu-kien.php" class="btn-green mt-2" style="background:linear-gradient(135deg,#0ea5e9,#0284c7);"><i class="bi bi-arrow-left"></i> Xem tất cả</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php
                $aosIdx = 0;
                foreach ($items as $item):
                    $aosDelay = ($aosIdx % 3) * 100;
                    $aosIdx++;

                    // Xử lý ảnh
                    $imgSrc = '';
                    if (!empty($item['image'])) {
                        if (preg_match('/^https?:\/\//', $item['image'])) {
                            $imgSrc = $item['image'];
                        } else {
                            $imgSrc = BASE_URL . 'picture/accessories/' . $item['image'];
                        }
                    }
                ?>
                <div class="col-sm-6 col-md-4" data-aos="fade-up" data-aos-delay="<?= $aosDelay ?>">
                    <div class="card product-card h-100 shadow-sm">
                        <div class="card-img-wrap">
                            <?php if ($imgSrc): ?>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <div class="pk-img-placeholder"><i class="bi bi-tools"></i></div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <!-- Tags -->
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.6rem;">
                                <div class="tags-scroll-wrap" style="margin:0;padding-left:0;flex:1;min-width:0;">
                                    <span class="category-tag" style="margin-bottom:0;background:#eff6ff;color:#1d4ed8;">
                                        <i class="bi bi-tools"></i> <?= htmlspecialchars($item['category'] ?: 'Phụ kiện') ?>
                                    </span>
                                </div>
                                <span class="category-tag" style="margin-bottom:0;background:#f1f5f9;color:#111827;font-weight:800;flex-shrink:0;margin-left:10px;">ID: <?= $item['id'] ?></span>
                            </div>

                             <!-- Name -->
                             <div class="d-flex justify-content-between align-items-start mb-2">
                                 <h6 class="card-title mb-0 pe-2" style="line-height:1.4;color:var(--text-heading)"><?= htmlspecialchars($item['name']) ?></h6>
                             </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="price-main fw-bold" style="color:#0ea5e9;font-size:1.1rem;">
                                    <?= number_format($item['price'], 0, ',', '.') ?>đ
                                </span>
                                <div style="font-size:.75rem;">
                                    <?php if ((int)$item['stock'] > 0): ?>
                                        <span class="badge text-bg-warning px-2 py-1" style="font-weight:700;">Còn: <?= (int)$item['stock'] ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary px-2 py-1" style="font-weight:700;">Hết hàng</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Actions -->
                            <?php if (empty($_SESSION['user_id'])): ?>
                                <a class="btn btn-outline-primary w-100 mt-auto rounded-3"
                                   href="<?= BASE_URL ?>login.php?redirect=<?= urlencode('phu-kien.php') ?>">
                                    <i class="bi bi-person"></i> Đăng nhập để mua
                                </a>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_URL ?>cart.php" class="mt-auto d-flex gap-2">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="item_type" value="accessory_item">
                                    <?php if ((int)$item['stock'] <= 0): ?>
                                        <button type="button" class="btn btn-secondary w-100 disabled" style="font-weight:600;">Hết hàng</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn-green flex-grow-1 justify-content-center" style="font-size:0.85rem;padding:0.5rem 0.2rem;" title="Thêm vào giỏ">
                                            <i class="bi bi-cart-plus"></i> Thêm
                                        </button>
                                        <button type="submit" name="buy_now" value="1" class="btn flex-grow-1 justify-content-center"
                                            style="background:linear-gradient(135deg,#0ea5e9,#0284c7);color:white;border:none;border-radius:var(--radius-sm);font-weight:600;font-size:0.85rem;padding:0.5rem 0.2rem;box-shadow:0 4px 15px rgba(14,165,233,0.3);"
                                            title="Mua ngay">
                                            Mua ngay
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <nav class="mt-5 mb-4 w-100">
            <?php
            $qsP2 = $_GET; unset($qsP2['page']);
            $qs2  = http_build_query($qsP2);
            $baseUrl = 'phu-kien.php' . ($qs2 ? '?'.$qs2.'&' : '?');
            ?>
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page<=1?'disabled':'' ?>">
                    <a class="page-link" href="<?= $baseUrl.'page='.($page-1) ?>">Trước</a>
                </li>
                <?php
                $sp = max(1,$page-2); $ep = min($pages,$page+2);
                if ($ep-$sp < 4) { if ($sp==1) $ep=min($pages,5); else $sp=max(1,$pages-4); }
                if ($sp>1): ?><li class="page-item"><a class="page-link" href="<?= $baseUrl.'page=1' ?>">1</a></li>
                    <?php if ($sp>2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif;
                endif;
                for ($i=$sp;$i<=$ep;$i++): ?>
                    <li class="page-item <?= $page==$i?'active':'' ?>"><a class="page-link" href="<?= $baseUrl.'page='.$i ?>"><?= $i ?></a></li>
                <?php endfor;
                if ($ep<$pages): if ($ep<$pages-1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif;
                    ?><li class="page-item"><a class="page-link" href="<?= $baseUrl.'page='.$pages ?>"><?= $pages ?></a></li>
                <?php endif; ?>
                <li class="page-item <?= $page>=$pages?'disabled':'' ?>">
                    <a class="page-link" href="<?= $baseUrl.'page='.($page+1) ?>">Sau</a>
                </li>
            </ul>
            <p class="text-center text-muted mt-2" style="font-size:.85rem;">
                Trang <?= $page ?> / <?= $pages ?> &nbsp;|&nbsp; Tổng <?= $total ?> phụ kiện
            </p>
        </nav>
        <?php endif; ?>

    </div><!-- end .products-main -->
</div><!-- end .products-layout -->

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ===== PAGE STYLES ===== -->
<style>
/* ── Hero ── */
.pk-hero {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}
.pk-hero-bg {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 40%, #075985 100%);
    opacity: .92;
}
.pk-hero-bg::after {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
.pk-hero-content {
    position: relative;
    z-index: 2;
    padding: 2.5rem 2rem;
}
.pk-hero-icon {
    width: 64px; height: 64px;
    background: rgba(255,255,255,.15);
    backdrop-filter: blur(10px);
    border: 2px solid rgba(255,255,255,.3);
    border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: #fff;
    margin: 0 auto 1rem;
    box-shadow: 0 8px 24px rgba(0,0,0,.15);
}
.pk-hero-title {
    font-size: clamp(1.8rem, 4vw, 2.8rem);
    font-weight: 800;
    color: #fff;
    margin-bottom: .5rem;
    letter-spacing: -.02em;
}
.pk-hero-desc {
    font-size: 1rem;
    color: rgba(255,255,255,.85);
    max-width: 520px;
    margin: 0 auto;
    line-height: 1.6;
}

/* ── Layout chính ── */
.products-layout {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 1.5rem;
    align-items: start;
    --primary: #0ea5e9;
    --primary-dark: #0284c7;
    --green-50: rgba(14, 165, 233, 0.05);
    --green-500: #0ea5e9;
    --green-600: #0284c7;
}
@media (max-width: 767px) {
    .products-layout { grid-template-columns: 1fr; }
}

/* ── SIDEBAR ── */
.filter-sidebar {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    position: sticky;
    top: 90px;
}
@media (max-width: 767px) {
    .filter-sidebar {
        position: fixed;
        top: 0; left: 0; bottom: 0;
        width: 280px; z-index: 1050;
        overflow-y: auto;
        transform: translateX(-100%);
        transition: transform .3s cubic-bezier(.4,0,.2,1);
        border-radius: 0;
    }
    .filter-sidebar.open { transform: translateX(0); }
    .sidebar-overlay {
        display: none;
        position: fixed; inset: 0;
        background: rgba(0,0,0,.45); z-index: 1040;
    }
    .sidebar-overlay.open { display: block; }
}

.filter-sidebar-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: .85rem 1.1rem;
    background: linear-gradient(135deg, #0ea5e9, #0284c7);
    color: #fff; font-weight: 700; font-size: .9rem;
}
.filter-clear-all {
    font-size: .73rem; font-weight: 600;
    color: rgba(255,255,255,.85); text-decoration: none;
    display: flex; align-items: center; gap: .25rem;
    background: rgba(255,255,255,.15); border-radius: 999px;
    padding: .18rem .65rem; transition: background .2s;
}
.filter-clear-all:hover { background: rgba(255,255,255,.28); color: #fff; }

.filter-section {
    border-bottom: 1px solid var(--border);
    padding: .5rem 0;
}

/* Label bộ lọc */
.filter-label {
    display: flex;
    align-items: center;
    gap: .35rem;
    padding: .5rem 1.1rem .35rem;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--text-muted);
    user-select: none;
}
.filter-label i {
    color: #0ea5e9;
    font-size: .9rem;
}

/* Custom Dropdown Select */
.filter-dropdown-select {
    position: relative;
    padding: 0 1.1rem .6rem;
}
.filter-select-btn {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .48rem .85rem;
    font-size: .84rem;
    font-weight: 600;
    font-family: 'Outfit', sans-serif;
    color: var(--text-body);
    background: var(--bg-card);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    cursor: pointer;
    text-align: left;
    transition: all .2s ease;
    gap: .5rem;
}
.filter-select-btn:hover {
    border-color: #0ea5e9;
    background: rgba(14,165,233,0.05);
    color: #0284c7;
}
.filter-dropdown-select.has-value .filter-select-btn {
    background: rgba(14,165,233,0.05);
    border-color: #0ea5e9;
    color: #0284c7;
}
.filter-select-btn .select-chevron {
    font-size: .7rem;
    color: var(--text-muted);
    transition: transform .25s ease;
}
.filter-dropdown-select.open .filter-select-btn .select-chevron {
    transform: rotate(180deg);
    color: #0ea5e9;
}

/* Menu Dropdown - Inline Push Down */
.filter-dropdown-menu {
    display: none;
    background: var(--bg-body);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    padding: .5rem;
    margin-top: .4rem;
}
.filter-dropdown-select.open .filter-dropdown-menu {
    display: block;
}

/* Options list inside dropdown */
.filter-dropdown-menu .filter-options {
    display: flex;
    flex-direction: column;
    gap: 2px;
    max-height: 220px;
    overflow-y: auto;
}
.filter-dropdown-menu .filter-option {
    display: flex;
    align-items: center;
    gap: .5rem;
    padding: .45rem .6rem;
    border-radius: 8px;
    font-size: .82rem;
    cursor: pointer;
    color: var(--text-body);
    transition: background .15s, color .15s;
    font-weight: 500;
}
.filter-dropdown-menu .filter-option:hover {
    background: rgba(14,165,233,0.05);
    color: #0284c7;
}
.filter-dropdown-menu .filter-option.checked {
    background: rgba(14,165,233,0.05);
    color: #0284c7;
    font-weight: 700;
}
.filter-dropdown-menu .filter-option input[type="radio"] {
    display: none;
}
.filter-radio-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid var(--border);
    flex-shrink: 0;
    transition: all .15s;
    position: relative;
}
.filter-dropdown-menu .filter-option.checked .filter-radio-dot {
    border-color: #0ea5e9;
    background: #0ea5e9;
    box-shadow: inset 0 0 0 3px var(--bg-card);
}

/* Search input */
.filter-search-input {
    width: 100%;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    padding: .45rem .85rem;
    font-size: .84rem;
    font-family: 'Outfit', sans-serif;
    background: var(--search-bg);
    color: var(--text-body);
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}
.filter-search-input:focus {
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14,165,233,.15);
}

/* Price range inside dropdown */
.price-dropdown-menu {
    padding: .75rem;
}
.price-dropdown-menu .filter-price-inputs {
    display: flex;
    align-items: center;
    gap: .4rem;
    margin-bottom: .6rem;
}
.price-dropdown-menu .filter-price-input {
    flex: 1;
    width: 0;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    padding: .35rem .5rem;
    font-size: .8rem;
    font-family: 'Outfit', sans-serif;
    background: var(--bg-card);
    color: var(--text-body);
    outline: none;
    transition: border-color .2s;
}
.price-dropdown-menu .filter-price-input:focus {
    border-color: #0ea5e9;
}
.price-dropdown-menu .filter-price-sep {
    color: var(--text-muted);
    font-size: .8rem;
}
.price-dropdown-menu .filter-price-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.price-dropdown-menu .price-preset {
    font-size: .7rem;
    font-weight: 600;
    border: 1.5px solid var(--border);
    border-radius: 999px;
    background: var(--bg-body);
    color: var(--text-body);
    padding: .15rem .6rem;
    cursor: pointer;
    font-family: inherit;
    transition: all .18s;
}
.price-dropdown-menu .price-preset:hover {
    border-color: #0ea5e9;
    color: #0284c7;
    background: rgba(14,165,233,0.05);
}
.filter-apply-small-btn {
    width: 100%;
    margin-top: .6rem;
    padding: .45rem;
    background: linear-gradient(135deg, #0ea5e9, #0284c7);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: .82rem;
    font-family: 'Outfit', sans-serif;
    cursor: pointer;
    transition: opacity .2s;
}
.filter-apply-small-btn:hover {
    opacity: .9;
}

/* Toggle switch */
.filter-toggle-wrap {
    display: flex;
    align-items: center;
    gap: .6rem;
    cursor: pointer;
    font-size: .85rem;
    color: var(--text-body);
    user-select: none;
}
.filter-toggle-wrap input {
    display: none;
}
.filter-toggle {
    width: 38px;
    height: 20px;
    background: var(--border);
    border-radius: 999px;
    position: relative;
    flex-shrink: 0;
    transition: background .25s;
}
.filter-toggle::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 16px;
    height: 16px;
    background: #fff;
    border-radius: 50%;
    transition: transform .25s;
    box-shadow: 0 1px 4px rgba(0,0,0,.2);
}
.filter-toggle-wrap input:checked + .filter-toggle {
    background: #0ea5e9;
}
.filter-toggle-wrap input:checked + .filter-toggle::after {
    transform: translateX(18px);
}

/* ── Topbar ── */
.products-topbar {
    display: flex; align-items: flex-start; flex-wrap: wrap;
    gap: .6rem; margin-bottom: 1rem;
    padding-bottom: .85rem; border-bottom: 1px solid var(--border);
}
.products-topbar-info { flex: 1; }
.products-title { font-size: 1rem; font-weight: 700; color: var(--text-heading); }
.products-count {
    font-size: .72rem; font-weight: 600;
    background: rgba(14,165,233,0.08); color: #0284c7;
    border-radius: 999px; padding: .12rem .6rem; margin-left: .35rem;
}
.filter-sidebar-toggle {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .4rem .85rem; border-radius: 999px;
    border: 1.5px solid var(--border);
    background: var(--bg-card); color: var(--text-body);
    font-size: .85rem; font-weight: 600; font-family: 'Outfit', sans-serif;
    cursor: pointer; position: relative; transition: border-color .2s;
}
.filter-sidebar-toggle:hover { border-color: #0ea5e9; }
.filter-active-dot {
    width: 7px; height: 7px; background: #0ea5e9;
    border-radius: 50%; position: absolute; top: 4px; right: 4px;
}

/* Filter tags */
.filter-tags { display: flex; flex-wrap: wrap; gap: .3rem; }
.filter-tag {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .73rem; font-weight: 600;
    background: rgba(14,165,233,0.08); color: #0284c7;
    border: 1.5px solid rgba(14,165,233,0.25); border-radius: 999px;
    padding: .15rem .6rem;
}
.filter-tag a { color: inherit; text-decoration: none; opacity: .7; }
.filter-tag a:hover { opacity: 1; }

/* Empty state */
.products-empty {
    text-align: center; padding: 4rem 2rem;
    background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px;
}
.products-empty-icon {
    width: 72px; height: 72px; background: rgba(14,165,233,0.08);
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: #0ea5e9; margin: 0 auto 1rem;
}

/* Image placeholder */
.pk-img-placeholder {
    width: 100%; aspect-ratio: 16/9;
    background: rgba(14,165,233,0.08);
    display: flex; align-items: center; justify-content: center;
    font-size: 2.5rem; color: #0ea5e9;
}

/* Pagination colors */
.pagination .page-item.active .page-link { background-color: #0ea5e9; border-color: #0ea5e9; color: #fff; }
.pagination .page-link { color: #0ea5e9; }
.pagination .page-link:hover { background: rgba(14,165,233,0.08); border-color: #0ea5e9; }
</style>

<script>
function toggleSidebar() {
    document.getElementById('filterSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
}

// Set price & auto submit
function setPrice(min, max) {
    const inputs = document.querySelectorAll('.filter-price-input');
    inputs[0].value = min;
    inputs[1].value = max;
    document.getElementById('filterForm').submit();
}

// Toggle custom dropdown selects
document.querySelectorAll('.filter-select-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const parent = btn.closest('.filter-dropdown-select');
        
        // Close all other dropdowns
        document.querySelectorAll('.filter-dropdown-select').forEach(d => {
            if (d !== parent) d.classList.remove('open');
        });
        
        parent.classList.toggle('open');
    });
});

// Click outside to close dropdowns
document.addEventListener('click', (e) => {
    if (!e.target.closest('.filter-dropdown-select')) {
        document.querySelectorAll('.filter-dropdown-select').forEach(d => {
            d.classList.remove('open');
        });
    }
});

// Auto-submit when selecting radio choices
document.querySelectorAll('.filter-dropdown-menu .filter-option input[type="radio"]').forEach(r => {
    r.addEventListener('change', () => {
        r.closest('.filter-options').querySelectorAll('.filter-option').forEach(l => l.classList.remove('checked'));
        r.closest('.filter-option').classList.add('checked');
        document.getElementById('filterForm').submit();
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
