<?php
/*
 * ============================================================
 * FILE: index.php
 * MỤC ĐÍCH: Trang chủ của website BanHoaQua.
 * LIÊN QUAN:
 *   - Hiển thị: Banner/Carousel (quản lý từ admin/banners.php),
 *     Trust badges, 3 danh sách sản phẩm nổi bật.
 *   - Danh sách sản phẩm: Mới nhất | Bán chạy nhất | Đánh giá tốt nhất.
 *   - Hàm render_product_card() được định nghĩa ở đây, dùng chung toàn trang.
 *   - Sử dụng includes/header.php và includes/footer.php.
 *   - Ảnh/video sản phẩm hiển thị qua hàm getMediaHtml() từ config.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $stmt->fetchAll();

// Fetch products — loại trừ Giỏ quà (3) và Phụ kiện (4, 6) khỏi các section trang chủ
$baseQuery = "SELECT p.*, c.name AS category_name,
        (SELECT COUNT(rating) FROM reviews r WHERE r.product_id = p.id) as total_reviews,
        (SELECT COALESCE(AVG(rating), 0) FROM reviews r WHERE r.product_id = p.id) as avg_rating,
        (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od JOIN orders o ON od.order_id = o.id WHERE od.product_id = p.id AND o.status = 'approved') as total_sold
    FROM products p 
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_deleted = 0 AND p.category_id NOT IN (3, 4, 6)";

$latest_products = $pdo->query("$baseQuery ORDER BY p.created_at DESC LIMIT 4")->fetchAll();
$bestselling_products = $pdo->query("$baseQuery ORDER BY total_sold DESC, p.created_at DESC LIMIT 4")->fetchAll();
$bestreviewed_products = $pdo->query("$baseQuery ORDER BY avg_rating DESC, total_reviews DESC, p.created_at DESC LIMIT 4")->fetchAll();

// Fetch latest blog posts
$latest_posts = $pdo->query("SELECT * FROM posts WHERE status = 'published' ORDER BY created_at DESC LIMIT 3")->fetchAll();

// Fetch active banners
$banners = $pdo->query("SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC, id DESC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ===== HERO BANNER ===== -->
<?php if (!empty($banners)): ?>
<div id="promoCarousel" class="carousel carousel-fade hero-carousel mb-5" data-bs-ride="carousel" data-bs-interval="5000" data-bs-wrap="true">

    <div class="carousel-inner">
        <?php foreach ($banners as $i => $b):
            $is_orange = ($b['style_type'] === 'orange');
            $icon      = $is_orange ? 'bi-gift'   : 'bi-stars';
            $btn_icon  = $is_orange ? 'bi-gift'   : 'bi-bag2';
            $grad1     = $is_orange ? '#7c2d12,#c2410c,#ea580c' : '#064e3b,#065f46,#047857';
            $accent1   = $is_orange ? '#fbbf24' : '#4ade80';
            $accent2   = $is_orange ? '#f97316' : '#fbbf24';
            $glow      = $is_orange ? 'rgba(249,115,22,.55)' : 'rgba(34,197,94,.55)';
            $btn_bg    = $is_orange ? 'linear-gradient(135deg,#f97316,#ea580c)' : 'linear-gradient(135deg,#22c55e,#15803d)';
            $btn_shadow= $is_orange ? 'rgba(249,115,22,.45)' : 'rgba(34,197,94,.45)';
        ?>
        <div class="carousel-item<?= $i===0?' active':'' ?>" data-accent1="<?= $accent1 ?>" data-accent2="<?= $accent2 ?>">

            <!-- Full-bleed BG image + overlay -->
            <div class="hero-bg" style="background-image:url('<?= htmlspecialchars($b['image']) ?>')"></div>
            <div class="hero-overlay" style="background:linear-gradient(120deg,<?= $grad1 ?>,transparent 65%),linear-gradient(to right,rgba(0,0,0,.55) 0%,rgba(0,0,0,.1) 60%,transparent 100%)"></div>

            <!-- Decorative floating orbs -->
            <div class="hero-orb hero-orb-1" style="background:<?= $glow ?>"></div>
            <div class="hero-orb hero-orb-2" style="background:<?= $is_orange?'rgba(251,191,36,.3)':'rgba(74,222,128,.3)' ?>"></div>

            <div class="container-fluid hero-content">
                <div class="row align-items-center justify-content-between h-100" style="margin:0;">
                    <!-- Left: text (centered in left half, ~1/4 mark) -->
                    <div class="col-lg-6 col-md-6 d-flex flex-column justify-content-center align-items-center text-center hero-text-col">
                        <div style="max-width: 480px; text-align: left; width: 100%;">

                        <?php if ($b['tag_text']): ?>
                        <div class="hero-badge">
                            <i class="bi <?= $icon ?>"></i>
                            <?= htmlspecialchars($b['tag_text']) ?>
                        </div>
                        <?php endif; ?>

                        <h1 class="hero-title">
                            <?= nl2br(htmlspecialchars($b['title_main'])) ?>
                            <span class="hero-highlight" style="background:linear-gradient(90deg,<?= $accent1 ?>,<?= $accent2 ?>);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">
                                <?= htmlspecialchars($b['title_highlight']) ?>
                            </span>
                        </h1>

                        <?php if ($b['description']): ?>
                        <p class="hero-desc"><?= nl2br(htmlspecialchars($b['description'])) ?></p>
                        <?php endif; ?>

                        <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 1.2rem;">
                            <?php if ($b['btn_text']): ?>
                            <div class="hero-actions" style="margin-bottom: 0;">
                                <a href="<?= htmlspecialchars($b['btn_link'] ?: '#') ?>" class="hero-btn-primary" style="background:<?= $btn_bg ?>;box-shadow:0 8px 30px <?= $btn_shadow ?>">
                                    <i class="bi <?= $btn_icon ?>"></i>
                                    <?= htmlspecialchars($b['btn_text']) ?>
                                    <i class="bi bi-arrow-right hero-btn-arrow"></i>
                                </a>
                            </div>
                            <?php endif; ?>

                            <!-- Trust mini-badges -->
                            <div class="hero-trust">
                                <span><i class="bi bi-shield-check"></i> Chính hãng</span>
                                <span><i class="bi bi-truck"></i> Giao nhanh</span>
                                <span><i class="bi bi-arrow-return-left"></i> Đổi trả dễ</span>
                            </div>
                        </div>
                        </div>
                    </div>

                    <!-- Right: image (centered in right half, ~3/4 mark) -->
                    <div class="col-lg-6 col-md-6 d-none d-md-flex justify-content-center align-items-center hero-img-col">
                        <div class="hero-img-card">
                            <img src="<?= htmlspecialchars($b['image']) ?>" alt="<?= htmlspecialchars($b['title_main']) ?>" class="hero-img">
                            <!-- Floating info chip -->
                            <div class="hero-img-chip" style="border-left:3px solid <?= $accent1 ?>">
                                <span class="hero-chip-label">🌿 Tươi ngon mỗi ngày</span>
                                <span class="hero-chip-sub">Nhập khẩu trực tiếp</span>
                            </div>
                            <!-- Discount badge -->
                            <div class="hero-discount-badge" style="background:<?= $btn_bg ?>">
                                <span class="hero-discount-pct">-30%</span>
                                <span class="hero-discount-label">Ưu đãi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Custom prev/next arrows -->
    <?php if (count($banners) > 1): ?>
    <button class="hero-ctrl hero-ctrl-prev" type="button" data-bs-target="#promoCarousel" data-bs-slide="prev">
        <i class="bi bi-chevron-left"></i>
    </button>
    <button class="hero-ctrl hero-ctrl-next" type="button" data-bs-target="#promoCarousel" data-bs-slide="next">
        <i class="bi bi-chevron-right"></i>
    </button>
    <?php endif; ?>

    <!-- Custom dot indicators -->
    <div class="hero-dots">
        <?php foreach ($banners as $i => $b): ?>
        <button class="hero-dot<?= $i===0?' active':'' ?>" data-bs-target="#promoCarousel" data-bs-slide-to="<?= $i ?>" aria-label="Slide <?= $i+1 ?>"></button>
        <?php endforeach; ?>
    </div>

    <!-- Progress bar -->
    <div class="hero-progress"><div class="hero-progress-bar" id="heroProgressBar"></div></div>

</div>
<?php endif; ?>


<!-- ===== TRUST BADGES ===== -->
<div class="trust-strip mb-5">
    <div class="trust-item" data-aos="fade-up" data-aos-delay="0"><i class="bi bi-truck"></i><span>Giao hàng nhanh</span></div>
    <div class="trust-item" data-aos="fade-up" data-aos-delay="100"><i class="bi bi-patch-check"></i><span>Hàng chính hãng</span></div>
    <div class="trust-item" data-aos="fade-up" data-aos-delay="200"><i class="bi bi-arrow-return-left"></i><span>Đổi trả dễ dàng</span></div>
    <div class="trust-item" data-aos="fade-up" data-aos-delay="300"><i class="bi bi-headset"></i><span>Hỗ trợ 24/7</span></div>
</div>

<!-- ===== MAIN CONTENT: PRODUCTS ===== -->
<div class="row g-4">

    <!-- Products grid -->
    <div class="col-md-12">
        <?php 
        // Helper function to render a product card
        if (!function_exists('render_product_card')) {
            function render_product_card($product) {
                $product['stock'] = get_product_effective_stock($product);
                ?>
                <?php
                    // Biến đếm tĩnh để tạo staggered AOS delay (reset mỗi 4 card)
                    static $__aosCardIdx = 0;
                    $__aosDelay = ($__aosCardIdx % 4) * 100;
                    $__aosCardIdx++;
                ?>
                <div class="col-sm-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?php echo $__aosDelay; ?>">


                    <div class="card product-card h-100">
                        <div class="card-img-wrap">
                            <a href="<?php echo BASE_URL; ?>product.php?id=<?php echo (int)$product['id']; ?>">
                                <?= getMediaHtml($product['image'] ?? '', '', '', '', '', true) ?>
                            </a>
                            <?php if (!empty($product['sale_price']) && $product['sale_price'] > 0): ?>
                                <div class="sale-badge">SALE</div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.6rem;">
                                <div class="tags-scroll-wrap" style="margin-bottom: 0; margin-left: 0; padding-left: 0; margin-right: 0; flex: 1; min-width: 0;">
                                    <span class="category-tag" style="margin-bottom: 0;"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                    <?php $season = $product['season'] ?? 'Quanh năm'; if (mb_strtolower(trim($season), 'UTF-8') !== 'quanh năm'): ?>
                                    <span class="category-tag" style="margin-bottom: 0; background:#e0f2fe;color:#0284c7"><i class="bi bi-cloud-sun"></i> <?php echo htmlspecialchars($season); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="category-tag" style="margin-bottom: 0; background:#f1f5f9; color:#111827; font-weight:800; flex-shrink: 0; margin-left: 10px;">ID: <?php echo (int)$product['id']; ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <a class="text-decoration-none flex-grow-1" href="<?php echo BASE_URL; ?>product.php?id=<?php echo (int)$product['id']; ?>">
                                    <h6 class="card-title mb-0 pe-2" style="line-height:1.4"><?php echo htmlspecialchars($product['name']); ?></h6>
                                </a>
                                <?php if ($product['total_reviews'] > 0): ?>
                                    <div class="text-warning d-flex align-items-center flex-shrink-0" style="font-size: .8rem; margin-top: 2px;">
                                        <i class="bi bi-star-fill"></i>
                                        <span class="fw-bold mx-1" style="color: var(--text-heading); font-size:.85rem"><?php echo round($product['avg_rating'], 1); ?></span>
                                        <span class="text-muted" style="font-size:.7rem">(<?php echo $product['total_reviews']; ?>)</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <?php if (!empty($product['sale_price']) && $product['sale_price'] > 0): ?>
                                        <span class="price-main">
                                            <?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ/<?php echo htmlspecialchars($product['unit']); ?>
                                        </span>
                                        <span class="price-original">
                                            <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                                        </span>
                                    <?php else: ?>
                                        <span class="price-normal">
                                            <?php echo number_format($product['price'], 0, ',', '.'); ?>đ/<?php echo htmlspecialchars($product['unit']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: .75rem;">
                                    <?php if ((int)$product['stock'] > 0): ?>
                                        <span class="badge-stock-in px-2 py-1"><i class="bi bi-check-circle-fill"></i> Còn hàng</span>
                                    <?php else: ?>
                                        <span class="badge-stock-out px-2 py-1"><i class="bi bi-x-circle"></i> Hết hàng</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (empty($_SESSION['user_id'])): ?>
                                <a class="btn btn-outline-success w-100 mt-auto rounded-3"
                                   href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode('product.php?id=' . (int)$product['id']); ?>">
                                    <i class="bi bi-person"></i> Đăng nhập để mua
                                </a>
                            <?php else: ?>
                                <form method="post" action="<?php echo BASE_URL; ?>cart.php" class="mt-auto d-flex gap-2">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <?php if ((int)$product['stock'] <= 0): ?>
                                        <button type="button" class="btn btn-secondary w-100 disabled" style="font-weight: 600;">Hết hàng</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn-green flex-grow-1 justify-content-center" style="font-size:0.85rem; padding:0.5rem 0.2rem;" title="Thêm vào giỏ">
                                            <i class="bi bi-cart-plus"></i> Thêm
                                        </button>
                                        <button type="submit" name="buy_now" value="1" class="btn flex-grow-1 justify-content-center" style="background: linear-gradient(135deg, var(--orange-400), var(--orange-500)); color: white; border: none; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.85rem; padding: 0.5rem 0.2rem; box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);" title="Mua ngay">
                                            Mua ngay
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
            }
        }
        ?>

        <!-- Sản phẩm mới nhất -->
        <div class="d-flex justify-content-between align-items-center mb-3" data-aos="fade-up">
            <h2 class="section-title mb-0">Sản phẩm mới nhất</h2>
            <a href="<?php echo BASE_URL; ?>products.php" class="btn-view-all">
                Xem tất cả <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3 mb-5">
            <?php if (empty($latest_products)): ?>
                <div class="col-12">
                    <div class="alert alert-info rounded-3">Chưa có sản phẩm nào.</div>
                </div>
            <?php else: ?>
                <?php foreach ($latest_products as $product): ?>
                    <?php render_product_card($product); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Sản phẩm nhiều lượt mua nhất -->
        <div class="d-flex justify-content-between align-items-center mb-3" data-aos="fade-up">
            <h2 class="section-title mb-0">Sản phẩm nhiều lượt mua nhất</h2>
            <a href="<?php echo BASE_URL; ?>products.php?sort=bestselling" class="btn-view-all">
                Xem tất cả <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3 mb-5">
            <?php if (empty($bestselling_products)): ?>
                <div class="col-12">
                    <div class="alert alert-info rounded-3">Chưa có sản phẩm nào.</div>
                </div>
            <?php else: ?>
                <?php foreach ($bestselling_products as $product): ?>
                    <?php render_product_card($product); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Sản phẩm có nhiều đánh giá tốt nhất -->
        <div class="d-flex justify-content-between align-items-center mb-3" data-aos="fade-up">
            <h2 class="section-title mb-0">Sản phẩm có nhiều đánh giá tốt nhất</h2>
            <a href="<?php echo BASE_URL; ?>products.php?sort=toprated" class="btn-view-all">
                Xem tất cả <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3 mb-4">
            <?php if (empty($bestreviewed_products)): ?>
                <div class="col-12">
                    <div class="alert alert-info rounded-3">Chưa có sản phẩm nào.</div>
                </div>
            <?php else: ?>
                <?php foreach ($bestreviewed_products as $product): ?>
                    <?php render_product_card($product); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Promo Banners (Tất cả sản phẩm) -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-5" data-aos="fade-up">
            <h2 class="section-title mb-0">Danh mục</h2>
        </div>
        <div class="row g-4 mb-5">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                <div class="promo-card">
                    <div class="promo-img-wrap">
                        <img src="<?php echo BASE_URL; ?>picture/danh%20muc/1.avif" alt="Tất cả sản phẩm">
                        <div class="promo-badge">HOT</div>
                    </div>
                    <div class="promo-body">
                        <h4 class="promo-title">Tất Cả Sản Phẩm Trái Cây</h4>
                        <p class="promo-desc">Khám phá hàng trăm loại trái cây nội địa và nhập khẩu tươi ngon nhất. Đảm bảo nguồn gốc, chuẩn VietGAP, an toàn cho sức khỏe gia đình bạn.</p>
                        <a href="<?php echo BASE_URL; ?>products.php" class="btn btn-promo">Xem tất cả <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="150">
                <div class="promo-card">
                    <div class="promo-img-wrap">
                        <img src="<?php echo BASE_URL; ?>picture/danh%20muc/2.jpg" alt="Quà tặng trái cây">
                        <div class="promo-badge promo-badge-alt">MỚI</div>
                    </div>
                    <div class="promo-body">
                        <h4 class="promo-title">Quà Tặng Trái Cây</h4>
                        <p class="promo-desc">Các loại lẵng tre, nơ trang trí, khay gỗ và dụng cụ gọt trái cây tiện lợi, giúp món quà của bạn thêm phần tinh tế và hoàn hảo.</p>
                        <a href="<?php echo BASE_URL; ?>accessories.php" class="btn btn-promo btn-promo-alt">Xem quà tặng trái cây <i class="bi bi-gift ms-1"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="promo-card">
                    <div class="promo-img-wrap">
                        <img src="<?php echo BASE_URL; ?>picture/danh%20muc/3.png" alt="Phụ kiện hoa quả">
                        <div class="promo-badge" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); box-shadow: 0 4px 12px rgba(14, 165, 233, 0.4);">PHỤ KIỆN</div>
                    </div>
                    <div class="promo-body">
                        <h4 class="promo-title">Phụ Kiện</h4>
                        <p class="promo-desc">Khám phá bộ sưu tập phụ kiện đa dạng: dao gọt, thớt, hộp đựng trái cây, túi bảo quản và nhiều dụng cụ tiện ích khác cho nhà bếp của bạn.</p>
                        <a href="<?php echo BASE_URL; ?>phu-kien.php" class="btn btn-promo" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); box-shadow: 0 4px 15px rgba(14, 165, 233, 0.35);">Xem phụ kiện <i class="bi bi-tools ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tin tức mới nhất -->
        <?php if (!empty($latest_posts)): ?>
        <div class="d-flex justify-content-between align-items-center mb-3 mt-5">
            <h2 class="section-title mb-0">Tin tức & Kiến thức</h2>
            <a href="<?php echo BASE_URL; ?>blog.php" class="btn-view-all">
                Xem tất cả blog <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3 mb-5">
            <?php foreach ($latest_posts as $post): ?>
                <div class="col-md-4">
                    <div class="card h-100" style="border-radius:12px; overflow:hidden; border:1px solid var(--border); background: var(--bg-card); transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-md)';" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='var(--shadow-sm)';">
                        <a href="<?php echo BASE_URL; ?>post.php?slug=<?php echo $post['slug']; ?>">
                            <?php if ($post['image']): ?>
                                <img src="<?php echo BASE_URL; ?>assets/images/posts/<?php echo htmlspecialchars($post['image']); ?>" style="width:100%; aspect-ratio: 16/9; object-fit:cover;">
                            <?php else: ?>
                                <div style="width:100%; aspect-ratio: 16/9; background:var(--green-50); display:flex; align-items:center; justify-content:center; color:var(--text-muted)">
                                    <i class="bi bi-image fs-1"></i>
                                </div>
                            <?php endif; ?>
                        </a>
                        <div class="card-body d-flex flex-column">
                            <a href="<?php echo BASE_URL; ?>post.php?slug=<?php echo $post['slug']; ?>" class="text-decoration-none" style="color: var(--text-heading);">
                                <h5 class="card-title" style="font-weight:700; font-size:1.05rem; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; line-height:1.4; margin-bottom:0.75rem; color: var(--text-heading);"><?php echo htmlspecialchars($post['title']); ?></h5>
                            </a>
                            <p class="text-muted" style="font-size:0.85rem; margin-bottom:1rem; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; flex-grow:1;">
                                <?php echo htmlspecialchars(strip_tags(mb_substr($post['content'], 0, 150))); ?>...
                            </p>
                            <div style="font-size:0.8rem; color:#94a3b8; border-top:1px solid #f1f5f9; padding-top:0.75rem;">
                                <i class="bi bi-calendar3"></i> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ===== INLINE STYLES FOR THIS PAGE ===== -->
<style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap');

    /* ======================================================
       HERO CAROUSEL — Premium, smooth, no-glitch
    ====================================================== */
    .hero-carousel { border-radius: 24px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.22); position: relative; }

    /* --- Slide container: fixed height, fade crossfade --- */
    .hero-carousel .carousel-item {
        height: 540px;
        position: relative;
        /* Bootstrap carousel-fade handles opacity — we just set height */
    }
    @media (max-width: 768px) { .hero-carousel .carousel-item { height: 420px; } }

    /* Override Bootstrap fade speed for smoother crossfade */
    .hero-carousel.carousel-fade .carousel-item { transition: opacity 0.7s ease; }

    /* --- Full-bleed background image (no scale trick — it caused the jump) --- */
    .hero-bg {
        position: absolute; inset: 0;
        background-size: cover;
        background-position: center;
        /* Subtle parallax: shift slightly as slide fades in */
        transition: transform 0.7s ease;
        filter: brightness(.72);
    }

    /* --- Gradient overlay --- */
    .hero-overlay { position: absolute; inset: 0; pointer-events: none; }

    /* --- Floating orbs --- */
    .hero-orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: .4; pointer-events: none; }
    .hero-orb-1 { width: 340px; height: 340px; top: -80px; left: -60px; }
    .hero-orb-2 { width: 260px; height: 260px; bottom: -60px; right: 80px; }

    /* --- Content wrapper (full-width, uses container-fluid) --- */
    .hero-content {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: flex;
        align-items: center;
        padding: 0;
    }
    .hero-content > .row { width: 100%; height: 100%; }

    /* Text column: center horizontally */
    .hero-text-col {
        padding: 0 1.5rem;
    }

    /* Image column: center horizontally */
    .hero-img-col {
        padding: 0 1.5rem;
    }
    @media (max-width: 768px) {
        .hero-text-col, .hero-img-col { padding: 0 1.25rem; }
    }

    /* ============================================================
       TEXT ANIMATIONS — CSS transition triggered by .active class.
       No JS re-trigger needed → zero glitch.
    ============================================================ */
    .hero-badge, .hero-title, .hero-highlight,
    .hero-desc, .hero-actions, .hero-trust, .hero-img-card {
        opacity: 0;
        transform: translateY(20px);
        transition: opacity 0.55s ease, transform 0.55s ease;
    }
    .hero-img-card { transform: translateX(28px); }

    /* When slide is active: items fade in with staggered delays */
    .carousel-item.active .hero-badge    { opacity:1; transform:none; transition-delay: 0.05s; }
    .carousel-item.active .hero-title    { opacity:1; transform:none; transition-delay: 0.15s; }
    .carousel-item.active .hero-highlight{ opacity:1; transform:none; transition-delay: 0.22s; }
    .carousel-item.active .hero-desc     { opacity:1; transform:none; transition-delay: 0.30s; }
    .carousel-item.active .hero-actions  { opacity:1; transform:none; transition-delay: 0.38s; }
    .carousel-item.active .hero-trust    { opacity:1; transform:none; transition-delay: 0.46s; }
    .carousel-item.active .hero-img-card { opacity:1; transform:none; transition-delay: 0.18s; }

    /* --- Badge / tag pill --- */
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .1em;
        text-transform: uppercase;
        background: rgba(255,255,255,.18);
        color: rgba(255,255,255,.95);
        border: 1px solid rgba(255,255,255,.3);
        border-radius: 999px;
        padding: .32rem 1rem;
        backdrop-filter: blur(10px);
        margin-bottom: 1.1rem;
    }

    /* --- Main title --- */
    .hero-title {
        font-family: 'Playfair Display', serif;
        font-size: clamp(2rem, 3.8vw, 3.2rem);
        font-weight: 700;
        line-height: 1.4;
        letter-spacing: .01em;
        color: #fff;
        margin-bottom: .8rem;
        text-shadow: 0 2px 20px rgba(0,0,0,.3);
    }
    .hero-highlight {
        display: block;
        font-size: clamp(2.4rem, 4.5vw, 4.2rem);
        font-weight: 800;
        line-height: 1.35;
        margin-top: 0.2rem;
        margin-bottom: 1.2rem;
        letter-spacing: 0;
    }

    /* --- Description --- */
    .hero-desc {
        font-size: 1.05rem;
        font-weight: 300;
        color: rgba(255,255,255,.95);
        line-height: 1.75;
        margin-bottom: 2rem;
        max-width: 480px;
        text-shadow: 0 1px 12px rgba(0,0,0,.4);
        letter-spacing: .01em;
    }

    /* --- Actions row --- */
    .hero-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 1.4rem;
    }

    /* --- Primary CTA button --- */
    .hero-btn-primary {
        display: inline-flex; align-items: center; gap: .5rem;
        color: #fff; font-weight: 800; font-size: .95rem;
        padding: .72rem 1.8rem; border-radius: 999px;
        text-decoration: none;
        transition: transform .25s, box-shadow .25s, filter .25s;
        position: relative; overflow: hidden; letter-spacing: .01em;
    }
    .hero-btn-primary::before {
        content: ''; position: absolute; inset: 0;
        background: rgba(255,255,255,.18); opacity: 0; transition: opacity .25s;
    }
    .hero-btn-primary:hover { transform: translateY(-3px) scale(1.03); color: #fff; filter: brightness(1.1); }
    .hero-btn-primary:hover::before { opacity: 1; }
    .hero-btn-arrow { transition: transform .25s; font-size: .8rem; }
    .hero-btn-primary:hover .hero-btn-arrow { transform: translateX(5px); }

    /* --- Ghost button --- */
    .hero-btn-ghost {
        display: inline-flex; align-items: center; gap: .35rem;
        color: rgba(255,255,255,.88); font-size: .88rem; font-weight: 600;
        text-decoration: none;
        border-bottom: 2px solid rgba(255,255,255,.35); padding-bottom: 2px;
        transition: color .2s, border-color .2s, gap .2s;
    }
    .hero-btn-ghost:hover { color: #fff; border-color: #fff; gap: .6rem; }

    /* --- Trust mini-badges --- */
    .hero-trust { display: flex; gap: .65rem; flex-wrap: wrap; }
    .hero-trust span {
        display: inline-flex; align-items: center; gap: .3rem;
        font-size: .75rem; font-weight: 600; color: rgba(255,255,255,.75);
        background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2);
        border-radius: 999px; padding: .22rem .75rem; backdrop-filter: blur(6px);
    }
    .hero-trust span i { font-size: .8rem; color: rgba(255,255,255,.9); }

    /* --- Right image card: taller + flush right --- */
    .hero-img-card { position: relative; width: 100%; max-width: 480px; }
    .hero-img {
        width: 100%;
        height: 480px;
        object-fit: cover;
        border-radius: 20px;   /* rounded corners on all sides */
        box-shadow: 0 16px 50px rgba(0,0,0,.35), 0 0 0 3px rgba(255,255,255,.1);
        display: block;
    }
    @media (max-width: 992px) { .hero-img { height: 320px; border-radius: 16px; } }

    /* --- Floating chip (inside card, no negative bottom) --- */
    .hero-img-chip {
        position: absolute; bottom: 16px; left: 20px;
        background: rgba(255,255,255,.96); backdrop-filter: blur(14px);
        border-radius: 14px; padding: .65rem 1.1rem;
        box-shadow: 0 8px 32px rgba(0,0,0,.18);
        display: flex; flex-direction: column; gap: .1rem; min-width: 170px;
    }
    .hero-chip-label { font-size: .82rem; font-weight: 700; color: #111827; }
    .hero-chip-sub   { font-size: .72rem; color: #6b7280; font-weight: 500; }

    /* --- Discount badge --- */
    .hero-discount-badge {
        position: absolute; top: 14px; right: 14px;
        border-radius: 50%; width: 68px; height: 68px;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        box-shadow: 0 6px 20px rgba(0,0,0,.25); border: 3px solid rgba(255,255,255,.9);
    }
    .hero-discount-pct   { font-size: 1.1rem; font-weight: 900; color: #fff; line-height: 1; }
    .hero-discount-label { font-size: .58rem; font-weight: 700; color: rgba(255,255,255,.9); text-transform: uppercase; letter-spacing: .05em; }

    /* --- Nav arrows — cleaner, solid circle style --- */
    .hero-ctrl {
        position: absolute; top: 50%; transform: translateY(-50%);
        z-index: 20;
        display: flex; align-items: center; justify-content: center;
        width: 46px; height: 46px; padding: 0;
        background: rgba(0,0,0,.38);
        backdrop-filter: blur(12px);
        border: 1.5px solid rgba(255,255,255,.25);
        border-radius: 50%;
        color: #fff;
        cursor: pointer;
        transition: background .22s, border-color .22s, transform .22s;
    }
    .hero-ctrl i { font-size: 1.2rem; }
    .hero-ctrl:hover {
        background: rgba(0,0,0,.62);
        border-color: rgba(255,255,255,.55);
        transform: translateY(-50%) scale(1.05);
    }
    .hero-ctrl-prev { left: 1.1rem; }
    .hero-ctrl-next { right: 1.1rem; }
    @media (max-width: 576px) {
        .hero-ctrl-prev { left: .5rem; }
        .hero-ctrl-next { right: .5rem; }
    }

    /* --- Custom dot indicators --- */
    .hero-dots {
        position: absolute; bottom: 1.1rem; left: 50%; transform: translateX(-50%);
        z-index: 20; display: flex; gap: .45rem; align-items: center;
    }
    .hero-dot {
        width: 8px; height: 8px; border-radius: 999px;
        background: rgba(255,255,255,.4); border: 2px solid rgba(255,255,255,.6);
        cursor: pointer; transition: width .35s ease, background .35s ease, border-color .35s ease;
        padding: 0;
    }
    .hero-dot.active { width: 32px; background: #fff; border-color: #fff; }

    /* --- Progress bar at bottom --- */
    .hero-progress {
        position: absolute; bottom: 0; left: 0; right: 0;
        height: 3px; background: rgba(255,255,255,.18); z-index: 20;
    }
    .hero-progress-bar {
        height: 100%; width: 0%;
        background: rgba(255,255,255,.8);
        transition: width 0.15s linear;
    }

    /* ---- Trust strip ---- */
    .trust-strip {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: .75rem;
    }
    .trust-item {
        display: flex;
        align-items: center;
        gap: .55rem;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: .7rem 1.4rem;
        font-size: .88rem;
        font-weight: 600;
        color: var(--text-body);
        box-shadow: var(--shadow-sm);
        flex: 1 1 160px;
        max-width: 210px;
        justify-content: center;
    }
    .trust-item i {
        font-size: 1.25rem;
        background: linear-gradient(135deg, #22c55e, #f97316);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* ---- Sale badge on card ---- */
    .sale-badge {
        position: absolute;
        top: .65rem;
        left: .65rem;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: #fff;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .06em;
        padding: .22rem .6rem;
        border-radius: 999px;
        box-shadow: 0 2px 8px rgba(239,68,68,.35);
    }

    /* ---- Promo Cards ---- */
    .promo-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: var(--shadow-sm);
        transition: transform 0.3s, box-shadow 0.3s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .promo-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--shadow-md);
    }
    .promo-img-wrap {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        overflow: hidden;
        background: var(--green-50);
    }
    .promo-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }
    .promo-card:hover .promo-img-wrap img {
        transform: scale(1.06);
    }
    .promo-badge {
        position: absolute;
        top: 1rem;
        left: 1rem;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: #fff;
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        font-weight: 800;
        font-size: 0.8rem;
        letter-spacing: 1px;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        z-index: 2;
    }
    .promo-badge-alt {
        background: linear-gradient(135deg, var(--orange-400), var(--orange-500));
        box-shadow: 0 4px 12px rgba(249, 115, 22, 0.4);
    }
    .promo-body {
        padding: 2rem 1.5rem;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        text-align: center;
        align-items: center;
        position: relative;
    }
    .promo-body::before {
        content: '';
        position: absolute;
        top: -20px;
        left: 50%;
        transform: translateX(-50%);
        border-width: 10px;
        border-style: solid;
        border-color: transparent transparent var(--bg-card) transparent;
        z-index: 2;
    }
    .promo-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--text-heading);
        margin-bottom: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .promo-desc {
        color: var(--text-muted);
        font-size: 0.95rem;
        line-height: 1.6;
        margin-bottom: 1.8rem;
        flex-grow: 1;
        max-width: 90%;
    }
    .btn-promo {
        background: linear-gradient(135deg, var(--green-500), var(--green-600));
        color: #fff !important;
        font-weight: 700;
        padding: 0.75rem 2.2rem;
        border-radius: 999px;
        border: none;
        transition: all 0.3s;
        text-transform: uppercase;
        font-size: 0.9rem;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 15px rgba(34, 197, 94, 0.35);
    }
    .btn-promo:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(34, 197, 94, 0.45);
    }
    .btn-promo-alt {
        background: linear-gradient(135deg, var(--orange-400), var(--orange-500));
        box-shadow: 0 4px 15px rgba(249, 115, 22, 0.35);
    }
    .btn-promo-alt:hover {
        box-shadow: 0 6px 20px rgba(249, 115, 22, 0.45);
    }
</style>

<?php
include __DIR__ . '/includes/footer.php';
?>
<script>
(function () {
    const carousel = document.getElementById('promoCarousel');
    if (!carousel) return;

    // Đảm bảo Carousel luôn tự động chạy
    if (typeof bootstrap !== 'undefined') {
        const bsCarousel = bootstrap.Carousel.getOrCreateInstance(carousel, {
            interval: 5000,
            ride: 'carousel',
            pause: 'hover'
        });
        bsCarousel.cycle();
    }

    const dots    = carousel.querySelectorAll('.hero-dot');
    const bar     = document.getElementById('heroProgressBar');
    const interval = parseInt(carousel.dataset.bsInterval) || 5000;
    let   progress = 0;
    let   raf;

    // ── Sync custom dots ──────────────────────────────────────
    carousel.addEventListener('slide.bs.carousel', function (e) {
        dots.forEach((d, i) => d.classList.toggle('active', i === e.to));
        resetProgress();
    });

    // ── Progress bar animation ────────────────────────────────
    function resetProgress() {
        cancelAnimationFrame(raf);
        if (!bar) return;
        bar.style.transition = 'none';
        bar.style.width = '0%';
        // Restart after a tiny delay so the reset is visible
        setTimeout(startProgress, 60);
    }

    function startProgress() {
        if (!bar) return;
        bar.style.transition = `width ${interval}ms linear`;
        bar.style.width = '100%';
    }

    // Start on load
    startProgress();

    // Pause progress bar when mouse is over carousel
    carousel.addEventListener('mouseenter', () => {
        cancelAnimationFrame(raf);
        if (!bar) return;
        const computed = getComputedStyle(bar).width;
        const total    = getComputedStyle(carousel).width;
        const pct      = (parseFloat(computed) / parseFloat(total)) * 100;
        bar.style.transition = 'none';
        bar.style.width = pct + '%';
    });
    carousel.addEventListener('mouseleave', () => {
        if (!bar) return;
        const computed  = getComputedStyle(bar).width;
        const total     = getComputedStyle(carousel).width;
        const pct       = (parseFloat(computed) / parseFloat(total)) * 100;
        const remaining = interval * (1 - pct / 100);
        bar.style.transition = `width ${remaining}ms linear`;
        bar.style.width = '100%';
    });
})();
</script>
