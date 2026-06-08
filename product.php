<?php
/*
 * ============================================================
 * FILE: product.php
 * MỤC ĐÍCH: Trang chi tiết sản phẩm (xem ảnh/video, mô tả, mua hàng, đánh giá).
 * LIÊN QUAN:
 *   - Tham số GET: ?id=<product_id>
 *   - Hiển thị gallery ảnh/video (bảng products, cột image, gallery, video_url).
 *   - Cho phép add to cart hoặc mua ngay → cart.php (yêu cầu đăng nhập).
 *   - Phần Đánh giá: user đã mua & chưa cho sao → có thể gửi rating (1-5 sao).
 *   - Mọi user đã đăng nhập đều có thể gửi bình luận dạng text.
 *   - Bình luận/đánh giá lưu vào bảng `reviews`, phân trang 5/trang.
 *   - Hiển thị sản phẩm liên quan (cùng danh mục, tối đa 6 sản phẩm).
 *   - Dùng includes/header.php và includes/footer.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'products.php');
    exit;
}

$type = $_GET['type'] ?? 'product';
$table = ($type === 'accessory') ? 'accessories' : 'products';

if ($type === 'accessory') {
    $stmt = $pdo->prepare("SELECT *, 'Quà tặng trái cây' as category_name, 6 as category_id FROM accessories WHERE id = :id");
} else {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name
                           FROM products p
                           JOIN categories c ON p.category_id = c.id
                           WHERE p.id = :id AND p.is_deleted = 0");
}
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php?redirect=' . urlencode('product.php?id=' . $id));
        exit;
    }
    
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : null;
    $comment = trim($_POST['comment']);

    // Kiểm tra xem người dùng đã mua sản phẩm này chưa
    $stmtCheck = $pdo->prepare("SELECT 1 FROM orders o JOIN order_details od ON o.id = od.order_id WHERE o.user_id = ? AND od.product_id = ? AND od.item_type = ? AND o.status = 'approved' LIMIT 1");
    $stmtCheck->execute([$_SESSION['user_id'], $id, $type]);
    $hasBoughtCheck = (bool)$stmtCheck->fetchColumn();

    // Kiểm tra xem người dùng đã đánh giá sao chưa
    $stmtCheckRate = $pdo->prepare("SELECT 1 FROM reviews WHERE user_id = ? AND product_id = ? AND item_type = ? AND rating IS NOT NULL LIMIT 1");
    $stmtCheckRate->execute([$_SESSION['user_id'], $id, $type]);
    $hasRatedCheck = (bool)$stmtCheckRate->fetchColumn();

    if (!$hasBoughtCheck || $hasRatedCheck || $rating < 1 || $rating > 5) {
        $rating = null; // Chỉ người mua hợp lệ chưa có sao mới được gửi đánh giá. Rating thiếu/không hợp lệ sẽ bị bỏ qua.
    }

    if ($comment !== '') {
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, item_type, user_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id, $type, $_SESSION['user_id'], $rating, $comment]);
    }
    header("Location: product.php?id=" . $id . "&success=review");
    exit;
}

// Lấy đánh giá và phân trang
$revPerPage = 5;
$revPage = max(1, (int)($_GET['p'] ?? 1));
$stmtTotalComments = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE product_id = ? AND item_type = ?");
$stmtTotalComments->execute([$id, $type]);
$totalComments = (int)$stmtTotalComments->fetchColumn();
$revTotalPages = max(1, ceil($totalComments / $revPerPage));
$revOffset = ($revPage - 1) * $revPerPage;

$stmtReviews = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.item_type = ? ORDER BY r.created_at DESC LIMIT $revPerPage OFFSET $revOffset");
$stmtReviews->execute([$id, $type]);
$reviews = $stmtReviews->fetchAll();

$hasBought = false;
$hasRated = false;
if (!empty($_SESSION['user_id'])) {
    $stmtCheckBuy = $pdo->prepare("SELECT 1 FROM orders o JOIN order_details od ON o.id = od.order_id WHERE o.user_id = ? AND od.product_id = ? AND od.item_type = ? AND o.status = 'approved' LIMIT 1");
    $stmtCheckBuy->execute([$_SESSION['user_id'], $id, $type]);
    $hasBought = (bool)$stmtCheckBuy->fetchColumn();
    
    $stmtCheckRateUI = $pdo->prepare("SELECT 1 FROM reviews WHERE user_id = ? AND product_id = ? AND item_type = ? AND rating IS NOT NULL LIMIT 1");
    $stmtCheckRateUI->execute([$_SESSION['user_id'], $id, $type]);
    $hasRated = (bool)$stmtCheckRateUI->fetchColumn();
}

if (!$product) {
    header('Location: ' . BASE_URL . 'products.php');
    exit;
}
$product['stock'] = get_product_effective_stock($product);

// Sản phẩm liên quan (cùng danh mục)
$relatedStmt = $pdo->prepare("SELECT p.*,
                              (SELECT COUNT(rating) FROM reviews r WHERE r.product_id = p.id AND r.item_type = :t1) as total_reviews,
                              (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id AND r.item_type = :t2) as avg_rating,
                              (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od JOIN orders o ON od.order_id = o.id WHERE od.product_id = p.id AND od.item_type = :t3 AND o.status = 'approved') as total_sold
                              FROM $table p
                              WHERE " . ($type === 'product' ? "category_id = :cat_id AND is_deleted = 0" : "1=1") . " AND id <> :id
                              ORDER BY created_at DESC
                              LIMIT 6");

$paramsRelated = [':id' => $id, ':t1' => $type, ':t2' => $type, ':t3' => $type];
if ($type === 'product') {
    $paramsRelated[':cat_id'] = $product['category_id'];
}
$relatedStmt->execute($paramsRelated);
$related = $relatedStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?><?= ($type === 'accessory') ? 'accessories.php' : 'products.php?category=' . (int)$product['category_id'] ?>">
                <?php echo htmlspecialchars($product['category_name']); ?>
            </a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card shadow-sm" style="overflow:hidden">
            <?php
            $gallery = json_decode($product['gallery'] ?? '[]', true) ?: [];
            $allImages = [];
            $allImages[] = !empty($product['image']) ? $product['image'] : 'no-image.png';
            if (!empty($product['video_url'])) $allImages[] = $product['video_url'];
            foreach ($gallery as $gImg) {
                if (!empty($gImg)) $allImages[] = $gImg;
            }
            ?>
            <?php if (count($allImages) > 1): ?>
                <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php foreach ($allImages as $i => $img): 
                              $isUrl = preg_match('/^https?:\/\//i', $img);
                              $isYoutube = $isUrl && preg_match('/(youtube\.com|youtu\.be)/i', $img);
                              $is_video = $isYoutube || strtolower(pathinfo(parse_url($img, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'mp4';
                        ?>
                            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                                <?= getMediaHtml($img, 'd-block w-100 img-fluid', 'aspect-ratio: 1/1; object-fit: contain; background: ' . ($is_video ? '#000' : 'var(--green-50)')) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev" style="background:var(--accent);width:36px;height:36px;top:50%;transform:translateY(-50%);border-radius:50%;left:10px;opacity:0.8;box-shadow:0 2px 8px rgba(0,0,0,.2)">
                        <span class="carousel-control-prev-icon" style="width:1.2rem;height:1.2rem;"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next" style="background:var(--accent);width:36px;height:36px;top:50%;transform:translateY(-50%);border-radius:50%;right:10px;opacity:0.8;box-shadow:0 2px 8px rgba(0,0,0,.2)">
                        <span class="carousel-control-next-icon" style="width:1.2rem;height:1.2rem;"></span>
                    </button>
                    <div class="carousel-indicators" style="bottom: 0px; margin-bottom: 0;">
                        <?php foreach ($allImages as $i => $img): ?>
                            <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" style="width:8px;height:8px;border-radius:50%;background-color:var(--accent);border:none"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Thumbnail strip -->
                <div class="d-flex gap-2 p-3" style="background: var(--bg-body); overflow-x:auto;">
                    <?php foreach ($allImages as $i => $img): 
                          $isUrl = preg_match('/^https?:\/\//i', $img);
                          $isYoutube = $isUrl && preg_match('/(youtube\.com|youtu\.be)/i', $img);
                          $is_video = $isYoutube || strtolower(pathinfo(parse_url($img, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'mp4';
                    ?>
                        <div style="min-width: 60px; height: 60px; border-radius: 8px; cursor: pointer; border: 2px solid var(--border); transition: border-color 0.2s; position: relative; overflow: hidden; background: <?= $is_video ? '#000' : 'var(--green-50)' ?>;"
                             onclick="document.querySelector('#productCarousel [data-bs-slide-to=\'<?= $i ?>\']').click();"
                             class="thumb-img" id="thumb-<?= $i ?>">
                            <?= getMediaHtml($img, 'w-100 h-100', 'object-fit: cover; pointer-events: none;', '', '', true) ?>
                            <?php if ($is_video): ?>
                                <div style="position: absolute; top:0; left:0; right:0; bottom:0; display:flex; align-items:center; justify-content:center; background: rgba(0,0,0,0.3); pointer-events: none;">
                                    <i class="bi bi-play-circle-fill text-white fs-4" style="opacity:0.9"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <style>
                    .thumb-img:hover { border-color: var(--accent) !important; opacity:0.8; }
                </style>
            <?php else: 
                  $isUrlSingle = preg_match('/^https?:\/\//i', $allImages[0]);
                  $isYoutubeSingle = $isUrlSingle && preg_match('/(youtube\.com|youtu\.be)/i', $allImages[0]);
                  $is_video_single = $isYoutubeSingle || strtolower(pathinfo(parse_url($allImages[0], PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'mp4';
            ?>
                <?= getMediaHtml($allImages[0], 'w-100 img-fluid', 'aspect-ratio: 1/1; object-fit: contain; background: ' . ($is_video_single ? '#000' : 'var(--green-50)')) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-7">
        <?php if (isset($_GET['success']) && $_GET['success'] === 'review'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Cảm ơn bạn đã gửi đánh giá!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($product['name']); ?></h3>
        
        <?php
        $stmtReviewStats = $pdo->prepare("SELECT COUNT(rating) as total_reviews, AVG(rating) as avg_rating FROM reviews WHERE product_id = ? AND item_type = ? AND rating IS NOT NULL");
        $stmtReviewStats->execute([$id, $type]);
        $reviewStats = $stmtReviewStats->fetch();
        $totalReviews = (int)$reviewStats['total_reviews'];
        $avgRating = round((float)$reviewStats['avg_rating'], 1);
        ?>
        <?php if ($totalReviews > 0): ?>
            <div class="d-flex align-items-center mb-3">
                <div class="text-warning me-2" style="font-size: 1.1rem;">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $avgRating) echo '<i class="bi bi-star-fill"></i>';
                        elseif ($i - 0.5 <= $avgRating) echo '<i class="bi bi-star-half"></i>';
                        else echo '<i class="bi bi-star"></i>';
                    }
                    ?>
                </div>
                <span class="fw-bold me-1"><?php echo $avgRating; ?>/5</span>
                <span class="text-muted" style="font-size: 0.9rem;">(<?php echo $totalReviews; ?> đánh giá)</span>
            </div>
        <?php endif; ?>

        <div class="mb-2">
            <span class="badge text-bg-success"><?php echo htmlspecialchars($product['category_name']); ?></span>
            <?php $season = $product['season'] ?? 'Quanh năm'; if (mb_strtolower(trim($season), 'UTF-8') !== 'quanh năm'): ?>
            <span class="badge text-bg-info">Mùa: <?php echo htmlspecialchars($season); ?></span>
            <?php endif; ?>
            <?php if (!empty($product['months'])): ?>
                <span class="badge" style="background: linear-gradient(135deg, #a855f7, #7e22ce); color: #fff; box-shadow: 0 2px 6px rgba(126,34,206,0.25); border: none; letter-spacing: 0.02em;"><i class="bi bi-calendar-event-fill"></i> <?php echo htmlspecialchars($product['months']); ?></span>
            <?php endif; ?>
            <span class="badge text-bg-warning" style="font-size: .85rem; padding: .35em .65em;">Còn: <?php echo (int)$product['stock']; ?></span>
        </div>

        <div class="mb-3">
            <?php if (!empty($product['sale_price']) && $product['sale_price'] > 0): ?>
                <div class="fs-3 fw-bold text-danger">
                    <?php echo number_format($product['sale_price'], 0, ',', '.'); ?> đ
                    <small class="text-muted fs-6">/ <?php echo htmlspecialchars($product['unit']); ?></small>
                </div>
                <div class="text-muted text-decoration-line-through">
                    <?php echo number_format($product['price'], 0, ',', '.'); ?> đ
                </div>
            <?php else: ?>
                <div class="fs-3 fw-bold text-success">
                    <?php echo number_format($product['price'], 0, ',', '.'); ?> đ
                    <small class="text-muted fs-6">/ <?php echo htmlspecialchars($product['unit']); ?></small>
                </div>
            <?php endif; ?>
        </div>

        <?php if ((int)$product['stock'] <= 0): ?>
            <div class="alert alert-warning mb-3">Sản phẩm hiện đang hết hàng.</div>
        <?php elseif (empty($_SESSION['user_id'])): ?>
            <div class="alert alert-info mb-3">
                Bạn cần <a class="alert-link" href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode('product.php?id=' . (int)$product['id']); ?>">đăng nhập/đăng ký</a> để mua hàng.
            </div>
            <a class="btn btn-green btn-lg" href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode('product.php?id=' . (int)$product['id']); ?>">
                Đăng nhập để mua
            </a>
        <?php else: ?>
            <form method="post" action="<?php echo BASE_URL; ?>cart.php" class="mb-4">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                <button type="submit" class="btn btn-green btn-lg">
                    <i class="bi bi-cart-plus"></i> Thêm vào giỏ
                </button>
                <input type="hidden" name="item_type" value="<?= $type ?>">
                <button type="submit" name="buy_now" value="1" class="btn btn-green btn-lg ms-2" style="background: linear-gradient(135deg, var(--orange-400), var(--orange-500)); box-shadow: 0 4px 14px rgba(249,115,22,.25);">
                    <i class="bi bi-bag-check"></i> Mua ngay
                </button>
            </form>
        <?php endif; ?>

        <div class="card mb-4" style="border: 1px solid var(--border); background: var(--bg-card);">
            <div class="card-header fw-semibold" style="background: var(--bg-card); color: var(--text-heading); border-bottom: 1px solid var(--border);">
                Mô tả sản phẩm
            </div>
            <div class="card-body">
                <?php if (!empty($product['description'])): ?>
                    <div><?php echo $product['description']; ?></div>
                <?php else: ?>
                    <div class="text-muted">Chưa có mô tả cho sản phẩm này.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Đánh giá -->
        <div id="reviews" class="card shadow-sm border-0" style="border-radius:12px;overflow:hidden; border: 1px solid var(--border) !important; background: var(--bg-card);">
            <div class="card-header fw-bold" style="padding:1rem 1.25rem;border-bottom:1px solid var(--border); background: var(--bg-card); color: var(--text-heading);">
                Đánh giá của khách hàng
            </div>
            <div class="card-body" style="padding:1.5rem">
                <?php if (isset($_GET['error']) && $_GET['error'] === 'not_bought'): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Bạn cần phải mua sản phẩm này (đơn hàng đã được Duyệt) thì mới có thể gửi đánh giá!
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Đánh giá -->
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <form method="post" action="" class="mb-4 pb-4" style="border-bottom:1px solid #f1f5f9">
                        <input type="hidden" name="action" value="submit_review">
                        <h6 class="fw-bold mb-3"><?php echo ($hasBought && !$hasRated) ? 'Đánh giá sản phẩm này' : 'Bình luận về sản phẩm'; ?></h6>
                        
                        <?php if ($hasBought && !$hasRated): ?>
                            <div class="mb-3 d-flex align-items-center gap-2">
                                <label class="form-label mb-0 fw-semibold">Gửi số sao:</label>
                                <div class="star-rating" style="display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:5px;">
                                    <input type="radio" id="star5" name="rating" value="5" required style="display:none"/><label for="star5" title="5 sao" style="cursor:pointer;font-size:1.5rem;color:var(--border);transition:color .2s;"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star4" name="rating" value="4" style="display:none"/><label for="star4" title="4 sao" style="cursor:pointer;font-size:1.5rem;color:var(--border);transition:color .2s;"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star3" name="rating" value="3" style="display:none"/><label for="star3" title="3 sao" style="cursor:pointer;font-size:1.5rem;color:var(--border);transition:color .2s;"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star2" name="rating" value="2" style="display:none"/><label for="star2" title="2 sao" style="cursor:pointer;font-size:1.5rem;color:var(--border);transition:color .2s;"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star1" name="rating" value="1" style="display:none"/><label for="star1" title="1 sao" style="cursor:pointer;font-size:1.5rem;color:var(--border);transition:color .2s;"><i class="bi bi-star-fill"></i></label>
                                </div>
                                <style>
                                    .star-rating label:hover, .star-rating label:hover ~ label, .star-rating input:checked ~ label { color: #fbbf24 !important; }
                                </style>
                            </div>
                        <?php elseif ($hasBought && $hasRated): ?>
                            <div class="alert alert-info py-2 mb-3" style="font-size:0.85rem; border-radius:10px;">
                                <i class="bi bi-info-circle-fill"></i> Bạn đã để lại 1 đánh giá sao cho sản phẩm này trước đó. Tuy nhiên, bạn vẫn có thể gửi thêm bình luận bình thường.
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <textarea name="comment" class="form-control" rows="3" placeholder="Chia sẻ cảm nhận của bạn về sản phẩm..." style="border-radius:10px" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-green px-4"><i class="bi bi-send"></i> Gửi <?php echo ($hasBought && !$hasRated) ? 'đánh giá' : 'bình luận'; ?></button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info rounded-3 mb-4 d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill"></i> Bạn cần <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode('product.php?id=' . $id); ?>" class="fw-bold">đăng nhập</a> để viết đánh giá.
                    </div>
                <?php endif; ?>

                <!-- Danh sách Đánh giá -->
                <?php if ($totalComments == 0): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-chat-square-text" style="font-size:2rem;color:#cbd5e1"></i><br>
                        Chưa có đánh giá nào cho sản phẩm này. Hãy trở thành người đầu tiên!
                    </div>
                <?php else: ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="review-item mb-4">
                                <div class="d-flex align-items-center mb-1 gap-2">
                                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--green-400),var(--orange-400));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.9rem">
                                        <?php echo mb_strtoupper(mb_substr($rev['user_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="font-size:.95rem;line-height:1"><?php echo htmlspecialchars($rev['user_name']); ?></div>
                                        <div class="text-muted" style="font-size:.75rem;margin-top:2px"><?php echo date('d/m/Y H:i', strtotime($rev['created_at'])); ?></div>
                                    </div>
                                </div>
                                <?php if ($rev['rating'] !== null): ?>
                                    <div class="text-warning mb-2" style="font-size:.85rem;margin-left:44px">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rev['rating'] ? '<i class="bi bi-star-fill"></i> ' : '<i class="bi bi-star text-muted" style="opacity:0.3"></i> ';
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                                <div style="margin-left:44px;color:var(--text-body);font-size:.95rem;line-height:1.6;<?php echo $rev['rating'] === null ? 'margin-top:6px;' : ''; ?>">
                                    <?php echo nl2br(htmlspecialchars($rev['comment'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination Reviews -->
                    <?php if ($revTotalPages > 1): ?>
                        <nav aria-label="Review pagination" class="mt-4 pt-4" style="border-top:1px solid var(--border)">
                            <ul class="pagination pagination-sm justify-content-center mb-0" style="--bs-pagination-focus-box-shadow: none; --bs-pagination-active-bg: var(--green-600); --bs-pagination-active-border-color: var(--green-600);">
                                <li class="page-item <?php echo $revPage <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link text-success" href="?id=<?php echo $id; ?>&p=<?php echo $revPage - 1; ?>#reviews" tabindex="-1" aria-disabled="true"><i class="bi bi-chevron-left"></i></a>
                                </li>
                                <?php for ($i = 1; $i <= $revTotalPages; $i++): ?>
                                    <li class="page-item <?php echo $i === $revPage ? 'active' : ''; ?>">
                                        <a class="page-link text-success" href="?id=<?php echo $id; ?>&p=<?php echo $i; ?>#reviews"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo $revPage >= $revTotalPages ? 'disabled' : ''; ?>">
                                    <a class="page-link text-success" href="?id=<?php echo $id; ?>&p=<?php echo $revPage + 1; ?>#reviews"><i class="bi bi-chevron-right"></i></a>
                                </li>
                            </ul>
                        </nav>
                        <style>
                            .pagination-sm .page-link { border-radius: 6px; margin: 0 3px; font-weight: 600; }
                            .pagination-sm .page-item.active .page-link { color: #fff !important; }
                        </style>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php if (!empty($related)): ?>
    <hr class="my-4">
    <h5 class="mb-3">Sản phẩm liên quan</h5>
    <div class="row g-3">
        <?php foreach ($related as $rp): ?>
            <?php $rp['stock'] = get_product_effective_stock($rp); ?>
            <div class="col-sm-6 col-lg-4">
                <div class="card product-card h-100 shadow-sm">
                    <a href="<?php echo BASE_URL; ?>product.php?id=<?php echo (int)$rp['id']; ?>" class="text-decoration-none">
                        <?= getMediaHtml($rp['image'] ?? '', 'card-img-top', '', '', '', true) ?>
                    </a>
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <a class="text-decoration-none flex-grow-1" href="<?php echo BASE_URL; ?>product.php?id=<?php echo (int)$rp['id']; ?>" style="color: var(--text-heading);">
                                <h6 class="card-title mb-0 pe-2" style="line-height:1.4"><?php echo htmlspecialchars($rp['name']); ?></h6>
                            </a>
                            <?php if ($rp['total_reviews'] > 0): ?>
                                <div class="text-warning d-flex align-items-center flex-shrink-0" style="font-size: .8rem; margin-top: 2px;">
                                    <i class="bi bi-star-fill"></i>
                                    <span class="fw-bold mx-1" style="font-size:.85rem; color: var(--text-heading);"><?php echo round($rp['avg_rating'], 1); ?></span>
                                    <span class="text-muted" style="font-size:.7rem">(<?php echo $rp['total_reviews']; ?>)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <?php $rpPrice = (!empty($rp['sale_price']) && $rp['sale_price'] > 0) ? $rp['sale_price'] : $rp['price']; ?>
                                <span class="fw-bold text-success"><?php echo number_format($rpPrice, 0, ',', '.'); ?> đ</span>
                            </div>
                            <div style="font-size:.85rem">
                                <?php if ((int)$rp['stock'] > 0): ?>
                                    <span class="badge text-bg-warning px-2 py-1" style="font-weight: 700;">Còn: <?php echo (int)$rp['stock']; ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary px-2 py-1" style="font-weight: 700;">Hết hàng</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <form method="post" action="<?php echo BASE_URL; ?>cart.php" class="mt-auto d-flex gap-2">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?php echo (int)$rp['id']; ?>">
                            <?php if ((int)$rp['stock'] <= 0): ?>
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
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
include __DIR__ . '/includes/footer.php';

