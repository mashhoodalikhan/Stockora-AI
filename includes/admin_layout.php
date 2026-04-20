<?php
// Admin layout header
function adminHeader(string $pageTitle = 'Dashboard', string $activePage = ''): void {
    $adminName = $_SESSION['admin_name'] ?? 'Admin';
    $initials = strtoupper(substr($adminName, 0, 2));
    $db = getDB();
    $stats = getAdminDashboardStats();

    // Expiring subscriptions alert count (within 7 days)
    $expiringSoon = (int)$db->query("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND end_date BETWEEN DATE('now') AND DATE('now','+7 days')")->fetchColumn();
    // Unread announcements (pending)
    $pendingAnnouncements = (int)$db->query("SELECT COUNT(*) FROM announcements WHERE status='active'")->fetchColumn();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= htmlspecialchars($pageTitle) ?> - <?= APP_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<nav class="sidebar" id="sidebar">
    <a href="/admin/index.php" class="sidebar-logo">
        <div class="sidebar-logo-icon"><i class="bi bi-shop-window"></i></div>
        <div class="sidebar-logo-text">Stockora<small>Super Admin</small></div>
    </a>
    <div class="sidebar-nav">
        <div class="nav-section-label">Main</div>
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

        <div class="nav-section-label">Reports & Analytics</div>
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
        <a href="/admin/shops_export.php" class="nav-item-link <?= $activePage==='shops_export'?'active':'' ?>">
            <i class="bi bi-download nav-icon"></i> Export All Data
        </a>

        <div class="nav-section-label">System</div>
        <a href="/admin/settings.php" class="nav-item-link <?= $activePage==='settings'?'active':'' ?>">
            <i class="bi bi-gear nav-icon"></i> Settings
        </a>
        <a href="/logout.php" class="nav-item-link">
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
</nav>

<div class="main-content">
    <header class="topbar">
        <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
        <div class="topbar-actions">
            <?php if ($expiringSoon > 0): ?>
            <a href="/admin/subscriptions.php?filter=expiring" class="topbar-btn text-warning" title="<?= $expiringSoon ?> subs expiring soon">
                <i class="bi bi-bell-fill"></i>
                <span class="badge bg-warning text-dark"><?= $expiringSoon ?></span>
            </a>
            <?php endif; ?>
            <span class="badge bg-success d-none d-md-inline"><?= $stats['active_shops'] ?> Active</span>
            <a href="/logout.php" class="topbar-btn" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </header>
    <div class="page-content fade-in">
<?php } ?>

<?php function adminFooter(): void { ?>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
<?php } ?>
