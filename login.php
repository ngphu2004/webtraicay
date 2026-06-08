<?php
/*
 * ============================================================
 * FILE: login.php
 * MỤC ĐÍCH: Trang đăng nhập và đăng ký tài khoản người dùng (và admin).
 * LIÊN QUAN:
 *   - Hai tab: "Đăng nhập" và "Tạo tài khoản".
 *   - Đăng nhập admin: kiểm tra bảng `admin`, dùng md5 password.
 *   - Đăng nhập user: kiểm tra bảng `users`, dùng password_verify (bcrypt).
 *   - Sau đăng nhập admin → redirect admin/index.php.
 *   - Sau đăng nhập user → redirect về ?redirect= (hoặc trang chủ).
 *   - Ảnh slideshow bên trái lấy từ thư mục picture/dang nhap/.
 *   - File có layout riêng (không dùng includes/header.php & footer.php).
 * ============================================================
 */
require_once __DIR__ . '/config.php';

function safeRedirectUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') return BASE_URL;
    if (preg_match('#^https?://#i', $url)) return BASE_URL;
    if (str_starts_with($url, '//')) return BASE_URL;
    if (str_starts_with($url, '/')) {
        return rtrim(BASE_URL, '/') . $url;
    }
    return BASE_URL . ltrim($url, '/');
}

$redirect = $_GET['redirect'] ?? '';
$redirectUrl = safeRedirectUrl($redirect);

if (!empty($_SESSION['admin_id']) && ($_SESSION['admin_role'] ?? 0) == 1) {
    header('Location: ' . BASE_URL . 'admin/index.php');
    exit;
}
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . $redirectUrl);
    exit;
}

$errors = [];
$activeTab = 'login';

// Xử lý đăng ký tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'register') {
    $activeTab = 'register';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Mật khẩu nhập lại không khớp.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email đã được đăng ký.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (:name, :email, :password)');
            $stmt->execute([':name' => $name, ':email' => $email, ':password' => $hash]);
            // Xóa sạch session admin nếu tồn tại, tạo ID session mới
            session_regenerate_id(true);
            unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            header('Location: ' . $redirectUrl);
            exit;
        }
    }
}

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM admin WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();
        if ($admin && (int)$admin['role'] === 1 && ($admin['password'] === md5($password))) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_role'] = (int)$admin['role'];
            session_write_close();
            header('Location: ' . BASE_URL . 'admin/index.php');
            exit;
        } else {
            // Đăng nhập admin thất bại — thử đăng nhập với tài khoản user bình thường
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                // Xóa sạch session cũ (có thể có admin_id), tạo mới để bảo mật
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header('Location: ' . $redirectUrl);
                exit;
            } else {
                $errors[] = 'Email hoặc mật khẩu không đúng.';
            }
        }
    }
}

// Quét ảnh từ thư mục picture/dang nhap/
$pictureDir = __DIR__ . '/picture/dang nhap/';
$slideImages = [];
if (is_dir($pictureDir)) {
    $allowed = ['jpg','jpeg','png','gif','webp','avif'];
    foreach (scandir($pictureDir) as $f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $slideImages[] = BASE_URL . 'picture/dang%20nhap/' . rawurlencode($f);
        }
    }
}
// Dùng nền gradient nếu không có ảnh nào trong thư mục
$hasImages = !empty($slideImages);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập – PhuTrung Fruit</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS – Animate On Scroll (CSS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            height: 100%;
            font-family: 'Be Vietnam Pro', sans-serif;
            background: #f0f4f8;
            overflow: hidden;
        }

        /* ===== PAGE LOAD ANIMATION ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(60px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-60px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 4px 14px rgba(34,197,94,.35), 0 0 0 0 rgba(34,197,94,.4); }
            50%       { box-shadow: 0 4px 20px rgba(34,197,94,.5),  0 0 0 8px rgba(34,197,94,0); }
        }
        @keyframes shimmer {
            0%   { background-position: -200% center; }
            100% { background-position:  200% center; }
        }
        @keyframes kenBurns {
            0%   { transform: scale(1)    translate(0, 0); }
            100% { transform: scale(1.08) translate(-1%, -0.5%); }
        }
        @keyframes floatUp {
            0%   { transform: translateY(0)   rotate(0deg);   opacity: .7; }
            100% { transform: translateY(-110vh) rotate(720deg); opacity: 0; }
        }
        @keyframes badgePop {
            0%   { opacity: 0; transform: translateY(10px) scale(.9); }
            100% { opacity: 1; transform: translateY(0)    scale(1); }
        }
        @keyframes textReveal {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes ripple {
            to { transform: scale(4); opacity: 0; }
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        @keyframes tabSlide {
            from { opacity: 0; transform: translateX(12px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes inputFocusBounce {
            0%   { transform: scale(1); }
            40%  { transform: scale(1.04); }
            100% { transform: scale(1); }
        }

        /* ===== LAYOUT ===== */
        .login-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* ===== LEFT PANEL – Slideshow ===== */
        .login-left {
            flex: 1 1 55%;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #0d4a1f, #22c55e);
            animation: slideInLeft .8s cubic-bezier(.22,1,.36,1) both;
        }

        /* Particle canvas */
        #particleCanvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
            pointer-events: none;
        }

        .slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.2s ease-in-out;
            z-index: 0;
            animation: kenBurns 8s ease-in-out forwards;
            animation-play-state: paused;
        }
        .slide.active {
            opacity: 1;
            animation-play-state: running;
        }

        /* Overlay + text */
        .slide-overlay {
            position: absolute;
            inset: 0;
            z-index: 3;
            background: linear-gradient(
                to bottom,
                rgba(0,0,0,.1) 0%,
                rgba(0,0,0,.6) 100%
            );
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 3rem;
        }

        .slide-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255,255,255,.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,.35);
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: .35rem 1.1rem;
            border-radius: 999px;
            margin-bottom: 1rem;
            width: fit-content;
            animation: badgePop .6s .9s cubic-bezier(.34,1.56,.64,1) both;
        }

        .slide-title {
            font-size: clamp(1.6rem, 3.5vw, 2.8rem);
            font-weight: 800;
            color: #fff;
            line-height: 1.2;
            margin-bottom: .75rem;
            text-shadow: 0 2px 16px rgba(0,0,0,.4);
            animation: textReveal .7s 1.1s ease both;
        }
        .slide-title span {
            background: linear-gradient(90deg, #4ade80, #fbbf24, #4ade80);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shimmer 3s linear infinite;
        }
        .slide-sub {
            color: rgba(255,255,255,.85);
            font-size: .92rem;
            line-height: 1.65;
            max-width: 38ch;
            animation: textReveal .7s 1.3s ease both;
        }

        /* Dot indicators */
        .slide-dots {
            position: absolute;
            bottom: 1.5rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: .45rem;
            z-index: 4;
        }
        .slide-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,.4);
            cursor: pointer;
            transition: all .4s cubic-bezier(.34,1.56,.64,1);
            border: none;
        }
        .slide-dot.active {
            background: #fff;
            width: 24px;
            border-radius: 4px;
        }
        .slide-dot:hover:not(.active) {
            background: rgba(255,255,255,.7);
            transform: scale(1.3);
        }

        /* ===== RIGHT PANEL – Form ===== */
        .login-right {
            flex: 0 0 420px;
            min-width: 340px;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 2.5rem;
            overflow-y: auto;
            position: relative;
            animation: slideInRight .8s .15s cubic-bezier(.22,1,.36,1) both;
        }
        /* Decorative top-right corner accent */
        .login-right::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 180px;
            height: 180px;
            background: radial-gradient(circle, rgba(34,197,94,.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .login-right::after {
            content: '';
            position: absolute;
            bottom: -40px;
            left: -40px;
            width: 140px;
            height: 140px;
            background: radial-gradient(circle, rgba(34,197,94,.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .login-logo {
            display: flex;
            align-items: center;
            gap: .65rem;
            margin-bottom: 2.2rem;
            animation: fadeInUp .6s .3s ease both;
        }
        .login-logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.3rem;
            animation: pulseGlow 3s 1.5s ease-in-out infinite;
            transition: transform .3s;
        }
        .login-logo-icon:hover { transform: rotate(-8deg) scale(1.1); }
        .login-logo-text {
            font-size: 1.1rem;
            font-weight: 800;
            color: #1a1a2e;
            line-height: 1.2;
        }
        .login-logo-sub {
            font-size: .72rem;
            color: #6b7280;
            font-weight: 500;
        }

        /* ===== TABS ===== */
        .tab-bar {
            display: flex;
            background: #f3f4f6;
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 1.8rem;
            position: relative;
            animation: fadeInUp .6s .45s ease both;
        }
        /* Sliding pill indicator */
        .tab-indicator {
            position: absolute;
            top: 4px;
            bottom: 4px;
            width: calc(50% - 4px);
            background: #fff;
            border-radius: 9px;
            box-shadow: 0 2px 8px rgba(0,0,0,.1);
            transition: transform .3s cubic-bezier(.34,1.56,.64,1);
            z-index: 0;
            left: 4px;
        }
        .tab-indicator.on-register { transform: translateX(calc(100% + 4px)); }
        .tab-btn {
            flex: 1;
            padding: .55rem 0;
            border: none;
            background: transparent;
            border-radius: 9px;
            font-size: .88rem;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
            transition: color .25s;
            position: relative;
            z-index: 1;
        }
        .tab-btn.active { color: #16a34a; }

        .tab-pane { display: none; }
        .tab-pane.active {
            display: block;
            animation: tabSlide .3s ease both;
        }

        /* ===== FORM FIELDS ===== */
        .field-group { margin-bottom: 1.15rem; }
        .field-label {
            display: block;
            font-size: .78rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .38rem;
            letter-spacing: .03em;
            transition: color .2s;
        }
        .field-group:focus-within .field-label { color: #16a34a; }

        .field-wrap { position: relative; }
        .field-icon {
            position: absolute;
            left: .9rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1rem;
            pointer-events: none;
            transition: color .25s, transform .25s;
        }
        .field-wrap:focus-within .field-icon {
            color: #22c55e;
            transform: translateY(-50%) scale(1.15);
        }
        .field-input {
            width: 100%;
            padding: .65rem .9rem .65rem 2.45rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: .9rem;
            font-family: inherit;
            color: #1f2937;
            background: #fafafa;
            transition: border-color .25s, box-shadow .25s, background .25s;
            outline: none;
        }
        .field-input:focus {
            border-color: #22c55e;
            background: #fff;
            box-shadow: 0 0 0 3.5px rgba(34,197,94,.14);
            animation: inputFocusBounce .25s ease;
        }
        .toggle-pw {
            position: absolute;
            right: .9rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            font-size: 1rem;
            padding: 0;
            line-height: 1;
            transition: color .2s, transform .2s;
        }
        .toggle-pw:hover { color: #22c55e; transform: translateY(-50%) scale(1.2); }

        /* Checkbox */
        .remember-row {
            display: flex;
            align-items: center;
            gap: .45rem;
            margin-bottom: 1.4rem;
        }
        .remember-row input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #22c55e;
            cursor: pointer;
        }
        .remember-row label {
            font-size: .82rem;
            color: #4b5563;
            cursor: pointer;
        }

        /* ===== BUTTONS ===== */
        .btn-login {
            display: block;
            width: 100%;
            padding: .76rem;
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 60%, #15803d 100%);
            background-size: 200% auto;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: .95rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(34,197,94,.35);
            transition: background-position .4s, transform .2s, box-shadow .2s;
            margin-bottom: .9rem;
            position: relative;
            overflow: hidden;
        }
        .btn-login:hover {
            background-position: right center;
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(34,197,94,.45);
        }
        .btn-login:active { transform: translateY(0); }
        /* Ripple */
        .btn-login .ripple-circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,.35);
            transform: scale(0);
            animation: ripple .6s linear;
            pointer-events: none;
        }
        /* Loading state */
        .btn-login.loading {
            pointer-events: none;
            opacity: .85;
        }
        .btn-login.loading::after {
            content: '';
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 2.5px solid rgba(255,255,255,.5);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
            margin-left: .5rem;
            vertical-align: middle;
        }
        .btn-login.loading .btn-label { opacity: .6; }

        /* Error alert */
        .login-alert {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            border-radius: 10px;
            padding: .7rem 1rem;
            font-size: .84rem;
            margin-bottom: 1.2rem;
            animation: fadeInUp .4s ease;
        }

        /* Footer link */
        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            margin-top: 1.8rem;
            color: #6b7280;
            font-size: .82rem;
            text-decoration: none;
            transition: color .25s, gap .25s;
            animation: fadeInUp .6s .8s ease both;
        }
        .back-link:hover { color: #22c55e; gap: .55rem; }
        .back-link i { transition: transform .25s; }
        .back-link:hover i { transform: translateX(-3px); }

        /* ===== STAGGERED FIELD ANIMATIONS ===== */
        #tab-login .field-group:nth-child(1)  { animation: fadeInUp .5s .5s ease both; }
        #tab-login .field-group:nth-child(2)  { animation: fadeInUp .5s .6s ease both; }
        #tab-login .remember-row             { animation: fadeInUp .5s .7s ease both; }
        #tab-login .btn-login                { animation: fadeInUp .5s .75s ease both; }
        #tab-register .field-group:nth-child(1){ animation: fadeInUp .5s .5s ease both; }
        #tab-register .field-group:nth-child(2){ animation: fadeInUp .5s .58s ease both; }
        #tab-register .field-group:nth-child(3){ animation: fadeInUp .5s .66s ease both; }
        #tab-register .field-group:nth-child(4){ animation: fadeInUp .5s .74s ease both; }
        #tab-register .btn-login             { animation: fadeInUp .5s .82s ease both; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            html, body { overflow: auto; }
            .login-left { display: none; }
            .login-right {
                flex: 1;
                min-width: unset;
                padding: 2rem 1.5rem;
            }
        }

        /* ===== NO-IMAGE FALLBACK ===== */
        .left-fallback {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, #0d4a1f 0%, #166534 50%, #15803d 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #fff;
            text-align: center;
            padding: 3rem;
            z-index: 1;
        }
        .left-fallback i { font-size: 5rem; opacity: .6; margin-bottom: 1.5rem; animation: floatUp 6s ease-in-out infinite alternate; }
        .left-fallback h2 { font-size: 2rem; font-weight: 800; margin-bottom: .75rem; }
        .left-fallback p { color: rgba(255,255,255,.75); line-height: 1.7; }
    </style>
</head>
<body>
<div class="login-wrapper">

    <!-- ===== LEFT: Slideshow ===== -->
    <div class="login-left" id="loginSlider">
        <canvas id="particleCanvas"></canvas>
        <?php if ($hasImages): ?>
            <?php foreach ($slideImages as $i => $img): ?>
                <div class="slide <?= $i === 0 ? 'active' : '' ?>"
                     style="background-image: url('<?= htmlspecialchars($img) ?>')">
                </div>
            <?php endforeach; ?>

            <div class="slide-overlay">
                <div class="slide-badge">
                    <i class="bi bi-stars"></i> Trái cây tươi ngon
                </div>
                <h2 class="slide-title">Chào mừng<br>đến với <span>cửa hàng!</span></h2>
                <p class="slide-sub">Đăng nhập để khám phá hàng ngàn sản phẩm hoa quả tươi sạch, nhập khẩu chính hãng, giao hàng tận nơi.</p>
            </div>

            <div class="slide-dots">
                <?php foreach ($slideImages as $i => $img): ?>
                    <button class="slide-dot <?= $i === 0 ? 'active' : '' ?>"
                            data-index="<?= $i ?>" aria-label="Slide <?= $i+1 ?>"></button>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="left-fallback">
                <i class="bi bi-basket2-fill"></i>
                <h2>PhuTrung Fruit</h2>
                <p>Hoa quả tươi sạch nhập khẩu<br>chính hãng – giao hàng nhanh</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== RIGHT: Form ===== -->
    <div class="login-right">

        <!-- Logo -->
        <div class="login-logo" data-aos="fade-up" data-aos-delay="50" data-aos-duration="600">
            <div class="login-logo-icon">
                <i class="bi bi-basket2-fill"></i>
            </div>
            <div>
                <div class="login-logo-text">PhuTrung Fruit</div>
                <div class="login-logo-sub">Tươi ngon – Uy tín – Chất lượng</div>
            </div>
        </div>

        <!-- Error -->
        <?php if ($errors): ?>
            <div class="login-alert">
                <?php foreach ($errors as $e): ?>
                    <div><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tab-bar" role="tablist" id="tabBar" data-aos="fade-up" data-aos-delay="120" data-aos-duration="600">
            <div class="tab-indicator <?= $activeTab === 'register' ? 'on-register' : '' ?>" id="tabIndicator"></div>
            <button class="tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>"
                    onclick="switchTab('login')" type="button" id="tabBtnLogin">Đăng nhập</button>
            <button class="tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>"
                    onclick="switchTab('register')" type="button" id="tabBtnRegister">Tạo tài khoản</button>
        </div>

        <!-- Login form -->
        <div class="tab-pane <?= $activeTab === 'login' ? 'active' : '' ?>" id="tab-login">
            <form method="post" action="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <input type="hidden" name="form_type" value="login">

                <div class="field-group">
                    <label class="field-label" for="login-email">Email</label>
                    <div class="field-wrap">
                        <i class="bi bi-envelope field-icon"></i>
                        <input id="login-email" type="email" name="email" class="field-input"
                               placeholder="your@email.com" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label" for="login-pw">Mật khẩu</label>
                    <div class="field-wrap">
                        <i class="bi bi-lock field-icon"></i>
                        <input id="login-pw" type="password" name="password" class="field-input"
                               placeholder="••••••••" required>
                        <button type="button" class="toggle-pw" onclick="togglePw('login-pw', this)">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <div class="remember-row">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Ghi nhớ đăng nhập</label>
                </div>

                <button type="submit" class="btn-login" id="btnLoginSubmit">
                    <span class="btn-label"><i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập</span>
                </button>
            </form>
        </div>

        <!-- Register form -->
        <div class="tab-pane <?= $activeTab === 'register' ? 'active' : '' ?>" id="tab-register">
            <form method="post" action="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <input type="hidden" name="form_type" value="register">

                <div class="field-group">
                    <label class="field-label" for="reg-name">Họ và tên</label>
                    <div class="field-wrap">
                        <i class="bi bi-person field-icon"></i>
                        <input id="reg-name" type="text" name="name" class="field-input"
                               placeholder="Nguyễn Văn A" required
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label" for="reg-email">Email</label>
                    <div class="field-wrap">
                        <i class="bi bi-envelope field-icon"></i>
                        <input id="reg-email" type="email" name="email" class="field-input"
                               placeholder="your@email.com" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label" for="reg-pw">Mật khẩu</label>
                    <div class="field-wrap">
                        <i class="bi bi-lock field-icon"></i>
                        <input id="reg-pw" type="password" name="password" class="field-input"
                               placeholder="Tối thiểu 6 ký tự" required>
                        <button type="button" class="toggle-pw" onclick="togglePw('reg-pw', this)">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label" for="reg-confirm">Xác nhận mật khẩu</label>
                    <div class="field-wrap">
                        <i class="bi bi-lock-fill field-icon"></i>
                        <input id="reg-confirm" type="password" name="confirm_password" class="field-input"
                               placeholder="Nhập lại mật khẩu" required>
                        <button type="button" class="toggle-pw" onclick="togglePw('reg-confirm', this)">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnRegisterSubmit">
                    <span class="btn-label"><i class="bi bi-person-plus me-1"></i> Tạo tài khoản</span>
                </button>
            </form>
        </div>

        <a class="back-link" href="<?= BASE_URL ?>">
            <i class="bi bi-arrow-left"></i> Quay lại trang chủ
        </a>
    </div>
</div>

<script>
/* =============================================
   TAB SWITCH – with sliding pill indicator
   ============================================= */
function switchTab(name) {
    const indicator = document.getElementById('tabIndicator');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    if (name === 'login') {
        document.getElementById('tabBtnLogin').classList.add('active');
        indicator.classList.remove('on-register');
    } else {
        document.getElementById('tabBtnRegister').classList.add('active');
        indicator.classList.add('on-register');
    }
}

/* =============================================
   SHOW / HIDE PASSWORD
   ============================================= */
function togglePw(inputId, btn) {
    const inp  = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye-slash';
    }
}

/* =============================================
   RIPPLE EFFECT on buttons
   ============================================= */
function addRipple(btn, e) {
    const rect   = btn.getBoundingClientRect();
    const size   = Math.max(rect.width, rect.height);
    const x      = e.clientX - rect.left - size / 2;
    const y      = e.clientY - rect.top  - size / 2;
    const circle = document.createElement('span');
    circle.classList.add('ripple-circle');
    circle.style.cssText = `width:${size}px;height:${size}px;left:${x}px;top:${y}px`;
    btn.appendChild(circle);
    circle.addEventListener('animationend', () => circle.remove());
}
document.querySelectorAll('.btn-login').forEach(btn => {
    btn.addEventListener('click', e => addRipple(btn, e));
});

/* =============================================
   LOADING SPINNER on form submit
   ============================================= */
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const btn = this.querySelector('.btn-login');
        if (btn) btn.classList.add('loading');
    });
});

/* =============================================
   SLIDESHOW – Ken Burns + auto advance
   ============================================= */
(function () {
    const slides = document.querySelectorAll('.slide');
    const dots   = document.querySelectorAll('.slide-dot');
    if (!slides.length) return;

    let current = 0;
    const total = slides.length;

    function goTo(idx) {
        slides[current].classList.remove('active');
        dots[current]?.classList.remove('active');
        current = (idx + total) % total;
        slides[current].classList.add('active');
        dots[current]?.classList.add('active');
    }

    // Auto-advance every 5s
    let timer = setInterval(() => goTo(current + 1), 5000);

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            clearInterval(timer);
            goTo(i);
            timer = setInterval(() => goTo(current + 1), 5000);
        });
    });
})();

/* =============================================
   FLOATING PARTICLES (canvas)
   ============================================= */
(function () {
    const canvas = document.getElementById('particleCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const emojis = ['🍎','🍊','🍋','🍇','🍓','🥭','🍍','🍑','🍒','🥝','🍈','🫐'];

    function resize() {
        const parent = canvas.parentElement;
        canvas.width  = parent ? parent.offsetWidth  : window.innerWidth;
        canvas.height = parent ? parent.offsetHeight : window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    const particles = Array.from({ length: 18 }, () => createParticle(true));

    function createParticle(initRandom) {
        const size = 14 + Math.random() * 18;
        return {
            x:     Math.random() * (canvas.width || 800),
            y:     initRandom ? Math.random() * (canvas.height || 600)
                              : (canvas.height || 600) + size * 2,
            size,
            speed:  0.4 + Math.random() * 0.7,
            drift:  (Math.random() - .5) * 0.35,
            rotate: Math.random() * Math.PI * 2,
            rotSpeed: (Math.random() - .5) * 0.025,
            opacity: 0.45 + Math.random() * 0.4,
            emoji:  emojis[Math.floor(Math.random() * emojis.length)],
        };
    }

    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        particles.forEach(p => {
            ctx.save();
            ctx.globalAlpha = p.opacity;
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rotate);
            ctx.font = `${p.size}px serif`;
            ctx.textAlign  = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(p.emoji, 0, 0);
            ctx.restore();

            p.y       -= p.speed;
            p.x       += p.drift;
            p.rotate  += p.rotSpeed;

            if (p.y < -p.size * 2) Object.assign(p, createParticle(false));
        });
        requestAnimationFrame(draw);
    }
    draw();
})();
</script>

<!-- AOS – Animate On Scroll (JS) — dùng offset nhỏ vì trang không scroll nhiều -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 650,
    easing: 'ease-out-cubic',
    once: true,
    offset: 20   // Trigger ngay khi phần tử vào viewport (offset nhỏ do body overflow:hidden)
  });
</script>
</body>

</html>
