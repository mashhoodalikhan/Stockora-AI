<?php
require_once '../includes/functions.php';
requireAdmin();
require_once '../includes/admin_layout.php';

$db = getDB();
$today = date('Y-m-d');

// ── Handle all POST actions ──────────────────────────────────────────────────
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Send Announcement
    if ($action === 'send_announcement') {
        $title   = sanitize($_POST['title'] ?? '');
        $body    = sanitize($_POST['body'] ?? '');
        $shopIds = $_POST['shop_ids'] ?? [];  // [] = all
        if ($title && $body) {
            // Store in settings table as announcement for each shop
            $targets = empty($shopIds)
                ? $db->query("SELECT id FROM shops")->fetchAll(PDO::FETCH_COLUMN)
                : array_map('intval', $shopIds);
            $now = date('Y-m-d H:i:s');
            foreach ($targets as $sid) {
                $db->prepare("INSERT OR REPLACE INTO settings (shop_id, setting_key, setting_value, updated_at) VALUES (?, 'announcement', ?, ?)")
                   ->execute([$sid, json_encode(['title'=>$title,'body'=>$body,'sent_at'=>$now]), $now]);
            }
            $msg = ['type'=>'success','text'=>'Announcement sent to '.count($targets).' shop(s).'];
        }
    }

    // 2. Suspend / Activate shop with reason
    if ($action === 'suspend_shop') {
        $shopId  = safeInt($_POST['shop_id']  ?? 0);
        $reason  = sanitize($_POST['reason']  ?? '');
        $newStat = sanitize($_POST['new_status'] ?? 'suspended');
        $db->prepare("UPDATE shops SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$newStat, $shopId]);
        if ($reason) {
            $db->prepare("INSERT OR REPLACE INTO settings (shop_id, setting_key, setting_value, updated_at) VALUES (?, 'suspension_reason', ?, CURRENT_TIMESTAMP)")
               ->execute([$shopId, $reason]);
        }
        $msg = ['type'=>'success','text'=>"Shop status updated to {$newStat}."];
    }

    // 3. Reset shop owner password
    if ($action === 'reset_password') {
        $shopId   = safeInt($_POST['shop_id'] ?? 0);
        $newPass  = trim($_POST['new_password'] ?? '');
        if ($shopId && strlen($newPass) >= 4) {
            $db->prepare("UPDATE users SET password=? WHERE shop_id=? AND role='owner'")->execute([hashPassword($newPass), $shopId]);
            $msg = ['type'=>'success','text'=>"Password reset successfully for shop #{$shopId}."];
        } else {
            $msg = ['type'=>'error','text'=>'Password must be at least 4 characters.'];
        }
    }

    // 4. Set daily/monthly target for a shop
    if ($action === 'set_target') {
        $shopId = safeInt($_POST['shop_id'] ?? 0);
        $target = safeFloat($_POST['target'] ?? 0);
        $type   = sanitize($_POST['target_type'] ?? 'monthly');
        $db->prepare("INSERT OR REPLACE INTO settings (shop_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)")
           ->execute([$shopId, $type.'_target', (string)$target]);
        $msg = ['type'=>'success','text'=>"Target set: Rs. ".number_format($target)." for shop #{$shopId}."];
    }
}

// ── Data fetching ────────────────────────────────────────────────────────────
$shops = $db->query("SELECT s.*, u.email as owner_email,
    (SELECT sub.status FROM subscriptions sub WHERE sub.shop_id=s.id ORDER BY sub.end_date DESC LIMIT 1) as sub_status,
    (SELECT sub.end_date FROM subscriptions sub WHERE sub.shop_id=s.id ORDER BY sub.end_date DESC LIMIT 1) as sub_end,
    (SELECT COUNT(*) FROM sales WHERE shop_id=s.id) as total_sales,
    (SELECT COALESCE(SUM(grand_total),0) FROM sales WHERE shop_id=s.id) as total_gmv
    FROM shops s LEFT JOIN users u ON u.shop_id=s.id AND u.role='owner'
    ORDER BY s.created_at DESC")->fetchAll();

// Expiring in ≤ 7 days
$expiringSoon = $db->query("SELECT s.name, s.id, sub.end_date, CAST((julianday(sub.end_date) - julianday('now')) AS INTEGER) as days_left
    FROM subscriptions sub JOIN shops s ON s.id=sub.shop_id
    WHERE sub.status='active' AND sub.end_date >= DATE('now') AND sub.end_date <= DATE('now','+7 days')
    ORDER BY days_left ASC")->fetchAll();

// Already expired
$alreadyExpired = $db->query("SELECT s.name, s.id, MAX(sub.end_date) as last_end
    FROM subscriptions sub JOIN shops s ON s.id=sub.shop_id
    WHERE sub.end_date < DATE('now')
    GROUP BY sub.shop_id ORDER BY last_end DESC LIMIT 10")->fetchAll();

// Platform stats
$totalGMV      = (float)$db->query("SELECT COALESCE(SUM(grand_total),0) FROM sales")->fetchColumn();
$totalRevenue  = (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed'")->fetchColumn();
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
$totalSales    = (int)$db->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$totalCustomers= (int)$db->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// Top performing shops (by GMV last 30 days)
$topShops = $db->query("SELECT s.name, COALESCE(SUM(sl.grand_total),0) as gmv, COUNT(sl.id) as tx
    FROM shops s LEFT JOIN sales sl ON sl.shop_id=s.id AND DATE(sl.sale_date) >= DATE('now','-30 days')
    GROUP BY s.id ORDER BY gmv DESC LIMIT 8")->fetchAll();

// Monthly revenue (last 6 months) for chart
$monthlyRev = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-{$i} months"));
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as t FROM payments WHERE status='completed' AND strftime('%Y-%m',payment_date)=?");
    $stmt->execute([$m]);
    $monthlyRev[] = ['label' => date('M Y', strtotime("-{$i} months")), 'v' => (float)$stmt->fetch()['t']];
}

adminHeader('Platform Analytics', 'analytics');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type']==='error'?'danger':'success' ?> alert-dismissible fade show rounded-3">
    <i class="bi bi-<?= $msg['type']==='error'?'x-circle':'check-circle' ?>-fill me-2"></i>
    <?= htmlspecialchars($msg['text']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Platform Analytics & Tools</h1>
        <p class="page-subtitle">Full platform overview, alerts & management tools</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-primary btn-sm" onclick="showAnnouncementModal()">
            <i class="bi bi-megaphone me-1"></i>Send Announcement
        </button>
        <a href="/admin/analytics_export.php" class="btn btn-outline-success btn-sm">
            <i class="bi bi-download me-1"></i>Export All Data
        </a>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     1. PLATFORM KPI CARDS
═══════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-primary">
            <div class="stat-card-icon"><i class="bi bi-shop"></i></div>
            <div class="stat-card-value"><?= count($shops) ?></div>
            <div class="stat-card-label">Total Shops</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-success">
            <div class="stat-card-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-card-value">Rs.<?= number_format($totalGMV/1000, 0) ?>K</div>
            <div class="stat-card-label">Total GMV</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-warning">
            <div class="stat-card-icon"><i class="bi bi-coin"></i></div>
            <div class="stat-card-value">Rs.<?= number_format($totalRevenue/1000, 0) ?>K</div>
            <div class="stat-card-label">SaaS Revenue</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-info">
            <div class="stat-card-icon"><i class="bi bi-receipt"></i></div>
            <div class="stat-card-value"><?= number_format($totalSales) ?></div>
            <div class="stat-card-label">Total Transactions</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-danger">
            <div class="stat-card-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-card-value"><?= number_format($totalProducts) ?></div>
            <div class="stat-card-label">Total Products</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card stat-secondary">
            <div class="stat-card-icon"><i class="bi bi-people"></i></div>
            <div class="stat-card-value"><?= number_format($totalCustomers) ?></div>
            <div class="stat-card-label">Total Customers</div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     2. ALERTS: EXPIRING & EXPIRED SUBSCRIPTIONS
═══════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <!-- Expiring Soon -->
    <div class="col-12 col-lg-6">
        <div class="card h-100" style="border-left:4px solid #ff9f43;">
            <div class="card-header" style="background:#fff8ef;">
                <i class="bi bi-alarm-fill text-warning me-2"></i>
                <strong>Expiring Soon</strong>
                <span class="badge bg-warning text-dark ms-2"><?= count($expiringSoon) ?></span>
            </div>
            <?php if (empty($expiringSoon)): ?>
            <div class="card-body text-center text-muted py-4"><i class="bi bi-check-circle text-success fs-2"></i><br>No subscriptions expiring in 7 days</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Shop</th><th>Expires</th><th>Days</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($expiringSoon as $s): ?>
                    <tr class="<?= $s['days_left'] <= 2 ? 'table-danger' : 'table-warning' ?>">
                        <td class="fw-semibold"><?= htmlspecialchars($s['name']) ?></td>
                        <td><?= date('d M', strtotime($s['end_date'])) ?></td>
                        <td><span class="badge bg-<?= $s['days_left'] <= 2 ? 'danger' : 'warning text-dark' ?>"><?= $s['days_left'] ?>d</span></td>
                        <td>
                            <a href="/admin/subscriptions.php?shop_id=<?= $s['id'] ?>" class="btn btn-xs btn-warning" style="padding:0.15rem 0.4rem;font-size:0.72rem;">
                                <i class="bi bi-arrow-repeat"></i> Renew
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Already Expired -->
    <div class="col-12 col-lg-6">
        <div class="card h-100" style="border-left:4px solid #ea5455;">
            <div class="card-header" style="background:#fff5f5;">
                <i class="bi bi-x-octagon-fill text-danger me-2"></i>
                <strong>Expired Subscriptions</strong>
                <span class="badge bg-danger ms-2"><?= count($alreadyExpired) ?></span>
            </div>
            <?php if (empty($alreadyExpired)): ?>
            <div class="card-body text-center text-muted py-4"><i class="bi bi-check-circle text-success fs-2"></i><br>No expired subscriptions</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Shop</th><th>Expired</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($alreadyExpired as $s): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($s['name']) ?></td>
                        <td><span class="text-danger small"><?= date('d M Y', strtotime($s['last_end'])) ?></span></td>
                        <td>
                            <a href="/admin/subscriptions.php?shop_id=<?= $s['id'] ?>" class="btn btn-xs btn-danger" style="padding:0.15rem 0.4rem;font-size:0.72rem;">
                                <i class="bi bi-arrow-repeat"></i> Renew
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     3. REVENUE CHART + TOP SHOPS
═══════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Revenue Trend (Last 6 Months)</div>
            <div class="card-body p-3"><canvas id="revenueChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-trophy me-2 text-warning"></i>Top Shops — Last 30 Days GMV</div>
            <div class="card-body p-3">
                <?php if (empty($topShops)): ?>
                <div class="text-center text-muted py-3">No sales data yet</div>
                <?php else: ?>
                <?php $maxGmv = max(array_column($topShops,'gmv')) ?: 1; ?>
                <?php foreach ($topShops as $i => $ts): ?>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div style="width:22px;height:22px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);border-radius:6px;display:flex;align-items:center;justify-content:center;color:white;font-size:0.7rem;font-weight:700;flex-shrink:0;">
                        <?= $i+1 ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="fw-semibold small text-truncate"><?= htmlspecialchars($ts['name']) ?></div>
                        <div class="progress mt-1" style="height:5px;border-radius:4px;">
                            <div class="progress-bar" style="width:<?= ($ts['gmv']/$maxGmv*100) ?>%;background:linear-gradient(90deg,#6C63FF,#3ECFCF);"></div>
                        </div>
                    </div>
                    <div class="text-end" style="min-width:70px;">
                        <div class="fw-bold text-success small">Rs.<?= number_format($ts['gmv'],0) ?></div>
                        <div class="text-muted" style="font-size:0.7rem;"><?= $ts['tx'] ?> sales</div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     4. SHOPS MANAGEMENT TABLE with all tools
═══════════════════════════════════════════════════════ -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-shop me-2 text-primary"></i>All Shops — Management Tools</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Search shops..." oninput="filterTable('shopSearchInput','analyticsShopsTable')" id="shopSearchInput" style="min-width:200px;">
    </div>
    <div class="table-responsive">
        <table class="table table-sm" id="analyticsShopsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Shop</th>
                    <th>Owner Email</th>
                    <th>Sub Expires</th>
                    <th>GMV (All)</th>
                    <th>Status</th>
                    <th style="min-width:220px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shops as $i => $shop):
                    $subExp = $shop['sub_end'];
                    $isExpired = $subExp && $subExp < $today;
                    $daysLeft = $subExp ? max(0,(int)((strtotime($subExp)-time())/86400)) : 0;
                ?>
                <tr class="<?= $isExpired ? 'table-danger' : '' ?>">
                    <td><?= $i+1 ?></td>
                    <td>
                        <div class="fw-semibold"><?= htmlspecialchars($shop['name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($shop['city'] ?? '') ?></small>
                    </td>
                    <td><small><?= htmlspecialchars($shop['owner_email'] ?? '') ?></small></td>
                    <td>
                        <?php if ($subExp): ?>
                        <div><?= date('d M Y', strtotime($subExp)) ?></div>
                        <small class="badge <?= $isExpired ? 'bg-danger' : ($daysLeft <= 7 ? 'bg-warning text-dark' : 'bg-success') ?>">
                            <?= $isExpired ? 'EXPIRED' : $daysLeft.'d left' ?>
                        </small>
                        <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                    </td>
                    <td class="fw-bold">Rs.<?= number_format($shop['total_gmv'],0) ?></td>
                    <td>
                        <span class="badge <?= $shop['status']==='active'?'status-active':($shop['status']==='suspended'?'status-expired':'status-inactive') ?>">
                            <?= ucfirst($shop['status']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <!-- Renew Sub -->
                            <a href="/admin/subscriptions.php?shop_id=<?= $shop['id'] ?>" class="btn btn-xs btn-outline-success" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Manage Subscription">
                                <i class="bi bi-calendar-plus"></i>
                            </a>
                            <!-- Reset Password -->
                            <button onclick="showResetPass(<?= $shop['id'] ?>, '<?= htmlspecialchars(addslashes($shop['name'])) ?>')"
                                    class="btn btn-xs btn-outline-warning" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Reset Password">
                                <i class="bi bi-key"></i>
                            </button>
                            <!-- Set Target -->
                            <button onclick="showSetTarget(<?= $shop['id'] ?>, '<?= htmlspecialchars(addslashes($shop['name'])) ?>')"
                                    class="btn btn-xs btn-outline-primary" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Set Sales Target">
                                <i class="bi bi-bullseye"></i>
                            </button>
                            <!-- Suspend/Activate -->
                            <?php if ($shop['status'] === 'active'): ?>
                            <button onclick="showSuspend(<?= $shop['id'] ?>, '<?= htmlspecialchars(addslashes($shop['name'])) ?>', 'suspended')"
                                    class="btn btn-xs btn-outline-danger" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Suspend Shop">
                                <i class="bi bi-slash-circle"></i>
                            </button>
                            <?php else: ?>
                            <button onclick="showSuspend(<?= $shop['id'] ?>, '<?= htmlspecialchars(addslashes($shop['name'])) ?>', 'active')"
                                    class="btn btn-xs btn-outline-success" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Activate Shop">
                                <i class="bi bi-check-circle"></i>
                            </button>
                            <?php endif; ?>
                            <!-- View Sub Receipt -->
                            <button onclick="printSubReceipt(<?= $shop['id'] ?>, '<?= htmlspecialchars(addslashes($shop['name'])) ?>', '<?= $subExp ?>', <?= $shop['total_gmv'] ?>)"
                                    class="btn btn-xs btn-outline-secondary" style="padding:0.18rem 0.45rem;font-size:0.72rem;" title="Print Sub Receipt">
                                <i class="bi bi-printer"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     5. ANNOUNCEMENT MODAL
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="announcementModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-megaphone-fill me-2 text-primary"></i>Send Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="send_announcement">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Title *</label>
                        <input type="text" class="form-control" name="title" required placeholder="e.g. System Maintenance Notice">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Message *</label>
                        <textarea class="form-control" name="body" rows="4" required placeholder="Write your message to shop owners..."></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Send To</label>
                        <select class="form-select" name="shop_ids[]" id="announcementShops" multiple style="height:100px;">
                            <?php foreach ($shops as $sh): ?>
                            <option value="<?= $sh['id'] ?>"><?= htmlspecialchars($sh['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave blank = send to ALL shops. Hold Ctrl/Cmd to select multiple.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     6. RESET PASSWORD MODAL
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="resetPassModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key-fill me-2 text-warning"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="shop_id" id="resetPassShopId">
                <div class="modal-body">
                    <p class="text-muted small">Resetting password for: <strong id="resetPassShopName"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">New Password *</label>
                        <input type="text" class="form-control" name="new_password" required placeholder="Min 4 characters" minlength="4">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-check me-1"></i>Reset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     7. SUSPEND/ACTIVATE MODAL
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="suspendModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="suspendModalTitle"><i class="bi bi-slash-circle me-2 text-danger"></i>Suspend Shop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="suspend_shop">
                <input type="hidden" name="shop_id" id="suspendShopId">
                <input type="hidden" name="new_status" id="suspendNewStatus">
                <div class="modal-body">
                    <p class="text-muted small">Shop: <strong id="suspendShopName"></strong></p>
                    <div class="mb-2">
                        <label class="form-label">Reason (optional)</label>
                        <textarea class="form-control" name="reason" rows="2" placeholder="Reason for this action..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="suspendConfirmBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     8. SET TARGET MODAL
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="setTargetModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-bullseye me-2 text-primary"></i>Set Sales Target</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="set_target">
                <input type="hidden" name="shop_id" id="targetShopId">
                <div class="modal-body">
                    <p class="text-muted small">Shop: <strong id="targetShopName"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Target Type</label>
                        <select class="form-select" name="target_type">
                            <option value="daily">Daily Target</option>
                            <option value="monthly" selected>Monthly Target</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Amount (PKR) *</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold">Rs.</span>
                            <input type="number" class="form-control" name="target" required min="0" step="100" placeholder="e.g. 50000">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check me-1"></i>Set Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     9. HIDDEN PRINT SUBSCRIPTION RECEIPT
═══════════════════════════════════════════════════════ -->
<div id="subReceiptPrint" style="display:none;">
    <div style="font-family:Arial,sans-serif;max-width:300px;margin:0 auto;padding:20px;border:1px solid #ddd;border-radius:8px;">
        <div style="text-align:center;margin-bottom:15px;">
            <h2 style="margin:0;color:#6C63FF;">Stockora POS Pro</h2>
            <p style="margin:4px 0;color:#666;font-size:13px;">Subscription Receipt</p>
            <hr>
        </div>
        <div id="receiptContent" style="font-size:13px;line-height:1.8;"></div>
        <div style="text-align:center;margin-top:15px;padding-top:10px;border-top:1px dashed #ccc;font-size:11px;color:#999;">
            Thank you for your business!<br>Support: admin@stockora.com
        </div>
    </div>
</div>

<script>
// Charts
new Chart(document.getElementById('revenueChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($monthlyRev,'label')) ?>,
        datasets: [{
            label: 'Revenue',
            data: <?= json_encode(array_column($monthlyRev,'v')) ?>,
            backgroundColor: Array.from({length:6},(_,i)=>`hsl(${250+i*12},70%,${58+i*3}%)`),
            borderRadius: 8, borderSkipped: false
        }]
    },
    options: {
        responsive: true, plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => 'Rs.'+(v/1000).toFixed(0)+'K' }, grid: { color: '#f0f0f0' } },
            x: { grid: { display: false } }
        }
    }
});

// Modals
function showAnnouncementModal() {
    new bootstrap.Modal(document.getElementById('announcementModal')).show();
}

function showResetPass(shopId, shopName) {
    document.getElementById('resetPassShopId').value = shopId;
    document.getElementById('resetPassShopName').textContent = shopName;
    new bootstrap.Modal(document.getElementById('resetPassModal')).show();
}

function showSuspend(shopId, shopName, newStatus) {
    document.getElementById('suspendShopId').value = shopId;
    document.getElementById('suspendShopName').textContent = shopName;
    document.getElementById('suspendNewStatus').value = newStatus;
    const isSusp = newStatus === 'suspended';
    document.getElementById('suspendModalTitle').innerHTML = `<i class="bi bi-${isSusp?'slash-circle':'check-circle'} me-2 text-${isSusp?'danger':'success'}"></i>${isSusp?'Suspend':'Activate'} Shop`;
    document.getElementById('suspendConfirmBtn').className = `btn btn-${isSusp?'danger':'success'}`;
    document.getElementById('suspendConfirmBtn').textContent = isSusp ? 'Suspend' : 'Activate';
    new bootstrap.Modal(document.getElementById('suspendModal')).show();
}

function showSetTarget(shopId, shopName) {
    document.getElementById('targetShopId').value = shopId;
    document.getElementById('targetShopName').textContent = shopName;
    new bootstrap.Modal(document.getElementById('setTargetModal')).show();
}

function printSubReceipt(shopId, shopName, endDate, gmv) {
    const now = new Date().toLocaleDateString('en-PK');
    document.getElementById('receiptContent').innerHTML = `
        <table style="width:100%;">
            <tr><td style="color:#666;">Receipt Date</td><td style="text-align:right;"><b>${now}</b></td></tr>
            <tr><td style="color:#666;">Shop Name</td><td style="text-align:right;"><b>${shopName}</b></td></tr>
            <tr><td style="color:#666;">Shop ID</td><td style="text-align:right;">#${shopId}</td></tr>
            <tr><td colspan="2"><hr style="margin:8px 0;border-color:#eee;"></td></tr>
            <tr><td style="color:#666;">Sub Valid Until</td><td style="text-align:right;"><b>${endDate || 'N/A'}</b></td></tr>
            <tr><td style="color:#666;">Total GMV</td><td style="text-align:right;font-weight:bold;color:#28c76f;">Rs. ${parseInt(gmv).toLocaleString('en-PK')}</td></tr>
        </table>
    `;
    const w = window.open('', '_blank', 'width=400,height=500');
    w.document.write(`
        <html><head><title>Subscription Receipt - ${shopName}</title>
        <style>body{font-family:Arial,sans-serif;padding:20px;}</style></head>
        <body>${document.getElementById('subReceiptPrint').innerHTML}
        <script>window.onload=()=>window.print();<\/script></body></html>
    `);
    w.document.close();
}

// 10. Export all shops data CSV
document.querySelector('a[href="/admin/analytics_export.php"]')?.addEventListener('click', function(e) {
    e.preventDefault();
    const shops = <?= json_encode(array_map(fn($s) => [
        'id' => $s['id'],
        'name' => $s['name'],
        'owner_email' => $s['owner_email'] ?? '',
        'city' => $s['city'] ?? '',
        'status' => $s['status'],
        'sub_end' => $s['sub_end'] ?? '',
        'total_sales' => $s['total_sales'],
        'total_gmv' => $s['total_gmv'],
    ], $shops)) ?>;
    const rows = [['ID','Shop Name','Owner Email','City','Status','Sub Expires','Total Sales','Total GMV (Rs.)']];
    shops.forEach(s => rows.push([s.id, s.name, s.owner_email, s.city, s.status, s.sub_end, s.total_sales, s.total_gmv]));
    const csv = rows.map(r => r.map(v => '"' + String(v).replace(/"/g,'""') + '"').join(',')).join('\n');
    const blob = new Blob([csv], {type:'text/csv'});
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'stockora_shops_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
});
</script>
<?php adminFooter(); ?>
