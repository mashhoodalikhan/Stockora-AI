<?php
// ============================================================
// Stockora POS Pro - Helper Functions
// ============================================================
require_once __DIR__ . '/config.php';

// Session Management
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_TIMEOUT,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function isAdminLoggedIn(): bool {
    startSession();
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']);
}

function isShopLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['shop_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: /login.php?role=admin&msg=unauthorized');
        exit;
    }
}

function requireShop(): void {
    if (!isShopLoggedIn()) {
        header('Location: /login.php?role=shop&msg=unauthorized');
        exit;
    }
    // Check subscription — allow access to subscription page and logout always
    $shopId = (int)$_SESSION['shop_id'];
    $allowed = ['subscription.php', 'logout.php', 'settings.php'];
    if (!in_array(basename($_SERVER['PHP_SELF']), $allowed)) {
        $status = getSubscriptionStatus($shopId);
        if ($status === 'expired' || $status === 'no_subscription') {
            header('Location: /shop/subscription.php?msg=expired');
            exit;
        }
    }
}

function getSubscriptionStatus(int $shopId): string {
    $db = getDB();
    // Check if there's any active subscription (status=active AND end_date >= today)
    $stmt = $db->prepare("SELECT status, end_date FROM subscriptions WHERE shop_id = ? AND status = 'active' AND end_date >= ? ORDER BY end_date DESC LIMIT 1");
    $stmt->execute([$shopId, date('Y-m-d')]);
    $sub = $stmt->fetch();
    if ($sub) return 'active';
    // No active sub — check if there was any subscription ever
    $stmt2 = $db->prepare("SELECT id FROM subscriptions WHERE shop_id = ? ORDER BY end_date DESC LIMIT 1");
    $stmt2->execute([$shopId]);
    if (!$stmt2->fetch()) return 'no_subscription';
    return 'expired';
}

// Password Hashing
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// Invoice Generation
function generateInvoiceNo(int $shopId): string {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM sales WHERE shop_id = ?");
    $stmt->execute([$shopId]);
    $count = $stmt->fetch()['cnt'] + 1;
    return 'INV-' . $shopId . '-' . str_pad($count, 6, '0', STR_PAD_LEFT);
}

// Format Currency — no .00 decimals (shows as Rs. 2,200 not Rs. 2,200.00)
function formatCurrency(float $amount): string {
    // Show decimals only if amount has meaningful cents (e.g. 2200.50 → Rs. 2,200.50)
    $rounded = round($amount, 2);
    $int = (int)$rounded;
    if ($rounded == $int) {
        return PKR_SYMBOL . ' ' . number_format($int);
    }
    return PKR_SYMBOL . ' ' . number_format($rounded, 2);
}

// Format Number — no trailing .00
function formatNumber(float $num, int $decimals = 0): string {
    $rounded = round($num, $decimals);
    $int = (int)$rounded;
    if ($decimals === 0 || $rounded == $int) {
        return number_format($int);
    }
    return number_format($rounded, $decimals);
}

// Safe Input
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function safeInt($val): int {
    return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

function safeFloat($val): float {
    return (float) filter_var($val, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

// JSON Response
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data);
    exit;
}

// Get current shop info
function getCurrentShop(): array {
    startSession();
    if (!isset($_SESSION['shop_id'])) return [];
    $db = getDB();
    $stmt = $db->prepare("SELECT s.*, u.name as owner_name FROM shops s LEFT JOIN users u ON u.shop_id = s.id AND u.role = 'owner' WHERE s.id = ? LIMIT 1");
    $stmt->execute([$_SESSION['shop_id']]);
    return $stmt->fetch() ?: [];
}

// Get shop settings
function getShopSetting(int $shopId, string $key, string $default = ''): string {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE shop_id = ? AND setting_key = ?");
    $stmt->execute([$shopId, $key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

// Set shop settings
function setShopSetting(int $shopId, string $key, string $value): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (shop_id, setting_key, setting_value)
                          VALUES (?, ?, ?)
                          ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
                                                  updated_at = CURRENT_TIMESTAMP");
    $stmt->execute([$shopId, $key, $value]);
}

// Low stock products
function getLowStockProducts(int $shopId): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM products WHERE shop_id = ? AND stock_quantity <= min_stock_alert AND status = 'active' ORDER BY stock_quantity ASC");
    $stmt->execute([$shopId]);
    return $stmt->fetchAll();
}

// Dashboard stats for shop
function getShopDashboardStats(int $shopId): array {
    $db = getDB();
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    
    // Today's sales
    $stmt = $db->prepare("SELECT COALESCE(SUM(grand_total),0) as total, COUNT(*) as count FROM sales WHERE shop_id = ? AND DATE(sale_date) = ?");
    $stmt->execute([$shopId, $today]);
    $todaySales = $stmt->fetch();
    
    // Monthly sales
    $stmt = $db->prepare("SELECT COALESCE(SUM(grand_total),0) as total, COUNT(*) as count FROM sales WHERE shop_id = ? AND DATE(sale_date) >= ?");
    $stmt->execute([$shopId, $monthStart]);
    $monthlySales = $stmt->fetch();
    
    // Today's profit
    $stmt = $db->prepare("SELECT COALESCE(SUM(si.profit),0) as profit FROM sale_items si JOIN sales s ON si.sale_id = s.id WHERE s.shop_id = ? AND DATE(s.sale_date) = ?");
    $stmt->execute([$shopId, $today]);
    $todayProfit = $stmt->fetch();
    
    // Monthly profit
    $stmt = $db->prepare("SELECT COALESCE(SUM(si.profit),0) as profit FROM sale_items si JOIN sales s ON si.sale_id = s.id WHERE s.shop_id = ? AND DATE(s.sale_date) >= ?");
    $stmt->execute([$shopId, $monthStart]);
    $monthlyProfit = $stmt->fetch();
    
    // Total products
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE shop_id = ? AND status = 'active'");
    $stmt->execute([$shopId]);
    $totalProducts = $stmt->fetch();
    
    // Low stock count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE shop_id = ? AND stock_quantity <= min_stock_alert AND status = 'active'");
    $stmt->execute([$shopId]);
    $lowStock = $stmt->fetch();
    
    // Total customers
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM customers WHERE shop_id = ?");
    $stmt->execute([$shopId]);
    $totalCustomers = $stmt->fetch();
    
    return [
        'today_sales' => $todaySales['total'],
        'today_count' => $todaySales['count'],
        'monthly_sales' => $monthlySales['total'],
        'monthly_count' => $monthlySales['count'],
        'today_profit' => $todayProfit['profit'],
        'monthly_profit' => $monthlyProfit['profit'],
        'total_products' => $totalProducts['count'],
        'low_stock' => $lowStock['count'],
        'total_customers' => $totalCustomers['count'],
    ];
}

// Admin dashboard stats
function getAdminDashboardStats(): array {
    $db = getDB();
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM shops WHERE status = 'active'");
    $activeShops = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM shops");
    $totalShops = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COALESCE(SUM(amount),0) as total FROM payments WHERE status = 'completed'");
    $totalRevenue = $stmt->fetch()['total'];
    
    $thisMonth = date('Y-m-01');
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM payments WHERE status = 'completed' AND payment_date >= ?");
    $stmt->execute([$thisMonth]);
    $monthlyRevenue = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM subscriptions WHERE status = 'expired'");
    $expiredSubs = $stmt->fetch()['count'];
    
    return [
        'active_shops' => $activeShops,
        'total_shops' => $totalShops,
        'total_revenue' => $totalRevenue,
        'monthly_revenue' => $monthlyRevenue,
        'expired_subscriptions' => $expiredSubs,
    ];
}

// Redirect with message
function redirect(string $url, string $msg = '', string $type = 'success'): void {
    $sep = strpos($url, '?') !== false ? '&' : '?';
    if ($msg) $url .= $sep . 'msg=' . urlencode($msg) . '&type=' . $type;
    header('Location: ' . $url);
    exit;
}

// Flash message display
function flashMessage(): void {
    if (!isset($_GET['msg'])) return;
    $type = $_GET['type'] ?? 'success';
    $class = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'warning');
    $icon = $type === 'success' ? 'check-circle' : ($type === 'error' ? 'x-circle' : 'exclamation-triangle');
    echo "<div class='alert alert-{$class} alert-dismissible fade show' role='alert'>
        <i class='bi bi-{$icon}-fill me-2'></i>" . htmlspecialchars($_GET['msg']) . "
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>";
}

// Upload logo
function uploadLogo(array $file, string $prefix = 'shop'): string|false {
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false;
    
    $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
    $uploadDir = UPLOAD_PATH;
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    return false;
}

// Get recent sales chart data (last 7 days)
function getSalesChartData(int $shopId): array {
    $db = getDB();
    $data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $stmt = $db->prepare("SELECT COALESCE(SUM(grand_total),0) as total FROM sales WHERE shop_id = ? AND DATE(sale_date) = ?");
        $stmt->execute([$shopId, $date]);
        $row = $stmt->fetch();
        $data[] = ['date' => date('D', strtotime($date)), 'total' => (float)$row['total']];
    }
    return $data;
}

// Parse CSV data
function parseCSV(string $content): array {
    $rows = [];
    $lines = explode("\n", trim($content));
    $headers = str_getcsv(array_shift($lines));
    $headers = array_map('trim', $headers);
    foreach ($lines as $line) {
        if (empty(trim($line))) continue;
        $values = str_getcsv($line);
        if (count($values) !== count($headers)) continue;
        $rows[] = array_combine($headers, array_map('trim', $values));
    }
    return $rows;
}
