<?php
/*
 * ============================================================
 * FILE: includes/footer.php
 * MỤC ĐÍCH: Footer chung cho toàn bộ trang web (phần cuối trang).
 * LIÊN QUAN:
 *   - Include ở cuối hầu hết các trang frontend: index.php, product.php,
 *     cart.php, checkout.php, history.php, profile.php, products.php, spin.php, v.v.
 *   - Đóng tag </div> của .main-container mở trong includes/header.php.
 *   - Chứa: thông tin liên hệ, chính sách, mạng xã hội, copyright.
 *   - Chứa CSS style riêng của footer.
 *   - Load Bootstrap JS bundle (bắt buộc cho dropdown, modal, carousel...).
 *   - Đóng thẻ </body> và </html>.
 * GHI CHÚ: Không include file này trong trang admin/ (admin có footer riêng).
 * ============================================================
 */
?>



</div> <!-- end .main-container -->

<footer class="site-footer">

    <!-- ── Card wrapper (tạo khoảng cách 2 bên, bo góc như header) ── -->
    <div class="footer-card-wrap">

        <!-- ── Glow top bar ── -->
        <div class="footer-glow-bar"></div>

        <!-- ── Main body ── -->
        <div class="footer-body">
            <div class="container">
                <div class="footer-inner">

                <!-- Col 1: Brand -->
                <div class="fcol fcol-brand">
                    <div class="footer-brand">
                        <div class="footer-brand-icon"><i class="bi bi-tree-fill"></i></div>
                        <div>
                            <div class="footer-brand-name">PhuTrung <span>Fruit</span></div>
                            <div class="footer-brand-sub">Trai cay tuoi – sach – ngon</div>
                        </div>
                    </div>
                    <p class="footer-desc">Chuyên cung cấp trái cây tươi ngon, nhập khẩu &amp; nội địa chuẩn VietGAP. Giao hàng tận nơi, đảm bảo chất lượng.</p>

                    <!-- Trust badges -->
                    <div class="footer-badges">
                        <span class="fbadge"><i class="bi bi-patch-check-fill"></i> VietGAP</span>
                        <span class="fbadge"><i class="bi bi-truck"></i> Giao tận nơi</span>
                        <span class="fbadge"><i class="bi bi-arrow-repeat"></i> Đổi trả dễ</span>
                    </div>
                </div>

                <!-- Col 2: Khám Phá -->
                <div class="fcol">
                    <h6 class="footer-heading"><i class="bi bi-compass"></i> Khám Phá</h6>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>pages/about.php"><i class="bi bi-info-circle"></i> Về chúng tôi</a></li>
                        <li><a href="<?php echo BASE_URL; ?>blog.php"><i class="bi bi-journal-text"></i> Blog &amp; Tin tức</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact.php"><i class="bi bi-chat-dots"></i> Liên hệ</a></li>
                        <li><a href="<?php echo BASE_URL; ?>phu-kien.php"><i class="bi bi-tools"></i> Phụ kiện</a></li>
                    </ul>
                </div>

                <!-- Col 3: Liên hệ -->
                <div class="fcol">
                    <h6 class="footer-heading"><i class="bi bi-telephone-fill"></i> Liên Hệ</h6>
                    <ul class="footer-links">
                        <li><i class="bi bi-geo-alt-fill"></i><span>123, Đường Lý Bôn, Tỉnh Hưng Yên</span></li>
                        <li><a href="tel:0987654321"><i class="bi bi-telephone-fill"></i> 0987 654 321</a></li>
                        <li><a href="mailto:phuvanthen@gmail.com"><i class="bi bi-envelope-fill"></i> phuvanthen@gmail.com</a></li>
                        <li><i class="bi bi-clock-fill"></i><span>Thứ 2 – CN: 7:00 – 21:00</span></li>
                    </ul>
                </div>

                <!-- Col 4: Chính sách -->
                <div class="fcol">
                    <h6 class="footer-heading"><i class="bi bi-shield-check"></i> Chính Sách</h6>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>pages/policy_shipping.php"><i class="bi bi-truck"></i> Chính sách giao hàng</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/policy_return.php"><i class="bi bi-arrow-left-right"></i> Chính sách đổi trả</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/policy_privacy.php"><i class="bi bi-lock-fill"></i> Bảo mật thông tin</a></li>
                    </ul>

                    <!-- Social icons -->
                    <div class="footer-socials-wrap">
                        <p class="footer-social-label">Theo dõi chúng tôi</p>
                        <div class="footer-socials">
                            <a href="https://www.facebook.com/ngphu2004/" target="_blank" rel="noopener noreferrer" title="Facebook" class="social-fb"><i class="bi bi-facebook"></i></a>
                            <a href="https://www.instagram.com/phuvanthen/" target="_blank" rel="noopener noreferrer" title="Instagram" class="social-ig"><i class="bi bi-instagram"></i></a>
                            <a href="https://www.tiktok.com/@ngphu2004" target="_blank" rel="noopener noreferrer" title="TikTok" class="social-tk"><i class="bi bi-tiktok"></i></a>
                        </div>
                    </div>
                </div>

                </div>
            </div>
        </div>

        <!-- ── Bottom bar (bên trong card) ── -->
        <div class="footer-bottom">
            <div class="container">
                <div class="footer-bottom-inner">
                    <small>&copy; <?php echo date('Y'); ?> PhuTrung Fruit. All rights reserved.</small>
                    <div class="footer-bottom-fruits">🍎 🍊 🍇 🥝 🍓 🍍</div>
                    <small class="footer-credit">Được phát triển bởi Nguyễn Phú ❤️</small>
                </div>
            </div>
        </div>

    </div><!-- end .footer-card-wrap -->

</footer>

<style>
/* ===== FOOTER – LIGHT MODE REDESIGN ===== */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

.site-footer {
    font-family: 'Inter', sans-serif;
    background: #eef2f7;
    color: #1f2d24;
    border-top: none;
    margin-top: 3rem;
    position: relative;
    padding: 0;
    width: 100%;
    max-width: none;
    margin-left: 0;
    margin-right: 0;
    transition: background 0.3s, color 0.3s;
}

/* ── Full-width card (giống header, trải rộng hết màn hình) ── */
.footer-card-wrap {
    background: #ffffff;
    border-top: 1.5px solid #c6e8d4;
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 0;
    border-radius: 0;
    box-shadow: 0 -2px 24px rgba(34,197,94,0.07);
}
.footer-glow-bar {
    height: 4px;
    background: linear-gradient(90deg, #22c55e 0%, #16a34a 20%, #fb923c 50%, #f59e0b 70%, #22c55e 100%);
    background-size: 200% 100%;
    animation: footerBarShimmer 4s linear infinite;
}
@keyframes footerBarShimmer {
    0%   { background-position: 0% 0; }
    100% { background-position: 200% 0; }
}

/* ── Main body ── */
.footer-body {
    padding: 3.5rem 0 2.5rem;
    background: #ffffff;
}
.footer-inner {
    width: 100%;
    max-width: 100%;
    padding: 0 5vw;
    display: grid;
    grid-template-columns: 1.6fr 1fr 1fr 1fr;
    gap: 3rem;
}

/* ── Brand col ── */
.footer-brand {
    display: flex;
    align-items: center;
    gap: .75rem;
    margin-bottom: 1rem;
}
.footer-brand-icon {
    width: 48px; height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 50%, #fb923c 100%);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; color: #fff; flex-shrink: 0;
    box-shadow: 0 6px 20px rgba(34,197,94,.35);
    transition: transform .3s, box-shadow .3s;
}
.footer-brand-icon:hover { transform: rotate(-8deg) scale(1.08); box-shadow: 0 10px 28px rgba(34,197,94,.5); }
.footer-brand-name {
    font-size: 1.3rem; font-weight: 800;
    color: #111827;
    letter-spacing: -.03em; line-height: 1.1;
}
.footer-brand-name span { color: #fb923c; }
.footer-brand-sub {
    font-size: .7rem; font-weight: 500;
    color: #6b7280; margin-top: 3px;
    letter-spacing: .02em;
}
.footer-desc {
    font-size: .875rem; color: #6b7280;
    line-height: 1.75; margin-bottom: 1.4rem;
}

/* Trust badges */
.footer-badges { display: flex; flex-wrap: wrap; gap: .45rem; }
.fbadge {
    display: inline-flex; align-items: center; gap: .35rem;
    font-size: .72rem; font-weight: 600;
    background: #f0fdf4;
    border: 1.5px solid #bbf7d0;
    color: #15803d;
    border-radius: 999px;
    padding: .3rem .8rem;
    transition: all .2s;
}
.fbadge:hover {
    background: #22c55e;
    border-color: #22c55e;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(34,197,94,.3);
}
.fbadge i { color: #22c55e; transition: color .2s; }
.fbadge:hover i { color: #fff; }

/* ── Column headings ── */
.footer-heading {
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .12em;
    color: #14532d;
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    gap: .45rem;
    padding-bottom: .6rem;
    border-bottom: 2px solid #bbf7d0;
    position: relative;
}
.footer-heading::before {
    content: '';
    position: absolute;
    bottom: -2px; left: 0;
    width: 2rem; height: 2px;
    background: linear-gradient(90deg, #22c55e, #fb923c);
    border-radius: 2px;
}
.footer-heading i { font-size: .85rem; color: #22c55e; }

/* ── Links ── */
.footer-links {
    list-style: none; padding: 0; margin: 0;
    display: flex; flex-direction: column; gap: .5rem;
}
.footer-links li {
    font-size: .875rem; color: #2d5a3d;
    display: flex; align-items: flex-start; gap: .55rem;
    line-height: 1.5;
}
.footer-links li i {
    color: #16a34a; font-size: .8rem;
    flex-shrink: 0; margin-top: 3px;
}
.footer-links a {
    color: #1f5c35; text-decoration: none;
    transition: color .2s, gap .2s;
    display: inline-flex; align-items: center; gap: .3rem;
}
.footer-links a:hover { color: #16a34a; }
.footer-links a:hover::before {
    content: '›';
    margin-right: 2px;
    font-weight: 700;
    color: #22c55e;
}

/* ── Social icons ── */
.footer-socials-wrap { margin-top: 1.5rem; }
.footer-social-label {
    font-size: .68rem; font-weight: 700;
    color: #9ca3af;
    text-transform: uppercase; letter-spacing: .1em;
    margin-bottom: .7rem;
}
.footer-socials { display: flex; gap: .5rem; }
.footer-socials a {
    width: 40px; height: 40px;
    border-radius: 12px;
    border: 1.5px solid #a7f3d0;
    display: flex; align-items: center; justify-content: center;
    color: #15803d; font-size: 1.05rem;
    background: #dcfce7;
    text-decoration: none;
    transition: all .25s cubic-bezier(.34,1.56,.64,1);
}
.social-fb:hover { background: #1877f2; border-color: #1877f2; color: #fff; transform: translateY(-4px) scale(1.1); box-shadow: 0 8px 20px rgba(24,119,242,.35); }
.social-ig:hover { background: linear-gradient(135deg,#f58529,#dd2a7b,#8134af); border-color: #dd2a7b; color: #fff; transform: translateY(-4px) scale(1.1); box-shadow: 0 8px 20px rgba(221,42,123,.35); }
.social-tk:hover { background: #111827; border-color: #69c9d0; color: #fff; transform: translateY(-4px) scale(1.1); box-shadow: 0 8px 20px rgba(0,0,0,.25); }

/* ── Bottom bar ── */
.footer-bottom {
    border-top: 1.5px solid #a7f3d0;
    background: #d1fae5;
    padding: 1.1rem 0;
}
.footer-bottom-inner {
    padding: 0 5vw;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .5rem;
    font-size: .8rem;
    color: #1f5c35;
}
.footer-bottom-fruits {
    font-size: 1.05rem; letter-spacing: .18em;
    filter: saturate(1.3);
    animation: fruitFloat 3s ease-in-out infinite;
}
@keyframes fruitFloat {
    0%, 100% { transform: translateY(0); }
    50%       { transform: translateY(-3px); }
}
.footer-credit {
    color: #14532d; font-weight: 600;
    font-size: .8rem;
}
.footer-credit span { color: #ef4444; }

/* ── Dark mode overrides ── */
[data-theme="dark"] .site-footer {
    background: #0a0f0d;
    color: #d1fae5;
}
[data-theme="dark"] .footer-card-wrap {
    background: #0d1f12;
    border-top-color: rgba(34,197,94,0.2);
    box-shadow: 0 -2px 24px rgba(34,197,94,0.06);
}
[data-theme="dark"] .footer-body { background: #0d1f12; }
[data-theme="dark"] .footer-brand-name { color: #f0fdf4; }
[data-theme="dark"] .footer-desc { color: #6ee7b7; }
[data-theme="dark"] .footer-heading { color: #f0fdf4; border-bottom-color: rgba(255,255,255,.08); }
[data-theme="dark"] .footer-links li { color: #86efac; }
[data-theme="dark"] .footer-links a { color: #a7f3d0; }
[data-theme="dark"] .footer-links a:hover { color: #ffffff; }
[data-theme="dark"] .footer-brand-sub { color: #6ee7b7; }
[data-theme="dark"] .footer-social-label { color: #6ee7b7; }
[data-theme="dark"] .footer-socials a { background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.1); color: #a7f3d0; }
[data-theme="dark"] .fbadge { background: rgba(34,197,94,.12); border-color: rgba(34,197,94,.25); color: #4ade80; }
[data-theme="dark"] .fbadge i { color: #4ade80; }
[data-theme="dark"] .footer-bottom { background: rgba(0,0,0,.35); border-top-color: rgba(255,255,255,.06); }
[data-theme="dark"] .footer-bottom-inner { color: #6ee7b7; }
[data-theme="dark"] .footer-credit { color: #d1fae5; }

/* ── Responsive ── */
@media (max-width: 960px) {
    .footer-inner { grid-template-columns: 1fr 1fr; gap: 2rem; }
    .fcol-brand { grid-column: 1 / -1; }
}
@media (max-width: 700px) {
    .footer-card-wrap { border-radius: 0; }
}
@media (max-width: 560px) {
    .footer-card-wrap { border-radius: 0; }
    .footer-inner { grid-template-columns: 1fr; padding: 0 1.5rem; }
    .footer-bottom-inner { flex-direction: column; text-align: center; }
}
</style>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AOS – Animate On Scroll (JS) -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 700,          // Thời gian animation (ms)
    easing: 'ease-out-cubic', // Easing mượt mà
    once: true,             // Chỉ chạy 1 lần khi scroll vào
    offset: 80,             // Khoảng cách từ đáy viewport để trigger
    delay: 0                // Delay mặc định
  });
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('form[action*="cart.php"]').forEach(form => {
        form.addEventListener('submit', async function(e) {
            const actionInput = form.querySelector('input[name="action"]');
            if (!actionInput || actionInput.value !== 'add') return;

            const submitter = e.submitter;
            if (submitter && submitter.name === 'buy_now') return;

            e.preventDefault();

            const productIdInput = form.querySelector('input[name="product_id"]');
            if (!productIdInput) return;

            const btn = submitter || form.querySelector('button[type="submit"]');
            if (!btn) return;
            
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="margin-right: 5px;"></span> Đang thêm...';

            const fd = new FormData();
            fd.append('action', 'ajax_add');
            fd.append('product_id', productIdInput.value);

            try {
                const res = await fetch('<?php echo BASE_URL; ?>cart.php', {
                    method: 'POST',
                    body: fd,
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                });
                const data = await res.json();
                
                if (data.ok) {
                    let cartBadge = document.querySelector('.cart-badge');
                    if (cartBadge) {
                        cartBadge.textContent = data.cartCount;
                        cartBadge.style.display = 'flex';
                    } else {
                        const cartLink = document.querySelector('a[href*="cart.php"]');
                        if (cartLink) {
                            cartBadge = document.createElement('span');
                            cartBadge.className = 'cart-badge';
                            cartBadge.textContent = data.cartCount;
                            cartLink.appendChild(cartBadge);
                        }
                    }

                    // User request: "không bấm được như hình ảnh này"
                    btn.innerHTML = origHtml;
                    btn.disabled = true;
                    btn.style.opacity = '0.65';
                    btn.style.cursor = 'not-allowed';

                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        alert(data.error || 'Có lỗi xảy ra!');
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }
            } catch (err) {
                alert('Không thể kết nối đến máy chủ.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    });
});
</script>
</body>
</html>
