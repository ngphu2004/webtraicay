<?php
require_once __DIR__ . '/auth.php';

$msg = '';
$msgType = 'success';

// ── POST handlers ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $label   = trim($_POST['label'] ?? '');
        $type    = in_array($_POST['prize_type']??'',['none','percent','fixed']) ? $_POST['prize_type'] : 'none';
        $value   = max(0, (float)($_POST['prize_value'] ?? 0));
        $bg      = preg_match('/^#[0-9a-fA-F]{3,6}$/', $_POST['bg_color']??'') ? $_POST['bg_color'] : '#f1f5f9';
        $tc      = preg_match('/^#[0-9a-fA-F]{3,6}$/', $_POST['text_color']??'') ? $_POST['text_color'] : '#374151';
        $weight  = max(1, (int)($_POST['weight'] ?? 1));
        $order   = (int)($pdo->query("SELECT COALESCE(MAX(display_order),0)+1 FROM spin_prizes")->fetchColumn());

        if ($label === '') { $msg = 'Vui lòng nhập tên ô.'; $msgType = 'danger'; }
        else {
            $pdo->prepare("INSERT INTO spin_prizes (label,prize_type,prize_value,bg_color,text_color,weight,display_order,status) VALUES (?,?,?,?,?,?,?,'active')")
                ->execute([$label,$type,$value,$bg,$tc,$weight,$order]);
            $msg = "Đã thêm ô <strong>$label</strong>.";
        }
    }

    if ($action === 'edit') {
        $id    = (int)($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $type  = in_array($_POST['prize_type']??'',['none','percent','fixed']) ? $_POST['prize_type'] : 'none';
        $value = max(0, (float)($_POST['prize_value'] ?? 0));
        $bg    = preg_match('/^#[0-9a-fA-F]{3,6}$/', $_POST['bg_color']??'') ? $_POST['bg_color'] : '#f1f5f9';
        $tc    = preg_match('/^#[0-9a-fA-F]{3,6}$/', $_POST['text_color']??'') ? $_POST['text_color'] : '#374151';
        $weight = max(1, (int)($_POST['weight'] ?? 1));
        if ($label !== '') {
            $pdo->prepare("UPDATE spin_prizes SET label=?,prize_type=?,prize_value=?,bg_color=?,text_color=?,weight=? WHERE id=?")
                ->execute([$label,$type,$value,$bg,$tc,$weight,$id]);
            $msg = 'Đã cập nhật ô quay.';
        }
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE spin_prizes SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        header('Location: spin_wheel.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM spin_prizes WHERE id=?")->execute([$id]);
        header('Location: spin_wheel.php'); exit;
    }

    if ($action === 'reorder') {
        $ids = json_decode($_POST['ids'] ?? '[]', true);
        $s = $pdo->prepare("UPDATE spin_prizes SET display_order=? WHERE id=?");
        foreach ($ids as $ord => $id) $s->execute([$ord+1, (int)$id]);
        echo json_encode(['ok'=>true]); exit;
    }
}

// ── Fetch prizes ─────────────────────────────────────────────────────────
$prizes = $pdo->query("SELECT * FROM spin_prizes ORDER BY display_order ASC, id ASC")->fetchAll();
$activePrizes = array_filter($prizes, fn($p) => $p['status'] === 'active');

include __DIR__ . '/header.php';
?>

<style>
.wheel-preview-wrap { position:relative; display:inline-block; }
#previewCanvas { border-radius:50%; box-shadow:0 4px 24px rgba(0,0,0,.15); }
.preview-pointer {
    position:absolute; top:-14px; left:50%; transform:translateX(-50%);
    width:0; height:0;
    border-left:10px solid transparent; border-right:10px solid transparent;
    border-top:22px solid #ef4444;
    filter:drop-shadow(0 2px 4px rgba(0,0,0,.3));
}
.prize-row { cursor:grab; }
.prize-row:active { cursor:grabbing; }
.modal-overlay { display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9000;align-items:center;justify-content:center; }
.modal-overlay.open { display:flex; }
.modal-box { background:#fff;border-radius:16px;padding:1.75rem;width:100%;max-width:500px;box-shadow:0 20px 60px rgba(0,0,0,.2); }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">🎡 Cấu hình vòng quay</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Tùy chỉnh các ô thưởng — thay đổi sẽ áp dụng ngay cho người dùng</p>
    </div>
    <button onclick="document.getElementById('createModal').classList.add('open')" class="btn-admin btn-admin-green">
        <i class="bi bi-plus-lg"></i> Thêm ô mới
    </button>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Live preview -->
    <div class="col-lg-4">
        <div class="admin-panel" style="text-align:center;padding:1.5rem">
            <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:1rem">Bánh xe xem trước</div>
            <div class="wheel-preview-wrap">
                <div class="preview-pointer"></div>
                <canvas id="previewCanvas" width="280" height="280"></canvas>
            </div>
            <div style="margin-top:1rem;font-size:.78rem;color:var(--text-muted)">
                <i class="bi bi-info-circle"></i> Xem trước dựa trên các ô đang <strong>hoạt động</strong>
            </div>
        </div>

        <!-- Weight explanation -->
        <div class="admin-panel mt-3" style="padding:1.25rem">
            <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:.75rem">Trọng số xác suất</div>
            <?php
            $totalW = array_sum(array_column(array_filter($prizes, fn($p) => $p['status']==='active'), 'weight'));
            foreach ($prizes as $p): if ($p['status'] !== 'active') continue;
                $pct = $totalW > 0 ? round($p['weight']/$totalW*100,1) : 0;
            ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.25rem 0;font-size:.8rem">
                <span style="display:flex;align-items:center;gap:.4rem">
                    <span style="width:10px;height:10px;border-radius:2px;background:<?= $p['bg_color'] ?>;border:1px solid <?= $p['text_color'] ?>44;flex-shrink:0;display:inline-block"></span>
                    <?= htmlspecialchars($p['label']) ?>
                </span>
                <strong><?= $pct ?>%</strong>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Prize list -->
    <div class="col-lg-8">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-list-ul"></i> Danh sách ô quay</div>
                <small style="color:var(--text-muted);font-size:.75rem"><i class="bi bi-grip-vertical"></i> Kéo thả để đổi thứ tự</small>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr>
                        <th style="width:30px"></th><th>Ô thưởng</th><th>Phần thưởng</th>
                        <th>Màu nền</th><th>Trọng số</th><th>Trạng thái</th><th></th>
                    </tr></thead>
                    <tbody id="prizeTableBody">
                    <?php foreach ($prizes as $p): ?>
                    <tr class="prize-row" data-id="<?= $p['id'] ?>">
                        <td style="color:var(--text-muted);cursor:grab"><i class="bi bi-grip-vertical"></i></td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:.4rem">
                                <span style="width:14px;height:14px;border-radius:3px;background:<?= $p['bg_color'] ?>;border:1.5px solid <?= $p['text_color'] ?>55;flex-shrink:0;display:inline-block"></span>
                                <strong style="color:<?= $p['text_color'] ?>"><?= htmlspecialchars($p['label']) ?></strong>
                            </span>
                        </td>
                        <td style="font-size:.82rem">
                            <?php if ($p['prize_type'] === 'none'): ?>
                                <span style="color:var(--text-muted)">— Không trúng</span>
                            <?php elseif ($p['prize_type'] === 'percent'): ?>
                                <span style="color:#16a34a;font-weight:700">🎉 Giảm <?= $p['prize_value'] ?>%</span>
                            <?php else: ?>
                                <span style="color:#2563eb;font-weight:700">🎁 Giảm <?= number_format($p['prize_value'],0,',','.') ?>đ</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;font-family:monospace">
                                <span style="width:18px;height:18px;border-radius:4px;background:<?= $p['bg_color'] ?>;border:1px solid #e5e7eb;display:inline-block"></span>
                                <?= $p['bg_color'] ?>
                            </div>
                        </td>
                        <td style="font-weight:700"><?= $p['weight'] ?></td>
                        <td>
                            <?= $p['status']==='active'
                                ? '<span class="badge-status badge-approved">Hoạt động</span>'
                                : '<span class="badge-status badge-cancelled">Tắt</span>' ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button onclick="openEdit(<?= htmlspecialchars(json_encode($p)) ?>)" class="btn-admin btn-admin-blue btn-admin-sm"><i class="bi bi-pencil"></i></button>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-admin btn-admin-outline btn-admin-sm" title="<?= $p['status']==='active'?'Tắt':'Bật' ?>">
                                        <i class="bi bi-<?= $p['status']==='active'?'pause':'play' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" class="d-inline" onsubmit="return confirm('Xóa ô này?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-admin btn-admin-red btn-admin-sm"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:.75rem 1.25rem;font-size:.78rem;color:var(--text-muted);border-top:1px solid var(--border)">
                <i class="bi bi-exclamation-circle"></i>
                Tổng số ô <strong>hoạt động</strong>: <?= count($activePrizes) ?> ô — Vòng quay sẽ dùng đúng số ô này.
                Nên để số lượng ô từ <strong>6 đến 12</strong> để hiển thị đẹp.
            </div>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem">➕ Thêm ô quay mới</h5>
        <form method="post">
            <input type="hidden" name="action" value="create">
            <div class="row g-3 mb-3">
                <div class="col-8">
                    <label class="form-label">Tên hiển thị <span style="color:#ef4444">*</span></label>
                    <input type="text" name="label" class="form-control" placeholder="Vd: Giảm 30%" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Trọng số</label>
                    <input type="number" name="weight" class="form-control" value="1" min="1" max="100">
                    <div style="font-size:.7rem;color:var(--text-muted);margin-top:.25rem">Cao = hay trúng hơn</div>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Loại phần thưởng</label>
                    <select name="prize_type" class="form-select" id="createPrizeType" onchange="toggleValueCreate(this.value)">
                        <option value="none">Không trúng</option>
                        <option value="percent">Giảm % (percent)</option>
                        <option value="fixed">Giảm số tiền (fixed)</option>
                    </select>
                </div>
                <div class="col-6" id="createValueWrap" style="display:none">
                    <label class="form-label">Giá trị</label>
                    <input type="number" name="prize_value" class="form-control" placeholder="10 hoặc 50000" min="0" step="0.01">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Màu nền ô</label>
                    <div style="display:flex;align-items:center;gap:.5rem">
                        <input type="color" name="bg_color" value="#dcfce7" style="width:44px;height:32px;border:1px solid var(--border);border-radius:6px;padding:2px">
                        <input type="text" id="bgColorText" value="#dcfce7" style="flex:1;font-family:monospace;font-size:.82rem;border:1px solid var(--border);border-radius:6px;padding:.35rem .6rem">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label">Màu chữ</label>
                    <div style="display:flex;align-items:center;gap:.5rem">
                        <input type="color" name="text_color" value="#16a34a" style="width:44px;height:32px;border:1px solid var(--border);border-radius:6px;padding:2px">
                        <input type="text" id="textColorText" value="#16a34a" style="flex:1;font-family:monospace;font-size:.82rem;border:1px solid var(--border);border-radius:6px;padding:.35rem .6rem">
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-plus-lg"></i> Thêm ô</button>
                <button type="button" onclick="document.getElementById('createModal').classList.remove('open')" class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-box">
        <h5 style="font-weight:800;margin-bottom:1.25rem">✏️ Sửa ô quay</h5>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="row g-3 mb-3">
                <div class="col-8">
                    <label class="form-label">Tên hiển thị</label>
                    <input type="text" name="label" id="editLabel" class="form-control" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Trọng số</label>
                    <input type="number" name="weight" id="editWeight" class="form-control" min="1" max="100">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Loại phần thưởng</label>
                    <select name="prize_type" id="editPrizeType" class="form-select" onchange="toggleValueEdit(this.value)">
                        <option value="none">Không trúng</option>
                        <option value="percent">Giảm %</option>
                        <option value="fixed">Giảm số tiền</option>
                    </select>
                </div>
                <div class="col-6" id="editValueWrap">
                    <label class="form-label">Giá trị</label>
                    <input type="number" name="prize_value" id="editPrizeValue" class="form-control" min="0" step="0.01">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Màu nền</label>
                    <div style="display:flex;align-items:center;gap:.5rem">
                        <input type="color" name="bg_color" id="editBgColor" style="width:44px;height:32px;border:1px solid var(--border);border-radius:6px;padding:2px">
                        <input type="text" id="editBgColorText" style="flex:1;font-family:monospace;font-size:.82rem;border:1px solid var(--border);border-radius:6px;padding:.35rem .6rem">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label">Màu chữ</label>
                    <div style="display:flex;align-items:center;gap:.5rem">
                        <input type="color" name="text_color" id="editTextColor" style="width:44px;height:32px;border:1px solid var(--border);border-radius:6px;padding:2px">
                        <input type="text" id="editTextColorText" style="flex:1;font-family:monospace;font-size:.82rem;border:1px solid var(--border);border-radius:6px;padding:.35rem .6rem">
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin btn-admin-green flex-grow-1"><i class="bi bi-check-lg"></i> Lưu</button>
                <button type="button" onclick="document.getElementById('editModal').classList.remove('open')" class="btn-admin btn-admin-outline">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Wheel preview ──────────────────────────────────────────────────────────
const prizes = <?= json_encode(array_values($activePrizes)) ?>;
const canvas = document.getElementById('previewCanvas');
const ctx = canvas.getContext('2d');

function drawPreview() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const n = prizes.length;
    if (n === 0) { ctx.fillStyle='#f1f5f9'; ctx.fillRect(0,0,280,280); return; }
    const arc = 2*Math.PI/n;
    const cx = 140, cy = 140, r = 134;
    for (let i=0;i<n;i++) {
        const s = i*arc, e = s+arc;
        ctx.beginPath(); ctx.moveTo(cx,cy); ctx.arc(cx,cy,r,s,e); ctx.closePath();
        ctx.fillStyle = prizes[i].bg_color; ctx.fill();
        ctx.strokeStyle='#fff'; ctx.lineWidth=2; ctx.stroke();
        ctx.save(); ctx.translate(cx,cy); ctx.rotate(s+arc/2);
        ctx.textAlign='right'; ctx.fillStyle=prizes[i].text_color;
        ctx.font='bold 12px Outfit,sans-serif';
        ctx.fillText(prizes[i].label, r-10, 4);
        ctx.restore();
    }
    ctx.beginPath(); ctx.arc(cx,cy,24,0,2*Math.PI);
    ctx.fillStyle='#fff'; ctx.fill(); ctx.strokeStyle='#e5e7eb'; ctx.lineWidth=2; ctx.stroke();
}
drawPreview();

// ── Drag-to-reorder ────────────────────────────────────────────────────────
let dragging = null;
document.querySelectorAll('.prize-row').forEach(row => {
    row.draggable = true;
    row.addEventListener('dragstart', () => dragging = row);
    row.addEventListener('dragover', e => { e.preventDefault(); row.style.background='#f0fdf4'; });
    row.addEventListener('dragleave', () => row.style.background='');
    row.addEventListener('drop', e => {
        e.preventDefault(); row.style.background='';
        if (dragging && dragging !== row) {
            const tbody = document.getElementById('prizeTableBody');
            const rows = [...tbody.querySelectorAll('tr')];
            const fromIdx = rows.indexOf(dragging), toIdx = rows.indexOf(row);
            if (fromIdx < toIdx) tbody.insertBefore(dragging, row.nextSibling);
            else tbody.insertBefore(dragging, row);
            saveOrder();
        }
    });
});

function saveOrder() {
    const ids = [...document.querySelectorAll('#prizeTableBody tr')].map(r => r.dataset.id);
    const fd = new FormData();
    fd.append('action','reorder'); fd.append('ids', JSON.stringify(ids));
    fetch('spin_wheel.php', {method:'POST', body:fd});
}

// ── Create modal helpers ───────────────────────────────────────────────────
function toggleValueCreate(t) { document.getElementById('createValueWrap').style.display = t==='none'?'none':'block'; }
toggleValueCreate('none');

// Sync color picker ↔ text
document.querySelectorAll('input[type="color"]').forEach(cp => {
    cp.addEventListener('input', e => {
        const txtId = e.target.name === 'bg_color'
            ? (document.getElementById('editModal').classList.contains('open') ? 'editBgColorText' : 'bgColorText')
            : (document.getElementById('editModal').classList.contains('open') ? 'editTextColorText' : 'textColorText');
        const el = document.getElementById(txtId);
        if (el) el.value = e.target.value;
    });
});

// ── Edit modal ─────────────────────────────────────────────────────────────
function openEdit(p) {
    document.getElementById('editId').value = p.id;
    document.getElementById('editLabel').value = p.label;
    document.getElementById('editWeight').value = p.weight;
    document.getElementById('editPrizeType').value = p.prize_type;
    document.getElementById('editPrizeValue').value = p.prize_value;
    document.getElementById('editBgColor').value = p.bg_color;
    document.getElementById('editBgColorText').value = p.bg_color;
    document.getElementById('editTextColor').value = p.text_color;
    document.getElementById('editTextColorText').value = p.text_color;
    toggleValueEdit(p.prize_type);
    document.getElementById('editModal').classList.add('open');
}
function toggleValueEdit(t) { document.getElementById('editValueWrap').style.display = t==='none'?'none':'block'; }
</script>

<?php include __DIR__ . '/footer.php'; ?>

