<?php
// Shop layout header
function shopHeader(string $pageTitle = 'Dashboard', string $activePage = ''): void {
    $shop = getCurrentShop();
    $shopName = $shop['name'] ?? $_SESSION['shop_name'] ?? 'My Shop';
    $userName = $_SESSION['user_name'] ?? 'Owner';
    $shopId = (int)($_SESSION['shop_id'] ?? 0);
    $initials = strtoupper(substr($userName, 0, 2));
    $lowStock = count(getLowStockProducts($shopId));
    $subStatus = getSubscriptionStatus($shopId);
    $logoUrl = !empty($shop['logo']) ? '/assets/uploads/' . $shop['logo'] : null;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($shopName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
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
        <a href="/shop/index.php" class="nav-item-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2 nav-icon"></i> Dashboard
        </a>
        <a href="/shop/analytics.php" class="nav-item-link <?= $activePage === 'analytics' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line nav-icon"></i> Analytics & Tools
        </a>
        <a href="/shop/daily_target.php" class="nav-item-link <?= $activePage === 'target' ? 'active' : '' ?>">
            <i class="bi bi-bullseye nav-icon"></i> Daily Target
        </a>
        <a href="/shop/pos.php" class="nav-item-link <?= $activePage === 'pos' ? 'active' : '' ?>">
            <i class="bi bi-cart3 nav-icon"></i> POS Billing
        </a>
        
        <div class="nav-section-label">Inventory</div>
        <a href="/shop/products.php" class="nav-item-link <?= $activePage === 'products' ? 'active' : '' ?>">
            <i class="bi bi-box-seam nav-icon"></i> Products
            <?php if ($lowStock > 0): ?>
            <span class="nav-badge low-stock-badge"><?= $lowStock ?></span>
            <?php endif; ?>
        </a>
        <a href="/shop/categories.php" class="nav-item-link <?= $activePage === 'categories' ? 'active' : '' ?>">
            <i class="bi bi-tags nav-icon"></i> Categories
        </a>
        <a href="/shop/purchases.php" class="nav-item-link <?= $activePage === 'purchases' ? 'active' : '' ?>">
            <i class="bi bi-truck nav-icon"></i> Purchase Entry
        </a>
        <a href="/shop/stock.php" class="nav-item-link <?= $activePage === 'stock' ? 'active' : '' ?>">
            <i class="bi bi-clipboard-data nav-icon"></i> Stock Report
        </a>
        
        <div class="nav-section-label">Sales</div>
        <a href="/shop/sales.php" class="nav-item-link <?= $activePage === 'sales' ? 'active' : '' ?>">
            <i class="bi bi-receipt nav-icon"></i> Sales History
        </a>
        <a href="/shop/customers.php" class="nav-item-link <?= $activePage === 'customers' ? 'active' : '' ?>">
            <i class="bi bi-people nav-icon"></i> Customers
        </a>
        <a href="/shop/bulk_buyers.php" class="nav-item-link <?= $activePage === 'buyers' ? 'active' : '' ?>">
            <i class="bi bi-building nav-icon"></i> Bulk Buyers
        </a>
        
        <div class="nav-section-label">Data</div>
        <a href="/shop/import.php" class="nav-item-link <?= $activePage === 'import' ? 'active' : '' ?>">
            <i class="bi bi-upload nav-icon"></i> Import Data
        </a>
        <a href="/shop/export.php" class="nav-item-link <?= $activePage === 'export' ? 'active' : '' ?>">
            <i class="bi bi-download nav-icon"></i> Export Data
        </a>
        
        <div class="nav-section-label">Account</div>
        <a href="/shop/subscription.php" class="nav-item-link <?= $activePage === 'subscription' ? 'active' : '' ?>">
            <i class="bi bi-calendar-check nav-icon"></i> Subscription
            <?php if ($subStatus === 'expired'): ?>
            <span class="nav-badge" style="background:var(--danger)">!</span>
            <?php endif; ?>
        </a>
        <a href="/shop/settings.php" class="nav-item-link <?= $activePage === 'settings' ? 'active' : '' ?>">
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
                <div class="sidebar-user-name"><?= htmlspecialchars($userName) ?></div>
                <div class="sidebar-user-role"><?= ucfirst($_SESSION['user_role'] ?? 'owner') ?></div>
            </div>
        </div>
    </div>
</nav>

<div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
        <button class="topbar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
        <div class="topbar-actions">
            <?php if ($lowStock > 0): ?>
            <a href="/shop/stock.php?filter=low" class="topbar-btn" title="Low Stock Alert">
                <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                <span class="badge bg-danger"><?= $lowStock ?></span>
            </a>
            <?php endif; ?>
            <a href="/shop/pos.php" class="topbar-btn" title="POS Billing">
                <i class="bi bi-cart3"></i>
            </a>
            <a href="/logout.php" class="topbar-btn" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>
    
    <?php
    // Subscription status banner
    if ($subStatus === 'expired' || $subStatus === 'no_subscription'):
    ?>
    <div class="alert alert-danger mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2">
        <i class="bi bi-x-octagon-fill flex-shrink-0"></i>
        <div class="flex-grow-1">
            <strong>Subscription Expired / Inactive!</strong>
            <span class="d-none d-md-inline"> Your shop access is restricted. Contact admin to renew.</span>
        </div>
        <a href="/shop/subscription.php" class="btn btn-sm btn-danger flex-shrink-0">Renew Info</a>
    </div>
    <?php elseif ($subStatus === 'active'):
        // Check days left for warning
        $subDb = getDB();
        $subRow = $subDb->prepare("SELECT end_date FROM subscriptions WHERE shop_id=? AND status='active' ORDER BY end_date DESC LIMIT 1");
        $subRow->execute([$shopId]);
        $subRow = $subRow->fetch();
        if ($subRow) {
            $dLeft = (int)((strtotime($subRow['end_date']) - time()) / 86400);
            if ($dLeft <= 7):
    ?>
    <div class="alert alert-warning mx-3 mt-3 mb-0 rounded-3 d-flex align-items-center gap-2 py-2 pe-2">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0 text-warning"></i>
        <div class="flex-grow-1">
            <strong>Subscription Expiring in <?= $dLeft ?> day<?= $dLeft != 1 ? 's' : '' ?>!</strong>
            <span class="d-none d-md-inline"> Contact admin to renew before <?= date('d M Y', strtotime($subRow['end_date'])) ?>.</span>
        </div>
        <a href="/shop/subscription.php" class="btn btn-sm btn-warning flex-shrink-0">View</a>
    </div>
    <?php   endif;
        }
    endif;
    ?>
    
    <div class="page-content fade-in">
<?php } ?>

<?php function shopFooter(): void { ?>
    </div><!-- end page-content -->
</div><!-- end main-content -->
</div><!-- end app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
<?php } ?>
