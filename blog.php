<?php
require_once __DIR__ . '/config.php';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Đếm tổng số bài viết
$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
$totalPages = ceil($totalPosts / $limit);

// Lấy danh sách bài viết
$stmt = $pdo->prepare("SELECT * FROM posts WHERE status = 'published' ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<style>
.blog-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
    background: var(--bg-card);
    height: 100%;
    display: flex;
    flex-direction: column;
}
.blog-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(0,0,0,.12);
    border-color: rgba(34,197,94,.3);
}
.blog-img {
    width: 100%;
    aspect-ratio: 16 / 9;
    object-fit: cover;
}
.blog-body {
    padding: 1.5rem;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.blog-title {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 0.75rem;
    line-height: 1.4;
    color: var(--text-heading);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-decoration: none;
}
.blog-title:hover { color: var(--primary); }
.blog-excerpt {
    color: var(--text-muted);
    font-size: 0.9rem;
    line-height: 1.6;
    margin-bottom: 1.25rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex: 1;
}
.blog-meta {
    font-size: 0.8rem;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    border-top: 1px solid var(--border);
    padding-top: 1rem;
}
.page-header {
    background: linear-gradient(135deg, #0d4a1f, #166534);
    padding: 3rem 2rem;
    border-radius: 16px;
    margin-bottom: 2rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.page-header::after{content:'';position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.05);}
.page-header h2{color:#fff!important;font-size:clamp(1.6rem,3vw,2.4rem);font-weight:900;}
.page-header p{color:rgba(255,255,255,.7)!important;margin-bottom:0;}
.blog-img-placeholder {
    width:100%;aspect-ratio: 16 / 9;display:flex;align-items:center;justify-content:center;
    background:linear-gradient(135deg,#f0fdf4,#dcfce7);color:#86efac;font-size:3rem;
}
[data-theme=dark] .blog-img-placeholder{background:linear-gradient(135deg,#052e16,#064e2a);}
.blog-read-more{color:var(--primary);font-size:.82rem;font-weight:700;text-decoration:none;margin-top:.5rem;display:inline-flex;align-items:center;gap:.25rem;}
.blog-read-more:hover{color:var(--primary-dark);}
</style>

<div class="page-header">
    <h2 class="fw-bold" style="color: #166534;">Tin Tức & Kiến Thức</h2>
    <p class="text-muted mb-0">Cập nhật thông tin mới nhất về hoa quả và sức khỏe</p>
</div>

<div class="row g-4">
    <?php if (empty($posts)): ?>
        <div class="col-12 text-center py-5">
            <i class="bi bi-journal-text" style="font-size: 3rem; color: #4ade80;"></i>
            <p class="mt-3" style="color:var(--text-muted)">Chưa có bài viết nào. Hãy quay lại sau!</p>
        </div>
    <?php else: foreach ($posts as $post): ?>
        <div class="col-md-6 col-lg-4">
            <div class="blog-card">
                <a href="<?= BASE_URL ?>post.php?slug=<?= $post['slug'] ?>">
                    <?php if ($post['image']): ?>
                        <img src="<?= BASE_URL ?>assets/images/posts/<?= htmlspecialchars($post['image']) ?>" class="blog-img" alt="<?= htmlspecialchars($post['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="blog-img-placeholder">📰</div>
                    <?php endif; ?>
                </a>
                <div class="blog-body">
                    <a href="<?= BASE_URL ?>post.php?slug=<?= $post['slug'] ?>" class="blog-title"><?= htmlspecialchars($post['title']) ?></a>
                    <div class="blog-excerpt"><?= htmlspecialchars(strip_tags(mb_substr($post['content'], 0, 160))) ?>...</div>
                    <div class="blog-meta">
                        <i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($post['created_at'])) ?>
                        <a href="<?= BASE_URL ?>post.php?slug=<?= $post['slug'] ?>" class="blog-read-more ms-auto">Đọc tiếp <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav class="mt-5 mb-4">
    <ul class="pagination justify-content-center">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page - 1 ?>" style="color:#16a34a">Trước</a>
        </li>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>" style="<?= $page==$i ? 'background:#16a34a;border-color:#16a34a;color:#fff' : 'color:#16a34a' ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page + 1 ?>" style="color:#16a34a">Sau</a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
