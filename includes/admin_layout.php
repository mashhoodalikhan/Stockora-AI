<?php
function adminHeader(string $pageTitle = 'Dashboard', string $activePage = ''): void {
    $adminName  = $_SESSION['admin_name'] ?? 'Admin';
    $initials   = strtoupper(substr($adminName, 0, 2));
    $db         = getDB();
    $stats      = getAdminDashboardStats();

    $expiringSoon        = (int)$db->query("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND end_date BETWEEN DATE('now') AND DATE('now','+7 days')")->fetchColumn();
    $pendingAnnouncements= (int)$db->query("SELECT COUNT(*) FROM announcements WHERE status='active'")->fetchColumn();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
<style>
/* ── Admin Panel Overrides ── */
.sidebar {
  background: linear-gradient(180deg, #0f0c29 0%, #14112e 40%, #1a1040 100%);
  border-right: 1px solid rgba(108,99,255,.12);
}
.sidebar-logo-icon {
  background: linear-gradient(135deg,#6C63FF,#a78bfa);
  box-shadow: 0 6px 20px rgba(108,99,255,.5);
}
.nav-item-link.active {
  background: linear-gradient(135deg,rgba(108,99,255,.9),rgba(167,139,250,.8));
  box-shadow: 0 4px 16px rgba(108,99,255,.45);
  color: #fff;
}
.nav-item-link:not(.active):hover {
  background: rgba(108,99,255,.12);
  color: rgba(255,255,255,.9);
}
/* Topbar accent bar */
.topbar {
  border-bottom: 1px solid #eeeeff;
  background: #fff;
}
.topbar::after {
  content:'';position:absolute;bottom:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,#6C63FF,#a78bfa,#3ECFCF);
}
.topbar-title::before {
  content: '';display:inline-block;width:4px;height:18px;
  background:linear-gradient(135deg,#6C63FF,#3ECFCF);
  border-radius:4px;margin-right:10px;vertical-align:middle;
}
/* Active shop count pill */
.shops-pill {
  display:inline-flex;align-items:center;gap:5px;
  background:linear-gradient(135deg,rgba(40,199,111,.12),rgba(40,199,111,.08));
  color:#1a8a48;border:1px solid rgba(40,199,111,.2);
  border-radius:20px;padding:.3rem .85rem;
  font-size:.75rem;font-weight:700;
}
.shops-pill .dot {
  width:7px;height:7px;border-radius:50%;
  background:#28c76f;box-shadow:0 0 6px rgba(40,199,111,.6);
  animation:pulse-dot 2s ease infinite;
}
@keyframes pulse-dot{0%,100%{opacity:1}50%{opacity:.4}}
/* Admin badge */
.admin-badge {
  display:flex;align-items:center;gap:.6rem;
  background:rgba(108,99,255,.07);border:1px solid rgba(108,99,255,.15);
  border-radius:10px;padding:.35rem .7rem;cursor:default;
}
.admin-badge-avatar {
  width:30px;height:30px;border-radius:8px;
  background:linear-gradient(135deg,#6C63FF,#a78bfa);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-size:.7rem;font-weight:800;
}
.admin-badge-name {font-size:.78rem;font-weight:700;color:#1e1e2d;line-height:1}
.admin-badge-role {font-size:.65rem;color:#6c757d}
/* Sidebar version tag */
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
  <a href="/admin/index.php" class="sidebar-logo">
    <div class="sidebar-logo-icon"><i class="bi bi-shield-check"></i></div>
    <div class="sidebar-logo-text">Stockora<small>Super Admin Panel</small></div>
  </a>

  <div class="sidebar-nav">

    <div class="nav-section-label">Overview</div>
    <a href="/admin/index.php" class="nav-item-link <?= $activePage==='dashboard'?'active':'' ?>">
      <i class="bi bi-speedometer2 nav-icon"></i> Dashboard
    </a>
    <a href="/admin/shops.php" class="nav-item-link <?= $activePage==='shops'?'active':'' ?>">
      <i class="bi bi-shop nav-icon"></i> Manage Shops
    </a>

    <div class="nav-section-label">Subscriptions</div>
    <a href="/admin/subscriptions.php" class="nav-item-link <?= $activePage==='subscriptions'?'active':'' ?>">
      <i class="bi bi-calendar-check nav-icon"></i> Subscriptions
      <?php if ($expiringSoon > 0): ?>
      <span class="nav-badge" style="background:#ff9f43;"><?= $expiringSoon ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/payments.php" class="nav-item-link <?= $activePage==='payments'?'active':'' ?>">
      <i class="bi bi-cash-coin nav-icon"></i> Payments
    </a>
    <a href="/admin/subscription_calendar.php" class="nav-item-link <?= $activePage==='sub_calendar'?'active':'' ?>">
      <i class="bi bi-calendar3 nav-icon"></i> Sub Calendar
    </a>
    <a href="/admin/expiry_alerts.php" class="nav-item-link <?= $activePage==='expiry_alerts'?'active':'' ?>">
      <i class="bi bi-bell-fill nav-icon"></i> Expiry Alerts
      <?php if ($expiringSoon > 0): ?>
      <span class="nav-badge" style="background:#ff9f43;"><?= $expiringSoon ?></span>
      <?php endif; ?>
    </a>

    <div class="nav-section-label">Analytics</div>
    <a href="/admin/analytics.php" class="nav-item-link <?= $activePage==='analytics'?'active':'' ?>">
      <i class="bi bi-graph-up-arrow nav-icon"></i> Platform Analytics
    </a>
    <a href="/admin/revenue.php" class="nav-item-link <?= $activePage==='revenue'?'active':'' ?>">
      <i class="bi bi-bar-chart-line nav-icon"></i> Revenue Reports
    </a>
    <a href="/admin/top_shops.php" class="nav-item-link <?= $activePage==='top_shops'?'active':'' ?>">
      <i class="bi bi-trophy nav-icon"></i> Top Shops
    </a>

    <div class="nav-section-label">Tools</div>
    <a href="/admin/announcements.php" class="nav-item-link <?= $activePage==='announcements'?'active':'' ?>">
      <i class="bi bi-megaphone nav-icon"></i> Announcements
      <?php if ($pendingAnnouncements > 0): ?>
      <span class="nav-badge" style="background:#28c76f;"><?= $pendingAnnouncements ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/invoice_generator.php" class="nav-item-link <?= $activePage==='invoice_gen'?'active':'' ?>">
      <i class="bi bi-receipt-cutoff nav-icon"></i> Invoice Generator
    </a>
    <a href="/admin/activity_log.php" class="nav-item-link <?= $activePage==='activity_log'?'active':'' ?>">
      <i class="bi bi-activity nav-icon"></i> Activity Log
    </a>
    <a href="/admin/shops_export.php" class="nav-item-link <?= $activePage==='shops_export'?'active':'' ?>">
      <i class="bi bi-download nav-icon"></i> Export Data
    </a>

    <div class="nav-section-label">System</div>
    <a href="/admin/settings.php" class="nav-item-link <?= $activePage==='settings'?'active':'' ?>">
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
        <div class="sidebar-user-name"><?= htmlspecialchars($adminName) ?></div>
        <div class="sidebar-user-role">Super Administrator</div>
      </div>
    </div>
  </div>
  <div class="sidebar-version">Stockora v2.0 · Admin</div>
</nav>

<!-- ── MAIN CONTENT ── -->
<div class="main-content">
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
      <i class="bi bi-list"></i>
    </button>
    <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
    <div class="topbar-actions">
      <?php if ($expiringSoon > 0): ?>
      <a href="/admin/expiry_alerts.php" class="topbar-btn" title="<?= $expiringSoon ?> subs expiring soon" style="position:relative;">
        <i class="bi bi-bell-fill" style="color:#ff9f43;"></i>
        <span style="position:absolute;top:-3px;right:-4px;min-width:16px;height:16px;border-radius:8px;background:#ea5455;color:#fff;font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;padding:0 3px;"><?= $expiringSoon ?></span>
      </a>
      <?php endif; ?>
      <span class="shops-pill d-none d-md-inline-flex">
        <span class="dot"></span>
        <?= $stats['active_shops'] ?> Active Shops
      </span>
      <div class="admin-badge d-none d-md-flex">
        <div class="admin-badge-avatar"><?= htmlspecialchars($initials) ?></div>
        <div>
          <div class="admin-badge-name"><?= htmlspecialchars($adminName) ?></div>
          <div class="admin-badge-role">Super Admin</div>
        </div>
      </div>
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
</div><!-- /app-wrapper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
<?php } ?>
