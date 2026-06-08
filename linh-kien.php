<?php
/*
 * ============================================================
 * FILE: linh-kien.php
 * MỤC ĐÍCH: Trang "Linh kiện" – hiển thị sản phẩm bát, đĩa,
 *           ly, chén, dĩa, tô,... cho người dùng xem & mua.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

// Lọc theo danh mục
$catFilter = trim($_GET['cat'] ?? '');
$search    = trim($_GET['q'] ?? '');
$sort      = in_array($_GET['sort'] ?? '', ['price_asc','price_desc','newest','name']) ? $_GET['sort'] : 'display_order';

// Build query
$where = "WHERE status='active'";
$params = [];
if ($catFilter !== '') {
    $where .= ' AND category = ?';
    $params[] = $catFilter;
}
if ($search !== '') {
    $where .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}

$orderMap = [
    'price_asc'    => 'price ASC',
    'price_desc'   => 'price DESC',
    'newest'       => 'created_at DESC',
    'name'         => 'name ASC',
    'display_order'=> 'display_order ASC, id ASC',
];
$orderBy = $orderMap[$sort];

$stmt = $pdo->prepare("SELECT * FROM accessories_items $where ORDER BY $orderBy");
$stmt->execute($params);
$items = $stmt->fetchAll();

// Lấy tất cả danh mục active
$cats = $pdo->query("SELECT DISTINCT category FROM accessories_items WHERE status='active' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/includes/header.php';
?>

<style>
/* ── Linh kiện page styles ──────────────────────────────────── */
.lk-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e293b 100%);
    border-radius: 20px;
    padding: 3rem 2rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    color: #fff;
}
.lk-hero::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(34,197,94,.18) 0%, transparent 70%);
    border-radius: 50%;
}
.lk-hero::after {
    content: '';
    position: absolute;
    bottom: -40px; left: 20%;
    width: 200px; height: 200px;
    background: radial-gradient(circle, rgba(249,115,22,.12) 0%, transparent 70%);
    border-radius: 50%;
}
.lk-hero-icons {
    display: flex;
    gap: .75rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}
.lk-hero-icon {
    font-size: 2.2rem;
    animation: float 3s ease-in-out infinite;
}
.lk-hero-icon:nth-child(2) { animation-delay: .4s; }
.lk-hero-icon:nth-child(3) { animation-delay: .8s; }
.lk-hero-icon:nth-child(4) { animation-delay: 1.2s; }
.lk-hero-icon:nth-child(5) { animation-delay: 1.6s; }
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}

.lk-filter-bar {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 1rem 1.25rem;
    margin-bottom: 1.5rem;
    display: flex;
    gap: .75rem;
    flex-wrap: wrap;
    align-items: center;
}
.lk-cat-pill {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .35rem .85rem;
    border-radius: 999px;
    border: 1.5px solid var(--border);
    font-size: .82rem;
    font-weight: 600;
    color: var(--text-body);
    text-decoration: none;
    transition: all .18s;
    background: var(--bg-card);
}
.lk-cat-pill:hover,
.lk-cat-pill.active {
    border-color: var(--primary);
    background: var(--primary);
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(34,197,94,.3);
}

/* Product card */
.lk-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
    transition: transform .22s, box-shadow .22s;
    height: 100%;
    display: flex;
    flex-direction: column;
}
.lk-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 48px rgba(0,0,0,.12);
}
.lk-card-img-wrap {
    position: relative;
    overflow: hidden;
    background: var(--green-50);
    aspect-ratio: 1/1;
}
.lk-card-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .4s ease;
}
.lk-card:hover .lk-card-img-wrap img {
    transform: scale(1.08);
}
.lk-card-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3.5rem;
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    color: var(--text-muted);
}
.lk-card-body {
    padding: 1rem;
    display: flex;
    flex-direction: column;
    flex: 1;
}
.lk-card-cat {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--primary-dark);
    background: var(--green-50);
    border-radius: 999px;
    padding: .18rem .6rem;
    margin-bottom: .5rem;
}
.lk-card-name {
    font-size: .97rem;
    font-weight: 700;
    color: var(--text-heading);
    margin-bottom: .35rem;
    line-height: 1.35;
}
.lk-card-desc {
    font-size: .78rem;
    color: var(--text-muted);
    line-height: 1.5;
    flex: 1;
    margin-bottom: .75rem;
}
.lk-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    margin-top: auto;
}
.lk-price {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--accent);
}
.lk-stock {
    font-size: .72rem;
    font-weight: 700;
    padding: .22rem .65rem;
    border-radius: 999px;
}
.lk-stock.in  { background:#dcfce7; color:#166534; }
.lk-stock.low { background:#fef3c7; color:#92400e; }
.lk-stock.out { background:#f3f4f6; color:#6b7280; }

.lk-add-btn {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .42rem 1rem;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #fff;
    font-size: .82rem;
    font-weight: 700;
    font-family: 'Outfit', sans-serif;
    cursor: pointer;
    transition: all .2s;
    text-decoration: none;
}
.lk-add-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(34,197,94,.4);
    color: #fff;
}
.lk-add-btn:disabled {
    background: #d1d5db;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.lk-badge-new {
    position: absolute;
    top: .6rem; left: .6rem;
    background: linear-gradient(135deg, #f97316, #ef4444);
    color: #fff;
    font-size: .65rem;
    font-weight: 800;
    padding: .2rem .55rem;
    border-radius: 999px;
    letter-spacing: .04em;
    text-transform: uppercase;
    z-index: 1;
}

.empty-state {
    text-align: center;
    padding: 4rem 1rem;
    color: var(--text-muted);
}
.empty-state .emoji { font-size: 4rem; margin-bottom: 1rem; }
</style>

<!-- Hero Banner -->
<div class="lk-hero" data-aos="fade-up">
    <div style="position:relative;z-index:1">
        <div class="lk-hero-icons">
            <span class="lk-hero-icon">🍽️</span>
            <span class="lk-hero-icon">🥣</span>
            <span class="lk-hero-icon">🥛</span>
            <span class="lk-hero-icon">🫙</span>
            <span class="lk-hero-icon">🧋</span>
        </div>
        <h1 style="font-size:2rem;font-weight:900;margin-bottom:.5rem;letter-spacing:-.02em">
            Linh kiện bếp &amp; bàn ăn
        </h1>
        <p style="font-size:1rem;color:rgba(255,255,255,.7);max-width:540px;margin:0">
            Bộ sưu tập bát, đĩa, ly, chén, dĩa, tô cao cấp — chất lượng tốt, giá hợp lý, 
            phù hợp cho gia đình và nhà hàng.
        </p>
        <?php if (!empty($cats)): ?>
        <div style="margin-top:1.25rem;display:flex;gap:.5rem;flex-wrap:wrap">
            <?php foreach ($cats as $c): ?>
            <a href="?cat=<?= urlencode($c) ?>" style="
                display:inline-flex;align-items:center;gap:.3rem;
                padding:.3rem .9rem;border-radius:999px;
                background:rgba(255,255,255,.12);backdrop-filter:blur(4px);
                color:#fff;text-decoration:none;font-size:.8rem;font-weight:600;
                border:1px solid rgba(255,255,255,.2);
                transition:background .18s;
            " onmouseover="this.style.background='rgba(34,197,94,.3)'"
               onmouseout="this.style.background='rgba(255,255,255,.12)'">
                <?= htmlspecialchars($c) ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filter bar -->
<div class="lk-filter-bar" data-aos="fade-up" data-aos-delay="100">
    <!-- Search -->
    <form method="get" style="display:flex;gap:.5rem;flex:1;min-width:200px">
        <?php if ($catFilter): ?><input type="hidden" name="cat" value="<?= htmlspecialchars($catFilter) ?>"><?php endif; ?>
        <div style="position:relative;flex:1">
            <i class="bi bi-search" style="position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:.85rem"></i>
            <input type="text" name="q" class="form-control"
                   style="padding-left:2.2rem;border-radius:999px;font-size:.85rem"
                   placeholder="Tìm sản phẩm…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="lk-add-btn">Tìm</button>
    </form>

    <!-- Category pills -->
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
        <a href="linh-kien.php<?= $search ? '?q='.urlencode($search) : '' ?>"
           class="lk-cat-pill <?= $catFilter===''?'active':'' ?>">
            <i class="bi bi-grid-fill"></i> Tất cả
        </a>
        <?php foreach ($cats as $c): ?>
        <a href="?cat=<?= urlencode($c) ?><?= $search ? '&q='.urlencode($search) : '' ?>"
           class="lk-cat-pill <?= $catFilter===$c?'active':'' ?>">
            <?= htmlspecialchars($c) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Sort -->
    <div style="display:flex;align-items:center;gap:.4rem">
        <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap">Sắp xếp:</span>
        <select class="form-select" style="width:auto;font-size:.82rem;border-radius:999px;min-width:140px"
                onchange="window.location.href=this.value">
            <?php
            $sortOptions = [
                'display_order' => 'Mặc định',
                'price_asc'     => 'Giá tăng dần',
                'price_desc'    => 'Giá giảm dần',
                'newest'        => 'Mới nhất',
                'name'          => 'A-Z',
            ];
            foreach ($sortOptions as $k => $label):
                $url = '?sort='.$k.($catFilter?'&cat='.urlencode($catFilter):'').($search?'&q='.urlencode($search):'');
            ?>
            <option value="<?= $url ?>" <?= $sort===$k?'selected':'' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- Results count -->
<?php if ($search || $catFilter): ?>
<div style="font-size:.85rem;color:var(--text-muted);margin-bottom:1rem">
    <i class="bi bi-funnel"></i>
    Tìm thấy <strong><?= count($items) ?></strong> sản phẩm
    <?= $catFilter ? 'trong danh mục <strong>'.htmlspecialchars($catFilter).'</strong>' : '' ?>
    <?= $search ? 'với từ khóa <strong>"'.htmlspecialchars($search).'"</strong>' : '' ?>
    &nbsp;<a href="linh-kien.php" style="font-size:.8rem;color:var(--primary)">Xóa bộ lọc</a>
</div>
<?php endif; ?>

<!-- Product grid -->
<?php if (empty($items)): ?>
<div class="empty-state" data-aos="fade-up">
    <div class="emoji">🍽️</div>
    <h4 style="font-weight:800;color:var(--text-heading)">Chưa có sản phẩm nào</h4>
    <p>Hãy thử tìm kiếm hoặc chọn danh mục khác.</p>
    <a href="linh-kien.php" class="lk-add-btn" style="margin:0 auto">Xem tất cả</a>
</div>
<?php else: ?>
<div class="row g-3 g-md-4" id="lkGrid">
    <?php foreach ($items as $i => $item): ?>
    <?php
        $imgSrc = '';
        if (!empty($item['image'])) {
            if (preg_match('/^https?:\/\//', $item['image'])) {
                $imgSrc = $item['image'];
            } else {
                $imgSrc = BASE_URL . 'picture/accessories/' . $item['image'];
            }
        }
        $isNew = (time() - strtotime($item['created_at'])) < 7 * 86400;
    ?>
    <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= min($i * 50, 300) ?>">
        <div class="lk-card">
            <div class="lk-card-img-wrap">
                <?php if ($isNew): ?>
                    <span class="lk-badge-new">Mới</span>
                <?php endif; ?>
                <?php if ($imgSrc): ?>
                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="lk-card-placeholder">
                        <?php
                        $catEmojis = ['Bát'=>'🥣','Đĩa'=>'🍽️','Ly'=>'🥛','Chén'=>'🍵','Dĩa'=>'🍴','Tô'=>'🫕'];
                        echo $catEmojis[$item['category']] ?? '🍽️';
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="lk-card-body">
                <span class="lk-card-cat"><?= htmlspecialchars($item['category']) ?></span>
                <div class="lk-card-name"><?= htmlspecialchars($item['name']) ?></div>
                <?php if (!empty($item['description'])): ?>
                    <div class="lk-card-desc"><?= htmlspecialchars(mb_strimwidth($item['description'], 0, 80, '…')) ?></div>
                <?php endif; ?>
                <div class="lk-card-footer">
                    <div>
                        <div class="lk-price"><?= number_format($item['price'], 0, ',', '.') ?>đ</div>
                        <?php if ($item['stock'] <= 0): ?>
                            <span class="lk-stock out">Hết hàng</span>
                        <?php elseif ($item['stock'] <= 5): ?>
                            <span class="lk-stock low">Còn <?= $item['stock'] ?></span>
                        <?php else: ?>
                            <span class="lk-stock in">Còn hàng</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($item['stock'] > 0): ?>
                        <button class="lk-add-btn" onclick="addLkToCart(<?= $item['id'] ?>, this)">
                            <i class="bi bi-cart-plus"></i>
                        </button>
                    <?php else: ?>
                        <button class="lk-add-btn" disabled>
                            <i class="bi bi-x"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Toast notification -->
<div id="lkToast" style="
    position:fixed; bottom:1.5rem; right:1.5rem;
    background:#1e293b; color:#fff;
    border-radius:14px; padding:.9rem 1.4rem;
    font-size:.9rem; font-weight:600;
    box-shadow:0 8px 32px rgba(0,0,0,.25);
    z-index:9999; transform:translateY(120%);
    transition:transform .3s cubic-bezier(0.175,0.885,0.32,1.275);
    display:flex; align-items:center; gap:.6rem;
" id="lkToastEl">
    <span id="lkToastIcon" style="font-size:1.2rem">✅</span>
    <span id="lkToastMsg">Đã thêm vào giỏ hàng!</span>
</div>

<script>
// AOS
if (window.AOS) AOS.init({ once: true, duration: 600, offset: 40 });

function showLkToast(msg, icon = '✅') {
    const el = document.getElementById('lkToastEl');
    document.getElementById('lkToastMsg').textContent = msg;
    document.getElementById('lkToastIcon').textContent = icon;
    el.style.transform = 'translateY(0)';
    clearTimeout(window._lkToastTimer);
    window._lkToastTimer = setTimeout(() => { el.style.transform = 'translateY(120%)'; }, 3000);
}

// Add linh kiện item to cart via AJAX (stored in session cart as special type)
async function addLkToCart(itemId, btn) {
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="bi bi-hourglass-split"></i>'; }
    try {
        const fd = new FormData();
        fd.append('action', 'add_lk');
        fd.append('item_id', itemId);
        fd.append('quantity', 1);
        const res = await fetch('<?= BASE_URL ?>linh-kien-cart.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            showLkToast('Đã thêm vào giỏ hàng!', '🛒');
            // Update cart badge if exists
            const badge = document.querySelector('.cart-badge');
            if (badge) badge.textContent = data.cart_count;
        } else {
            showLkToast(data.msg || 'Có lỗi xảy ra.', '❌');
        }
    } catch(e) {
        showLkToast('Lỗi kết nối. Thử lại sau.', '❌');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-cart-plus"></i>';
        }
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
