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
<meta name="theme-color" content="#f8f7ff">
<title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
<style>
/* ══════════════════════════════════════════
   ADMIN PANEL — LIGHT + CATCHY THEME v1.0
   White sidebar · Vibrant indigo/violet accents
   ══════════════════════════════════════════ */

/* ── Override base dark variables for Admin ── */
body {
  --sidebar-bg: #ffffff;
  --sidebar-text: #374151;
  --sidebar-text-dim: #9ca3af;
  --sidebar-border: #e5e7eb;
  --topbar-bg: #ffffff;
  --topbar-shadow: 0 1px 0 #e5e7eb, 0 4px 16px rgba(0,0,0,.04);
  --page-bg: #f3f4f8;
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
}

/* ── Page background ── */
body { background: #f3f4f8 !important; }
.app-wrapper { background: #f3f4f8; }
.page-content { background: transparent; }

/* ── SIDEBAR — White clean ── */
.sidebar {
  background: #ffffff !important;
  border-right: 1px solid #e5e7eb !important;
  box-shadow: 4px 0 24px rgba(0,0,0,.06) !important;
}

/* Sidebar logo icon */
.sidebar-logo-icon {
  background: linear-gradient(135deg, #7C3AED, #06B6D4) !important;
  box-shadow: 0 4px 16px rgba(124,58,237,.4) !important;
  color: #fff !important;
}

/* Sidebar brand text */
.sidebar-logo-text {
  color: #1f2937 !important;
}
.sidebar-logo-text small {
  color: #7C3AED !important;
  font-weight: 700 !important;
}

/* Section labels */
.nav-section-label {
  color: #9ca3af !important;
  text-transform: uppercase;
  font-size: .6rem;
  font-weight: 700;
  letter-spacing: .8px;
}

/* Nav links — default */
.nav-item-link {
  color: #6b7280 !important;
  border-radius: 10px;
}
.nav-item-link:not(.active):hover {
  background: rgba(124,58,237,.07) !important;
  color: #7C3AED !important;
}
.nav-item-link:not(.active):hover .nav-icon {
  color: #7C3AED !important;
}

/* Active nav link */
.nav-item-link.active {
  background: linear-gradient(135deg, rgba(124,58,237,.12), rgba(6,182,212,.08)) !important;
  color: #7C3AED !important;
  font-weight: 700 !important;
  box-shadow: none !important;
}
.nav-item-link.active::before {
  background: linear-gradient(180deg, #7C3AED, #06B6D4) !important;
}
.nav-item-link.active .nav-icon {
  color: #7C3AED !important;
}

/* Nav icon default */
.nav-icon { color: #9ca3af !important; }

/* Nav badge */
.nav-badge {
  background: #7C3AED !important;
  color: #fff !important;
}

/* ── TOPBAR — White with subtle gradient accent ── */
.topbar {
  background: #ffffff !important;
  border-bottom: 1px solid #e5e7eb !important;
  box-shadow: 0 2px 16px rgba(0,0,0,.05) !important;
}
.topbar::after {
  content: '';
  position: absolute; bottom: -2px; left: 0; right: 0; height: 3px;
  background: linear-gradient(90deg, #7C3AED 0%, #8B5CF6 40%, #06B6D4 80%, transparent 100%);
  pointer-events: none;
  border-radius: 0 0 4px 4px;
}
.topbar-title {
  color: #1f2937 !important;
  font-weight: 700 !important;
  font-size: 1rem !important;
}
.topbar-title::before {
  content: '';
  display: inline-block; width: 4px; height: 16px;
  background: linear-gradient(135deg, #7C3AED, #06B6D4);
  border-radius: 4px; margin-right: 10px; vertical-align: middle;
}
.topbar-toggle { color: #6b7280 !important; }
.topbar-toggle:hover { color: #7C3AED !important; background: rgba(124,58,237,.08) !important; }
.topbar-btn { color: #6b7280 !important; }
.topbar-btn:hover { color: #7C3AED !important; background: rgba(124,58,237,.08) !important; }

/* ── Admin chip ── */
.admin-chip {
  background: #f5f3ff !important;
  border: 1px solid #ddd6fe !important;
}
.admin-chip-av {
  background: linear-gradient(135deg, #7C3AED, #06B6D4) !important;
  color: #fff !important;
}
.admin-chip-name { color: #374151 !important; font-weight: 700 !important; }
.admin-chip-role { color: #7C3AED !important; font-weight: 600 !important; }

/* ── Shops pill ── */
.shops-pill {
  background: linear-gradient(135deg, rgba(124,58,237,.1), rgba(6,182,212,.1)) !important;
  color: #7C3AED !important;
  border: 1px solid rgba(124,58,237,.2) !important;
}
.live-dot { background: #10B981 !important; }

/* ── Sidebar footer user ── */
.sidebar-footer {
  border-top: 1px solid #f0f0f8 !important;
  background: #fafafe !important;
}
.sidebar-user-avatar {
  background: linear-gradient(135deg, #7C3AED, #8B5CF6) !important;
  color: #fff !important;
  font-weight: 800 !important;
}
.sidebar-user-name { color: #1f2937 !important; font-weight: 700 !important; }
.sidebar-user-role { color: #7C3AED !important; font-size: .68rem !important; }

/* Sidebar version */
.sidebar-version {
  color: #c4b5fd !important;
  background: linear-gradient(135deg, #7C3AED, #8B5CF6) !important;
  border-radius: 0 !important;
  text-align: center;
  font-size: .65rem;
  font-weight: 700;
  padding: .45rem;
  letter-spacing: .4px;
}

/* ── Card / stat-card overrides ── */
.stat-card {
  background: #fff !important;
  border: 1px solid #e5e7eb !important;
  box-shadow: 0 2px 12px rgba(0,0,0,.05) !important;
}
.stat-card:hover { box-shadow: 0 6px 24px rgba(124,58,237,.12) !important; }
.stat-label { color: #6b7280 !important; }
.stat-value { color: #1f2937 !important; }
.stat-change { color: #6b7280 !important; }

/* ── Page cards ── */
.card, .table-card { background: #fff !important; border: 1px solid #e5e7eb !important; box-shadow: 0 2px 12px rgba(0,0,0,.05) !important; }
.card-header { background: #faf9ff !important; border-bottom: 1px solid #ede9fe !important; }
.card-title { color: #1f2937 !important; }

/* ── Table ── */
.table th { color: #374151 !important; background: #fafafe !important; }
.table td { color: #4b5563 !important; border-color: #f3f4f6 !important; }
.table tbody tr:hover td { background: #f5f3ff !important; }

/* ── Badge overrides ── */
.badge-status-active { background: rgba(16,185,129,.12) !important; color: #059669 !important; border: 1px solid rgba(16,185,129,.25) !important; }
.badge-status-expired { background: rgba(239,68,68,.1) !important; color: #dc2626 !important; border: 1px solid rgba(239,68,68,.2) !important; }

/* ── Mobile bottom nav (Admin LIGHT) ── */
.mobile-bottom-nav {
  display: none;
  position: fixed; bottom: 0; left: 0; right: 0; z-index: 1050;
  background: #ffffff;
  border-top: 1px solid #e5e7eb;
  padding: .4rem 0 calc(.4rem + env(safe-area-inset-bottom));
  box-shadow: 0 -4px 20px rgba(0,0,0,.08);
}
.mobile-bottom-nav a {
  flex: 1; display: flex; flex-direction: column; align-items: center;
  gap: .18rem; text-decoration: none; color: #9ca3af;
  font-size: .58rem; font-weight: 600; padding: .3rem .2rem;
  transition: color .2s; position: relative; min-width: 0;
}
.mobile-bottom-nav a i { font-size: 1.15rem; }
.mobile-bottom-nav a.active,
.mobile-bottom-nav a:hover { color: #7C3AED; }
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
  .mobile-bottom-nav a i { font-size: 1.25rem; }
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
    <div class="sidebar-logo-text">Stockora <span style="background:linear-gradient(135deg,#7C3AED,#06B6D4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-weight:900;">AI</span><small>Super Admin Panel</small></div>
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
  <div class="sidebar-version">Stockora AI v2.0 · Admin Panel</div>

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
