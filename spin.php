<?php
/*
 * ============================================================
 * FILE: spin.php
 * MỤC ĐÍCH: Tính năng "Vòng quay may mắn" dành cho thành viên.
 * LIÊN QUAN:
 *   - Yêu cầu đăng nhập (session user_id), nếu không có → redirect login.php.
 *   - Lượt quay (spin_slots) được cộng tự động mỗi khi user chi 1 triệu đồng
 *     (logic tính trong checkout.php).
 *   - Phần thưởng cấu hình trong bảng `spin_prizes` (admin/spin_wheel.php).
 *   - Khi trúng thưởng: tạo mã giảm giá vào bảng `discount_codes` và
 *     gán cho user vào bảng `user_vouchers`.
 *   - Hiển thị cả hạng thành viên (bảng `users`, cột member_tier).
 *   - AJAX POST ?action=spin → xử lý quay, trả JSON, vẽ canvas JS.
 *   - Dùng includes/header.php và includes/footer.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php?redirect=spin.php'); exit;
}

$userId = (int)$_SESSION['user_id'];

// Lấy thông tin người dùng
$user = $pdo->prepare("SELECT * FROM users WHERE id=?"); $user->execute([$userId]); $user = $user->fetch();
$spinSlots = (int)($user['spin_slots'] ?? 0);
$totalSpent = (float)($user['total_spent'] ?? 0);
$userTier = $user['member_tier'] ?? 'none';

// Thông tin các hạng thành viên
$tierInfo = [
    'kim_cuong'=>['label'=>'Kim Cương','icon'=>'💎','pct'=>10,'color'=>'#06b6d4'],
    'bach_kim' =>['label'=>'Bạch Kim', 'icon'=>'🔮','pct'=>7, 'color'=>'#8b5cf6'],
    'vang'     =>['label'=>'Vàng',     'icon'=>'🥇','pct'=>5, 'color'=>'#f59e0b'],
    'bac'      =>['label'=>'Bạc',      'icon'=>'🥈','pct'=>3, 'color'=>'#94a3b8'],
    'dong'     =>['label'=>'Đồng',     'icon'=>'🥉','pct'=>1, 'color'=>'#b45309'],
    'none'     =>['label'=>'Thành viên','icon'=>'👤','pct'=>0, 'color'=>'#94a3b8'],
];
$tierData = $tierInfo[$userTier] ?? $tierInfo['none'];

// Tải các ô thưởng từ database
$segRows = $pdo->query("SELECT * FROM spin_prizes WHERE status='active' ORDER BY display_order ASC, id ASC")->fetchAll();
$segments = array_map(fn($r) => [
    'id'         => (int)$r['id'],
    'label'      => $r['label'],
    'prize'      => $r['prize_type'] === 'none' ? 0
                  : ($r['prize_type'].'_'.($r['prize_type']==='percent' ? (int)$r['prize_value'].'pct' : (int)$r['prize_value'])),
    'prize_type' => $r['prize_type'],
    'prize_value'=> (float)$r['prize_value'],
    'color'      => $r['bg_color'],
    'text'       => $r['text_color'],
    'weight'     => (int)$r['weight'],
], $segRows);
$numSeg = count($segments);
if ($numSeg === 0) {
    // Dự phòng nếu chưa có phần thưởng nào được cấu hình
    $segments = [['id'=>0,'label'=>'Chúc may mắn','prize'=>0,'prize_type'=>'none','prize_value'=>0,'color'=>'#f1f5f9','text'=>'#64748b','weight'=>1]];
    $numSeg = 1;
}

// Xử lý yêu cầu quay (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'spin') {
    header('Content-Type: application/json; charset=utf-8');
    if ($spinSlots <= 0) { echo json_encode(['ok'=>false,'msg'=>'Bạn không còn lượt quay.']); exit; }

    // Trừ 1 lượt quay
    $spinStmt = $pdo->prepare("UPDATE users SET spin_slots=spin_slots-1 WHERE id=? AND spin_slots>0");
    $spinStmt->execute([$userId]);
    $affected = $spinStmt->rowCount();
    if (!$affected) { echo json_encode(['ok'=>false,'msg'=>'Không còn lượt quay.']); exit; }

    // Chọn ngẫu nhiên có trọng số (chân thực theo weight)
    $totalWeight = array_sum(array_column($segments, 'weight'));
    $rand = rand(1, $totalWeight);
    $cumulative = 0;
    $segIdx = 0;
    foreach ($segments as $i => $s) {
        $cumulative += $s['weight'];
        if ($rand <= $cumulative) { $segIdx = $i; break; }
    }
    $seg = $segments[$segIdx];

    $voucherCode = null;
    if ($seg['prize_type'] !== 'none' && $seg['prize_value'] > 0) {
        $code = 'SPIN-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $userId;
        $validUntil = date('Y-m-d H:i:s', strtotime('+30 days'));
        $pdo->prepare("INSERT INTO discount_codes (code,discount_type,discount_value,max_uses,is_spin_prize,valid_until,status) VALUES (?,?,?,1,1,?,'active')")
            ->execute([$code, $seg['prize_type'], $seg['prize_value'], $validUntil]);
        $codeId = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO user_vouchers (user_id,discount_code_id) VALUES (?,?)")->execute([$userId,$codeId]);
        $voucherCode = $code;
    }

    echo json_encode(['ok'=>true,'segIdx'=>$segIdx,'prize'=>$seg['prize'],'label'=>$seg['label'],'voucherCode'=>$voucherCode]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'spin10') {
    header('Content-Type: application/json; charset=utf-8');
    if ($spinSlots < 10) { echo json_encode(['ok'=>false,'msg'=>'Bạn không đủ 10 lượt quay.']); exit; }

    $spinStmt = $pdo->prepare("UPDATE users SET spin_slots=spin_slots-10 WHERE id=? AND spin_slots>=10");
    $spinStmt->execute([$userId]);
    if (!$spinStmt->rowCount()) { echo json_encode(['ok'=>false,'msg'=>'Không đủ lượt quay.']); exit; }

    $totalWeight = array_sum(array_column($segments, 'weight'));
    $results = [];
    $validUntil = date('Y-m-d H:i:s', strtotime('+30 days'));

    for ($k=0; $k<10; $k++) {
        $rand = rand(1, $totalWeight);
        $cumulative = 0;
        $segIdx = 0;
        foreach ($segments as $i => $s) {
            $cumulative += $s['weight'];
            if ($rand <= $cumulative) { $segIdx = $i; break; }
        }
        $seg = $segments[$segIdx];
        
        if ($seg['prize_type'] !== 'none' && $seg['prize_value'] > 0) {
            $code = 'SPIN10-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare("INSERT INTO discount_codes (code,discount_type,discount_value,max_uses,is_spin_prize,valid_until,status) VALUES (?,?,?,1,1,?,'active')")
                ->execute([$code, $seg['prize_type'], $seg['prize_value'], $validUntil]);
            $codeId = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO user_vouchers (user_id,discount_code_id) VALUES (?,?)")->execute([$userId,$codeId]);
        }
        $results[] = [
            'segIdx' => $segIdx,
            'prize'  => $seg['prize'],
            'label'  => $seg['label']
        ];
    }
    echo json_encode(['ok'=>true, 'results'=>$results]);
    exit;
}

include __DIR__ . '/includes/header.php';

// Tiến độ đến mốc chi tiêu tiếp theo
$nextMilestone = (floor($totalSpent / 1_000_000) + 1) * 1_000_000;
$progressPct = $nextMilestone > 0 ? min(100, ($totalSpent - (floor($totalSpent/1_000_000)*1_000_000)) / 1_000_000 * 100) : 0;
?>

<style>
.spin-page { max-width: 700px; margin: 0 auto; }
.spin-card { background:#fff; border-radius:20px; border:1px solid var(--border);
    box-shadow:0 4px 24px rgba(0,0,0,.08); padding:2rem; text-align:center; }
.wheel-wrap { position:relative; display:inline-block; margin:1.5rem 0; }
#spinCanvas { border-radius:50%; box-shadow:0 8px 40px rgba(0,0,0,.18); cursor:pointer; }
.wheel-pointer {
    position:absolute; top:-18px; left:50%; transform:translateX(-50%);
    width:0; height:0;
    border-left:14px solid transparent;
    border-right:14px solid transparent;
    border-top:30px solid #ef4444;
    filter:drop-shadow(0 2px 4px rgba(0,0,0,.3));
}
.spin-btn {
    display:inline-flex; align-items:center; gap:.6rem; padding:.85rem 2.5rem;
    border-radius:999px; border:none; font-family:'Outfit',sans-serif;
    font-size:1.05rem; font-weight:800; cursor:pointer; color:#fff;
    background:linear-gradient(135deg,#22c55e,#16a34a);
    box-shadow:0 6px 24px rgba(34,197,94,.4);
    transition:all .22s;
}
.spin-btn:hover { transform:translateY(-2px); box-shadow:0 10px 32px rgba(34,197,94,.5); }
.spin-btn:disabled { background:#d1d5db; box-shadow:none; cursor:not-allowed; color:#9ca3af; transform:none; }
.prize-popup {
    display:none; position:fixed; inset:0; background:rgba(0,0,0,.5);
    z-index:9999; align-items:center; justify-content:center;
}
.prize-popup.show { display:flex; }
.prize-box {
    background:#fff; border-radius:24px; padding:2.5rem; max-width:360px; width:90%;
    text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.25);
    animation:popIn .4s cubic-bezier(0.175,0.885,0.32,1.275);
}
@keyframes popIn { from{transform:scale(0);opacity:0} to{transform:scale(1);opacity:1} }
.slot-bar { background:#f1f5f9; border-radius:999px; height:12px; overflow:hidden; margin:.75rem 0; }
.slot-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,#22c55e,#16a34a); transition:width 1s ease; }

/* Voucher list */
.voucher-list { display:flex; flex-direction:column; gap:.5rem; margin-top:1rem; }
.voucher-item {
    display:flex; justify-content:space-between; align-items:center;
    background:#faf5ff; border:1px solid #e9d5ff; border-radius:10px;
    padding:.6rem 1rem;
}
.voucher-code { font-family:monospace; font-weight:700; font-size:.9rem; color:#7c3aed; }
</style>

<div class="spin-page">

    <!-- Header -->
    <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:1.5rem;font-size:1.4rem;font-weight:800;color:var(--text-heading)">
        <span style="font-size:1.6rem">🎡</span> Vòng quay may mắn
    </div>

    <div class="row g-4">
        <!-- Wheel -->
        <div class="col-lg-7">
            <div class="spin-card">
                <div style="font-size:.92rem;color:var(--text-muted);margin-bottom:.5rem">
                    Bạn có <strong id="spinSlotsDisplay" style="color:var(--primary);font-size:1.2rem"><?= $spinSlots ?></strong> lượt quay
                </div>

                <div class="wheel-wrap">
                    <div class="wheel-pointer"></div>
                    <canvas id="spinCanvas" width="320" height="320"></canvas>
                </div>

                <div style="display:flex; justify-content:center; gap:.75rem; flex-wrap:wrap;">
                    <button id="spinBtn" class="spin-btn" <?= $spinSlots <= 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-arrow-clockwise"></i>
                        <?= $spinSlots > 0 ? 'Quay ngay' : 'Hết lượt quay' ?>
                    </button>
                    <button id="spin10Btn" class="spin-btn" style="background:linear-gradient(135deg, #f59e0b, #d97706); <?= $spinSlots < 10 ? 'opacity:0.6; cursor:not-allowed;' : '' ?>" <?= $spinSlots < 10 ? 'disabled' : '' ?>>
                        <i class="bi bi-arrow-repeat"></i> Quay 10 lần
                    </button>
                </div>

                <?php if ($spinSlots <= 0): ?>
                <div style="margin-top:1.25rem;padding:1rem;background:#f8faf8;border-radius:12px;font-size:.83rem;color:var(--text-muted)">
                    <i class="bi bi-info-circle" style="color:var(--primary)"></i>
                    Mỗi <strong>1 triệu đồng</strong> chi tiêu bạn nhận được 1 lượt quay.
                    Tiến độ đến mốc tiếp theo:
                    <div class="slot-bar" style="margin-top:.5rem">
                        <div class="slot-fill" style="width:<?= number_format($progressPct,1) ?>%"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.75rem;margin-top:.2rem">
                        <span><?= number_format($totalSpent,0,',','.') ?>đ</span>
                        <span><?= number_format($nextMilestone,0,',','.') ?>đ</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Info panel -->
        <div class="col-lg-5">
            <!-- Tier badge -->
            <div class="spin-card mb-3" style="padding:1.25rem">
                <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.6rem">Hạng thành viên của bạn</div>
                <div style="display:flex;align-items:center;gap:.75rem">
                    <span style="font-size:2rem"><?= $tierData['icon'] ?></span>
                    <div>
                        <div style="font-size:1.15rem;font-weight:800;color:<?= $tierData['color'] ?>"><?= $tierData['label'] ?></div>
                        <div style="font-size:.78rem;color:var(--text-muted)">Chi tiêu: <strong><?= number_format($totalSpent,0,',','.') ?>đ</strong></div>
                        <?php if ($tierData['pct'] > 0): ?>
                        <div style="font-size:.78rem;color:<?= $tierData['color'] ?>;font-weight:700">Giảm <?= $tierData['pct'] ?>% mỗi đơn hàng</div>
                        <?php else: ?>
                        <div style="font-size:.78rem;color:var(--text-muted)">Chi 1 triệu để lên hạng Đồng</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Prizes -->
            <div class="spin-card mb-3" style="padding:1.25rem">
                <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Phần thưởng vòng quay</div>
                <?php
                $prizes = [['🎉','Giảm 20%'],['💰','Giảm 10%'],['🎁','Giảm 100k'],['🎀','Giảm 50k'],['🍀','Chúc may mắn']];
                foreach ($prizes as [$ic,$lb]): ?>
                <div style="display:flex;align-items:center;gap:.5rem;padding:.3rem 0;font-size:.85rem">
                    <span style="font-size:1rem"><?= $ic ?></span> <?= $lb ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- My vouchers -->
            <?php
            $myVoucherStmt = $pdo->prepare("SELECT uv.*, dc.code, dc.discount_type, dc.discount_value, dc.valid_until
                FROM user_vouchers uv JOIN discount_codes dc ON dc.id=uv.discount_code_id
                WHERE uv.user_id=? AND uv.is_used=0 AND dc.status='active'
                AND (dc.valid_until IS NULL OR dc.valid_until > NOW()) ORDER BY uv.won_at DESC");
            $myVoucherStmt->execute([$userId]);
            $myVouchers = $myVoucherStmt->fetchAll();
            ?>
            <?php if (!empty($myVouchers)): ?>
            <div class="spin-card" style="padding:1.25rem">
                <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.5rem">Voucher chưa dùng (<?= count($myVouchers) ?>)</div>
                <div class="voucher-list">
                    <?php foreach ($myVouchers as $v): ?>
                    <div class="voucher-item">
                        <span class="voucher-code"><?= htmlspecialchars($v['code']) ?></span>
                        <span style="font-size:.78rem;font-weight:700;color:#7c3aed">
                            <?= $v['discount_type']==='percent' ? $v['discount_value'].'% OFF' : number_format($v['discount_value'],0,',','.').'đ OFF' ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= BASE_URL ?>checkout.php" style="display:inline-flex;align-items:center;gap:.35rem;margin-top:.75rem;font-size:.82rem;font-weight:700;color:var(--primary)">
                    <i class="bi bi-bag-check"></i> Dùng tại checkout
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Prize Popup -->
<div class="prize-popup" id="prizePopup">
    <div class="prize-box">
        <div id="prizeEmoji" style="font-size:4rem;margin-bottom:.5rem"></div>
        <h4 id="prizeTitle" style="font-weight:900;margin-bottom:.4rem"></h4>
        <p id="prizeDesc" style="color:var(--text-muted);font-size:.9rem"></p>
        <div id="prizeCode" style="display:none;margin:.75rem 0">
            <div style="font-family:monospace;font-size:1.4rem;font-weight:900;color:#7c3aed;background:#f5f3ff;border-radius:12px;padding:.75rem 1.25rem;border:2px dashed #c4b5fd" id="prizeCodeText"></div>
            <div style="font-size:.75rem;color:var(--text-muted);margin-top:.4rem">Dùng mã này khi thanh toán. Hết hạn sau 30 ngày.</div>
        </div>
        <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;margin-top:1rem">
            <?php if ($spinSlots > 1): ?>
            <button onclick="closePrize(true)" class="spin-btn" style="padding:.65rem 1.5rem;font-size:.9rem">
                <i class="bi bi-arrow-clockwise"></i> Quay tiếp
            </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>checkout.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.65rem 1.5rem;border-radius:999px;background:#f8faf8;color:var(--text-body);text-decoration:none;font-weight:700;font-size:.9rem;border:1.5px solid var(--border)">
                <i class="bi bi-bag-check"></i> Thanh toán
            </a>
            <button onclick="closePrize()" style="padding:.65rem 1.5rem;border-radius:999px;border:1.5px solid var(--border);background:#fff;font-weight:600;font-size:.9rem;cursor:pointer">Đóng</button>
        </div>
    </div>
</div>

<script>
// ── Vẽ bánh xe quay ──────────────────────────────────────────────────────────────
const canvas = document.getElementById('spinCanvas');
const ctx = canvas.getContext('2d');
const segments = <?= json_encode($segments) ?>;
const N = segments.length;
const arc = (2 * Math.PI) / N;
let currentAngle = 0;
let isSpinning = false;
let remainingSlots = <?= $spinSlots ?>;

function drawWheel(angle) {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const cx = canvas.width/2, cy = canvas.height/2, r = cx - 4;
    for (let i = 0; i < N; i++) {
        const start = angle + i * arc;
        const end = start + arc;
        // Vẽ từng ô của bánh xe
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, r, start, end);
        ctx.closePath();
        ctx.fillStyle = segments[i].color;
        ctx.fill();
        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 2;
        ctx.stroke();
        // Vẽ chữ trong ô
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(start + arc / 2);
        ctx.textAlign = 'right';
        ctx.fillStyle = segments[i].text;
        ctx.font = 'bold 13px Outfit, sans-serif';
        ctx.fillText(segments[i].label, r - 12, 5);
        ctx.restore();
    }
    // Vẽ vòng tròn trung tâm
    ctx.beginPath();
    ctx.arc(cx, cy, 28, 0, 2*Math.PI);
    ctx.fillStyle = '#fff';
    ctx.fill();
    ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 3; ctx.stroke();
    ctx.fillStyle = '#22c55e'; ctx.font = 'bold 11px Outfit, sans-serif'; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText('QUAY', cx, cy);
}
drawWheel(currentAngle);

canvas.addEventListener('click', () => { if (!isSpinning && remainingSlots > 0) doSpin(); });

async function doSpin() {
    if (isSpinning || remainingSlots <= 0) return;
    isSpinning = true;
    const btn = document.getElementById('spinBtn');
    btn.disabled = true; btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Đang quay...';

    try {
        const fd = new FormData(); fd.append('action','spin');
        const res = await fetch('<?= BASE_URL ?>spin.php', {method:'POST',body:fd});
        const data = await res.json();
        if (!data.ok) { alert(data.msg); isSpinning = false; btn.disabled = false; btn.innerHTML='<i class="bi bi-arrow-clockwise"></i> Quay ngay!'; return; }

        remainingSlots--;
        // Hoạt ảnh quay vào ô đã chọn
        const targetSeg = data.segIdx;
        // Muốn con trỏ (trên cùng = -PI/2) chỉ vào tâm của ô mục tiêu
        const targetAngle = -(targetSeg * arc + arc / 2) - Math.PI / 2;
        // LƯU Ý: số vòng quay phải là số nguyên để góc cuối
        // không bị lệch khỏi ô đích
        const spins = Math.floor(5 + Math.random() * 4); // quấy từ 5 đến 8 vòng đầy
        const finalAngle = currentAngle + spins * 2 * Math.PI + (targetAngle - (currentAngle % (2 * Math.PI)));

        const duration = 4000;
        const start = performance.now();
        const fromAngle = currentAngle;

        function animate(now) {
            const elapsed = now - start;
            const t = Math.min(elapsed / duration, 1);
            // Giảm tốc chậm dần (ease out cubic)
            const eased = 1 - Math.pow(1 - t, 3);
            const angle = fromAngle + (finalAngle - fromAngle) * eased;
            drawWheel(angle);
            if (t < 1) { requestAnimationFrame(animate); }
            else {
                currentAngle = finalAngle;
                isSpinning = false;
                // Cập nhật số lượt quay hiển thị trực tiếp
                const displayEl = document.getElementById('spinSlotsDisplay');
                if (displayEl) displayEl.textContent = remainingSlots;
                showPrize(data);
                if (remainingSlots > 0) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Quay tiếp (' + remainingSlots + ' lượt)';
                } else {
                    btn.innerHTML = 'Hết lượt quay';
                }
            }
        }
        requestAnimationFrame(animate);
    } catch(e) {
        alert('Có lỗi xảy ra. Vui lòng thử lại.');
        isSpinning = false; btn.disabled = false;
    }
}

function showPrize(data) {
    const popup = document.getElementById('prizePopup');
    const emoji = document.getElementById('prizeEmoji');
    const title = document.getElementById('prizeTitle');
    const desc  = document.getElementById('prizeDesc');
    const codeBox = document.getElementById('prizeCode');
    const codeText = document.getElementById('prizeCodeText');

    if (data.prize === 0) {
        emoji.textContent = '🍀';
        title.textContent = 'Chúc may mắn lần sau!';
        desc.textContent = 'Bạn chưa trúng thưởng lần này. Hãy thử lại!';
        codeBox.style.display = 'none';
    } else {
        emoji.textContent = '🎉';
        title.textContent = 'Chúc mừng! Bạn trúng thưởng!';
        desc.textContent = data.label;
        if (data.voucherCode) {
            codeText.textContent = data.voucherCode;
            codeBox.style.display = 'block';
        }
    }
    popup.classList.add('show');
}

function closePrize(keepOpen) {
    document.getElementById('prizePopup').classList.remove('show');
    if (keepOpen) {/* just close popup */}
}
document.getElementById('prizePopup').addEventListener('click', e => {
    if (e.target === document.getElementById('prizePopup')) closePrize();
});

// Nút quay bấm trực tiếp
document.getElementById('spinBtn')?.addEventListener('click', doSpin);

document.getElementById('spin10Btn')?.addEventListener('click', async function() {
    if (isSpinning || remainingSlots < 10) return;
    isSpinning = true;
    this.disabled = true; this.innerHTML = '<i class="bi bi-hourglass-split"></i> Đang quay...';
    document.getElementById('spinBtn').disabled = true;

    try {
        const fd = new FormData(); fd.append('action','spin10');
        const res = await fetch('<?= BASE_URL ?>spin.php', {method:'POST',body:fd});
        const data = await res.json();
        if (!data.ok) { 
            alert(data.msg); isSpinning = false; 
            this.disabled = false; this.innerHTML='<i class="bi bi-arrow-repeat"></i> Quay 10 lần'; 
            document.getElementById('spinBtn').disabled = false; 
            return; 
        }

        remainingSlots -= 10;
        
        const targetSeg = data.results[data.results.length - 1].segIdx;
        const targetAngle = -(targetSeg * arc + arc / 2) - Math.PI / 2;
        const spins = 3 + Math.floor(Math.random() * 2);
        const finalAngle = currentAngle + spins * 2 * Math.PI + (targetAngle - (currentAngle % (2 * Math.PI)));
        const duration = 2500;
        const start = performance.now();
        const fromAngle = currentAngle;

        const animate = (now) => {
            const elapsed = now - start;
            const t = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - t, 3);
            const angle = fromAngle + (finalAngle - fromAngle) * eased;
            drawWheel(angle);
            if (t < 1) { requestAnimationFrame(animate); }
            else {
                currentAngle = finalAngle;
                isSpinning = false;
                const displayEl = document.getElementById('spinSlotsDisplay');
                if (displayEl) displayEl.textContent = remainingSlots;
                
                showPrize10(data.results);
                
                this.innerHTML = '<i class="bi bi-arrow-repeat"></i> Quay 10 lần';
                if (remainingSlots >= 10) { this.disabled = false; }
                const btn1 = document.getElementById('spinBtn');
                if (remainingSlots > 0) { btn1.disabled = false; btn1.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Quay ngay'; }
                else { btn1.innerHTML = 'Hết lượt quay'; }
            }
        };
        requestAnimationFrame(animate);
    } catch(e) {
        alert('Có lỗi xảy ra. Vui lòng thử lại.');
        isSpinning = false; this.disabled = false; document.getElementById('spinBtn').disabled = false;
        this.innerHTML = '<i class="bi bi-arrow-repeat"></i> Quay 10 lần';
    }
});

function showPrize10(results) {
    const popup = document.getElementById('prizePopup');
    const emoji = document.getElementById('prizeEmoji');
    const title = document.getElementById('prizeTitle');
    const desc  = document.getElementById('prizeDesc');
    const codeBox = document.getElementById('prizeCode');
    
    emoji.textContent = '🎁';
    title.textContent = 'Kết quả quay 10 lần';
    
    const summary = {};
    let winCount = 0;
    results.forEach(r => {
        if (!summary[r.label]) summary[r.label] = 0;
        summary[r.label]++;
        if (r.prize !== 0) winCount++;
    });
    
    let html = '<div style="text-align:left; background:#f8faf8; border-radius:10px; padding:1rem; margin-bottom:1rem; display:flex; flex-direction:column; gap:.4rem;">';
    for (const [lbl, count] of Object.entries(summary)) {
        html += `<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e5e7eb; padding-bottom:.3rem; font-size:.9rem;">
            <span>${lbl}</span> <strong style="color:var(--primary)">x${count}</strong>
        </div>`;
    }
    html += '</div>';
    
    if (winCount > 0) {
        html += `<div style="font-size:.85rem; color:#7c3aed; font-weight:700;">Bạn nhận được ${winCount} phần thưởng! Các mã giảm giá đã được lưu vào túi Voucher.</div>`;
    } else {
        html += `<div style="font-size:.85rem; color:var(--text-muted);">Bạn chưa trúng thưởng. Chúc may mắn lần sau!</div>`;
    }
    
    desc.innerHTML = html;
    codeBox.style.display = 'none';
    
    popup.classList.add('show');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
