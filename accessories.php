<?php
/*
 * ============================================================
 * FILE: accessories.php
 * MỤC ĐÍCH: Trang danh sách Quà Tặng Trái Cây (accessories, category_id=6)
 *           với sidebar bộ lọc, tìm kiếm, sắp xếp, phân trang.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));

// --- Bộ lọc ---
$where  = ['category_id = 6'];
$params = [];

// Tìm kiếm
$searchTerm = trim($_GET['q'] ?? '');
if ($searchTerm !== '') {
    if (is_numeric($searchTerm)) {
        $where[] = '(CAST(id AS CHAR) LIKE :search_id OR name LIKE :keyword)';
        $params[':keyword']   = '%' . $searchTerm . '%';
        $params[':search_id'] = $searchTerm . '%';
    } else {
        $where[] = 'name LIKE :keyword';
        $params[':keyword'] = '%' . $searchTerm . '%';
    }
}

// Khoảng giá
$priceMin = (isset($_GET['price_min']) && $_GET['price_min'] !== '') ? (int)$_GET['price_min'] : null;
$priceMax = (isset($_GET['price_max']) && $_GET['price_max'] !== '') ? (int)$_GET['price_max'] : null;
if ($priceMin !== null) {
    $where[] = '(CASE WHEN sale_price > 0 THEN sale_price ELSE price END) >= :price_min';
    $params[':price_min'] = $priceMin;
}
if ($priceMax !== null) {
    $where[] = '(CASE WHEN sale_price > 0 THEN sale_price ELSE price END) <= :price_max';
    $params[':price_max'] = $priceMax;
}

// Tình trạng kho
if (!empty($_GET['in_stock'])) {
    $where[] = 'stock > 0';
}

// Có đang lọc không?
$hasFilter = $searchTerm !== '' || $priceMin !== null || $priceMax !== null || !empty($_GET['in_stock']);

// Sắp xếp
$sort = $_GET['sort'] ?? '';
$orderSql = match($sort) {
    'price_asc'  => '(CASE WHEN sale_price > 0 THEN sale_price ELSE price END) ASC',
    'price_desc' => '(CASE WHEN sale_price > 0 THEN sale_price ELSE price END) DESC',
    'discount'   => 'CASE WHEN sale_price > 0 AND price > 0 THEN (price - sale_price)/price ELSE 0 END DESC',
    default      => 'id DESC',
};

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Đếm tổng
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM accessories $whereSql");
$stmtTotal->execute($params);
$total = (int)$stmtTotal->fetchColumn();

$totalPages = max(1, ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// Lấy sản phẩm
$stmt = $pdo->prepare("SELECT * FROM accessories $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$gift_products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ===== LAYOUT: SIDEBAR + MAIN ===== -->
<div class="qt-layout">

    <!-- ===== SIDEBAR BỘ LỌC ===== -->
    <aside class="qt-sidebar" id="qtSidebar">
        <form method="get" action="accessories.php" id="qtFilterForm">
            <?php if ($sort): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>

            <!-- Header sidebar -->
            <div class="qt-sidebar-header">
                <span><i class="bi bi-sliders"></i> Bộ lọc</span>
                <?php if ($hasFilter): ?>
                    <a href="accessories.php<?= $sort ? '?sort='.htmlspecialchars($sort) : '' ?>" class="qt-clear-all">
                        <i class="bi bi-x-circle"></i> Xóa tất cả
                    </a>
                <?php endif; ?>
            </div>

            <!-- Tìm kiếm -->
            <div class="qt-filter-section" style="padding:0 1.1rem 1rem;">
                <label class="qt-filter-label"><i class="bi bi-search"></i> Tìm kiếm</label>
                <input type="text" name="q" class="qt-search-input"
                       placeholder="Tên hoặc ID sản phẩm…"
                       value="<?= htmlspecialchars($searchTerm) ?>"
                       onkeypress="if(event.key==='Enter'){this.form.submit();}">
            </div>

            <!-- Khoảng giá -->
            <?php
            $hasPriceFilter = $priceMin !== null || $priceMax !== null;
            $selectedPriceLabel = 'Chọn khoảng giá';
            if ($priceMin !== null && $priceMax !== null) {
                $selectedPriceLabel = number_format($priceMin,0,',','.').'đ – '.number_format($priceMax,0,',','.').'đ';
            } elseif ($priceMin !== null) {
                $selectedPriceLabel = 'Từ '.number_format($priceMin,0,',','.').'đ';
            } elseif ($priceMax !== null) {
                $selectedPriceLabel = 'Dưới '.number_format($priceMax,0,',','.').'đ';
            }
            ?>
            <div class="qt-filter-section">
                <label class="qt-filter-label"><i class="bi bi-cash-stack"></i> Khoảng giá</label>
                <div class="qt-dropdown-select <?= $hasPriceFilter ? 'has-value' : '' ?>" id="dd-price">
                    <button type="button" class="qt-select-btn">
                        <span><?= htmlspecialchars($selectedPriceLabel) ?></span>
                        <i class="bi bi-chevron-down qt-chevron"></i>
                    </button>
                    <div class="qt-dropdown-menu qt-price-menu">
                        <div class="qt-price-inputs">
                            <input type="number" name="price_min" class="qt-price-input"
                                   placeholder="Từ" min="0" step="10000"
                                   value="<?= $priceMin !== null ? $priceMin : '' ?>">
                            <span style="color:var(--text-muted);">—</span>
                            <input type="number" name="price_max" class="qt-price-input"
                                   placeholder="Đến" min="0" step="10000"
                                   value="<?= $priceMax !== null ? $priceMax : '' ?>">
                        </div>
                        <div class="qt-price-presets">
                            <button type="button" class="qt-price-preset" onclick="qtSetPrice(0,500000)">Dưới 500k</button>
                            <button type="button" class="qt-price-preset" onclick="qtSetPrice(500000,1000000)">500k–1tr</button>
                            <button type="button" class="qt-price-preset" onclick="qtSetPrice(1000000,2000000)">1tr–2tr</button>
                            <button type="button" class="qt-price-preset" onclick="qtSetPrice(2000000,'')">Trên 2tr</button>
                        </div>
                        <button type="submit" class="qt-apply-btn">Áp dụng</button>
                    </div>
                </div>
            </div>

            <!-- Tình trạng kho -->
            <div class="qt-filter-section" style="padding:0 1.1rem 1rem;border-bottom:none;">
                <label class="qt-filter-label"><i class="bi bi-box-seam"></i> Tình trạng</label>
                <label class="qt-toggle-wrap">
                    <input type="checkbox" name="in_stock" value="1" id="chkInStock"
                           <?= !empty($_GET['in_stock']) ? 'checked' : '' ?>
                           onchange="this.form.submit()">
                    <span class="qt-toggle"></span>
                    <span style="font-size:.85rem;font-weight:600;">Chỉ hiện còn hàng</span>
                </label>
            </div>
        </form>
    </aside>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="qt-main">

        <!-- Hero Banner -->
        <div class="qt-hero" data-aos="fade-up">
            <div class="qt-hero-inner">
                <div class="qt-hero-text">
                    <div class="qt-hero-icon"><i class="bi bi-gift-fill"></i></div>
                    <div>
                        <h1 class="qt-hero-title">Quà Tặng Trái Cây</h1>
                        <p class="qt-hero-desc">Giỏ quà, hộp quà & tháp trái cây cao cấp cho mọi dịp đặc biệt</p>
                    </div>
                </div>
                <div class="qt-hero-stat">
                    <span class="qt-hero-num"><?= $total ?></span>
                    <span class="qt-hero-label">sản phẩm</span>
                </div>
            </div>
        </div>

        <!-- Topbar -->
        <div class="qt-topbar">
            <button class="qt-sidebar-toggle d-md-none" onclick="qtToggleSidebar()">
                <i class="bi bi-sliders"></i> Lọc
                <?php if ($hasFilter): ?><span class="qt-active-dot"></span><?php endif; ?>
            </button>

            <div class="qt-topbar-info">
                <h5 class="qt-products-title mb-0">
                    <?php if ($searchTerm): ?>
                        Kết quả: "<strong><?= htmlspecialchars($searchTerm) ?></strong>"
                    <?php else: ?>
                        Danh sách quà tặng
                    <?php endif; ?>
                    <span class="qt-count-badge"><?= $total ?> sp</span>
                </h5>

                <?php if ($hasFilter): ?>
                <div class="qt-filter-tags mt-1">
                    <?php if ($searchTerm): ?>
                        <span class="qt-tag"><i class="bi bi-search"></i> <?= htmlspecialchars($searchTerm) ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['q'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($priceMin !== null || $priceMax !== null): ?>
                        <span class="qt-tag"><i class="bi bi-cash"></i>
                            <?= $priceMin !== null ? number_format($priceMin,0,',','.').'đ' : '' ?>
                            <?= ($priceMin !== null && $priceMax !== null) ? ' – ' : '' ?>
                            <?= $priceMax !== null ? number_format($priceMax,0,',','.').'đ' : '' ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['price_min'=>'','price_max'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($_GET['in_stock'])): ?>
                        <span class="qt-tag"><i class="bi bi-check-circle"></i> Còn hàng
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
                    <?php $mkSort = fn($s) => 'accessories.php?' . http_build_query(array_merge($_GET, ['sort'=>$s,'page'=>1])); ?>
                    <li><a class="dropdown-item <?= $sort===''?'active fw-bold':'' ?>" href="<?= $mkSort('') ?>">Mới nhất</a></li>
                    <li><a class="dropdown-item <?= $sort==='price_asc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_asc') ?>">Giá: Thấp → Cao</a></li>
                    <li><a class="dropdown-item <?= $sort==='price_desc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_desc') ?>">Giá: Cao → Thấp</a></li>
                    <li><a class="dropdown-item <?= $sort==='discount'?'active fw-bold':'' ?>" href="<?= $mkSort('discount') ?>">Khuyến mãi nhiều nhất</a></li>
                </ul>
            </div>
        </div>

        <!-- Grid sản phẩm -->
        <div class="row g-3">
            <?php if (empty($gift_products)): ?>
                <div class="col-12">
                    <div class="qt-empty">
                        <div class="qt-empty-icon"><i class="bi bi-gift"></i></div>
                        <h5>Không tìm thấy sản phẩm phù hợp</h5>
                        <p class="text-muted">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm.</p>
                        <?php if ($hasFilter): ?>
                            <a href="accessories.php" class="btn-green mt-2"><i class="bi bi-arrow-left"></i> Xem tất cả</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php
                $aosIdx = 0;
                foreach ($gift_products as $product):
                    $hasDiscount = isset($product['sale_price']) && (float)$product['sale_price'] > 0 && (float)$product['sale_price'] < (float)$product['price'];
                    $displayPrice = $hasDiscount ? (float)$product['sale_price'] : (float)$product['price'];
                    $discountPct  = $hasDiscount ? round((1 - $displayPrice / (float)$product['price']) * 100) : 0;
                    $aosDelay     = ($aosIdx % 3) * 100;
                    $aosIdx++;
                ?>
                <div class="col-sm-6 col-md-4" data-aos="fade-up" data-aos-delay="<?= $aosDelay ?>">
                    <div class="card product-card h-100 shadow-sm" style="border-radius:var(--radius);border:1px solid var(--border);background:var(--bg-card);overflow:hidden;">
                        <a href="<?= BASE_URL ?>product.php?id=<?= $product['id'] ?>&type=accessory" class="text-decoration-none" style="position:relative;display:block;">
                            <div style="overflow:hidden;aspect-ratio:4/3;background:#f8fafb;">
                                <?= getMediaHtml($product['image'] ?? '', 'card-img-top', 'width:100%;height:100%;object-fit:cover;transition:transform .4s;', '', '', true) ?>
                            </div>
                            <?php if ($hasDiscount): ?>
                                <span style="position:absolute;top:10px;left:10px;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;font-size:.72rem;font-weight:800;padding:3px 10px;border-radius:20px;box-shadow:0 2px 8px rgba(239,68,68,0.4);">-<?= $discountPct ?>%</span>
                            <?php endif; ?>
                        </a>

                        <div class="card-body d-flex flex-column p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="category-tag" style="background:#dcfce7;color:#166534;margin:0;font-size:.7rem;">
                                    <i class="bi bi-gift"></i> Quà tặng trái cây
                                </span>
                                <span class="category-tag" style="background:#f1f5f9;color:#334155;margin:0;font-size:.7rem;font-weight:800;">ID: <?= $product['id'] ?></span>
                            </div>

                            <a href="<?= BASE_URL ?>product.php?id=<?= $product['id'] ?>&type=accessory" class="text-decoration-none">
                                <h6 class="card-title mb-2 pe-1" style="line-height:1.4;color:var(--text-heading);font-weight:700;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    <?= htmlspecialchars($product['name']) ?>
                                </h6>
                            </a>

                            <!-- Giá + tình trạng -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <?php if ($hasDiscount): ?>
                                        <span class="price-main">
                                            <?= number_format($displayPrice, 0, ',', '.') ?>đ/<?= htmlspecialchars($product['unit'] ?? 'hộp') ?>
                                        </span>
                                        <span class="price-original">
                                            <?= number_format((float)$product['price'], 0, ',', '.') ?>đ
                                        </span>
                                    <?php else: ?>
                                        <span class="price-normal">
                                            <?= number_format($displayPrice, 0, ',', '.') ?>đ/<?= htmlspecialchars($product['unit'] ?? 'hộp') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: .75rem;">
                                    <?php if ((int)($product['stock'] ?? 0) > 0): ?>
                                        <span class="badge-stock-in px-2 py-1"><i class="bi bi-check-circle-fill"></i> Còn hàng</span>
                                    <?php else: ?>
                                        <span class="badge-stock-out px-2 py-1"><i class="bi bi-x-circle"></i> Hết hàng</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (empty($_SESSION['user_id'])): ?>
                                <a class="btn btn-outline-success w-100 mt-auto rounded-3" href="<?= BASE_URL ?>login.php?redirect=<?= urlencode('accessories.php') ?>">
                                    <i class="bi bi-person"></i> Đăng nhập để mua
                                </a>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_URL ?>cart.php" class="mt-auto d-flex gap-2">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="item_type" value="accessory">
                                    <?php if ((int)($product['stock'] ?? 0) <= 0): ?>
                                        <button type="button" class="btn btn-secondary w-100 disabled" style="font-weight:600;">Hết hàng</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn-green flex-grow-1 justify-content-center" style="font-size:.85rem;padding:.5rem .2rem;">
                                            <i class="bi bi-cart-plus"></i> Thêm
                                        </button>
                                        <button type="submit" name="buy_now" value="1" class="btn flex-grow-1 justify-content-center"
                                            style="background:linear-gradient(135deg,var(--orange-400),var(--orange-500));color:#fff;border:none;border-radius:var(--radius-sm);font-weight:600;font-size:.85rem;padding:.5rem .2rem;box-shadow:0 4px 15px rgba(249,115,22,.3);">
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

        <!-- Phân trang -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-5 mb-4 w-100">
                <?php
                $qsP = $_GET; unset($qsP['page']);
                $qs  = http_build_query($qsP);
                $baseUrl = 'accessories.php' . ($qs ? '?'.$qs.'&' : '?');
                ?>
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page<=1?'disabled':'' ?>">
                        <a class="page-link" href="<?= $baseUrl.'page='.($page-1) ?>">Trước</a>
                    </li>
                    <?php
                    $sp = max(1,$page-2); $ep = min($totalPages,$page+2);
                    if ($ep-$sp < 4) { if ($sp==1) $ep=min($totalPages,5); else $sp=max(1,$totalPages-4); }
                    if ($sp>1): ?><li class="page-item"><a class="page-link" href="<?= $baseUrl.'page=1' ?>">1</a></li>
                        <?php if ($sp>2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif;
                    endif;
                    for ($i=$sp;$i<=$ep;$i++): ?>
                        <li class="page-item <?= $page==$i?'active':'' ?>"><a class="page-link" href="<?= $baseUrl.'page='.$i ?>"><?= $i ?></a></li>
                    <?php endfor;
                    if ($ep<$totalPages): if ($ep<$totalPages-1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif;
                        ?><li class="page-item"><a class="page-link" href="<?= $baseUrl.'page='.$totalPages ?>"><?= $totalPages ?></a></li>
                    <?php endif; ?>
                    <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                        <a class="page-link" href="<?= $baseUrl.'page='.($page+1) ?>">Sau</a>
                    </li>
                </ul>
                <p class="text-center text-muted mt-2" style="font-size:.85rem;">
                    Trang <?= $page ?> / <?= $totalPages ?> &nbsp;|&nbsp; Tổng <?= $total ?> sản phẩm
                </p>
            </nav>
        <?php endif; ?>

    </div><!-- end .qt-main -->
</div><!-- end .qt-layout -->

<!-- Overlay mobile -->
<div class="qt-overlay" id="qtOverlay" onclick="qtToggleSidebar()"></div>

<style>
.qt-layout { display:grid; grid-template-columns:250px 1fr; gap:1.5rem; align-items:start; }
@media(max-width:767px){ .qt-layout{grid-template-columns:1fr;} }

.qt-sidebar { background:var(--bg-card); border:1px solid var(--border); border-radius:16px; overflow:hidden; box-shadow:var(--shadow-sm); position:sticky; top:90px; }
@media(max-width:767px){
    .qt-sidebar { position:fixed; top:0; left:0; bottom:0; width:280px; z-index:1050; overflow-y:auto; transform:translateX(-100%); transition:transform .3s cubic-bezier(.4,0,.2,1); border-radius:0; }
    .qt-sidebar.open { transform:translateX(0); }
    .qt-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1040; }
    .qt-overlay.open { display:block; }
}
.qt-sidebar-header { display:flex; align-items:center; justify-content:space-between; padding:.85rem 1.1rem; background:linear-gradient(135deg,#065f46,#10b981); color:#fff; font-weight:700; font-size:.9rem; }
.qt-clear-all { font-size:.73rem; font-weight:600; color:rgba(255,255,255,.85); text-decoration:none; display:flex; align-items:center; gap:.25rem; background:rgba(255,255,255,.15); border-radius:999px; padding:.18rem .65rem; transition:background .2s; }
.qt-clear-all:hover { background:rgba(255,255,255,.28); color:#fff; }
.qt-filter-section { border-bottom:1px solid var(--border); padding:.5rem 0; }
.qt-filter-label { display:flex; align-items:center; gap:.35rem; padding:.5rem 1.1rem .35rem; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:var(--text-muted); user-select:none; }
.qt-filter-label i { color:#10b981; font-size:.9rem; }
.qt-search-input { width:100%; border:1.5px solid var(--border); border-radius:10px; padding:.45rem .85rem; font-size:.84rem; font-family:'Outfit',sans-serif; background:var(--search-bg); color:var(--text-body); outline:none; transition:border-color .2s,box-shadow .2s; }
.qt-search-input:focus { border-color:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.15); }
.qt-dropdown-select { position:relative; padding:0 1.1rem .6rem; }
.qt-select-btn { width:100%; display:flex; align-items:center; justify-content:space-between; padding:.48rem .85rem; font-size:.84rem; font-weight:600; font-family:'Outfit',sans-serif; color:var(--text-body); background:var(--bg-card); border:1.5px solid var(--border); border-radius:10px; cursor:pointer; text-align:left; transition:all .2s; gap:.5rem; }
.qt-select-btn:hover { border-color:#10b981; background:#f0fdf4; color:#065f46; }
.qt-dropdown-select.has-value .qt-select-btn { background:#f0fdf4; border-color:#10b981; color:#065f46; }
.qt-chevron { font-size:.7rem; color:var(--text-muted); transition:transform .25s; }
.qt-dropdown-select.open .qt-chevron { transform:rotate(180deg); color:#10b981; }
.qt-dropdown-menu { display:none; background:var(--bg-body); border:1.5px solid var(--border); border-radius:10px; padding:.5rem; margin-top:.4rem; }
.qt-dropdown-select.open .qt-dropdown-menu { display:block; }
.qt-price-menu { padding:.75rem; }
.qt-price-inputs { display:flex; align-items:center; gap:.4rem; margin-bottom:.6rem; }
.qt-price-input { flex:1; width:0; border:1.5px solid var(--border); border-radius:8px; padding:.35rem .5rem; font-size:.8rem; font-family:'Outfit',sans-serif; background:var(--bg-card); color:var(--text-body); outline:none; transition:border-color .2s; }
.qt-price-input:focus { border-color:#10b981; }
.qt-price-presets { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:.5rem; }
.qt-price-preset { font-size:.7rem; font-weight:600; border:1.5px solid var(--border); border-radius:999px; background:var(--bg-body); color:var(--text-body); padding:.15rem .65rem; cursor:pointer; font-family:inherit; transition:all .18s; }
.qt-price-preset:hover { border-color:#10b981; color:#065f46; background:#f0fdf4; }
.qt-apply-btn { width:100%; padding:.45rem; background:linear-gradient(135deg,#065f46,#10b981); color:#fff; border:none; border-radius:8px; font-weight:700; font-size:.82rem; font-family:'Outfit',sans-serif; cursor:pointer; transition:opacity .2s; }
.qt-apply-btn:hover { opacity:.9; }
.qt-toggle-wrap { display:flex; align-items:center; gap:.6rem; cursor:pointer; font-size:.85rem; color:var(--text-body); user-select:none; }
.qt-toggle-wrap input { display:none; }
.qt-toggle { width:38px; height:20px; background:var(--border); border-radius:999px; position:relative; flex-shrink:0; transition:background .25s; }
.qt-toggle::after { content:''; position:absolute; top:2px; left:2px; width:16px; height:16px; background:#fff; border-radius:50%; transition:transform .25s; box-shadow:0 1px 4px rgba(0,0,0,.2); }
.qt-toggle-wrap input:checked + .qt-toggle { background:#10b981; }
.qt-toggle-wrap input:checked + .qt-toggle::after { transform:translateX(18px); }

.qt-hero { background:linear-gradient(135deg,#065f46 0%,#047857 40%,#10b981 100%); border-radius:var(--radius); margin-bottom:1rem; overflow:hidden; box-shadow:0 6px 24px rgba(16,185,129,.2); }
.qt-hero-inner { padding:1.4rem 1.6rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; }
.qt-hero-text { display:flex; align-items:center; gap:.85rem; }
.qt-hero-icon { background:rgba(255,255,255,.15); border-radius:12px; padding:.5rem .7rem; backdrop-filter:blur(10px); font-size:1.4rem; color:#fff; flex-shrink:0; }
.qt-hero-title { color:#fff; font-size:1.4rem; font-weight:900; margin:0; letter-spacing:-.02em; }
.qt-hero-desc { color:rgba(255,255,255,.8); margin:0; font-size:.82rem; }
.qt-hero-stat { display:flex; flex-direction:column; align-items:center; background:rgba(255,255,255,.12); border-radius:14px; padding:.7rem 1.2rem; backdrop-filter:blur(10px); flex-shrink:0; }
.qt-hero-num { color:#fff; font-size:1.8rem; font-weight:900; line-height:1; }
.qt-hero-label { color:rgba(255,255,255,.75); font-size:.75rem; }

.qt-topbar { display:flex; align-items:flex-start; flex-wrap:wrap; gap:.6rem; margin-bottom:1rem; padding-bottom:.85rem; border-bottom:1px solid var(--border); }
.qt-topbar-info { flex:1; }
.qt-products-title { font-size:1rem; font-weight:700; color:var(--text-heading); }
.qt-count-badge { font-size:.72rem; font-weight:600; background:#f0fdf4; color:#065f46; border-radius:999px; padding:.12rem .6rem; margin-left:.35rem; }
.qt-sidebar-toggle { display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .85rem; border-radius:999px; border:1.5px solid var(--border); background:var(--bg-card); color:var(--text-body); font-size:.85rem; font-weight:600; font-family:'Outfit',sans-serif; cursor:pointer; position:relative; transition:border-color .2s; }
.qt-sidebar-toggle:hover { border-color:#10b981; }
.qt-active-dot { width:7px; height:7px; background:#10b981; border-radius:50%; position:absolute; top:4px; right:4px; }
.qt-filter-tags { display:flex; flex-wrap:wrap; gap:.3rem; }
.qt-tag { display:inline-flex; align-items:center; gap:.3rem; font-size:.73rem; font-weight:600; background:#f0fdf4; color:#065f46; border:1.5px solid rgba(16,185,129,.25); border-radius:999px; padding:.15rem .65rem; }
.qt-tag a { color:inherit; text-decoration:none; opacity:.7; }
.qt-tag a:hover { opacity:1; }
.qt-empty { text-align:center; padding:4rem 2rem; background:var(--bg-card); border:1px solid var(--border); border-radius:16px; }
.qt-empty-icon { width:72px; height:72px; background:#f0fdf4; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:#10b981; margin:0 auto 1rem; }
.pagination .page-item.active .page-link { background-color:#10b981; border-color:#10b981; color:#fff; }
.pagination .page-link { color:#10b981; background:var(--bg-card); border-color:var(--border); }
.pagination .page-link:hover { background:#f0fdf4; color:#065f46; }
.product-card { transition:transform .3s,box-shadow .3s; }
.product-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-md)!important; }
.product-card:hover .card-img-top { transform:scale(1.05)!important; }
</style>

<script>
function qtToggleSidebar(){
    document.getElementById('qtSidebar').classList.toggle('open');
    document.getElementById('qtOverlay').classList.toggle('open');
}
function qtSetPrice(min,max){
    const inputs=document.querySelectorAll('.qt-price-input');
    inputs[0].value=min;
    inputs[1].value=max!==''?max:'';
    document.getElementById('qtFilterForm').submit();
}
document.querySelectorAll('.qt-select-btn').forEach(btn=>{
    btn.addEventListener('click',(e)=>{
        e.stopPropagation();
        const p=btn.closest('.qt-dropdown-select');
        document.querySelectorAll('.qt-dropdown-select').forEach(d=>{if(d!==p)d.classList.remove('open');});
        p.classList.toggle('open');
    });
});
document.addEventListener('click',(e)=>{
    if(!e.target.closest('.qt-dropdown-select'))
        document.querySelectorAll('.qt-dropdown-select').forEach(d=>d.classList.remove('open'));
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
