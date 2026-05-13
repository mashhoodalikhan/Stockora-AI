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

    $subDaysLeft = null;
    $subEndDate  = null;
    if ($subStatus === 'active') {
        $subDb  = getDB();
        $subRow = $subDb->prepare("SELECT MAX(end_date) as latest_end FROM subscriptions WHERE shop_id=? AND status='active' AND end_date >= ?");
        $subRow->execute([$shopId, date('Y-m-d')]);
        $subRow = $subRow->fetch();
        if ($subRow && $subRow['latest_end']) {
            $subDaysLeft = (int)ceil((strtotime($subRow['latest_end'] . ' 23:59:59') - time()) / 86400);
            $subEndDate  = $subRow['latest_end'];
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
<meta name="theme-color" content="#070f1e">
<title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars($shopName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
<style>
/* ── Shop Panel Accent Colours (Teal) ── */
.sidebar {
  background: linear-gradient(180deg,#070f1e 0%,#0a1628 50%,#0d1b2a 100%);
  border-right: 1px solid rgba(62,207,207,.09);
}
.sidebar-logo-icon {
  background: linear-gradient(135deg,#3ECFCF,#6C63FF);
  box-shadow: 0 6px 20px rgba(62,207,207,.4);
}
.nav-item-link.active {
  background: linear-gradient(135deg,rgba(62,207,207,.9),rgba(42,184,184,.8)) !important;
  box-shadow: 0 4px 16px rgba(62,207,207,.38);
  color: #fff !important;
}
.nav-item-link:not(.active):hover {
  background: rgba(62,207,207,.1) !important;
  color: rgba(255,255,255,.9) !important;
}
.topbar::after {
  content:''; position:absolute; bottom:0; left:0; right:0; height:2px;
  background: linear-gradient(90deg,#3ECFCF,#6C63FF 50%,#3ECFCF);
  pointer-events: none;
}
.topbar-title::before {
  content:''; display:inline-block; width:3px; height:16px;
  background: linear-gradient(135deg,#3ECFCF,#6C63FF);
  border-radius:4px; margin-right:9px; vertical-align:middle;
}

/* ── Mobile bottom nav (shop) ── */
.mobile-bottom-nav {
  display: none;
  position: fixed; bottom: 0; left: 0; right: 0; z-index: 1050;
  background: #070f1e;
  border-top: 1px solid rgba(62,207,207,.18);
  padding: .4rem 0 calc(.4rem + env(safe-area-inset-bottom));
  box-shadow: 0 -4px 20px rgba(0,0,0,.35);
}
.mobile-bottom-nav a {
  flex: 1; display: flex; flex-direction: column; align-items: center;
  gap: .18rem; text-decoration: none; color: rgba(255,255,255,.4);
  font-size: .58rem; font-weight: 600; padding: .3rem .15rem;
  transition: color .2s; position: relative; min-width: 0;
}
.mobile-bottom-nav a i   { font-size: 1.15rem; }
.mobile-bottom-nav a.active,
.mobile-bottom-nav a:hover { color: #3ECFCF; }
.mobile-bottom-nav a .mnav-badge {
  position: absolute; top: .1rem; right: calc(50% - 18px);
  min-width: 15px; height: 15px; border-radius: 8px;
  background: #ea5455; color: #fff;
  font-size: .52rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
  padding: 0 3px; line-height: 1;
}

@media (max-width: 991.98px) {
  .mobile-bottom-nav { display: flex; }
  .page-content { padding-bottom: calc(72px + env(safe-area-inset-bottom)) !important; }
}
@media (max-width: 575.98px) {
  .mobile-bottom-nav a span { display: none; }
  .mobile-bottom-nav a i    { font-size: 1.25rem; }
}
</style>
</head>
<body>
<div class="app-wrapper">
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ════════════ SIDEBAR ════════════ -->
<nav class="sidebar" id="sidebar">
  <a href="/shop/index.php" class="sidebar-logo">
    <div class="sidebar-logo-icon">
      <?php if ($logoUrl): ?>
      <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
      <?php else: ?>
      <i class="bi bi-shop-window"></i>
      <?php endif; ?>
    </div>
    <div class="sidebar-logo-text"><?= htmlspecialchars(mb_strimwidth($shopName,0,18,'…')) ?><small>POS Pro</small></div>
  </a>

  <div class="sidebar-nav">

    <div class="nav-section-label">Main</div>
    <a href="/shop/index.php"       class="nav-item-link <?= $activePage==='dashboard'?'active':'' ?>">
      <i class="bi bi-speedometer2 nav-icon"></i>Dashboard
    </a>
    <a href="/shop/analytics.php"   class="nav-item-link <?= $activePage==='analytics'?'active':'' ?>">
      <i class="bi bi-bar-chart-line nav-icon"></i>Analytics &amp; Tools
    </a>
    <a href="/shop/daily_target.php" class="nav-item-link <?= in_array($activePage,['target','daily_target'])?'active':'' ?>">
      <i class="bi bi-bullseye nav-icon"></i>Daily Target
    </a>
    <a href="/shop/pos.php"         class="nav-item-link <?= $activePage==='pos'?'active':'' ?>">
      <i class="bi bi-cart3 nav-icon"></i>POS Billing
    </a>

    <div class="nav-section-label">Inventory</div>
    <a href="/shop/products.php"    class="nav-item-link <?= $activePage==='products'?'active':'' ?>">
      <i class="bi bi-box-seam nav-icon"></i>Products
      <?php if ($lowStock > 0): ?>
      <span class="nav-badge low-stock-badge"><?= $lowStock ?></span>
      <?php endif; ?>
    </a>
    <a href="/shop/categories.php"  class="nav-item-link <?= $activePage==='categories'?'active':'' ?>">
      <i class="bi bi-tags nav-icon"></i>Categories
    </a>
    <a href="/shop/purchases.php"   class="nav-item-link <?= $activePage==='purchases'?'active':'' ?>">
      <i class="bi bi-truck nav-icon"></i>Purchase Entry
    </a>
    <a href="/shop/stock.php"       class="nav-item-link <?= $activePage==='stock'?'active':'' ?>">
      <i class="bi bi-clipboard-data nav-icon"></i>Stock Report
    </a>

    <div class="nav-section-label">Sales</div>
    <a href="/shop/sales.php"       class="nav-item-link <?= $activePage==='sales'?'active':'' ?>">
      <i class="bi bi-receipt nav-icon"></i>Sales History
    </a>
    <a href="/shop/customers.php"   class="nav-item-link <?= $activePage==='customers'?'active':'' ?>">
      <i class="bi bi-people nav-icon"></i>Customers
    </a>
    <a href="/shop/bulk_buyers.php" class="nav-item-link <?= $activePage==='buyers'?'active':'' ?>">
      <i class="bi bi-building nav-icon"></i>Bulk Buyers
    </a>
    <a href="/shop/credit_dues.php" class="nav-item-link <?= $activePage==='credit_dues'?'active':'' ?>">
      <i class="bi bi-person-badge nav-icon"></i>Credit &amp; Dues
    </a>

    <div class="nav-section-label">Finance</div>
    <a href="/shop/expenses.php"          class="nav-item-link <?= $activePage==='expenses'?'active':'' ?>">
      <i class="bi bi-wallet2 nav-icon"></i>Expenses
    </a>
    <a href="/shop/zreport.php"           class="nav-item-link <?= $activePage==='zreport'?'active':'' ?>">
      <i class="bi bi-journal-check nav-icon"></i>Z-Report (EOD)
    </a>
    <a href="/shop/profit_calculator.php" class="nav-item-link <?= $activePage==='profit_calc'?'active':'' ?>">
      <i class="bi bi-calculator nav-icon"></i>Profit &amp; Prices
    </a>

    <div class="nav-section-label">AI Features</div>
    <a href="/shop/ai_lab.php" class="nav-item-link <?= $activePage==='ai_lab'?'active':'' ?>" style="<?= $activePage==='ai_lab'?'':'background:rgba(108,99,255,.06);' ?>">
      <i class="bi bi-robot nav-icon" style="color:#6C63FF;"></i>AI Smart Lab
      <span class="nav-badge" style="background:linear-gradient(135deg,#6C63FF,#3ECFCF);font-size:.55rem;padding:.1rem .35rem;">NEW</span>
    </a>
    <a href="/shop/ai_intelligence.php" class="nav-item-link <?= $activePage==='ai_intelligence'?'active':'' ?>" style="<?= $activePage==='ai_intelligence'?'':'background:rgba(62,207,207,.04);' ?>">
      <i class="bi bi-stars nav-icon" style="color:#3ECFCF;"></i>AI Intelligence
      <span class="nav-badge" style="background:linear-gradient(135deg,#3ECFCF,#6C63FF);font-size:.55rem;padding:.1rem .35rem;">LIVE</span>
    </a>

    <div class="nav-section-label">Alerts &amp; Data</div>
    <a href="/shop/reorder_alerts.php" class="nav-item-link <?= $activePage==='reorder_alerts'?'active':'' ?>">
      <i class="bi bi-bell-fill nav-icon"></i>Reorder Alerts
      <?php if ($lowStock > 0): ?>
      <span class="nav-badge" style="background:#ea5455;"><?= $lowStock ?></span>
      <?php endif; ?>
    </a>
    <a href="/shop/import.php" class="nav-item-link <?= $activePage==='import'?'active':'' ?>">
      <i class="bi bi-upload nav-icon"></i>Import Data
    </a>
    <a href="/shop/export.php" class="nav-item-link <?= $activePage==='export'?'active':'' ?>">
      <i class="bi bi-download nav-icon"></i>Export Data
    </a>

    <div class="nav-section-label">Account</div>
    <a href="/shop/subscription.php" class="nav-item-link <?= $activePage==='subscription'?'active':'' ?>">
      <i class="bi bi-calendar-check nav-icon"></i>Subscription
      <?php if ($subStatus==='expired'): ?>
      <span class="nav-badge">!</span>
      <?php elseif ($subDaysLeft !== null && $subDaysLeft <= 7): ?>
      <span class="nav-badge" style="background:#ff9f43;"><?= $subDaysLeft ?>d</span>
      <?php endif; ?>
    </a>
    <a href="/shop/settings.php" class="nav-item-link <?= $activePage==='settings'?'active':'' ?>">
      <i class="bi bi-gear nav-icon"></i>Settings
    </a>
    <a href="/logout.php" class="nav-item-link" style="color:rgba(234,84,85,.75)!important;">
      <i class="bi bi-box-arrow-right nav-icon"></i>Logout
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

</nav>

<!-- ════════════ MAIN CONTENT ════════════ -->
<div class="main-content">

  <!-- TOPBAR -->
  <header class="topbar" style="position:relative;">
    <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()" aria-label="Toggle menu">
      <i class="bi bi-list"></i>
    </button>

    <div class="topbar-title">
      <?= htmlspecialchars(mb_strimwidth($pageTitle, 0, 26, '…')) ?>
    </div>

    <div class="topbar-actions ms-auto">

      <!-- Subscription days pill (md+) -->
      <?php if ($subDaysLeft !== null): ?>
      <a href="/shop/subscription.php"
         class="days-pill d-none d-md-inline-flex <?= $subDaysLeft<=3?'urgent':($subDaysLeft<=7?'warn':'ok') ?>">
        <i class="bi bi-calendar-check"></i>
        <?= $subDaysLeft ?>d left
      </a>
      <?php endif; ?>

      <!-- Low stock alert -->
      <?php if ($lowStock > 0): ?>
      <a href="/shop/reorder_alerts.php" class="topbar-btn" title="<?= $lowStock ?> low stock" style="position:relative;">
        <i class="bi bi-exclamation-triangle-fill" style="color:#ff9f43;"></i>
        <span style="position:absolute;top:-3px;right:-3px;min-width:15px;height:15px;border-radius:8px;background:#ea5455;color:#fff;font-size:.52rem;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 2px;"><?= $lowStock ?></span>
      </a>
      <?php endif; ?>

      <!-- POS quick link -->
      <a href="/shop/pos.php" class="topbar-btn" title="Open POS">
        <i class="bi bi-cart3"></i>
      </a>

      <!-- Shop chip (md+) -->
      <div class="shop-chip d-none d-md-flex">
        <div class="shop-chip-av"><?= htmlspecialchars($initials) ?></div>
        <div>
          <div class="shop-chip-name"><?= htmlspecialchars($userName) ?></div>
          <div class="shop-chip-role"><?= ucfirst($_SESSION['user_role'] ?? 'owner') ?></div>
        </div>
      </div>

      <!-- Logout -->
      <a href="/logout.php" class="topbar-btn" title="Logout" style="color:#ea5455;">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </header>

  <?php
  // Subscription status banner
  if ($subStatus === 'expired' || $subStatus === 'no_subscription'):
  ?>
  <div class="alert alert-danger mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2" style="border-left:4px solid #ea5455;">
    <i class="bi bi-x-octagon-fill flex-shrink-0"></i>
    <div class="flex-grow-1 small">
      <strong>Subscription Expired!</strong>
      <span class="d-none d-md-inline"> Contact admin to renew.</span>
    </div>
    <a href="/shop/subscription.php" class="btn btn-sm btn-danger flex-shrink-0">Renew</a>
  </div>
  <?php elseif ($subDaysLeft !== null && $subDaysLeft <= 7): ?>
  <div class="alert alert-warning mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2" style="border-left:4px solid #ff9f43;">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0" style="color:#ff9f43;"></i>
    <div class="flex-grow-1 small">
      <strong><?= $subDaysLeft ?>d left!</strong>
      <span class="d-none d-md-inline"> Expires <?= date('d M Y', strtotime($subEndDate)) ?>.</span>
    </div>
    <a href="/shop/subscription.php" class="btn btn-sm btn-warning flex-shrink-0">View</a>
  </div>
  <?php endif; ?>

  <div class="page-content fade-in">
<?php } ?>

<?php function shopFooter(): void { ?>
  </div><!-- /page-content -->
</div><!-- /main-content -->

<!-- ════════════ MOBILE BOTTOM NAV (Shop) ════════════ -->
<nav class="mobile-bottom-nav" id="mobileBottomNav">
  <a href="/shop/index.php"    id="mbn-home">  <i class="bi bi-speedometer2"></i><span>Home</span></a>
  <a href="/shop/pos.php"      id="mbn-pos">   <i class="bi bi-cart3"></i><span>POS</span></a>
  <a href="/shop/products.php" id="mbn-prod">  <i class="bi bi-box-seam"></i><span>Products</span>
    <?php
    $ls = count(getLowStockProducts((int)($_SESSION['shop_id']??0)));
    if ($ls > 0): ?>
    <span class="mnav-badge"><?= $ls ?></span>
    <?php endif; ?>
  </a>
  <a href="/shop/sales.php"    id="mbn-sales"> <i class="bi bi-receipt"></i><span>Sales</span></a>
  <a href="#" onclick="toggleSidebar();return false;" id="mbn-more"><i class="bi bi-grid-3x3-gap"></i><span>More</span></a>
</nav>

</div><!-- /app-wrapper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
<script>
// Highlight active bottom nav item
(function(){
  const path = window.location.pathname;
  const map = {
    '/shop/index.php':    'mbn-home',
    '/shop/pos.php':      'mbn-pos',
    '/shop/products.php': 'mbn-prod',
    '/shop/sales.php':    'mbn-sales',
  };
  for (const [p, id] of Object.entries(map)) {
    if (path === p || path.startsWith(p.replace('.php',''))) {
      const el = document.getElementById(id);
      if (el) el.classList.add('active');
    }
  }
})();
</script>
</body>
</html>
<?php } ?>
