<?php
require_once '../includes/functions.php';
requireAdmin();
require_once '../includes/admin_layout.php';

$stats = getAdminDashboardStats();
$db = getDB();

// Recent shops
$recentShops = $db->query("SELECT s.*, sub.status as sub_status, sub.end_date, u.email as owner_email FROM shops s LEFT JOIN subscriptions sub ON sub.shop_id = s.id AND sub.id = (SELECT id FROM subscriptions WHERE shop_id = s.id ORDER BY end_date DESC LIMIT 1) LEFT JOIN users u ON u.shop_id = s.id AND u.role = 'owner' ORDER BY s.created_at DESC LIMIT 8")->fetchAll();

// Monthly revenue data (last 6 months)
$revenueData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-{$i} months"));
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM payments WHERE status='completed' AND strftime('%Y-%m', payment_date) = ?");
    $stmt->execute([$month]);
    $revenueData[] = ['month' => date('M', strtotime("-{$i} months")), 'total' => (float)$stmt->fetch()['total']];
}

// Subscription breakdown
$activeSubs = $db->query("SELECT COUNT(*) as c FROM subscriptions WHERE status='active' AND end_date >= DATE('now')")->fetch()['c'];
$expiredSubs = $db->query("SELECT COUNT(*) as c FROM subscriptions WHERE status='expired' OR end_date < DATE('now')")->fetch()['c'];
$pendingSubs = $db->query("SELECT COUNT(*) as c FROM subscriptions WHERE status='pending'")->fetch()['c'];

adminHeader('Dashboard', 'dashboard');
?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-speedometer2 me-2 text-primary"></i>Admin Dashboard</h1>
        <p class="page-subtitle">Welcome back! Here's what's happening on Stockora POS Pro.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/admin/shops.php?action=create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>New Shop
        </a>
        <a href="/admin/revenue.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-graph-up me-1"></i>Reports
        </a>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-primary">
            <div class="stat-card-icon"><i class="bi bi-shop"></i></div>
            <div class="stat-card-value"><?= $stats['active_shops'] ?></div>
            <div class="stat-card-label">Active Shops</div>
            <div class="stat-card-change"><i class="bi bi-buildings me-1"></i><?= $stats['total_shops'] ?> total shops</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-success">
            <div class="stat-card-icon"><i class="bi bi-cash-coin"></i></div>
            <div class="stat-card-value"><?= number_format($stats['total_revenue']/1000, 1) ?>K</div>
            <div class="stat-card-label">Total Revenue</div>
            <div class="stat-card-change"><i class="bi bi-currency-rupee me-1"></i>PKR <?= number_format($stats['monthly_revenue']) ?> this month</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-warning">
            <div class="stat-card-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-card-value"><?= $activeSubs ?></div>
            <div class="stat-card-label">Active Subscriptions</div>
            <div class="stat-card-change"><i class="bi bi-clock me-1"></i><?= $expiredSubs ?> expired</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-danger">
            <div class="stat-card-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="stat-card-value"><?= $expiredSubs ?></div>
            <div class="stat-card-label">Expired Subs</div>
            <div class="stat-card-change"><i class="bi bi-hourglass me-1"></i><?= $pendingSubs ?> pending</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Revenue Chart -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Monthly Revenue (Last 6 Months)</span>
                <a href="/admin/payments.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-3">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Subscription Status -->
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-pie-chart me-2 text-primary"></i>Subscription Status
            </div>
            <div class="card-body p-3">
                <canvas id="subChart" height="180"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><span style="display:inline-block;width:12px;height:12px;background:#28c76f;border-radius:3px;margin-right:6px;"></span>Active</span>
                        <strong><?= $activeSubs ?></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><span style="display:inline-block;width:12px;height:12px;background:#ea5455;border-radius:3px;margin-right:6px;"></span>Expired</span>
                        <strong><?= $expiredSubs ?></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span><span style="display:inline-block;width:12px;height:12px;background:#ff9f43;border-radius:3px;margin-right:6px;"></span>Pending</span>
                        <strong><?= $pendingSubs ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Shops -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shop me-2 text-primary"></i>Recent Shops</span>
        <a href="/admin/shops.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table" id="shopsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Shop Name</th>
                    <th>Owner</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Subscription</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentShops as $i => $shop): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($shop['logo']): ?>
                            <img src="/assets/uploads/<?= htmlspecialchars($shop['logo']) ?>" width="32" height="32" style="border-radius:8px;object-fit:cover;" alt="">
                            <?php else: ?>
                            <div style="width:32px;height:32px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.8rem;">
                                <?= strtoupper(substr($shop['name'],0,2)) ?>
                            </div>
                            <?php endif; ?>
                            <span class="fw-semibold"><?= htmlspecialchars($shop['name']) ?></span>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($shop['owner_name']) ?></td>
                    <td><small><?= htmlspecialchars($shop['owner_email'] ?? $shop['email']) ?></small></td>
                    <td><?= htmlspecialchars($shop['phone'] ?? '-') ?></td>
                    <td>
                        <?php
                        $subSt = $shop['sub_status'] ?? 'none';
                        $subClass = match($subSt) {
                            'active' => 'status-active', 'expired' => 'status-expired',
                            'pending' => 'status-pending', default => 'status-inactive'
                        };
                        ?>
                        <span class="badge <?= $subClass ?>"><?= ucfirst($subSt ?: 'No Sub') ?></span>
                    </td>
                    <td><small><?= $shop['end_date'] ? date('d M Y', strtotime($shop['end_date'])) : '-' ?></small></td>
                    <td><span class="badge <?= $shop['status'] === 'active' ? 'status-active' : 'status-inactive' ?>"><?= ucfirst($shop['status']) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="/admin/shops.php?action=edit&id=<?= $shop['id'] ?>" class="btn btn-xs btn-outline-primary" style="padding:0.2rem 0.5rem;font-size:0.75rem;" data-bs-toggle="tooltip" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="/admin/subscriptions.php?shop_id=<?= $shop['id'] ?>" class="btn btn-xs btn-outline-success" style="padding:0.2rem 0.5rem;font-size:0.75rem;" data-bs-toggle="tooltip" title="Subscription">
                                <i class="bi bi-calendar-plus"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentShops)): ?>
                <tr><td colspan="9" class="text-center py-4 text-muted">No shops created yet. <a href="/admin/shops.php?action=create">Create your first shop</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($revenueData, 'month')) ?>,
        datasets: [{
            label: 'Revenue (PKR)',
            data: <?= json_encode(array_column($revenueData, 'total')) ?>,
            backgroundColor: 'rgba(108,99,255,0.2)',
            borderColor: '#6C63FF',
            borderWidth: 2,
            borderRadius: 8,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { callback: v => 'Rs.' + (v/1000).toFixed(0) + 'K' } },
            x: { grid: { display: false } }
        }
    }
});

// Sub Doughnut Chart
const subCtx = document.getElementById('subChart').getContext('2d');
new Chart(subCtx, {
    type: 'doughnut',
    data: {
        labels: ['Active', 'Expired', 'Pending'],
        datasets: [{
            data: [<?= $activeSubs ?>, <?= $expiredSubs ?>, <?= $pendingSubs ?>],
            backgroundColor: ['#28c76f', '#ea5455', '#ff9f43'],
            borderWidth: 0,
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});
</script>

<?php adminFooter(); ?>
