<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$stats = getShopDashboardStats($shopId);
$chartData = getSalesChartData($shopId);
$lowStockProducts = getLowStockProducts($shopId);
$db = getDB();

// Recent sales
$recentSales = $db->prepare("SELECT s.*, COUNT(si.id) as item_count FROM sales s LEFT JOIN sale_items si ON si.sale_id=s.id WHERE s.shop_id=? GROUP BY s.id ORDER BY s.sale_date DESC LIMIT 8");
$recentSales->execute([$shopId]);
$recentSales = $recentSales->fetchAll();

// Top products
$topProducts = $db->prepare("SELECT p.name, SUM(si.quantity) as total_qty, SUM(si.total_price) as total_rev FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id WHERE s.shop_id=? AND DATE(s.sale_date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY si.product_id ORDER BY total_qty DESC LIMIT 5");
$topProducts->execute([$shopId]);
$topProducts = $topProducts->fetchAll();

// Monthly comparison
$lastMonth = $db->prepare("SELECT COALESCE(SUM(grand_total),0) as t FROM sales WHERE shop_id=? AND DATE(sale_date) >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE(sale_date) < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$lastMonth->execute([$shopId]);
$lastMonthTotal = $lastMonth->fetch()['t'];
$growthPct = $lastMonthTotal > 0 ? (($stats['monthly_sales'] - $lastMonthTotal) / $lastMonthTotal * 100) : 100;

shopHeader('Dashboard', 'dashboard');
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="page-title">Welcome back, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Owner') ?>! 👋</h1>
        <p class="page-subtitle"><?= date('l, d F Y') ?> • <?= htmlspecialchars($_SESSION['shop_name'] ?? '') ?></p>
    </div>
    <a href="/shop/pos.php" class="btn btn-primary">
        <i class="bi bi-cart3 me-1"></i>Open POS
    </a>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-primary">
            <div class="stat-card-icon"><i class="bi bi-calendar-day"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['today_sales']) ?></div>
            <div class="stat-card-label">Today's Sales</div>
            <div class="stat-card-change"><i class="bi bi-receipt me-1"></i><?= $stats['today_count'] ?> transactions</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-success">
            <div class="stat-card-icon"><i class="bi bi-graph-up"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['today_profit']) ?></div>
            <div class="stat-card-label">Today's Profit</div>
            <div class="stat-card-change"><i class="bi bi-currency-rupee me-1"></i>Rs.<?= number_format($stats['monthly_profit']) ?> monthly</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-warning">
            <div class="stat-card-icon"><i class="bi bi-calendar-month"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['monthly_sales']) ?></div>
            <div class="stat-card-label">Monthly Sales</div>
            <div class="stat-card-change">
                <i class="bi bi-arrow-<?= $growthPct >= 0 ? 'up' : 'down' ?> me-1"></i><?= abs(round($growthPct)) ?>% vs last month
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-<?= $stats['low_stock'] > 0 ? 'danger' : 'info' ?>">
            <div class="stat-card-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-card-value"><?= $stats['total_products'] ?></div>
            <div class="stat-card-label">Total Products</div>
            <div class="stat-card-change">
                <?php if ($stats['low_stock'] > 0): ?>
                <i class="bi bi-exclamation-triangle me-1"></i><?= $stats['low_stock'] ?> low stock!
                <?php else: ?>
                <i class="bi bi-check-circle me-1"></i>All stock OK
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Sales Chart -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Sales Last 7 Days</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body p-3">
                <canvas id="salesChart" height="120"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Top Products -->
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2 text-primary"></i>Top Products (30d)</span>
                <a href="/shop/products.php" class="btn btn-sm btn-outline-primary">All</a>
            </div>
            <div class="card-body p-3">
                <?php if ($topProducts): ?>
                <?php foreach ($topProducts as $i => $tp): ?>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:28px;height:28px;background:linear-gradient(135deg,<?= ['#6C63FF,#8B83FF','#28c76f,#48DA89','#ff9f43,#FFBC67','#00cfe8,#1CE7FF','#ea5455,#F08182'][$i] ?>);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:0.75rem;font-weight:700;"><?= $i+1 ?></div>
                    <div style="flex:1;">
                        <div class="fw-semibold small truncate"><?= htmlspecialchars($tp['name']) ?></div>
                        <div class="progress mt-1" style="height:5px;border-radius:10px;">
                            <?php $maxQty = max(array_column($topProducts,'total_qty')) ?: 1; ?>
                            <div class="progress-bar" style="width:<?= ($tp['total_qty']/$maxQty*100) ?>%;background:linear-gradient(90deg,#6C63FF,#3ECFCF);border-radius:10px;"></div>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold small text-success"><?= formatCurrency($tp['total_rev']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem;"><?= $tp['total_qty'] ?> sold</div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state py-3">
                    <div class="empty-state-icon" style="font-size:2.5rem;"><i class="bi bi-bar-chart"></i></div>
                    <p>No sales data yet</p>
                    <a href="/shop/pos.php" class="btn btn-sm btn-primary">Start Selling</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent Sales -->
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-2 text-primary"></i>Recent Sales</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Invoice</th><th>Type</th><th>Customer</th><th>Items</th><th>Total</th><th>Time</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($sale['invoice_no']) ?></td>
                            <td>
                                <span class="badge <?= $sale['sale_type']==='retail'?'bg-info':'bg-warning' ?> text-white">
                                    <?= ucfirst($sale['sale_type']) ?>
                                </span>
                            </td>
                            <td><small><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in') ?></small></td>
                            <td><span class="badge bg-light text-dark"><?= $sale['item_count'] ?></span></td>
                            <td class="fw-bold"><?= formatCurrency($sale['grand_total']) ?></td>
                            <td><small class="text-muted"><?= date('h:i A', strtotime($sale['sale_date'])) ?></small></td>
                            <td>
                                <a href="/shop/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-xs btn-outline-primary" style="padding:0.2rem 0.5rem;font-size:0.75rem;">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentSales)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No sales yet today. <a href="/shop/pos.php">Open POS</a></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Alert -->
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Alert</span>
                <a href="/shop/products.php" class="btn btn-sm btn-outline-warning">Manage</a>
            </div>
            <div class="card-body p-0">
                <?php if ($lowStockProducts): ?>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($lowStockProducts, 0, 6) as $p): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div>
                            <div class="fw-semibold small"><?= htmlspecialchars($p['name']) ?></div>
                            <small class="text-muted">Min: <?= $p['min_stock_alert'] ?></small>
                        </div>
                        <span class="badge <?= $p['stock_quantity'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill">
                            <?= $p['stock_quantity'] ?> left
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($lowStockProducts) > 6): ?>
                <div class="text-center py-2"><a href="/shop/stock.php?filter=low" class="btn btn-sm btn-outline-danger">+<?= count($lowStockProducts)-6 ?> more</a></div>
                <?php endif; ?>
                <?php else: ?>
                <div class="empty-state py-3">
                    <div class="empty-state-icon" style="font-size:2.5rem;"><i class="bi bi-check-circle text-success"></i></div>
                    <p class="text-success fw-semibold">All products well stocked!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('salesChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($chartData,'date')) ?>,
        datasets: [{
            label: 'Sales',
            data: <?= json_encode(array_column($chartData,'total')) ?>,
            backgroundColor: 'rgba(108,99,255,0.2)',
            borderColor: '#6C63FF',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => 'Rs.'+(v/1000).toFixed(0)+'K' }, grid: { color: '#f0f0f0' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?php shopFooter(); ?>
