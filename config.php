<?php
/*
 * ============================================================
 * FILE: config.php
 * MỤC ĐÍCH: Cấu hình trung tâm của toàn bộ dự án BanHoaQua.
 *           File này được include đầu tiên ở MỌI trang PHP.
 * LIÊN QUAN: Tất cả các file .php trong dự án đều require file này.
 * ============================================================
 *
 * NỘI DUNG:
 *  1. Hằng số kết nối database (DB_HOST, DB_NAME, DB_USER, DB_PASS)
 *  2. BASE_URL – đường dẫn gốc của website (dùng tạo link đúng)
 *  3. Kết nối PDO tới MySQL
 *  4. Khởi động session
 *  5. Hàm getMediaHtml()        – hiển thị ảnh / video / YouTube
 *  6. Hàm is_product_in_season() – kiểm tra mùa vụ sản phẩm
 *  7. Hàm get_product_effective_stock() – tính tồn kho thực tế
 * ============================================================
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'banhoaqua');
define('DB_USER', 'root');
define('DB_PASS', '');

// Change this according to your virtual host / folder
// For example: http://localhost/BanHoaQua/
define('BASE_URL', 'http://localhost/BanHoaQua/');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    // Tăng giới hạn gói tin (tránh lỗi 1153 khi lưu nội dung lớn)
    $pdo->exec("SET GLOBAL max_allowed_packet = 67108864"); // 64 MB
} catch (PDOException $e) {
    die('Kết nối cơ sở dữ liệu thất bại: ' . $e->getMessage());
}

// Đảm bảo cookie session hợp lệ cho tất cả đường dẫn (kể cả /BanHoaQua/admin/)
// Nếu không có dòng này, cookie chỉ được gửi cho thư mục hiện tại
ini_set('session.cookie_path', '/');
session_start();

// Đảm bảo encoding UTF-8 cho toàn bộ ứng dụng
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// --- Các hàm hỗ trợ hiển thị media (ảnh / video) ---
function getMediaHtml($mediaPath, $class = '', $style = '', $width = '', $height = '', $isThumbnail = false) {
    if (empty($mediaPath)) {
        return "<img src=\"" . BASE_URL . "assets/images/products/no-image.png\" class=\"$class\" style=\"$style\" " . ($width ? "width=\"$width\" " : "") . ($height ? "height=\"$height\" " : "") . "alt=\"No Image\">";
    }
    $isUrl = preg_match('/^https?:\/\//i', $mediaPath);
    $isYoutube = $isUrl && preg_match('/(youtube\.com|youtu\.be)/i', $mediaPath);
    $pathForExt = $isUrl ? parse_url($mediaPath, PHP_URL_PATH) : $mediaPath;
    $isMp4 = strtolower(pathinfo($pathForExt ? $pathForExt : '', PATHINFO_EXTENSION)) === 'mp4';
    
    $src = $isUrl ? $mediaPath : BASE_URL . 'assets/images/products/' . $mediaPath;
    $widthAttr = $width ? "width=\"$width\" " : "";
    $heightAttr = $height ? "height=\"$height\" " : "";
    
    if ($isYoutube) {
        $videoId = '';
        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $mediaPath, $match)) {
            $videoId = $match[1];
        }
        if ($isThumbnail) {
            return "<img src=\"https://img.youtube.com/vi/{$videoId}/0.jpg\" class=\"$class\" style=\"$style\" {$widthAttr}{$heightAttr}alt=\"YouTube Video\">";
        } else {
            return "<iframe src=\"https://www.youtube.com/embed/{$videoId}\" class=\"$class\" style=\"$style\" {$widthAttr}{$heightAttr}frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture\" allowfullscreen></iframe>";
        }
    } else if ($isMp4) {
        $controls = $isThumbnail ? 'muted loop autoplay playsinline' : 'controls';
        return "<video src=\"" . htmlspecialchars($src) . "\" class=\"$class\" style=\"$style\" {$widthAttr}{$heightAttr}$controls></video>";
    } else {
        return "<img src=\"" . htmlspecialchars($src) . "\" class=\"$class\" style=\"$style\" {$widthAttr}{$heightAttr}alt=\"Product Media\">";
    }
}

// --- Kiểm tra mùa vụ (hết hàng theo tháng) ---
function is_product_in_season($monthsString) {
    if (empty(trim($monthsString))) return true; // chuỗi rỗng = bán quanh năm
    
    // Chuẩn hóa chuỗi: chuyển thường, bỏ chữ "tháng", bỏ khoảng trắng
    $str = mb_strtolower($monthsString, 'UTF-8');
    $str = str_replace(['tháng', 'thang', ' ', 'đến', 'tới'], ['', '', '', '-', '-'], $str);
    
    $currentMonth = (int)date('n'); // tháng hiện tại, giá trị từ 1 đến 12
    $validMonths = [];

    // Kiểm tra nếu là dạng danh sách cách nhau bằng dấu phẩy
    if (strpos($str, ',') !== false) {
        $parts = explode(',', $str);
        foreach ($parts as $p) {
            $p = (int)$p;
            if ($p >= 1 && $p <= 12) $validMonths[] = $p;
        }
    } 
    // Kiểm tra nếu là dạng khoảng (ví dụ: 3-7)
    elseif (strpos($str, '-') !== false) {
        $parts = explode('-', $str);
        if (count($parts) >= 2) {
            $start = (int)$parts[0];
            $end = (int)$parts[1];
            if ($start >= 1 && $start <= 12 && $end >= 1 && $end <= 12) {
                if ($start <= $end) {
                    for ($m = $start; $m <= $end; $m++) $validMonths[] = $m;
                } else {
                    // Khoảng vòng qua năm mới, ví dụ: tháng 11 đến tháng 2
                    for ($m = $start; $m <= 12; $m++) $validMonths[] = $m;
                    for ($m = 1; $m <= $end; $m++) $validMonths[] = $m;
                }
            }
        }
    } 
    // Kiểm tra nếu là một tháng duy nhất
    else {
        $single = (int)$str;
        if ($single >= 1 && $single <= 12) {
            $validMonths[] = $single;
        }
    }

    // Nếu không phân tích được tháng hợp lệ nào, mặc định coi là đang trong mùa
    if (empty($validMonths)) return true;

    return in_array($currentMonth, $validMonths);
}

function get_product_effective_stock($product) {
    if (empty($product)) return 0;
    $stock = (int)$product['stock'];
    if (isset($product['months']) && !empty(trim($product['months']))) {
        if (!is_product_in_season($product['months'])) {
            return 0; // Ép về 0 khi ngoài mùa vụ
        }
    }
    return $stock;
}
