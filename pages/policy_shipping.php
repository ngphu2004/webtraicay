<?php
require_once __DIR__ . '/../config.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
.policy-page { max-width: 900px; margin: 3rem auto; background: #fff; padding: 3rem; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); }
.policy-title { font-size: 2.2rem; font-weight: 800; color: #0d1f12; margin-bottom: 2rem; text-align: center; }
.policy-title span { color: #16a34a; }
.policy-section { margin-bottom: 2rem; border-left: 4px solid #22c55e; padding-left: 1.5rem; }
.policy-section h4 { font-size: 1.25rem; font-weight: 700; color: #15803d; margin-bottom: 1rem; }
.policy-section p, .policy-section li { font-size: 1.05rem; line-height: 1.8; color: #374151; }
.policy-section ul { padding-left: 1.2rem; }
.policy-section li { margin-bottom: 0.5rem; }
@media (max-width: 768px) { .policy-page { padding: 1.5rem; margin: 1.5rem auto; } }
</style>

<div class="container">
    <div class="policy-page">
        <h1 class="policy-title">Chính sách <span>Giao hàng</span></h1>
        
        <p class="text-center text-muted mb-5">PhuTrung Fruit cam ket mang nhung trai cay tuoi ngon nhat den tan tay ban mot cach nhanh chong va an toan tuyet doi.</p>

        <div class="policy-section">
            <h4>1. Khu vực giao hàng</h4>
            <p>Chúng tôi hiện đang hỗ trợ giao hàng trên toàn quốc. Đối với trái cây tươi, để đảm bảo chất lượng ngon nhất, chúng tôi ưu tiên giao hỏa tốc tại các khu vực nội thành.</p>
        </div>

        <div class="policy-section">
            <h4>2. Thời gian giao hàng</h4>
            <ul>
                <li><strong>Giao hỏa tốc (Nội thành):</strong> Nhận hàng trong vòng 2-4 tiếng kể từ khi chốt đơn.</li>
                <li><strong>Giao tiêu chuẩn (Ngoại thành / Tỉnh lẻ):</strong> Từ 1 đến 3 ngày làm việc đối với các loại quả cứng hoặc sấy khô.</li>
            </ul>
        </div>

        <div class="policy-section">
            <h4>3. Chi phí vận chuyển</h4>
            <ul>
                <li><strong>Miễn phí giao hàng:</strong> Áp dụng cho đơn hàng từ 500,000đ trở lên trong bán kính 10km.</li>
                <li><strong>Phí tiêu chuẩn:</strong> Đối với các đơn hàng khác, phí ship sẽ được tính theo bảng giá của đơn vị vận chuyển đối tác (Grab, Ahamove, GHTK) và được thông báo rõ trước khi thanh toán.</li>
            </ul>
        </div>

        <div class="policy-section">
            <h4>4. Quy cách đóng gói</h4>
            <p>Trái cây được đóng gói bằng hộp giấy cứng hoặc khay nhực thực phẩm cao cấp, có xốp chống sốc và túi giữ nhiệt (đối với hoa quả nhập khẩu cần bảo quản lạnh) để đảm bảo độ tươi mới 100% khi đến tay quý khách.</p>
        </div>

        <div class="policy-section">
            <h4>5. Kiểm tra hàng hóa</h4>
            <p>Khách hàng hoàn toàn có quyền được <strong>đồng kiểm</strong> (mở ra xem) khi nhận hàng. Nếu trái cây bị dập nát, hư hỏng hoặc không đúng như mô tả, quý khách có thể từ chối nhận hàng và liên hệ qua Hotline của chúng tôi để được đổi trả ngay lập tức.</p>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
