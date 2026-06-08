<?php
require_once __DIR__ . '/config.php';
include __DIR__ . '/includes/header.php';
?>
<style>
.err404-wrap {
    min-height: 60vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 4rem 2rem;
}
.err404-num {
    font-size: clamp(6rem, 18vw, 11rem);
    font-weight: 900;
    line-height: 1;
    letter-spacing: -.06em;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 40%, #f97316 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: .5rem;
    animation: floatUp .7s cubic-bezier(.175,.885,.32,1.275) both;
}
@keyframes floatUp {
    from { opacity: 0; transform: translateY(30px) scale(.9); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.err404-icon {
    font-size: 3.5rem;
    animation: wiggle 2s ease-in-out infinite;
    display: block;
    margin-bottom: 1rem;
}
@keyframes wiggle {
    0%, 100% { transform: rotate(-5deg); }
    50%       { transform: rotate(5deg); }
}
.err404-title {
    font-size: clamp(1.4rem, 3vw, 2rem);
    font-weight: 800;
    color: var(--text-heading);
    margin-bottom: .75rem;
    animation: floatUp .7s .15s cubic-bezier(.175,.885,.32,1.275) both;
}
.err404-desc {
    font-size: .98rem;
    color: var(--text-muted);
    max-width: 420px;
    line-height: 1.7;
    margin-bottom: 2rem;
    animation: floatUp .7s .25s cubic-bezier(.175,.885,.32,1.275) both;
}
.err404-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    justify-content: center;
    animation: floatUp .7s .35s cubic-bezier(.175,.885,.32,1.275) both;
}
.btn-404-primary {
    display: inline-flex; align-items: center; gap: .4rem;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #fff; font-weight: 700; font-size: .95rem;
    padding: .7rem 1.6rem; border-radius: 999px;
    text-decoration: none; box-shadow: 0 4px 15px rgba(34,197,94,.35);
    transition: transform .2s, box-shadow .2s;
}
.btn-404-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(34,197,94,.45); color: #fff; }
.btn-404-ghost {
    display: inline-flex; align-items: center; gap: .4rem;
    color: var(--text-body); font-weight: 600; font-size: .9rem;
    padding: .7rem 1.4rem; border-radius: 999px;
    text-decoration: none; border: 1.5px solid var(--border);
    transition: border-color .2s, background .2s;
}
.btn-404-ghost:hover { border-color: var(--primary); background: var(--green-50); color: var(--primary-dark); }

.err404-suggest {
    margin-top: 3rem;
    padding: 1.5rem 2rem;
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    max-width: 500px;
    width: 100%;
    animation: floatUp .7s .45s cubic-bezier(.175,.885,.32,1.275) both;
}
.err404-suggest h6 {
    font-weight: 700; font-size: .9rem; color: var(--text-muted);
    text-transform: uppercase; letter-spacing: .05em;
    margin-bottom: 1rem;
}
.err404-quick-links {
    display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center;
}
.err404-quick-link {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .4rem .9rem; border-radius: 999px;
    background: var(--green-50); color: var(--primary-dark);
    font-size: .83rem; font-weight: 600; text-decoration: none;
    border: 1px solid rgba(34,197,94,.2);
    transition: background .2s, transform .2s;
}
.err404-quick-link:hover { background: #22c55e; color: #fff; transform: translateY(-1px); }
</style>

<div class="err404-wrap">
    <span class="err404-icon">🍊</span>
    <div class="err404-num">404</div>
    <div class="err404-title">Ồ! Trang này không tồn tại</div>
    <p class="err404-desc">
        Có vẻ như trái cây này đã hết mùa rồi! Trang bạn đang tìm kiếm không tồn tại hoặc đã được chuyển đến địa chỉ khác.
    </p>
    <div class="err404-actions">
        <a href="<?= BASE_URL ?>" class="btn-404-primary">
            <i class="bi bi-house-fill"></i> Về trang chủ
        </a>
        <a href="<?= BASE_URL ?>products.php" class="btn-404-ghost">
            <i class="bi bi-grid"></i> Xem sản phẩm
        </a>
    </div>

    <div class="err404-suggest">
        <h6>Bạn có thể thử</h6>
        <div class="err404-quick-links">
            <a href="<?= BASE_URL ?>products.php" class="err404-quick-link"><i class="bi bi-apple"></i> Trái cây</a>
            <a href="<?= BASE_URL ?>spin.php" class="err404-quick-link"><i class="bi bi-arrow-clockwise"></i> Vòng quay</a>
            <a href="<?= BASE_URL ?>accessories.php" class="err404-quick-link"><i class="bi bi-box-seam"></i> Quà tặng trái cây</a>
            <a href="<?= BASE_URL ?>blog.php" class="err404-quick-link"><i class="bi bi-journal-text"></i> Blog</a>
            <a href="<?= BASE_URL ?>contact.php" class="err404-quick-link"><i class="bi bi-chat-dots"></i> Liên hệ</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
