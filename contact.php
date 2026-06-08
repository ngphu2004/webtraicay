<?php
require_once __DIR__ . '/config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['contact_name'] ?? '');
    $email   = trim($_POST['contact_email'] ?? '');
    $subject = trim($_POST['contact_subject'] ?? '');
    $message = trim($_POST['contact_message'] ?? '');

    if (!$name || !$email || !$subject || !$message) {
        $error = 'Vui lòng điền đầy đủ tất cả các trường.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không hợp lệ.';
    } else {
        // Lưu vào DB nếu muốn, hoặc chỉ hiển thị thành công
        // Hiện tại: lưu vào bảng contact_messages nếu tồn tại
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                subject VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                is_read TINYINT(1) NOT NULL DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)");
            $stmt->execute([$name, $email, $subject, $message]);
        } catch (Exception $e) { /* Bỏ qua nếu lỗi */ }
        $success = 'Tin nhắn của bạn đã được gửi thành công! Chúng tôi sẽ phản hồi trong vòng 24 giờ.';
    }
}

include __DIR__ . '/includes/header.php';
?>
<style>
.contact-hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #3730a3 50%, #4f46e5 100%);
    border-radius: 20px; padding: 3.5rem 3rem; color: #fff; margin-bottom: 3rem;
    position: relative; overflow: hidden;
}
.contact-hero::before {
    content: ''; position: absolute; top: -60px; right: -60px;
    width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.05);
}
.contact-hero h1 { font-size: clamp(1.8rem,3.5vw,2.6rem); font-weight:900; margin-bottom:.75rem; }
.contact-hero p { color: rgba(255,255,255,.8); font-size:1rem; line-height:1.7; max-width:500px; }

.contact-card {
    background: var(--bg-card); border: 1px solid var(--border);
    border-radius: 16px; padding: 2rem;
    box-shadow: var(--shadow-sm);
}
.contact-info-item {
    display: flex; align-items: flex-start; gap: 1rem;
    padding: 1.25rem 0; border-bottom: 1px solid var(--border);
}
.contact-info-item:last-child { border-bottom: none; padding-bottom: 0; }
.contact-info-icon {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem; flex-shrink: 0;
}
.contact-info-label { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); margin-bottom: .2rem; }
.contact-info-value { font-size: .95rem; font-weight: 600; color: var(--text-heading); }
.contact-info-value a { color: var(--primary); text-decoration: none; }
.contact-info-value a:hover { text-decoration: underline; }

.form-card {
    background: var(--bg-card); border: 1px solid var(--border);
    border-radius: 16px; padding: 2rem; box-shadow: var(--shadow-sm);
}
.co-label { font-size: .82rem; font-weight: 700; color: var(--text-heading); margin-bottom: .4rem; display: block; }
.co-input {
    width: 100%; border: 1.5px solid var(--border); border-radius: 10px;
    padding: .65rem .9rem; font-family: 'Outfit', sans-serif; font-size: .92rem;
    outline: none; transition: border-color .2s, box-shadow .2s;
    background: var(--bg-card); color: var(--text-body);
}
.co-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(34,197,94,.1); }
textarea.co-input { resize: vertical; min-height: 140px; }
.btn-send {
    display: flex; align-items: center; justify-content: center; gap: .5rem;
    width: 100%; padding: .85rem; border-radius: 12px; border: none;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #fff; font-family: 'Outfit', sans-serif; font-size: 1rem;
    font-weight: 800; cursor: pointer; box-shadow: 0 4px 18px rgba(34,197,94,.35);
    transition: all .22s;
}
.btn-send:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(34,197,94,.45); }
.social-link {
    display: flex; align-items: center; gap: .75rem;
    padding: .85rem 1rem; border: 1.5px solid var(--border); border-radius: 12px;
    text-decoration: none; color: var(--text-body); font-weight: 600; font-size: .9rem;
    transition: all .2s;
}
.social-link:hover { border-color: var(--primary); background: var(--green-50); color: var(--primary-dark); transform: translateY(-2px); }
.social-link i { font-size: 1.3rem; }
</style>

<!-- Hero -->
<div class="contact-hero">
    <div style="position:relative;z-index:2">
        <div style="display:inline-flex;align-items:center;gap:.5rem;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:999px;padding:.3rem 1rem;font-size:.8rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-bottom:1.25rem;">
            <i class="bi bi-chat-dots-fill"></i> Liên hệ với chúng tôi
        </div>
        <h1>Chúng Tôi Luôn Sẵn Sàng Hỗ Trợ!</h1>
        <p>Có thắc mắc về sản phẩm, đơn hàng hay cần tư vấn? Hãy liên hệ ngay — đội ngũ Phú Trung Quả sẽ phản hồi trong thời gian sớm nhất.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Info -->
    <div class="col-lg-5">
        <div class="contact-card mb-4">
            <h5 style="font-weight:800;color:var(--text-heading);margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
                <i class="bi bi-info-circle-fill" style="color:var(--primary)"></i> Thông tin liên hệ
            </h5>
            <div class="contact-info-item">
                <div class="contact-info-icon" style="background:#dcfce7;color:#16a34a"><i class="bi bi-geo-alt-fill"></i></div>
                <div>
                    <div class="contact-info-label">Địa chỉ</div>
                    <div class="contact-info-value">123 Đường Lý Bôn, Tỉnh Hưng Yên</div>
                </div>
            </div>
            <div class="contact-info-item">
                <div class="contact-info-icon" style="background:#dbeafe;color:#2563eb"><i class="bi bi-telephone-fill"></i></div>
                <div>
                    <div class="contact-info-label">Điện thoại</div>
                    <div class="contact-info-value"><a href="tel:0987654321">0987 654 321</a></div>
                </div>
            </div>
            <div class="contact-info-item">
                <div class="contact-info-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-envelope-fill"></i></div>
                <div>
                    <div class="contact-info-label">Email</div>
                    <div class="contact-info-value"><a href="mailto:phuvanthen@gmail.com">phuvanthen@gmail.com</a></div>
                </div>
            </div>
            <div class="contact-info-item">
                <div class="contact-info-icon" style="background:#f3e8ff;color:#7c3aed"><i class="bi bi-clock-fill"></i></div>
                <div>
                    <div class="contact-info-label">Giờ làm việc</div>
                    <div class="contact-info-value">Thứ 2 – Chủ nhật: 7:00 – 21:00</div>
                </div>
            </div>
        </div>

        <div class="contact-card">
            <h5 style="font-weight:800;color:var(--text-heading);margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem;">
                <i class="bi bi-share-fill" style="color:var(--primary)"></i> Mạng xã hội
            </h5>
            <div class="d-flex flex-column gap-3">
                <a href="https://www.facebook.com/ngphu2004/" target="_blank" rel="noopener noreferrer" class="social-link"><i class="bi bi-facebook" style="color:#1877f2"></i> Facebook — Phú Trung Quả</a>
                <a href="https://www.instagram.com/phuvanthen/" target="_blank" rel="noopener noreferrer" class="social-link"><i class="bi bi-instagram" style="color:#e1306c"></i> Instagram — @phuvanthen</a>
                <a href="https://www.tiktok.com/@ngphu2004" target="_blank" rel="noopener noreferrer" class="social-link"><i class="bi bi-tiktok" style="color:#000"></i> TikTok — @ngphu2004</a>
            </div>
        </div>
    </div>

    <!-- Right: Form -->
    <div class="col-lg-7">
        <div class="form-card">
            <h5 style="font-weight:800;color:var(--text-heading);margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
                <i class="bi bi-send-fill" style="color:var(--primary)"></i> Gửi tin nhắn cho chúng tôi
            </h5>

            <?php if ($success): ?>
            <div style="background:#dcfce7;border:1.5px solid #86efac;border-radius:12px;padding:1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;">
                <i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:1.4rem;flex-shrink:0"></i>
                <div>
                    <div style="font-weight:700;color:#166534">Gửi thành công!</div>
                    <div style="font-size:.88rem;color:#15803d"><?= htmlspecialchars($success) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div style="background:#fee2e2;border:1.5px solid #fca5a5;border-radius:12px;padding:1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.75rem;">
                <i class="bi bi-exclamation-circle-fill" style="color:#dc2626;font-size:1.4rem;flex-shrink:0"></i>
                <div style="font-weight:600;color:#991b1b"><?= htmlspecialchars($error) ?></div>
            </div>
            <?php endif; ?>

            <form method="post" id="contactForm">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="co-label">Họ và tên <span style="color:#ef4444">*</span></label>
                        <input type="text" name="contact_name" class="co-input" placeholder="Nguyễn Văn A"
                               value="<?= htmlspecialchars($_POST['contact_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="co-label">Email <span style="color:#ef4444">*</span></label>
                        <input type="email" name="contact_email" class="co-input" placeholder="email@example.com"
                               value="<?= htmlspecialchars($_POST['contact_email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="co-label">Chủ đề <span style="color:#ef4444">*</span></label>
                    <select name="contact_subject" class="co-input" required>
                        <option value="" disabled <?= empty($_POST['contact_subject']) ? 'selected' : '' ?>>-- Chọn chủ đề --</option>
                        <option value="Tư vấn sản phẩm" <?= ($_POST['contact_subject'] ?? '') === 'Tư vấn sản phẩm' ? 'selected' : '' ?>>🍊 Tư vấn sản phẩm</option>
                        <option value="Hỏi về đơn hàng" <?= ($_POST['contact_subject'] ?? '') === 'Hỏi về đơn hàng' ? 'selected' : '' ?>>📦 Hỏi về đơn hàng</option>
                        <option value="Đổi trả hàng" <?= ($_POST['contact_subject'] ?? '') === 'Đổi trả hàng' ? 'selected' : '' ?>>🔄 Đổi trả hàng</option>
                        <option value="Hợp tác kinh doanh" <?= ($_POST['contact_subject'] ?? '') === 'Hợp tác kinh doanh' ? 'selected' : '' ?>>🤝 Hợp tác kinh doanh</option>
                        <option value="Góp ý / Phản hồi" <?= ($_POST['contact_subject'] ?? '') === 'Góp ý / Phản hồi' ? 'selected' : '' ?>>💬 Góp ý / Phản hồi</option>
                        <option value="Khác" <?= ($_POST['contact_subject'] ?? '') === 'Khác' ? 'selected' : '' ?>>❓ Khác</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="co-label">Nội dung tin nhắn <span style="color:#ef4444">*</span></label>
                    <textarea name="contact_message" class="co-input" placeholder="Nhập nội dung bạn muốn chia sẻ với chúng tôi..." required><?= htmlspecialchars($_POST['contact_message'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn-send" id="btnSend">
                    <i class="bi bi-send-fill"></i> Gửi tin nhắn
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('contactForm').addEventListener('submit', function() {
    const btn = document.getElementById('btnSend');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Đang gửi...';
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
