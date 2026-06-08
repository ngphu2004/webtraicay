<?php
require_once __DIR__ . '/config.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header('Location: ' . BASE_URL . 'blog.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published'");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: ' . BASE_URL . 'blog.php');
    exit;
}

// Lấy các bài viết liên quan (mới nhất)
$relatedStmt = $pdo->prepare("SELECT * FROM posts WHERE id != ? AND status = 'published' ORDER BY created_at DESC LIMIT 3");
$relatedStmt->execute([$post['id']]);
$relatedPosts = $relatedStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<style>
.post-header { margin-bottom: 2rem; }
.post-title {
    font-size: clamp(1.6rem,3.5vw,2.2rem);
    font-weight: 800;
    color: var(--text-heading);
    margin-bottom: 1rem;
    line-height: 1.3;
}
.post-meta {
    color: var(--text-muted);
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
}
.post-content {
    font-size: 1.05rem;
    line-height: 1.8;
    color: var(--text-body);
    margin-bottom: 3rem;
}
.post-content p {
    text-indent: 1.5rem;
    margin-bottom: 1rem;
    text-align: justify;
}
.post-content img { max-width:100%;height:auto;border-radius:8px;margin:1.5rem 0; }
.post-content h2,.post-content h3 { color:var(--text-heading);margin:1.5rem 0 .75rem; }
.post-content a { color:var(--primary); }
.related-header {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--text-heading);
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #22c55e;
    display: inline-block;
}
.share-bar {
    display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;
    background:var(--bg-card);border:1px solid var(--border);
    border-radius:12px;padding:1rem 1.25rem;margin-bottom:2rem;
}
.share-bar span{font-weight:700;color:var(--text-heading);font-size:.9rem;}
.share-btn{
    display:inline-flex;align-items:center;gap:.35rem;
    padding:.4rem .9rem;border-radius:8px;font-size:.82rem;font-weight:600;
    text-decoration:none;color:#fff;transition:opacity .2s;
}
.share-btn:hover{opacity:.85;color:#fff;}
</style>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none" style="color:#16a34a">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>blog.php" class="text-decoration-none" style="color:#16a34a">Tin tức</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars(mb_substr($post['title'], 0, 30)) ?>...</li>
            </ol>
        </nav>

        <article>
            <header class="post-header">
                <h1 class="post-title"><?= htmlspecialchars($post['title']) ?></h1>
                <div class="post-meta">
                    <span><i class="bi bi-calendar3"></i> Đăng ngày <?= date('d/m/Y', strtotime($post['created_at'])) ?></span>
                    <span><i class="bi bi-person-circle"></i> Admin</span>
                </div>
            </header>

            <?php if ($post['image']): ?>
                <div class="mb-4 text-center">
                    <img src="<?= BASE_URL ?>assets/images/posts/<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="img-fluid rounded" style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                </div>
            <?php endif; ?>

            <div class="post-content">
                <?php
                // Sửa lỗi tự động thụt lề đầu dòng do chứa ký tự tab (\t) hoặc khoảng trắng thừa ở đầu các thẻ block
                echo preg_replace('/(<(p|li|h[1-6]|div)[^>]*>)\s+/ui', '$1', $post['content']);
                ?>
            </div>
        </article>

        <!-- Chia sẻ -->
        <div class="share-bar">
            <span><i class="bi bi-share"></i> Chia sẻ:</span>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode((isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="share-btn" style="background:#1877f2">
                <i class="bi bi-facebook"></i> Facebook
            </a>
            <a href="https://wa.me/?text=<?= urlencode($post['title'].' - '.(isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" rel="noopener" class="share-btn" style="background:#25d366">
                <i class="bi bi-whatsapp"></i> Zalo/Whatsapp
            </a>
            <button onclick="navigator.clipboard.writeText(location.href).then(()=>alert('Đã sao chép link!'))" class="share-btn" style="background:var(--accent);cursor:pointer;border:none">
                <i class="bi bi-link-45deg"></i> Copy link
            </button>
        </div>

        <?php if (!empty($relatedPosts)): ?>
            <div class="mt-5 pt-3">
                <h3 class="related-header">Bài viết liên quan</h3>
                <div class="row g-3">
                    <?php foreach ($relatedPosts as $rp): ?>
                        <div class="col-md-4">
                            <div class="card h-100 shadow-sm" style="border-radius:10px; overflow:hidden; border:1px solid #e2e8f0">
                                <a href="<?= BASE_URL ?>post.php?slug=<?= $rp['slug'] ?>">
                                    <?php if ($rp['image']): ?>
                                        <img src="<?= BASE_URL ?>assets/images/posts/<?= htmlspecialchars($rp['image']) ?>" style="width:100%; aspect-ratio: 16 / 9; object-fit:cover;">
                                    <?php else: ?>
                                        <div style="width:100%; aspect-ratio: 16 / 9; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#94a3b8">
                                            <i class="bi bi-image fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <div class="card-body">
                                    <a href="<?= BASE_URL ?>post.php?slug=<?= $rp['slug'] ?>" class="text-decoration-none text-dark">
                                        <h6 class="card-title" style="font-weight:700; font-size:1rem; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;"><?= htmlspecialchars($rp['title']) ?></h6>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
