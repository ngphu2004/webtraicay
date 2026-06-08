<?php
require_once __DIR__ . '/auth.php';

// ── Thống kê tổng quan ────────────────────────────────────────────
$revenue   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved'")->fetchColumn();
$revenueM  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$orders    = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$products  = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_deleted = 0")->fetchColumn();
$users     = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// ── Doanh thu theo kỳ ─────────────────────────────────
$revDay   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved' AND DATE(created_at)=CURDATE()")->fetchColumn();
$revWeek  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved' AND YEARWEEK(created_at,1)=YEARWEEK(NOW(),1)")->fetchColumn();
$revMonth = $revenueM;
$revQuarter = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved' AND QUARTER(created_at)=QUARTER(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$revYear  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='approved' AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();

// ── Doanh thu 7 ngày gần nhất ───────────────────────────────
$chartRows = $pdo->query("
    SELECT DATE(created_at) AS day, COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
")->fetchAll();
// Bù dữ liệu cho các ngày không có đơn hàng
$chartMap = [];
foreach ($chartRows as $r) $chartMap[$r['day']] = (float)$r['rev'];
$chartLabels = []; $chartValues = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d/m', strtotime($d));
    $chartValues[] = $chartMap[$d] ?? 0;
}

// ── Revenue by week (last 8 weeks) ────────────────────
$weekRows = $pdo->query("
    SELECT YEARWEEK(created_at,1) AS yw,
           MIN(DATE(created_at)) AS week_start,
           COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 WEEK)
    GROUP BY YEARWEEK(created_at,1)
    ORDER BY yw
")->fetchAll();
$weekLabels = array_map(fn($r) => 'T'.date('W', strtotime($r['week_start'])), $weekRows);
$weekValues = array_map(fn($r) => (float)$r['rev'], $weekRows);
if (empty($weekLabels)) { $weekLabels = ['Chưa có']; $weekValues = [0]; }

// ── Revenue by month (last 12 months) ────────────────
$monthRows = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY ym
")->fetchAll();
$monthMap = [];
foreach ($monthRows as $r) $monthMap[$r['ym']] = (float)$r['rev'];
$monthLabels = []; $monthValues = [];
for ($i = 11; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $monthLabels[] = 'T'.date('n', strtotime($ym.'-01'));
    $monthValues[] = $monthMap[$ym] ?? 0;
}

// ── Revenue by quarter (last 8 quarters) ─────────────
$quarterRows = $pdo->query("
    SELECT YEAR(created_at) AS yr, QUARTER(created_at) AS q,
           COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 2 YEAR)
    GROUP BY YEAR(created_at), QUARTER(created_at)
    ORDER BY yr, q
")->fetchAll();
$quarterLabels = array_map(fn($r) => 'Q'.$r['q'].'/'.$r['yr'], $quarterRows);
$quarterValues = array_map(fn($r) => (float)$r['rev'], $quarterRows);
if (empty($quarterLabels)) { $quarterLabels = ['Chưa có']; $quarterValues = [0]; }

// ── Revenue by year (last 5 years) ───────────────────
$yearRows = $pdo->query("
    SELECT YEAR(created_at) AS yr, COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
      AND YEAR(created_at) >= YEAR(NOW())-4
    GROUP BY YEAR(created_at)
    ORDER BY yr
")->fetchAll();
$yearLabels = array_map(fn($r) => (string)$r['yr'], $yearRows);
$yearValues = array_map(fn($r) => (float)$r['rev'], $yearRows);
if (empty($yearLabels)) { $yearLabels = [date('Y')]; $yearValues = [0]; }

// ── Doanh thu toàn thời đại ───────────────────────────────
$allRows = $pdo->query("
    SELECT YEAR(created_at) AS yr, COALESCE(SUM(total_amount),0) AS rev
    FROM orders WHERE status='approved'
    GROUP BY YEAR(created_at)
    ORDER BY yr
")->fetchAll();
$allLabels = array_map(fn($r) => (string)$r['yr'], $allRows);
$allValues = array_map(fn($r) => (float)$r['rev'], $allRows);
if (empty($allLabels)) { $allLabels = [date('Y')]; $allValues = [0]; }

// ── Doanh thu theo danh mục ────────────────────────────────
$catRevRows = $pdo->query("
    SELECT c.name, COALESCE(SUM(od.subtotal),0) AS rev
    FROM order_details od
    JOIN products p ON od.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN orders o ON od.order_id = o.id
    WHERE o.status = 'approved'
    GROUP BY c.id
    ORDER BY rev DESC
    LIMIT 5
")->fetchAll();
$catLabels = array_column($catRevRows, 'name');
$catValues = array_map(fn($r) => (float)$r['rev'], $catRevRows);

// ── Đơn hàng gần đây ──────────────────────────────────────
$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();

// ── Sản phẩm bán chạy nhất ──────────────────────────────────────
$topProducts = $pdo->query("
    SELECT p.name, p.image, SUM(od.quantity) AS sold, SUM(od.subtotal) AS revenue, p.stock
    FROM order_details od
    JOIN products p ON od.product_id = p.id
    JOIN orders o ON od.order_id = o.id
    WHERE o.status = 'approved'
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 5
")->fetchAll();

include __DIR__ . '/header.php';
?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="0">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-info">
                <div class="stat-label">Tổng doanh thu</div>
                <div class="stat-value">
                    <?php 
                    if ($revenue >= 1000000) echo number_format($revenue/1000000, 1) . 'M';
                    elseif ($revenue >= 1000) echo number_format($revenue/1000, 0) . 'K';
                    else echo number_format($revenue);
                    ?>
                </div>
                <div class="stat-change"><i class="bi bi-arrow-up-short"></i>Tháng này: <?= number_format($revenueM, 0, ',', '.') ?>đ</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="100">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-receipt-cutoff"></i></div>
            <div class="stat-info">
                <div class="stat-label">Tổng đơn hàng</div>
                <div class="stat-value"><?= $orders ?></div>
                <div class="stat-change down"><i class="bi bi-clock"></i> <?= $pending ?> chờ xử lý</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="200">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-box-seam"></i></div>
            <div class="stat-info">
                <div class="stat-label">Sản phẩm</div>
                <div class="stat-value"><?= $products ?></div>
                <div class="stat-change">Đang bán</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="300">
        <div class="stat-card">
            <div class="stat-icon purple"><i class="bi bi-people"></i></div>
            <div class="stat-info">
                <div class="stat-label">Khách hàng</div>
                <div class="stat-value"><?= $users ?></div>
                <div class="stat-change">Đã đăng ký</div>
            </div>
        </div>
    </div>
</div>

<!-- ── Revenue Period Row ── -->
<div class="row g-3 mb-4">
    <?php
    $periods = [
        ['label'=>'Hôm nay',  'value'=>$revDay,    'icon'=>'bi-sun',         'color'=>'orange'],
        ['label'=>'Tuần này', 'value'=>$revWeek,   'icon'=>'bi-calendar-week','color'=>'blue'],
        ['label'=>'Tháng này','value'=>$revMonth,  'icon'=>'bi-calendar-month','color'=>'green'],
        ['label'=>'Quý này',  'value'=>$revQuarter,'icon'=>'bi-calendar3',    'color'=>'purple'],
        ['label'=>'Năm nay',  'value'=>$revYear,   'icon'=>'bi-calendar-year','color'=>'red'],
    ];
    $idx = 0;
    foreach ($periods as $p): 
        $aosDelay = $idx * 80;
        $idx++;
    ?>
    <div class="col-6 col-xl" data-aos="fade-up" data-aos-delay="<?= $aosDelay ?>">
        <div class="stat-card">
            <div class="stat-icon <?= $p['color'] ?>"><i class="bi <?= $p['icon'] ?>"></i></div>
            <div class="stat-info">
                <div class="stat-label"><?= $p['label'] ?></div>
                <div class="stat-value" style="font-size:1.1rem">
                    <?php
                    $v = $p['value'];
                    if ($v >= 1000000) echo number_format($v/1000000, 1).'M';
                    elseif ($v >= 1000) echo number_format($v/1000, 0).'K';
                    else echo number_format($v, 0, ',', '.');
                    ?>đ
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ── Revenue Trend Chart (tabbed) ── -->
<div class="admin-panel mb-4">
    <div class="admin-panel-header">
        <div class="admin-panel-title"><i class="bi bi-graph-up-arrow"></i> Biểu đồ doanh thu</div>
        <div style="display:flex;gap:.4rem;">
            <?php foreach (['day'=>'Ngày','week'=>'Tuần','month'=>'Tháng','quarter'=>'Quý','year'=>'Năm'] as $k=>$lbl): ?>
            <button class="btn-admin btn-admin-sm <?= $k==='day'?'btn-admin-green':'btn-admin-outline' ?>"
                    onclick="switchPeriod('<?= $k ?>', this)" id="tab-<?= $k ?>">
                <?= $lbl ?>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="admin-panel-body" style="height:260px">
        <canvas id="periodChart"></canvas>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="admin-panel">
            <div class="admin-panel-header" style="flex-wrap:wrap; gap:.5rem;">
                <div class="admin-panel-title"><i class="bi bi-bar-chart-line"></i> Biểu đồ xu hướng (Line)</div>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                    <?php foreach (['day7'=>'7 Ngày','week'=>'Tuần','month'=>'Tháng','quarter'=>'Quý','year'=>'Năm','all'=>'Tất cả'] as $k=>$lbl): ?>
                    <button class="btn-admin btn-admin-sm <?= $k==='day7'?'btn-admin-green':'btn-admin-outline' ?>"
                            onclick="switchPeriodLine('<?= $k ?>', this)" id="tabLine-<?= $k ?>">
                        <?= $lbl ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="admin-panel-body" style="height:280px">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-panel h-100">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-pie-chart"></i> Doanh thu theo danh mục</div>
            </div>
            <div class="admin-panel-body" style="height:280px;display:flex;align-items:center;justify-content:center">
                <canvas id="catChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row -->
<div class="row g-3">
    <!-- Recent Orders -->
    <div class="col-xl-7">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-receipt"></i> Đơn hàng gần đây</div>
                <a href="orders.php" class="btn-admin btn-admin-outline btn-admin-sm">Xem tất cả →</a>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr>
                        <th>#</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><span style="font-weight:700;color:var(--text-muted)">#<?= $o['id'] ?></span></td>
                            <td>
                                <div style="font-weight:600"><?= htmlspecialchars($o['customer_name']) ?></div>
                                <small style="color:var(--text-muted)"><?= htmlspecialchars($o['phone']) ?></small>
                            </td>
                            <td style="font-weight:700"><?= number_format($o['total_amount'], 0, ',', '.') ?>đ</td>
                            <td>
                                <?php
                                if ($o['status'] === 'approved') echo "<span class='badge-status badge-approved'>Đã duyệt</span>";
                                elseif ($o['status'] === 'cancelled') echo "<span class='badge-status badge-cancelled'>Đã hủy</span>";
                                else echo "<span class='badge-status badge-pending'>Chờ xử lý</span>";
                                ?>
                            </td>
                            <td style="color:var(--text-muted);font-size:.78rem"><?= date('d/m H:i', strtotime($o['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-xl-5">
        <div class="admin-panel">
            <div class="admin-panel-header">
                <div class="admin-panel-title"><i class="bi bi-trophy"></i> Sản phẩm bán chạy</div>
                <a href="products.php" class="btn-admin btn-admin-outline btn-admin-sm">Quản lý →</a>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                    <tbody>
                    <?php if (empty($topProducts)): ?>
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:2rem">Chưa có dữ liệu</td></tr>
                    <?php else: ?>
                    <?php foreach ($topProducts as $i => $p): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.6rem">
                                    <span style="width:22px;height:22px;border-radius:6px;background:<?= ['#22c55e','#3b82f6','#f97316','#a855f7','#ef4444'][$i] ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:800;flex-shrink:0"><?= $i+1 ?></span>
                                    <?php if ($p['image']): ?>
                                        <?= getMediaHtml($p['image'], '', 'border-radius:6px;object-fit:cover', '32', '32', true) ?>
                                    <?php endif; ?>
                                    <span style="font-weight:600;font-size:.82rem"><?= htmlspecialchars($p['name']) ?></span>
                                </div>
                            </td>
                            <td style="font-weight:700"><?= number_format($p['sold']) ?></td>
                            <td style="font-size:.8rem;color:var(--accent);font-weight:700"><?= number_format($p['revenue'], 0, ',', '.') ?>đ</td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// ── Dữ liệu biểu đồ theo kỳ ──
const periodData = {
    day:     { labels: <?= json_encode($chartLabels) ?>,   values: <?= json_encode($chartValues) ?> },
    week:    { labels: <?= json_encode($weekLabels) ?>,    values: <?= json_encode($weekValues) ?> },
    month:   { labels: <?= json_encode($monthLabels) ?>,   values: <?= json_encode($monthValues) ?> },
    quarter: { labels: <?= json_encode($quarterLabels) ?>, values: <?= json_encode($quarterValues) ?> },
    year:    { labels: <?= json_encode($yearLabels) ?>,    values: <?= json_encode($yearValues) ?> },
};

const fmtVal = v => v >= 1e6 ? (v/1e6).toFixed(1)+'M' : v >= 1e3 ? (v/1e3).toFixed(0)+'K' : v > 0 ? v : '';

const periodChart = new Chart(document.getElementById('periodChart'), {
    type: 'bar',
    data: {
        labels: periodData.day.labels,
        datasets: [{
            label: 'Doanh thu (đ)',
            data: periodData.day.values,
            backgroundColor: 'rgba(34,197,94,.75)',
            borderColor: '#22c55e',
            borderRadius: 6,
            borderWidth: 0,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: {
                anchor: 'end',
                align: 'end',
                color: '#374151',
                font: { size: 10, weight: '700', family: "'Be Vietnam Pro', sans-serif" },
                formatter: fmtVal,
                display: ctx => ctx.dataset.data[ctx.dataIndex] > 0,
            }
        },
        scales: {
            y: { grid: { color: 'rgba(0,0,0,.04)' }, ticks: { callback: v => v>=1e6?(v/1e6).toFixed(1)+'M':v>=1e3?(v/1e3).toFixed(0)+'K':v } },
            x: { grid: { display: false } }
        }
    },
    plugins: [ChartDataLabels]
});

function switchPeriod(key, btn) {
    document.querySelectorAll('[id^="tab-"]').forEach(b => {
        b.className = b.className.replace('btn-admin-green','btn-admin-outline');
    });
    btn.className = btn.className.replace('btn-admin-outline','btn-admin-green');
    periodChart.data.labels   = periodData[key].labels;
    periodChart.data.datasets[0].data = periodData[key].values;
    periodChart.update();
}

// Dữ liệu biểu đồ đường kỹ theo kỳ
const periodDataLine = {
    day7:    { labels: <?= json_encode($chartLabels) ?>,   values: <?= json_encode($chartValues) ?> },
    week:    { labels: <?= json_encode($weekLabels) ?>,    values: <?= json_encode($weekValues) ?> },
    month:   { labels: <?= json_encode($monthLabels) ?>,   values: <?= json_encode($monthValues) ?> },
    quarter: { labels: <?= json_encode($quarterLabels) ?>, values: <?= json_encode($quarterValues) ?> },
    year:    { labels: <?= json_encode($yearLabels) ?>,    values: <?= json_encode($yearValues) ?> },
    all:     { labels: <?= json_encode($allLabels) ?>,     values: <?= json_encode($allValues) ?> },
};

// Biểu đồ doanh thu (dạng đường)
const revLineChart = new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: periodDataLine.day7.labels,
        datasets: [{
            label: 'Doanh thu (đ)',
            data: periodDataLine.day7.values,
            fill: true,
            borderColor: '#22c55e',
            backgroundColor: 'rgba(34,197,94,.08)',
            tension: 0.4,
            pointBackgroundColor: '#22c55e',
            pointRadius: 4,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            datalabels: { display: false }
        },
        scales: {
            y: { grid: { color: 'rgba(0,0,0,.04)' }, ticks: { callback: v => v>=1e6?(v/1e6).toFixed(1)+'M':v>=1e3?(v/1e3).toFixed(0)+'K':v } },
            x: { grid: { color: 'rgba(0,0,0,.04)' } }
        }
    }
});

function switchPeriodLine(key, btn) {
    document.querySelectorAll('[id^="tabLine-"]').forEach(b => {
        b.className = b.className.replace('btn-admin-green','btn-admin-outline');
    });
    btn.className = btn.className.replace('btn-admin-outline','btn-admin-green');
    revLineChart.data.labels   = periodDataLine[key].labels;
    revLineChart.data.datasets[0].data = periodDataLine[key].values;
    revLineChart.update();
}

// Biểu đồ tròn doanh thu theo danh mục
new Chart(document.getElementById('catChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($catLabels ?: ['Chưa có dữ liệu']) ?>,
        datasets: [{
            data: <?= json_encode($catValues ?: [1]) ?>,
            backgroundColor: ['#22c55e','#3b82f6','#f97316','#a855f7','#ef4444'],
            borderWidth: 0,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 11 } } },
            datalabels: {
                formatter: (value, ctx) => {
                    let sum = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                    if (sum === 0 || ctx.chart.data.labels[0] === 'Chưa có dữ liệu') return '';
                    return (value * 100 / sum).toFixed(1) + "%";
                },
                color: '#fff',
                font: {
                    weight: '700',
                    size: 12,
                    family: "'Be Vietnam Pro', sans-serif"
                },
                display: ctx => {
                    let val = ctx.dataset.data[ctx.dataIndex];
                    let sum = ctx.dataset.data.reduce((a, b) => a + b, 0);
                    if (sum === 0 || ctx.chart.data.labels[0] === 'Chưa có dữ liệu') return false;
                    return (val / sum) > 0.05; // Chỉ hiện phần trăm nếu chiếm > 5%
                }
            }
        }
    },
    plugins: [ChartDataLabels]
});
</script>

<?php include __DIR__ . '/footer.php'; ?>

