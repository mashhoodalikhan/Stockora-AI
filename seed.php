<?php
// Seed demo data for Stockora POS Pro
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Direct DB connection for seed
$dbDir = dirname(DB_PATH);
if (!is_dir($dbDir)) mkdir($dbDir, 0755, true);
$db = new PDO('sqlite:' . DB_PATH, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec("PRAGMA foreign_keys = OFF");

// Load schema
$sql = file_get_contents(__DIR__ . '/migrations/schema.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    try { $db->exec($stmt); } catch (Exception $e) {}
}
$db->exec("PRAGMA foreign_keys = ON");

echo "Seeding demo data...\n";

// Check if already seeded
$existing = $db->query("SELECT COUNT(*) FROM shops")->fetchColumn();
if ($existing > 0) {
    echo "Data already exists. Skipping.\n";
    exit;
}

// ==============================
// Create Demo Shop 1
// ==============================
$db->prepare("INSERT INTO shops (id, name, owner_name, email, phone, address, city, status) VALUES (1, 'Ahmed General Store', 'Muhammad Ahmed', 'ahmed@demo.com', '0301-1234567', 'Shop # 12, Main Market, Gulberg', 'Lahore', 'active')")->execute();

// Shop owner user (password: shop123)
$db->prepare("INSERT INTO users (shop_id, name, email, password, role, status) VALUES (1, 'Muhammad Ahmed', 'ahmed@demo.com', ?, 'owner', 'active')")->execute([password_hash('shop123', PASSWORD_BCRYPT)]);

// Subscription for shop 1
$db->prepare("INSERT INTO subscriptions (shop_id, plan_name, amount, start_date, end_date, status, payment_method, created_by) VALUES (1, 'Monthly x3', 30000, DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 'cash', 1)")->execute();

// Payment for subscription
$db->prepare("INSERT INTO payments (shop_id, subscription_id, amount, payment_date, payment_method, status, created_by) VALUES (1, 1, 30000, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'cash', 'completed', 1)")->execute();

// ==============================
// Create Demo Shop 2
// ==============================
$db->prepare("INSERT INTO shops (id, name, owner_name, email, phone, address, city, status) VALUES (2, 'Karachi Super Mart', 'Ali Hassan', 'ali@demo.com', '0321-9876543', 'Block 5, Clifton, Karachi', 'Karachi', 'active')")->execute();

$db->prepare("INSERT INTO users (shop_id, name, email, password, role, status) VALUES (2, 'Ali Hassan', 'ali@demo.com', ?, 'owner', 'active')")->execute([password_hash('shop123', PASSWORD_BCRYPT)]);

$db->prepare("INSERT INTO subscriptions (shop_id, plan_name, amount, start_date, end_date, status, payment_method, created_by) VALUES (2, 'Monthly x1', 10000, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE('now','+15 days'), 'active', 'bank', 1)")->execute();

$db->prepare("INSERT INTO payments (shop_id, subscription_id, amount, payment_date, payment_method, status, created_by) VALUES (2, 2, 10000, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'bank', 'completed', 1)")->execute();

// ==============================
// Categories for Shop 1
// ==============================
$categories = [
    [1, 'Grocery'], [1, 'Beverages'], [1, 'Dairy'], [1, 'Detergent'],
    [1, 'Snacks'], [1, 'Electronics'], [1, 'Medicines']
];
foreach ($categories as $c) {
    $db->prepare("INSERT INTO categories (shop_id, name) VALUES (?,?)")->execute($c);
}

// Get category IDs
$catMap = [];
$stmt = $db->prepare("SELECT id, name FROM categories WHERE shop_id=1");
$stmt->execute();
foreach ($stmt->fetchAll() as $c) { $catMap[$c['name']] = $c['id']; }

// ==============================
// Products for Shop 1
// ==============================
$products = [
    // name, cat, company, retail, wholesale, stock, min_alert, unit
    ['Rice Basmati 1kg', 'Grocery', 200, 280, 260, 150, 20, 'kg'],
    ['Atta 5kg (Sunridge)', 'Grocery', 380, 450, 420, 100, 15, 'bag'],
    ['Sugar 1kg', 'Grocery', 110, 140, 130, 200, 30, 'kg'],
    ['Dal Chana 1kg', 'Grocery', 160, 200, 185, 80, 10, 'kg'],
    ['Cooking Oil 1L (Dalda)', 'Grocery', 280, 330, 310, 120, 20, 'ltr'],
    ['Salt Iodized 800g', 'Grocery', 35, 50, 45, 300, 50, 'pcs'],
    ['Coca Cola 500ml', 'Beverages', 55, 75, 65, 200, 30, 'pcs'],
    ['Pepsi 1.5L', 'Beverages', 95, 120, 110, 150, 25, 'pcs'],
    ['Nestle Water 1.5L', 'Beverages', 45, 65, 58, 180, 30, 'pcs'],
    ['Red Bull 250ml', 'Beverages', 100, 130, 120, 60, 10, 'pcs'],
    ['Milk 1L (Milkpak)', 'Dairy', 90, 120, 110, 100, 20, 'ltr'],
    ['Yogurt 400g', 'Dairy', 65, 90, 82, 80, 10, 'pcs'],
    ['Butter 200g (Nurpur)', 'Dairy', 110, 145, 135, 60, 8, 'pcs'],
    ['Surf Excel 500g', 'Detergent', 145, 180, 165, 100, 15, 'pcs'],
    ['Ariel 1kg', 'Detergent', 280, 340, 315, 70, 10, 'pcs'],
    ['Vim Bar 150g', 'Detergent', 28, 40, 36, 200, 30, 'pcs'],
    ['Lays Chips Classic', 'Snacks', 55, 75, 68, 150, 25, 'pcs'],
    ['Kurkure Masala', 'Snacks', 40, 55, 50, 200, 30, 'pcs'],
    ['Biscuits (Sooper)', 'Snacks', 55, 70, 65, 120, 20, 'pcs'],
    ['Panadol 10 tabs', 'Medicines', 25, 35, 32, 100, 15, 'strip'],
    ['USB Cable Type-C', 'Electronics', 120, 180, 160, 30, 5, 'pcs'],
    ['Phone Charger (Fast)', 'Electronics', 200, 280, 260, 20, 3, 'pcs'],
];

foreach ($products as $p) {
    $catId = $catMap[$p[1]] ?? null;
    $db->prepare("INSERT INTO products (shop_id, category_id, name, company_price, retail_price, wholesale_price, stock_quantity, min_stock_alert, unit) VALUES (1,?,?,?,?,?,?,?,?)")
       ->execute([$catId, $p[0], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7]]);
}

// ==============================
// Customers for Shop 1
// ==============================
$db->prepare("INSERT INTO customers (shop_id, name, phone, email, total_purchases, visit_count) VALUES (1,'Ayesha Bibi','0301-5555555','ayesha@gmail.com',15800,12)")->execute();
$db->prepare("INSERT INTO customers (shop_id, name, phone, total_purchases, visit_count) VALUES (1,'Rashid Ali','0312-9999999',8500,6)")->execute();
$db->prepare("INSERT INTO customers (shop_id, name, phone, total_purchases, visit_count) VALUES (1,'Fatima Khan','0333-1111111',3200,3)")->execute();

// Bulk Buyers
$db->prepare("INSERT INTO bulk_buyers (shop_id, name, business_name, phone, city, credit_limit, total_purchases) VALUES (1,'Imran Shah','Shah Traders','0321-7777777','Lahore',50000,85000)")->execute();
$db->prepare("INSERT INTO bulk_buyers (shop_id, name, business_name, phone, city, total_purchases) VALUES (1,'Tariq Brothers','Tariq & Sons','0300-8888888','Faisalabad',42000)")->execute();

// ==============================
// Sample Sales for Shop 1
// ==============================
// Get product IDs
$prods = $db->query("SELECT id, retail_price, wholesale_price, company_price FROM products WHERE shop_id=1 ORDER BY id LIMIT 10")->fetchAll();

$saleData = [
    [date('Y-m-d H:i:s', strtotime('-1 days -2 hours')), 'retail', 'Walk-in', null, null],
    [date('Y-m-d H:i:s', strtotime('-1 days -1 hour')), 'retail', 'Ayesha Bibi', 1, null],
    [date('Y-m-d H:i:s', strtotime('-1 hours')), 'wholesale', 'Imran Shah', null, 1],
    [date('Y-m-d H:i:s', strtotime('-30 minutes')), 'retail', 'Walk-in', null, null],
    [date('Y-m-d H:i:s'), 'retail', 'Rashid Ali', 2, null],
];

foreach ($saleData as $idx => $s) {
    $invNo = 'INV-1-' . str_pad($idx+1, 6, '0', STR_PAD_LEFT);
    $saleType = $s[1];
    
    // Random items
    $items = array_slice($prods, $idx*2, 3);
    $subtotal = 0;
    $totalProfit = 0;
    
    $db->prepare("INSERT INTO sales (shop_id, invoice_no, sale_type, customer_id, buyer_id, customer_name, subtotal, discount, grand_total, amount_paid, payment_method, payment_status, cashier_id, sale_date) VALUES (1,?,?,?,?,?,0,0,0,0,'cash','paid',1,?)")
       ->execute([$invNo, $saleType, $s[3], $s[4], $s[2], $s[0]]);
    $saleId = $db->lastInsertId();
    
    foreach ($items as $p) {
        $qty = rand(1, 3);
        $price = $saleType === 'wholesale' ? $p['wholesale_price'] : $p['retail_price'];
        $total = $price * $qty;
        $profit = ($price - $p['company_price']) * $qty;
        $subtotal += $total;
        $totalProfit += $profit;
        
        $db->prepare("INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, company_price, total_price, profit) VALUES (?,?,(SELECT name FROM products WHERE id=?),?,?,?,?,?)")
           ->execute([$saleId, $p['id'], $p['id'], $qty, $price, $p['company_price'], $total, $profit]);
        
        // Update stock
        $db->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id=?")->execute([$qty, $p['id']]);
    }
    
    $db->prepare("UPDATE sales SET subtotal=?, grand_total=?, amount_paid=? WHERE id=?")->execute([$subtotal, $subtotal, $subtotal, $saleId]);
}

// ==============================
// Shop Settings for Shop 1
// ==============================
$db->prepare("INSERT OR REPLACE INTO settings (shop_id, setting_key, setting_value) VALUES (1, 'thank_you_msg', 'Thank you for shopping at Ahmed General Store!')")->execute();
$db->prepare("INSERT OR REPLACE INTO settings (shop_id, setting_key, setting_value) VALUES (1, 'invoice_footer', 'Goods once sold will not be returned. Visit Again!')")->execute();

echo "Demo data seeded successfully!\n";
echo "\nDemo Credentials:\n";
echo "=================\n";
echo "Super Admin: admin@stockora.com / admin123\n";
echo "Shop Owner 1: ahmed@demo.com / shop123 (Ahmed General Store, Lahore)\n";
echo "Shop Owner 2: ali@demo.com / shop123 (Karachi Super Mart, Karachi)\n";
