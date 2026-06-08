<?php
require_once __DIR__ . '/../config.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
.policy-page { max-width: 900px; margin: 3rem auto; background: #fff; padding: 3rem; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); }
.policy-title { font-size: 2.2rem; font-weight: 800; color: #0d1f12; margin-bottom: 2rem; text-align: center; }
.policy-title span { color: #3b82f6; }
.policy-section { margin-bottom: 2rem; border-left: 4px solid #60a5fa; padding-left: 1.5rem; }
.policy-section h4 { font-size: 1.25rem; font-weight: 700; color: #2563eb; margin-bottom: 1rem; }
.policy-section p, .policy-section li { font-size: 1.05rem; line-height: 1.8; color: #374151; }
.policy-section ul { padding-left: 1.2rem; }
.policy-section li { margin-bottom: 0.5rem; }
@media (max-width: 768px) { .policy-page { padding: 1.5rem; margin: 1.5rem auto; } }
</style>

<div class="container">
    <div class="policy-page">
        <h1 class="policy-title">Bảo mật <span>Thông tin</span></h1>
        
        <p class="text-center text-muted mb-5">Sự riêng tư của bạn là ưu tiên hàng đầu. Bạn tin tưởng trao thông tin, chúng tôi có trách nhiệm bảo vệ nó an toàn tuyệt đối.</p>

        <div class="policy-section">
            <h4>1. Mục đích thu thập thông tin</h4>
            <p>PhuTrung Fruit chi thu thap nhung thong tin can thiet nhat (Ho ten, So dien thoai, Email, Dia chi) de:</p>
            <ul>
                <li>Xử lý, xác nhận và giao tận tay đúng đơn hàng bạn đã mua.</li>
                <li>Liên lạc hỗ trợ trong quá trình giao hàng hoặc giải quyết sự cố phát sinh.</li>
                <li>Cung cấp thông tin tài khoản và lịch sử đặt hàng giúp bạn quản lý thuận tiện.</li>
            </ul>
        </div>

        <div class="policy-section">
            <h4>2. Phạm vi sử dụng thông tin</h4>
            <p>Thong tin ca nhan duoc thu thap se tuyet doi giu gin va chi luu hanh noi bo trong he thong cua hang PhuTrung Fruit phuc vu muc dich chinh dang neu co.</p>
        </div>

        <div class="policy-section">
            <h4>3. Thời gian lưu trữ thông tin</h4>
            <p>Dữ liệu cá nhân của khách hàng sẽ được lưu trữ đến khi có yêu cầu hủy bỏ từ phía ban quản trị hoặc trực tiếp từ khách hàng khóa/xoá tài khoản của mình. Mọi thông tin mặc định được bảo mật an toàn trên máy chủ của chúng tôi.</p>
        </div>

        <div class="policy-section">
            <h4>4. Cam kết không chia sẻ dữ liệu</h4>
            <p>Chúng tôi tuyệt đối <strong>KHÔNG</strong> bán, chia sẻ hay trao đổi thông tin khách hàng cho bất kỳ một bên thứ ba nào vì lý do thương mại.</p>
            <p>Trường hợp duy nhất có thể cung cấp thông tin cho bên thứ ba là các đơn vị cung cấp dịch vụ vận chuyển (như Grab, GHN...) nhưng chỉ giới hạn ở mức (Họ tên, SĐT, Địa chỉ) để phục vụ cho việc vận chuyển tận nơi.</p>
        </div>

        <div class="policy-section">
            <h4>5. An toàn thanh toán</h4>
            <p>Hệ thống không lưu trữ các dữ liệu nhạy cảm liên quan đến tài khoản hay thẻ ngân hàng của quý khách trên máy chủ cục bộ. Tất cả mọi giao dịch nếu có đều được mã hoá và chuyển sang xử lý bởi cổng thanh toán của các tổ chức ngân hàng uy tín hàng đầu.</p>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
