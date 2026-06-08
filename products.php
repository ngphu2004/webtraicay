<?php
/*
 * ============================================================
 * FILE: products.php
 * MỤC ĐÍCH: Trang danh sách sản phẩm (lọc, tìm kiếm, phân trang).
 * LIÊN QUAN:
 *   - Tham số GET: ?category=, ?season=, ?q=, ?sort=, ?page=
 *                  ?price_min=, ?price_max=, ?in_stock=
 * ============================================================
 */
require_once __DIR__ . '/config.php';

// Lấy danh sách danh mục (bỏ Giỏ quà và Phụ kiện ở trang sản phẩm hoa quả)
$stmt = $pdo->query("SELECT * FROM categories WHERE id NOT IN (3, 4, 6) ORDER BY id ASC");
$categories = $stmt->fetchAll();

// Lấy danh sách mùa vụ có trong DB
$seasons = $pdo->query(
    "SELECT DISTINCT season FROM products
     WHERE season IS NOT NULL AND season != '' AND season != 'Quanh nam' AND is_deleted=0
     ORDER BY season ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$where  = ['p.is_deleted = 0', 'p.category_id NOT IN (3, 4, 6)'];
$params = [];

// Lọc theo danh mục
if (!empty($_GET['category'])) {
    $where[] = 'p.category_id = :category_id';
    $params[':category_id'] = (int)$_GET['category'];
}

// Lọc theo mùa vụ
if (!empty($_GET['season'])) {
    $where[] = 'p.season = :season';
    $params[':season'] = $_GET['season'];
}

// Lọc theo khoảng giá
$priceMin = (isset($_GET['price_min']) && $_GET['price_min'] !== '') ? (int)$_GET['price_min'] : null;
$priceMax = (isset($_GET['price_max']) && $_GET['price_max'] !== '') ? (int)$_GET['price_max'] : null;
if ($priceMin !== null) {
    $where[] = '(CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END) >= :price_min';
    $params[':price_min'] = $priceMin;
}
if ($priceMax !== null) {
    $where[] = '(CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END) <= :price_max';
    $params[':price_max'] = $priceMax;
}

// Lọc tình trạng kho
if (!empty($_GET['in_stock'])) {
    $where[] = 'p.stock > 0';
}

// Tìm kiếm theo từ khóa
$searchTerm = '';
if (!empty($_GET['q'])) {
    $searchTerm = trim($_GET['q']);
    if (is_numeric($searchTerm)) {
        $where[] = '(CAST(p.id AS CHAR) LIKE :search_id OR p.name LIKE :keyword)';
        $params[':keyword']   = '%' . $searchTerm . '%';
        $params[':search_id'] = $searchTerm . '%';
    } else {
        $where[] = 'p.name LIKE :keyword';
        $params[':keyword'] = '%' . $searchTerm . '%';
    }
}

// Phân trang (9 sp/trang — 3x3)
$limit  = 9;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Đếm tổng
$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id";
if (!empty($where)) $countSql .= ' WHERE ' . implode(' AND ', $where);
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$totalProducts = $stmtCount->fetchColumn();
$totalPages    = max(1, ceil($totalProducts / $limit));
$page          = min($page, $totalPages);
$offset        = ($page - 1) * $limit;

// Query sản phẩm
$sql = "SELECT p.*, c.name AS category_name,
        (SELECT COUNT(rating) FROM reviews r WHERE r.product_id = p.id) as total_reviews,
        (SELECT COALESCE(AVG(rating), 0) FROM reviews r WHERE r.product_id = p.id) as avg_rating,
        (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od JOIN orders o ON od.order_id = o.id WHERE od.product_id = p.id AND o.status = 'approved') as total_sold
        FROM products p
        JOIN categories c ON p.category_id = c.id";
if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);

$sort = $_GET['sort'] ?? '';
if     ($sort === 'bestselling') $sql .= " ORDER BY total_sold DESC, p.created_at DESC";
elseif ($sort === 'toprated')    $sql .= " ORDER BY avg_rating DESC, total_reviews DESC, p.created_at DESC";
elseif ($sort === 'price_desc')  $sql .= " ORDER BY CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END DESC";
elseif ($sort === 'price_asc')   $sql .= " ORDER BY CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END ASC";
else                             $sql .= " ORDER BY p.created_at DESC";

$sql .= " LIMIT $limit OFFSET $offset";
$stmtProducts = $pdo->prepare($sql);
$stmtProducts->execute($params);
$products = $stmtProducts->fetchAll();

// Có bộ lọc nào đang áp dụng?
$hasFilter = !empty($_GET['category']) || !empty($_GET['season']) || !empty($_GET['q'])
          || $priceMin !== null || $priceMax !== null || !empty($_GET['in_stock']);

include __DIR__ . '/includes/header.php';
?>

<div class="products-layout">

    <!-- ===== SIDEBAR LỌC ===== -->
    <aside class="filter-sidebar" id="filterSidebar">
        <form method="get" action="products.php" id="filterForm">
            <?php if ($sort): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>

            <!-- Header -->
            <div class="filter-sidebar-header">
                <span><i class="bi bi-sliders"></i> Bộ lọc</span>
                <?php if ($hasFilter): ?>
                    <a href="products.php<?= $sort ? '?sort='.htmlspecialchars($sort) : '' ?>" class="filter-clear-all">
                        <i class="bi bi-x-circle"></i> Xóa tất cả
                    </a>
                <?php endif; ?>
            </div>

            <!-- Tìm kiếm -->
            <div class="filter-section" style="padding: 0 1.1rem 1rem;">
                <label class="filter-label" style="padding-left: 0;"><i class="bi bi-search"></i> Tìm kiếm</label>
                <input type="text" name="q" class="filter-search-input"
                       placeholder="Tên hoặc ID sản phẩm…"
                       value="<?= htmlspecialchars($searchTerm) ?>"
                       onkeypress="if(event.key === 'Enter'){ this.form.submit(); }">
            </div>

            <!-- Danh mục -->
            <div class="filter-section">
                <label class="filter-label"><i class="bi bi-grid-3x3-gap"></i> Danh mục</label>
                <?php
                $selectedCatName = 'Tất cả';
                if (!empty($_GET['category'])) {
                    foreach ($categories as $cat) {
                        if ((int)$cat['id'] === (int)$_GET['category']) {
                            $selectedCatName = $cat['name'];
                            break;
                        }
                    }
                }
                ?>
                <div class="filter-dropdown-select <?= !empty($_GET['category']) ? 'has-value' : '' ?>" id="dropdown-category">
                    <button type="button" class="filter-select-btn">
                        <span><?= htmlspecialchars($selectedCatName) ?></span>
                        <i class="bi bi-chevron-down select-chevron"></i>
                    </button>
                    <div class="filter-dropdown-menu">
                        <div class="filter-options">
                            <label class="filter-option <?= empty($_GET['category']) ? 'checked' : '' ?>">
                                <input type="radio" name="category" value="" <?= empty($_GET['category']) ? 'checked' : '' ?>>
                                <span class="filter-radio-dot"></span> Tất cả
                            </label>
                            <?php foreach ($categories as $cat):
                                if (in_array((int)$cat['id'], [6,7])) continue;
                                $isActive = isset($_GET['category']) && (int)$_GET['category'] === (int)$cat['id'];
                            ?>
                                <label class="filter-option <?= $isActive ? 'checked' : '' ?>">
                                    <input type="radio" name="category" value="<?= $cat['id'] ?>" <?= $isActive ? 'checked' : '' ?>>
                                    <span class="filter-radio-dot"></span> <?= htmlspecialchars($cat['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mùa vụ -->
            <?php if (!empty($seasons)): ?>
            <div class="filter-section">
                <label class="filter-label"><i class="bi bi-cloud-sun"></i> Mùa vụ</label>
                <?php
                $selectedSeasonName = 'Tất cả mùa';
                if (!empty($_GET['season'])) {
                    $selectedSeasonName = $_GET['season'];
                }
                ?>
                <div class="filter-dropdown-select <?= !empty($_GET['season']) ? 'has-value' : '' ?>" id="dropdown-season">
                    <button type="button" class="filter-select-btn">
                        <span><?= htmlspecialchars($selectedSeasonName) ?></span>
                        <i class="bi bi-chevron-down select-chevron"></i>
                    </button>
                    <div class="filter-dropdown-menu">
                        <div class="filter-options">
                            <label class="filter-option <?= empty($_GET['season']) ? 'checked' : '' ?>">
                                <input type="radio" name="season" value="" <?= empty($_GET['season']) ? 'checked' : '' ?>>
                                <span class="filter-radio-dot"></span> Tất cả mùa
                            </label>
                            <?php foreach ($seasons as $s):
                                $isActive = isset($_GET['season']) && $_GET['season'] === $s;
                            ?>
                                <label class="filter-option <?= $isActive ? 'checked' : '' ?>">
                                    <input type="radio" name="season" value="<?= htmlspecialchars($s) ?>" <?= $isActive ? 'checked' : '' ?>>
                                    <span class="filter-radio-dot"></span> <?= htmlspecialchars($s) ?>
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
                           <?= !empty($_GET['in_stock']) ? 'checked' : '' ?>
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
                    <?php if ($searchTerm): ?>
                        Kết quả: "<strong><?= htmlspecialchars($searchTerm) ?></strong>"
                    <?php else: ?>
                        Danh sách sản phẩm
                    <?php endif; ?>
                    <span class="products-count"><?= $totalProducts ?> sp</span>
                </h5>

                <!-- Active filter tags -->
                <?php if ($hasFilter): ?>
                <div class="filter-tags mt-1">
                    <?php
                    $catMap = array_column($categories, 'name', 'id');
                    if (!empty($_GET['category']) && isset($catMap[$_GET['category']])): ?>
                        <span class="filter-tag">
                            <?= htmlspecialchars($catMap[$_GET['category']]) ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['category'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($_GET['season'])): ?>
                        <span class="filter-tag"><i class="bi bi-cloud-sun"></i> <?= htmlspecialchars($_GET['season']) ?>
                            <a href="?<?= http_build_query(array_merge($_GET,['season'=>'','page'=>1])) ?>"><i class="bi bi-x"></i></a>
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
                    <?php if (!empty($_GET['in_stock'])): ?>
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
                    $mkSort = function($s) use ($qsP) { $qsP['sort']=$s; $qsP['page']=1; return 'products.php?'.http_build_query($qsP); };
                    ?>
                    <li><a class="dropdown-item <?= $sort===''?'active fw-bold':'' ?>" href="<?= $mkSort('') ?>">Mới nhất</a></li>
                    <li><a class="dropdown-item <?= $sort==='bestselling'?'active fw-bold':'' ?>" href="<?= $mkSort('bestselling') ?>">Bán chạy nhất</a></li>
                    <li><a class="dropdown-item <?= $sort==='toprated'?'active fw-bold':'' ?>" href="<?= $mkSort('toprated') ?>">Đánh giá cao</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item <?= $sort==='price_asc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_asc') ?>">Giá: Thấp → Cao</a></li>
                    <li><a class="dropdown-item <?= $sort==='price_desc'?'active fw-bold':'' ?>" href="<?= $mkSort('price_desc') ?>">Giá: Cao → Thấp</a></li>
                </ul>
            </div>
        </div>

        <!-- Grid 3 cột -->
        <div class="row g-3">
            <?php if (empty($products)): ?>
                <div class="col-12">
                    <div class="products-empty">
                        <div class="products-empty-icon"><i class="bi bi-search"></i></div>
                        <h5>Không tìm thấy sản phẩm phù hợp</h5>
                        <p class="text-muted">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm.</p>
                        <?php if ($hasFilter): ?>
                            <a href="products.php" class="btn-green mt-2"><i class="bi bi-arrow-left"></i> Xem tất cả</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php
                $__aosIdx = 0;
                foreach ($products as $product):
                    $product['stock'] = get_product_effective_stock($product);
                    $__aosDelay = ($__aosIdx % 3) * 100;
                    $__aosIdx++;
                ?>
                <div class="col-sm-6 col-md-4" data-aos="fade-up" data-aos-delay="<?= $__aosDelay ?>">
                    <div class="card product-card h-100 shadow-sm">
                        <a href="<?= BASE_URL ?>product.php?id=<?= (int)$product['id'] ?>" class="text-decoration-none">
                            <?= getMediaHtml($product['image'] ?? '', 'card-img-top', '', '', '', true) ?>
                        </a>
                        <div class="card-body d-flex flex-column">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.6rem;">
                                <div class="tags-scroll-wrap" style="margin:0;padding-left:0;flex:1;min-width:0;">
                                    <span class="category-tag" style="margin-bottom:0;"><?= htmlspecialchars($product['category_name']) ?></span>
                                    <?php $season = $product['season'] ?? 'Quanh năm'; if (mb_strtolower(trim($season),'UTF-8') !== 'quanh năm'): ?>
                                        <span class="category-tag" style="margin-bottom:0;background:#e0f2fe;color:#0284c7"><i class="bi bi-cloud-sun"></i> <?= htmlspecialchars($season) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="category-tag" style="margin-bottom:0;background:#f1f5f9;color:#111827;font-weight:800;flex-shrink:0;margin-left:10px;">ID: <?= (int)$product['id'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <a class="text-decoration-none flex-grow-1" href="<?= BASE_URL ?>product.php?id=<?= (int)$product['id'] ?>">
                                    <h6 class="card-title mb-0 pe-2" style="line-height:1.4;color:var(--text-heading)"><?= htmlspecialchars($product['name']) ?></h6>
                                </a>
                                <?php if ($product['total_reviews'] > 0): ?>
                                    <div class="text-warning d-flex align-items-center flex-shrink-0" style="font-size:.8rem;margin-top:2px;">
                                        <i class="bi bi-star-fill"></i>
                                        <span class="fw-bold mx-1" style="font-size:.85rem;color:var(--text-heading)"><?= round($product['avg_rating'],1) ?></span>
                                        <span class="text-muted" style="font-size:.7rem">(<?= $product['total_reviews'] ?>)</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <?php if (!empty($product['sale_price']) && $product['sale_price'] > 0): ?>
                                        <span class="fw-bold text-danger me-2"><?= number_format($product['sale_price'],0,',','.') ?> đ/<?= htmlspecialchars($product['unit']) ?></span>
                                        <span class="text-muted text-decoration-line-through" style="font-size:.85rem"><?= number_format($product['price'],0,',','.') ?> đ</span>
                                    <?php else: ?>
                                        <span class="fw-bold text-success"><?= number_format($product['price'],0,',','.') ?> đ/<?= htmlspecialchars($product['unit']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:.85rem;">
                                    <?php if ((int)$product['stock'] > 0): ?>
                                        <span class="badge text-bg-warning px-2 py-1" style="font-weight:700;">Còn: <?= (int)$product['stock'] ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary px-2 py-1" style="font-weight:700;">Hết hàng</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (empty($_SESSION['user_id'])): ?>
                                <a class="btn btn-outline-success w-100 mt-auto" href="<?= BASE_URL ?>login.php?redirect=<?= urlencode('product.php?id='.(int)$product['id']) ?>">Đăng nhập để mua</a>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_URL ?>cart.php" class="mt-auto d-flex gap-2">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <?php if ((int)$product['stock'] <= 0): ?>
                                        <button type="button" class="btn btn-secondary flex-grow-1 disabled" style="font-weight:600;">Hết hàng</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn-green flex-grow-1 justify-content-center" style="font-size:0.85rem;padding:0.5rem 0.2rem;" title="Thêm vào giỏ">
                                            <i class="bi bi-cart-plus"></i> Thêm
                                        </button>
                                        <button type="submit" name="buy_now" value="1" class="btn flex-grow-1 justify-content-center"
                                            style="background:linear-gradient(135deg,var(--orange-400),var(--orange-500));color:white;border:none;border-radius:var(--radius-sm);font-weight:600;font-size:0.85rem;padding:0.5rem 0.2rem;box-shadow:0 4px 15px rgba(249,115,22,0.3);"
                                            title="Mua ngay">Mua ngay</button>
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
        <?php if ($totalPages > 1): ?>
        <nav class="mt-5 mb-4 w-100">
            <?php
            $qsP2 = $_GET; unset($qsP2['page']);
            $qs2  = http_build_query($qsP2);
            $baseUrl = 'products.php' . ($qs2 ? '?'.$qs2.'&' : '?');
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
                Trang <?= $page ?> / <?= $totalPages ?> &nbsp;|&nbsp; Tổng <?= $totalProducts ?> sản phẩm
            </p>
        </nav>
        <?php endif; ?>

    </div><!-- end .products-main -->
</div><!-- end .products-layout -->

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<style>
/* ── Layout chính ── */
.products-layout {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 1.5rem;
    align-items: start;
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
    background: linear-gradient(135deg, var(--green-500), var(--green-600));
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

/* Label bộ lọc dạng chữ in hoa */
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
    color: var(--primary);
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
    border-color: var(--primary);
    background: var(--green-50);
    color: var(--primary-dark);
}
.filter-dropdown-select.has-value .filter-select-btn {
    background: var(--green-50);
    border-color: var(--primary);
    color: var(--primary-dark);
}
.filter-select-btn .select-chevron {
    font-size: .7rem;
    color: var(--text-muted);
    transition: transform .25s ease;
}
.filter-dropdown-select.open .filter-select-btn .select-chevron {
    transform: rotate(180deg);
    color: var(--primary);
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
    background: var(--green-50);
    color: var(--primary-dark);
}
.filter-dropdown-menu .filter-option.checked {
    background: var(--green-50);
    color: var(--primary-dark);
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
    border-color: var(--primary);
    background: var(--primary);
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
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(34,197,94,.15);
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
    border-color: var(--primary);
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
    border-color: var(--primary);
    color: var(--primary-dark);
    background: var(--green-50);
}
.filter-apply-small-btn {
    width: 100%;
    margin-top: .6rem;
    padding: .45rem;
    background: linear-gradient(135deg, var(--green-500), var(--green-600));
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
    background: var(--primary);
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
    background: var(--green-50); color: var(--primary-dark);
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
.filter-sidebar-toggle:hover { border-color: var(--primary); }
.filter-active-dot {
    width: 7px; height: 7px; background: var(--primary);
    border-radius: 50%; position: absolute; top: 4px; right: 4px;
}

/* Filter tags */
.filter-tags { display: flex; flex-wrap: wrap; gap: .3rem; }
.filter-tag {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .73rem; font-weight: 600;
    background: var(--green-50); color: var(--primary-dark);
    border: 1.5px solid rgba(34,197,94,.25); border-radius: 999px;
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
    width: 72px; height: 72px; background: var(--green-50);
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: var(--primary); margin: 0 auto 1rem;
}

/* Pagination */
.pagination .page-item.active .page-link { background-color: #198754; border-color: #198754; color: #fff; }
.pagination .page-link { color: #198754; }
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
