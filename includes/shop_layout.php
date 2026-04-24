<?php
function shopHeader(string $pageTitle = 'Dashboard', string $activePage = ''): void {
    $shop     = getCurrentShop();
    $shopName = $shop['name'] ?? $_SESSION['shop_name'] ?? 'My Shop';
    $userName = $_SESSION['user_name'] ?? 'Owner';
    $shopId   = (int)($_SESSION['shop_id'] ?? 0);
    $initials = strtoupper(substr($userName, 0, 2));
    $lowStock = count(getLowStockProducts($shopId));
    $subStatus= getSubscriptionStatus($shopId);
    $logoUrl  = !empty($shop['logo']) ? '/assets/uploads/' . $shop['logo'] : null;

    // Get latest end_date across all active subs for warning
    $subDaysLeft = null;
    $subEndDate  = null;
    if ($subStatus === 'active') {
        $subDb  = getDB();
        $subRow = $subDb->prepare("SELECT end_date FROM subscriptions WHERE shop_id=? AND status='active' ORDER BY end_date DESC LIMIT 1");
        $subRow->execute([$shopId]);
        $subRow = $subRow->fetch();
        if ($subRow) {
            $subDaysLeft = (int)ceil((strtotime($subRow['end_date'] . ' 23:59:59') - time()) / 86400);
            $subEndDate  = $subRow['end_date'];
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars($shopName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
<style>
/* ── Shop Panel Overrides ── */
.sidebar {
  background: linear-gradient(180deg, #071a2c 0%, #0d1b2a 40%, #112240 100%);
  border-right: 1px solid rgba(62,207,207,.1);
}
.sidebar-logo-icon {
  background: linear-gradient(135deg,#3ECFCF,#0ea5e9);
  box-shadow: 0 6px 20px rgba(62,207,207,.45);
}
.nav-item-link.active {
  background: linear-gradient(135deg,rgba(62,207,207,.85),rgba(14,165,233,.75));
  box-shadow: 0 4px 16px rgba(62,207,207,.4);
  color: #fff;
}
.nav-item-link:not(.active):hover {
  background: rgba(62,207,207,.1);
  color: rgba(255,255,255,.9);
}
.topbar {
  border-bottom: 1px solid #eaf6f6;
  background: #fff;
}
.topbar::after {
  content:'';position:absolute;bottom:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,#3ECFCF,#0ea5e9,#6C63FF);
}
.topbar-title::before {
  content:'';display:inline-block;width:4px;height:18px;
  background:linear-gradient(135deg,#3ECFCF,#0ea5e9);
  border-radius:4px;margin-right:10px;vertical-align:middle;
}
/* POS quick-access button */
.pos-btn {
  background:linear-gradient(135deg,#3ECFCF,#0ea5e9);
  color:#fff;border:none;border-radius:10px;
  padding:.4rem .85rem;font-size:.78rem;font-weight:700;
  display:flex;align-items:center;gap:.4rem;text-decoration:none;
  box-shadow:0 3px 12px rgba(62,207,207,.35);
  transition:all .25s;
}
.pos-btn:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(62,207,207,.5);color:#fff}
/* Days-left pill */
.days-pill {
  display:inline-flex;align-items:center;gap:.35rem;
  border-radius:20px;padding:.3rem .75rem;
  font-size:.72rem;font-weight:700;
}
.days-pill.ok {
  background:rgba(40,199,111,.1);color:#1a8a48;border:1px solid rgba(40,199,111,.2);
}
.days-pill.warn {
  background:rgba(255,159,67,.12);color:#b56800;border:1px solid rgba(255,159,67,.25);
}
.days-pill.urgent {
  background:rgba(234,84,85,.1);color:#c33;border:1px solid rgba(234,84,85,.2);
}
/* Shop user badge */
.shop-user-badge {
  display:flex;align-items:center;gap:.6rem;
  background:rgba(62,207,207,.06);border:1px solid rgba(62,207,207,.15);
  border-radius:10px;padding:.35rem .7rem;
}
.shop-user-avatar {
  width:30px;height:30px;border-radius:8px;
  background:linear-gradient(135deg,#3ECFCF,#0ea5e9);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-size:.7rem;font-weight:800;
}
.shop-user-name {font-size:.78rem;font-weight:700;color:#1e1e2d;line-height:1}
.shop-user-role {font-size:.65rem;color:#6c757d}
.sidebar-version {
  text-align:center;font-size:.6rem;
  color:rgba(255,255,255,.12);padding:.5rem;
  border-top:1px solid rgba(255,255,255,.04);
}
</style>
</head>
<body>
<div class="app-wrapper">
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ── SIDEBAR ── -->
<nav class="sidebar" id="sidebar">
  <a href="/shop/index.php" class="sidebar-logo">
    <div class="sidebar-logo-icon">
      <?php if ($logoUrl): ?>
      <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
      <?php else: ?>
      <i class="bi bi-shop-window"></i>
      <?php endif; ?>
    </div>
    <div class="sidebar-logo-text"><?= htmlspecialchars($shopName) ?><small>POS Pro</small></div>
  </a>

  <div class="sidebar-nav">

    <div class="nav-section-label">Main</div>
    <a href="/shop/index.php" class="nav-item-link <?= $activePage==='dashboard'?'active':'' ?>">
      <i class="bi bi-speedometer2 nav-icon"></i> Dashboard
    </a>
    <a href="/shop/analytics.php" class="nav-item-link <?= $activePage==='analytics'?'active':'' ?>">
      <i class="bi bi-bar-chart-line nav-icon"></i> Analytics &amp; Tools
    </a>
    <a href="/shop/daily_target.php" class="nav-item-link <?= ($activePage==='target'||$activePage==='daily_target')?'active':'' ?>">
      <i class="bi bi-bullseye nav-icon"></i> Daily Target
    </a>
    <a href="/shop/pos.php" class="nav-item-link <?= $activePage==='pos'?'active':'' ?>">
      <i class="bi bi-cart3 nav-icon"></i> POS Billing
    </a>

    <div class="nav-section-label">Inventory</div>
    <a href="/shop/products.php" class="nav-item-link <?= $activePage==='products'?'active':'' ?>">
      <i class="bi bi-box-seam nav-icon"></i> Products
      <?php if ($lowStock > 0): ?>
      <span class="nav-badge low-stock-badge"><?= $lowStock ?></span>
      <?php endif; ?>
    </a>
    <a href="/shop/categories.php" class="nav-item-link <?= $activePage==='categories'?'active':'' ?>">
      <i class="bi bi-tags nav-icon"></i> Categories
    </a>
    <a href="/shop/purchases.php" class="nav-item-link <?= $activePage==='purchases'?'active':'' ?>">
      <i class="bi bi-truck nav-icon"></i> Purchase Entry
    </a>
    <a href="/shop/stock.php" class="nav-item-link <?= $activePage==='stock'?'active':'' ?>">
      <i class="bi bi-clipboard-data nav-icon"></i> Stock Report
    </a>

    <div class="nav-section-label">Sales</div>
    <a href="/shop/sales.php" class="nav-item-link <?= $activePage==='sales'?'active':'' ?>">
      <i class="bi bi-receipt nav-icon"></i> Sales History
    </a>
    <a href="/shop/customers.php" class="nav-item-link <?= $activePage==='customers'?'active':'' ?>">
      <i class="bi bi-people nav-icon"></i> Customers
    </a>
    <a href="/shop/bulk_buyers.php" class="nav-item-link <?= $activePage==='buyers'?'active':'' ?>">
      <i class="bi bi-building nav-icon"></i> Bulk Buyers
    </a>
    <a href="/shop/credit_dues.php" class="nav-item-link <?= $activePage==='credit_dues'?'active':'' ?>">
      <i class="bi bi-person-badge nav-icon"></i> Credit &amp; Dues
    </a>

    <div class="nav-section-label">Finance</div>
    <a href="/shop/expenses.php" class="nav-item-link <?= $activePage==='expenses'?'active':'' ?>">
      <i class="bi bi-wallet2 nav-icon"></i> Expenses
    </a>
    <a href="/shop/zreport.php" class="nav-item-link <?= $activePage==='zreport'?'active':'' ?>">
      <i class="bi bi-journal-check nav-icon"></i> Z-Report (EOD)
    </a>
    <a href="/shop/profit_calculator.php" class="nav-item-link <?= $activePage==='profit_calc'?'active':'' ?>">
      <i class="bi bi-calculator nav-icon"></i> Profit &amp; Prices
    </a>

    <div class="nav-section-label">Alerts &amp; Data</div>
    <a href="/shop/reorder_alerts.php" class="nav-item-link <?= $activePage==='reorder_alerts'?'active':'' ?>">
      <i class="bi bi-bell-fill nav-icon"></i> Reorder Alerts
      <?php if ($lowStock > 0): ?>
      <span class="nav-badge" style="background:var(--err);"><?= $lowStock ?></span>
      <?php endif; ?>
    </a>
    <a href="/shop/import.php" class="nav-item-link <?= $activePage==='import'?'active':'' ?>">
      <i class="bi bi-upload nav-icon"></i> Import Data
    </a>
    <a href="/shop/export.php" class="nav-item-link <?= $activePage==='export'?'active':'' ?>">
      <i class="bi bi-download nav-icon"></i> Export Data
    </a>

    <div class="nav-section-label">Account</div>
    <a href="/shop/subscription.php" class="nav-item-link <?= $activePage==='subscription'?'active':'' ?>">
      <i class="bi bi-calendar-check nav-icon"></i> Subscription
      <?php if ($subStatus==='expired'): ?>
      <span class="nav-badge" style="background:var(--err);">!</span>
      <?php elseif ($subDaysLeft !== null && $subDaysLeft <= 7): ?>
      <span class="nav-badge" style="background:#ff9f43;"><?= $subDaysLeft ?>d</span>
      <?php endif; ?>
    </a>
    <a href="/shop/settings.php" class="nav-item-link <?= $activePage==='settings'?'active':'' ?>">
      <i class="bi bi-gear nav-icon"></i> Settings
    </a>
    <a href="/logout.php" class="nav-item-link" style="color:rgba(234,84,85,.75)!important">
      <i class="bi bi-box-arrow-right nav-icon"></i> Logout
    </a>

  </div>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= htmlspecialchars($initials) ?></div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= htmlspecialchars($userName) ?></div>
        <div class="sidebar-user-role"><?= ucfirst($_SESSION['user_role'] ?? 'owner') ?></div>
      </div>
    </div>
  </div>
  <div class="sidebar-version">Stockora v2.0 · Shop Panel</div>
</nav>

<!-- ── MAIN CONTENT ── -->
<div class="main-content">
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
      <i class="bi bi-list"></i>
    </button>
    <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
    <div class="topbar-actions">
      <?php if ($lowStock > 0): ?>
      <a href="/shop/reorder_alerts.php" class="topbar-btn" title="<?= $lowStock ?> Low Stock Items" style="position:relative;">
        <i class="bi bi-exclamation-triangle-fill" style="color:#ff9f43;"></i>
        <span style="position:absolute;top:-3px;right:-4px;min-width:16px;height:16px;border-radius:8px;background:#ea5455;color:#fff;font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 3px;"><?= $lowStock ?></span>
      </a>
      <?php endif; ?>
      <?php if ($subDaysLeft !== null): ?>
      <a href="/shop/subscription.php" class="days-pill d-none d-md-inline-flex <?= $subDaysLeft <= 3 ? 'urgent' : ($subDaysLeft <= 7 ? 'warn' : 'ok') ?>">
        <i class="bi bi-calendar-check"></i>
        <?= $subDaysLeft ?> day<?= $subDaysLeft!=1?'s':'' ?> left
      </a>
      <?php endif; ?>
      <a href="/shop/pos.php" class="pos-btn d-none d-md-flex">
        <i class="bi bi-cart-plus"></i> POS
      </a>
      <div class="shop-user-badge d-none d-lg-flex">
        <div class="shop-user-avatar"><?= htmlspecialchars($initials) ?></div>
        <div>
          <div class="shop-user-name"><?= htmlspecialchars($userName) ?></div>
          <div class="shop-user-role"><?= htmlspecialchars($shopName) ?></div>
        </div>
      </div>
    </div>
  </header>

  <?php
  // Subscription status banners
  if ($subStatus === 'expired' || $subStatus === 'no_subscription'):
  ?>
  <div class="alert alert-danger mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2" style="border-left:4px solid #ea5455;font-size:.85rem;">
    <i class="bi bi-x-octagon-fill flex-shrink-0"></i>
    <div class="flex-grow-1">
      <strong>Subscription <?= $subStatus === 'no_subscription' ? 'Not Active' : 'Expired' ?>!</strong>
      <span class="d-none d-md-inline"> Contact admin to renew your subscription to regain full access.</span>
    </div>
    <a href="/shop/subscription.php" class="btn btn-sm btn-danger flex-shrink-0">Renew Info</a>
  </div>
  <?php elseif ($subDaysLeft !== null && $subDaysLeft <= 7): ?>
  <div class="alert alert-warning mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2" style="border-left:4px solid #ff9f43;font-size:.85rem;">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0" style="color:#ff9f43;"></i>
    <div class="flex-grow-1">
      <strong>Subscription Expiring in <?= $subDaysLeft ?> day<?= $subDaysLeft!=1?'s':'' ?>!</strong>
      <span class="d-none d-md-inline"> Contact admin before <?= date('d M Y', strtotime($subEndDate)) ?>.</span>
    </div>
    <a href="/shop/subscription.php" class="btn btn-sm btn-warning flex-shrink-0">View Details</a>
  </div>
  <?php endif; ?>

  <div class="page-content fade-in">
<?php } ?>

<?php function shopFooter(): void { ?>
  </div><!-- /page-content -->
</div><!-- /main-content -->
</div><!-- /app-wrapper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
<?php } ?>
