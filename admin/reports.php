<?php
require_once __DIR__ . '/auth.php';

// Khoảng thời gian lọc báo cáo
$minOrderDate = $pdo->query("SELECT MIN(DATE(created_at)) FROM orders")->fetchColumn() ?: date('Y-m-01');
$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo   = $_GET['to']   ?? date('Y-m-d');

// ── Doanh thu theo ngày ─────────────────────────────────────
$dayRows = $pdo->prepare("
    SELECT 
        DATE(o.created_at) AS day, 
        SUM(o.total_amount) AS rev, 
        COUNT(o.id) AS cnt,
        SUM((SELECT COALESCE(SUM(od.cost_price * od.quantity), 0) FROM order_details od WHERE od.order_id = o.id)) AS cost
    FROM orders o
    WHERE o.status='approved' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY DATE(o.created_at) ORDER BY day
"); $dayRows->execute([$dateFrom, $dateTo]); $dayRows = $dayRows->fetchAll();

// Xuất file CSV
if (($_GET['export'] ?? '') === 'csv') {
    // Xóa các output buffer trước khi gửi header
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment;filename="report_'.$dateFrom.'_to_'.$dateTo.'.csv"');
    echo "\xEF\xBB\xBF"; // BOM để Excel hiển thị đúng tiếng Việt
    echo "Ngày,Doanh thu (đ),Số đơn\n";
    foreach ($dayRows as $r) echo $r['day'] . ',' . $r['rev'] . ',' . $r['cnt'] . "\n";
    exit;
}
$dayLabels = []; $dayRevs = []; $dayCnts = []; $dayCosts = [];
foreach ($dayRows as $r) { 
    $dayLabels[] = date('d/m', strtotime($r['day'])); 
    $dayRevs[] = (float)$r['rev']; 
    $dayCnts[] = (int)$r['cnt']; 
    $dayCosts[] = (float)$r['cost'];
}

$totalRev  = array_sum($dayRevs);
$totalOrds = array_sum($dayCnts);
$totalCost = array_sum($dayCosts);
$totalProfit = $totalRev - $totalCost;
$avgOrder  = $totalOrds > 0 ? $totalRev / $totalOrds : 0;

// ── Doanh thu theo danh mục ────────────────────────────────
$catRows = $pdo->prepare("
    SELECT c.name, SUM(od.subtotal) AS rev, SUM(od.quantity) AS qty
    FROM order_details od
    JOIN products p ON od.product_id=p.id
    JOIN categories c ON p.category_id=c.id
    JOIN orders o ON od.order_id=o.id
    WHERE o.status='approved' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY c.id ORDER BY rev DESC
"); $catRows->execute([$dateFrom,$dateTo]); $catRows = $catRows->fetchAll();

// ── Sản phẩm bán chạy nhất ───────────────────────────────────────
$topProds = $pdo->prepare("
    SELECT p.name, SUM(od.quantity) AS qty, SUM(od.subtotal) AS rev
    FROM order_details od
    JOIN products p ON od.product_id=p.id
    JOIN orders o ON od.order_id=o.id
    WHERE o.status='approved' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY p.id ORDER BY rev DESC LIMIT 10
"); $topProds->execute([$dateFrom,$dateTo]); $topProds = $topProds->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 style="font-weight:800;margin:0">Báo cáo & Thống kê</h4>
        <p style="color:var(--text-muted);font-size:.83rem;margin:0">Phân tích doanh thu và hiệu quả bán hàng</p>
    </div>
</div>

<!-- Date filter -->
<div class="admin-panel mb-4">
    <div class="admin-panel-body" style="padding:.85rem 1.25rem">
        <form method="get" class="d-flex gap-3 flex-wrap align-items-end">
            <div>
                <label class="form-label mb-1">Từ ngày</label>
                <input type="date" name="from" class="form-control" value="<?= $dateFrom ?>">
            </div>
            <div>
                <label class="form-label mb-1">Đến ngày</label>
                <input type="date" name="to" class="form-control" value="<?= $dateTo ?>">
            </div>
            <div>
                <button type="submit" class="btn-admin btn-admin-green" style="margin-top:1.5rem"><i class="bi bi-bar-chart"></i> Xem báo cáo</button>
            </div>
            <!-- Quick ranges -->
            <?php
            $isToday = ($dateFrom === date('Y-m-d') && $dateTo === date('Y-m-d'));
            $is7Days = ($dateFrom === date('Y-m-d', strtotime('-6 days')) && $dateTo === date('Y-m-d'));
            $is30Days = ($dateFrom === date('Y-m-d', strtotime('-29 days')) && $dateTo === date('Y-m-d'));
            $isThisMonth = ($dateFrom === date('Y-m-01') && $dateTo === date('Y-m-d'));
            $isThisYear = ($dateFrom === date('Y-01-01') && $dateTo === date('Y-m-d'));
            $isAll = ($dateFrom === $minOrderDate && $dateTo === date('Y-m-d'));
            ?>
            <div style="margin-top:1.5rem;display:flex;gap:.4rem;flex-wrap:wrap">
                <a href="?from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $isToday ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">Hôm nay</a>
                <a href="?from=<?= date('Y-m-d', strtotime('-6 days')) ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $is7Days ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">7 ngày</a>
                <a href="?from=<?= date('Y-m-d', strtotime('-29 days')) ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $is30Days ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">30 ngày</a>
                <a href="?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $isThisMonth ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">Tháng này</a>
                <a href="?from=<?= date('Y-01-01') ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $isThisYear ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">Năm nay</a>
                <a href="?from=<?= $minOrderDate ?>&to=<?= date('Y-m-d') ?>" class="btn-admin <?= $isAll ? 'btn-admin-green' : 'btn-admin-outline' ?> btn-admin-sm">Tất cả</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary stats -->
<div class="row g-3 mb-4">
    <div class="col-sm-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-info">
                <div class="stat-label">Doanh thu</div>
                <div class="stat-value"><?= number_format($totalRev/1000000, 2) ?>M</div>
                <div class="stat-change"><?= number_format($totalRev, 0, ',', '.') ?>đ</div>
            </div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div class="stat-info">
                <div class="stat-label">Đơn thành công</div>
                <div class="stat-value"><?= $totalOrds ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card">
            <div class="stat-icon purple" style="background:#f3e8ff;color:#9333ea"><i class="bi bi-wallet2"></i></div>
            <div class="stat-info">
                <div class="stat-label">Lợi nhuận gộp</div>
                <div class="stat-value" style="color:#9333ea"><?= number_format($totalProfit/1000000, 2) ?>M</div>
                <div class="stat-change" style="color:var(--text-muted)"><?= number_format($totalProfit, 0, ',', '.') ?>đ</div>
            </div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-graph-up"></i></div>
            <div class="stat-info">
                <div class="stat-label">Giá trị đơn TB</div>
                <div class="stat-value"><?= number_format($avgOrder/1000, 0) ?>K</div>
                <div class="stat-change"><?= number_format($avgOrder, 0, ',', '.') ?>đ</div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-bar-chart-line"></i> Doanh thu theo ngày</div>
                <!-- Export button -->
                <a href="reports.php?export=csv&from=<?= $dateFrom ?>&to=<?= $dateTo ?>" class="btn-admin btn-admin-outline btn-admin-sm">
                    <i class="bi bi-download"></i> Xuất CSV
                </a>
            </div>
            <div class="admin-panel-body" style="height:280px">
                <canvas id="dayChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-pie-chart"></i> Theo danh mục</div>
            </div>
            <div class="admin-panel-body" style="height:280px;display:flex;align-items:center;justify-content:center">
                <canvas id="catChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Category table -->
<div class="row g-3">
    <div class="col-xl-5">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-grid"></i> Doanh thu theo danh mục</div>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Danh mục</th><th>Doanh thu</th><th>SL bán</th><th>%</th></tr></thead>
                    <tbody>
                    <?php if (empty($catRows)): ?>
                        <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--text-muted)">Chưa có dữ liệu</td></tr>
                    <?php else:
                    $catTotal = array_sum(array_column($catRows,'rev'));
                    foreach ($catRows as $c): $pct = $catTotal > 0 ? round($c['rev']/$catTotal*100,1) : 0; ?>
                        <tr>
                            <td style="font-weight:600"><?= htmlspecialchars($c['name']) ?></td>
                            <td style="font-weight:700;color:var(--accent)"><?= number_format($c['rev'],0,',','.') ?>đ</td>
                            <td><?= number_format($c['qty']) ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.5rem">
                                    <div style="flex:1;height:6px;background:#f1f5f9;border-radius:3px">
                                        <div style="height:6px;background:var(--accent);border-radius:3px;width:<?= $pct ?>%"></div>
                                    </div>
                                    <span style="font-size:.75rem;font-weight:700;width:35px"><?= $pct ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top products -->
    <div class="col-xl-7">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-trophy"></i> Top 10 sản phẩm bán chạy</div>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Hạng</th><th>Tên sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                    <tbody>
                    <?php if (empty($topProds)): ?>
                        <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--text-muted)">Chưa có dữ liệu</td></tr>
                    <?php else: ?>
                    <?php foreach ($topProds as $i => $p): ?>
                        <tr>
                            <td>
                                <span style="width:24px;height:24px;border-radius:6px;background:<?= ['#f59e0b','#94a3b8','#cd7c2a'][$i] ?? '#e2e8f0' ?>;color:<?= $i<3?'#fff':'var(--text-muted)' ?>;display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:800"><?= $i+1 ?></span>
                            </td>
                            <td style="font-weight:600"><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= number_format($p['qty']) ?></td>
                            <td style="font-weight:700;color:var(--accent)"><?= number_format($p['rev'],0,',','.') ?>đ</td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>



<script>
new Chart(document.getElementById('dayChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($dayLabels) ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?= json_encode($dayRevs) ?>,
            backgroundColor: 'rgba(34,197,94,.7)',
            borderRadius: 6,
        },{
            label: 'Số đơn',
            data: <?= json_encode($dayCnts) ?>,
            type: 'line',
            borderColor: '#3b82f6',
            backgroundColor: 'transparent',
            pointRadius: 3,
            yAxisID: 'y2',
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { grid: {color:'rgba(0,0,0,.04)'}, ticks: { callback: v => (v/1000000).toFixed(1)+'M' } },
            y2: { position:'right', grid:{display:false}, ticks:{stepSize:1} }
        }
    }
});
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($catRows,'name') ?: ['Chưa có dữ liệu']) ?>,
        datasets: [{
            data: <?= json_encode(array_map(fn($r)=>(float)$r['rev'], $catRows) ?: [1]) ?>,
            backgroundColor: ['#22c55e','#3b82f6','#f97316','#a855f7','#ef4444'],
            borderWidth: 0
        }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{font:{size:11}} } }, cutout:'65%' }
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
