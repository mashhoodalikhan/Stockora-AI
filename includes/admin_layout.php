<?php
function adminHeader(string $pageTitle = 'Dashboard', string $activePage = ''): void {
    $adminName  = $_SESSION['admin_name'] ?? 'Admin';
    $initials   = strtoupper(substr($adminName, 0, 2));
    $db         = getDB();
    $stats      = getAdminDashboardStats();

    $expiringSoon         = (int)$db->query("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    $pendingAnnouncements = (int)$db->query("SELECT COUNT(*) FROM announcements WHERE status='active'")->fetchColumn();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
<meta name="theme-color" content="#0f0c29">
<title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
<style>
/* ── Admin Panel Accent Colours ── */
.sidebar {
  background: linear-gradient(180deg,#0f0c29 0%,#14112e 50%,#1a1040 100%);
  border-right: 1px solid rgba(108,99,255,.1);
}
.sidebar-logo-icon {
  background: linear-gradient(135deg,#6C63FF,#a78bfa);
  box-shadow: 0 6px 20px rgba(108,99,255,.5);
}
.nav-item-link.active {
  background: linear-gradient(135deg,rgba(108,99,255,.92),rgba(167,139,250,.82)) !important;
  box-shadow: 0 4px 16px rgba(108,99,255,.42);
  color: #fff !important;
}
.nav-item-link:not(.active):hover {
  background: rgba(108,99,255,.14) !important;
  color: rgba(255,255,255,.92) !important;
}
.topbar::after {
  content:''; position:absolute; bottom:0; left:0; right:0; height:2px;
  background: linear-gradient(90deg,#6C63FF,#a78bfa 50%,#3ECFCF);
  pointer-events: none;
}
.topbar-title::before {
  content:''; display:inline-block; width:3px; height:16px;
  background: linear-gradient(135deg,#6C63FF,#3ECFCF);
  border-radius:4px; margin-right:9px; vertical-align:middle;
}

/* ── Mobile bottom nav (admin) ── */
.mobile-bottom-nav {
  display: none;
  position: fixed; bottom: 0; left: 0; right: 0; z-index: 1050;
  background: #0f0c29;
  border-top: 1px solid rgba(108,99,255,.2);
  padding: .4rem 0 calc(.4rem + env(safe-area-inset-bottom));
  box-shadow: 0 -4px 20px rgba(0,0,0,.3);
}
.mobile-bottom-nav a {
  flex: 1; display: flex; flex-direction: column; align-items: center;
  gap: .18rem; text-decoration: none; color: rgba(255,255,255,.45);
  font-size: .58rem; font-weight: 600; padding: .3rem .2rem;
  transition: color .2s; position: relative; min-width: 0;
}
.mobile-bottom-nav a i  { font-size: 1.15rem; }
.mobile-bottom-nav a.active, .mobile-bottom-nav a:hover { color: #a78bfa; }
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
  .page-content { padding-bottom: calc(70px + env(safe-area-inset-bottom)) !important; }
}
@media (max-width: 575.98px) {
  .mobile-bottom-nav a span { display: none; }
  .mobile-bottom-nav a { font-size: 0; }
  .mobile-bottom-nav a i  { font-size: 1.25rem; }
}
</style>
</head>
<body>
<div class="app-wrapper">
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ════════════ SIDEBAR ════════════ -->
<nav class="sidebar" id="sidebar">

  <a href="/admin/index.php" class="sidebar-logo">
    <div class="sidebar-logo-icon"><i class="bi bi-shield-check"></i></div>
    <div class="sidebar-logo-text">Stockora<small>Super Admin Panel</small></div>
  </a>

  <div class="sidebar-nav">

    <div class="nav-section-label">Overview</div>
    <a href="/admin/index.php" class="nav-item-link <?= $activePage==='dashboard'?'active':'' ?>">
      <i class="bi bi-speedometer2 nav-icon"></i>Dashboard
    </a>
    <a href="/admin/shops.php" class="nav-item-link <?= $activePage==='shops'?'active':'' ?>">
      <i class="bi bi-shop nav-icon"></i>Manage Shops
    </a>

    <div class="nav-section-label">Billing</div>
    <a href="/admin/subscriptions.php" class="nav-item-link <?= $activePage==='subscriptions'?'active':'' ?>" style="position:relative;">
      <i class="bi bi-calendar-check nav-icon"></i>Subscriptions
      <?php if ($expiringSoon > 0): ?>
      <span class="nav-badge" style="background:#ff9f43;"><?= $expiringSoon ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/payments.php" class="nav-item-link <?= $activePage==='payments'?'active':'' ?>">
      <i class="bi bi-cash-coin nav-icon"></i>Payments
    </a>
    <a href="/admin/subscription_calendar.php" class="nav-item-link <?= $activePage==='sub_calendar'?'active':'' ?>">
      <i class="bi bi-calendar3 nav-icon"></i>Sub Calendar
    </a>
    <a href="/admin/expiry_alerts.php" class="nav-item-link <?= $activePage==='expiry_alerts'?'active':'' ?>" style="position:relative;">
      <i class="bi bi-bell-fill nav-icon"></i>Expiry Alerts
      <?php if ($expiringSoon > 0): ?>
      <span class="nav-badge" style="background:#ea5455;"><?= $expiringSoon ?></span>
      <?php endif; ?>
    </a>

    <div class="nav-section-label">Analytics</div>
    <a href="/admin/analytics.php" class="nav-item-link <?= $activePage==='analytics'?'active':'' ?>">
      <i class="bi bi-graph-up-arrow nav-icon"></i>Platform Analytics
    </a>
    <a href="/admin/revenue.php" class="nav-item-link <?= $activePage==='revenue'?'active':'' ?>">
      <i class="bi bi-bar-chart-line nav-icon"></i>Revenue Reports
    </a>
    <a href="/admin/top_shops.php" class="nav-item-link <?= $activePage==='top_shops'?'active':'' ?>">
      <i class="bi bi-trophy nav-icon"></i>Top Shops
    </a>

    <div class="nav-section-label">Tools</div>
    <a href="/admin/announcements.php" class="nav-item-link <?= $activePage==='announcements'?'active':'' ?>">
      <i class="bi bi-megaphone nav-icon"></i>Announcements
      <?php if ($pendingAnnouncements > 0): ?>
      <span class="nav-badge" style="background:#28c76f;"><?= $pendingAnnouncements ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/invoice_generator.php" class="nav-item-link <?= $activePage==='invoice_gen'?'active':'' ?>">
      <i class="bi bi-receipt-cutoff nav-icon"></i>Invoice Generator
    </a>
    <a href="/admin/activity_log.php" class="nav-item-link <?= $activePage==='activity_log'?'active':'' ?>">
      <i class="bi bi-activity nav-icon"></i>Activity Log
    </a>
    <a href="/admin/shops_export.php" class="nav-item-link <?= $activePage==='shops_export'?'active':'' ?>">
      <i class="bi bi-download nav-icon"></i>Export Data
    </a>

    <div class="nav-section-label">System</div>
    <a href="/admin/settings.php" class="nav-item-link <?= $activePage==='settings'?'active':'' ?>">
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
        <div class="sidebar-user-name"><?= htmlspecialchars($adminName) ?></div>
        <div class="sidebar-user-role">Super Administrator</div>
      </div>
    </div>
  </div>
  <div class="sidebar-version">Stockora v2.0 · Admin Panel</div>

</nav>

<!-- ════════════ MAIN CONTENT ════════════ -->
<div class="main-content">

  <!-- TOPBAR -->
  <header class="topbar" style="position:relative;">
    <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()" aria-label="Toggle menu">
      <i class="bi bi-list"></i>
    </button>

    <div class="topbar-title">
      <?= htmlspecialchars(mb_strimwidth($pageTitle, 0, 28, '…')) ?>
    </div>

    <div class="topbar-actions ms-auto">

      <!-- Expiry alert bell -->
      <?php if ($expiringSoon > 0): ?>
      <a href="/admin/expiry_alerts.php" class="topbar-btn" title="<?= $expiringSoon ?> expiring soon" style="position:relative;color:#ff9f43;">
        <i class="bi bi-bell-fill"></i>
        <span style="position:absolute;top:-3px;right:-3px;min-width:15px;height:15px;border-radius:8px;background:#ea5455;color:#fff;font-size:.52rem;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 2px;"><?= $expiringSoon ?></span>
      </a>
      <?php endif; ?>

      <!-- Active shops pill (lg+) -->
      <span class="shops-pill d-none d-lg-inline-flex">
        <span class="live-dot"></span>
        <?= $stats['active_shops'] ?> Active
      </span>

      <!-- Admin chip (md+) -->
      <div class="admin-chip d-none d-md-flex">
        <div class="admin-chip-av"><?= htmlspecialchars($initials) ?></div>
        <div>
          <div class="admin-chip-name"><?= htmlspecialchars($adminName) ?></div>
          <div class="admin-chip-role">Super Admin</div>
        </div>
      </div>

      <!-- Logout -->
      <a href="/logout.php" class="topbar-btn" title="Logout" style="color:#ea5455;">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </header>

  <div class="page-content fade-in">
<?php } ?>

<?php function adminFooter(): void { ?>
  </div><!-- /page-content -->
</div><!-- /main-content -->

<!-- ════════════ MOBILE BOTTOM NAV (Admin) ════════════ -->
<nav class="mobile-bottom-nav" id="mobileBottomNav">
  <a href="/admin/index.php"         id="mbn-dashboard">    <i class="bi bi-speedometer2"></i><span>Home</span></a>
  <a href="/admin/shops.php"         id="mbn-shops">        <i class="bi bi-shop"></i><span>Shops</span></a>
  <a href="/admin/subscriptions.php" id="mbn-subs">         <i class="bi bi-calendar-check"></i><span>Subs</span></a>
  <a href="/admin/payments.php"      id="mbn-payments">     <i class="bi bi-cash-coin"></i><span>Payments</span></a>
  <a href="#" onclick="toggleSidebar();return false;"        id="mbn-more">        <i class="bi bi-grid-3x3-gap"></i><span>More</span></a>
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
    '/admin/index.php':         'mbn-dashboard',
    '/admin/shops.php':         'mbn-shops',
    '/admin/subscriptions.php': 'mbn-subs',
    '/admin/payments.php':      'mbn-payments',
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
