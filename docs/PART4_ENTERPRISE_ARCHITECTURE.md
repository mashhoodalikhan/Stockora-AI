# PART 4 — ENTERPRISE ARCHITECTURE
## PHP Architecture · ES6 Modules · Database Design · Security · Performance · Code Standards · Theme Engine · Quality Enforcement

> **Scope:** This is the master technical architecture document for the Stockora Enterprise Platform. It defines every architectural decision, code standard, database schema, security rule, performance contract, and quality enforcement rule. All AI code generation sessions MUST read this document before writing any backend PHP, frontend JS, CSS framework code, or database queries. Violations of these rules are treated as build-breaking errors.

---

## 0. ARCHITECTURE PRIME DIRECTIVES

1. **Single source of truth for shop identity** — Shop ID is always read from `$_SESSION['shop_id']`. Never from GET/POST. Never from URL.
2. **No raw SQL concatenation** — Every database query uses PDO prepared statements with bound parameters. SQL injection is architecturally impossible by design.
3. **All output is escaped** — `htmlspecialchars()` on every echo of user data. Never echo raw DB values.
4. **PHP errors are silent in production** — `display_errors = Off`. All errors log to file. No error output ever reaches the browser.
5. **Consistent AJAX contract** — Every AJAX response is `{"success": bool, "message": string, ...data}`. No exceptions.
6. **Theme is data, not code** — Themes are stored as JSON configuration in the settings table. No PHP file changes required to add or switch themes.
7. **Zero global state in JavaScript** — All JS state is in module-scoped variables or explicit state objects (CART, WISHLIST, etc.). No `window.myVar` pollution.
8. **Mobile-first, progressive enhancement** — Core functionality works without JavaScript. JS enhances the experience.
9. **Every function does one thing** — Maximum function complexity: 20 lines for logic functions, 40 lines for render functions. Break down further if exceeded.
10. **Security over convenience** — Never take shortcuts that trade security for DX. Every shortcut must be explicitly justified.

---

## 1. PHP ARCHITECTURE

### 1.1 File Organization
```
/home/user/stockora/
├── index.php                  — Admin panel entry (redirects to dashboard)
├── login.php                  — Admin / shop owner login
├── store.php                  — PUBLIC: storefront (all store pages)
│
├── includes/
│   ├── config.php             — DB credentials, constants, error settings
│   ├── functions.php          — Core utility functions (requireShop, getDB, etc.)
│   ├── shop_layout.php        — Shop owner panel HTML shell (nav, sidebar)
│   ├── admin_layout.php       — Super admin panel HTML shell
│   └── mailer.php             — PHPMailer or mail() wrapper
│
├── shop/                      — Shop owner panel pages
│   ├── dashboard.php
│   ├── products.php
│   ├── categories.php
│   ├── online_orders.php
│   ├── customers.php
│   ├── inventory.php
│   ├── reports.php
│   ├── coupons.php
│   ├── store_wizard.php
│   ├── store_customize.php
│   ├── theme_marketplace.php
│   ├── store_builder.php      — [Future]
│   ├── store_analytics.php    — [Future]
│   └── settings.php
│
├── admin/                     — Super admin pages (manages all shops)
│   ├── dashboard.php
│   ├── shops.php
│   └── settings.php
│
├── assets/
│   ├── css/
│   │   ├── style.css          — Main admin panel CSS
│   │   ├── store.css          — [Future] Extracted store CSS
│   │   └── print.css
│   ├── js/
│   │   ├── app.js             — Admin panel JS utilities
│   │   └── store.js           — [Future] Extracted store JS
│   └── uploads/               — User-uploaded files (images)
│
├── lang/                      — Translation JSON files [Future]
│   ├── en.json
│   └── ur.json
│
└── docs/                      — Architecture documentation (this file)
    ├── PART1_UI_UX_MASTER_PROMPT.md
    ├── PART2_STORE_BUILDER.md
    ├── PART3_ECOMMERCE_SYSTEM.md
    └── PART4_ENTERPRISE_ARCHITECTURE.md
```

### 1.2 Core Functions Reference (`includes/functions.php`)

```php
<?php
/**
 * Stockora Core Functions
 * All functions documented with PHPDoc signatures
 */

/**
 * Get PDO database connection (singleton)
 */
function getDB(): PDO {
    static $db = null;
    if ($db) return $db;
    $db = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    return $db;
}

/**
 * Start session if not already started
 */
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400 * 7,  // 7 days
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

/**
 * Require authenticated shop owner session.
 * Redirects to login if not authenticated.
 */
function requireShop(): void {
    startSession();
    if (empty($_SESSION['shop_id']) || empty($_SESSION['shop_role'])
        || $_SESSION['shop_role'] !== 'owner') {
        header('Location: /login.php?redirect='.urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

/**
 * Require authenticated admin session.
 */
function requireAdmin(): void {
    startSession();
    if (empty($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

/**
 * Get current shop data from session + DB
 * @return array|null
 */
function getCurrentShop(): ?array {
    if (empty($_SESSION['shop_id'])) return null;
    $db = getDB();
    $r = $db->prepare("SELECT * FROM shops WHERE id=? LIMIT 1");
    $r->execute([(int)$_SESSION['shop_id']]);
    return $r->fetch() ?: null;
}

/**
 * Sanitize string: trim + strip tags + htmlspecialchars
 * For DB storage — use before INSERT/UPDATE
 */
function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

/**
 * Safe integer cast with min/max bounds
 */
function safeInt(mixed $val, int $min = 0, int $max = PHP_INT_MAX): int {
    return max($min, min($max, (int)$val));
}

/**
 * Safe float cast
 */
function safeFloat(mixed $val, float $min = 0.0): float {
    return max($min, (float)$val);
}

/**
 * Format currency for display
 */
function formatCurrency(float $amount, string $symbol = 'Rs'): string {
    return $symbol . ' ' . number_format($amount, 2);
}

/**
 * Upsert a setting key (insert or update)
 */
function upsertSetting(PDO $db, int $shopId, string $key, string $value): void {
    $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key=?")
       ->execute([$shopId, $key]);
    $db->prepare("INSERT INTO settings (shop_id,setting_key,setting_value,created_at,updated_at)
                  VALUES(?,?,?,NOW(),NOW())")
       ->execute([$shopId, $key, $value]);
}

/**
 * Get setting value
 */
function getSetting(PDO $db, int $shopId, string $key, string $default = ''): string {
    $r = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key=? LIMIT 1");
    $r->execute([$shopId, $key]);
    return $r->fetchColumn() ?: $default;
}

/**
 * Get multiple settings at once (efficient batch read)
 * @return array [key => value]
 */
function getSettings(PDO $db, int $shopId, array $keys = []): array {
    if ($keys) {
        $in = implode(',', array_fill(0, count($keys), '?'));
        $r  = $db->prepare("SELECT setting_key,setting_value FROM settings
                             WHERE shop_id=? AND setting_key IN($in)");
        $r->execute(array_merge([$shopId], $keys));
    } else {
        $r = $db->prepare("SELECT setting_key,setting_value FROM settings WHERE shop_id=?");
        $r->execute([$shopId]);
    }
    $out = [];
    foreach ($r->fetchAll() as $row) $out[$row['setting_key']] = $row['setting_value'];
    return $out;
}

/**
 * Generate a secure unique token
 */
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Validate email address
 */
function isValidEmail(string $email): bool {
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone (Pakistani: 03XXXXXXXXX or +923XXXXXXXXX)
 */
function isValidPhone(string $phone): bool {
    return (bool)preg_match('/^(\+92|0)3[0-9]{9}$/', preg_replace('/[\s\-()]/','',$phone));
}

/**
 * Handle file upload (images only)
 * @return array ['success'=>bool, 'filename'=>string, 'message'=>string]
 */
function handleImageUpload(array $file, string $dir = 'assets/uploads/'): array {
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed))
        return ['success'=>false, 'message'=>'Only JPEG, PNG, WebP, GIF allowed'];
    if ($file['size'] > $maxSize)
        return ['success'=>false, 'message'=>'Max file size is 5MB'];

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_') . '_' . time() . '.' . strtolower($ext);
    $dest     = __DIR__ . '/../' . $dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest))
        return ['success'=>false, 'message'=>'Upload failed'];

    return ['success'=>true, 'filename'=>$filename, 'message'=>'Uploaded'];
}

/**
 * Log error to file (never display to user)
 */
function logError(string $context, Throwable $e): void {
    $msg = '[' . date('Y-m-d H:i:s') . '] [' . $context . '] ' .
           get_class($e) . ': ' . $e->getMessage() .
           ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
    error_log($msg, 3, __DIR__ . '/../logs/error.log');
}
```

### 1.3 Config File Standards
```php
<?php
// includes/config.php — NEVER echo, NEVER include user data

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'stockora_db');
define('DB_USER', 'stockora_user');
define('DB_PASS', 'CHANGE_IN_PRODUCTION');

// Application
define('APP_NAME',    'Stockora');
define('APP_VERSION', '3.0.0');
define('APP_ENV',     'production'); // 'development' | 'production'
define('APP_URL',     'https://your-domain.com');

// Security
define('CSRF_TOKEN_NAME', '_csrf');
define('SESSION_LIFETIME', 86400 * 7);

// Error handling
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/php_error.log');
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// Timezone
date_default_timezone_set('Asia/Karachi');

// Session config
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
```

---

## 2. DATABASE DESIGN

### 2.1 Core Tables

```sql
-- ═══════════════════════════════════════════
-- SHOPS (multi-tenant root)
-- ═══════════════════════════════════════════
CREATE TABLE shops (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(255) NOT NULL,
  owner_name  VARCHAR(255) NOT NULL,
  email       VARCHAR(255) UNIQUE NOT NULL,
  phone       VARCHAR(30),
  address     TEXT,
  logo        VARCHAR(500),
  city        VARCHAR(100),
  status      ENUM('active','suspended','trial') DEFAULT 'active',
  notes       TEXT,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ═══════════════════════════════════════════
-- SETTINGS (all shop config as key-value)
-- ═══════════════════════════════════════════
CREATE TABLE settings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT NOT NULL,
  setting_key   VARCHAR(200) NOT NULL,
  setting_value MEDIUMTEXT,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_shop_key (shop_id, setting_key),
  INDEX idx_shop (shop_id),
  INDEX idx_key (setting_key)
);

-- ═══════════════════════════════════════════
-- PRODUCTS
-- ═══════════════════════════════════════════
CREATE TABLE products (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  shop_id         INT NOT NULL,
  category_id     INT DEFAULT NULL,
  name            VARCHAR(500) NOT NULL,
  slug            VARCHAR(500),
  description     LONGTEXT,
  short_desc      TEXT,
  sku             VARCHAR(200),
  barcode         VARCHAR(200),
  retail_price    DECIMAL(10,2) NOT NULL DEFAULT 0,
  compare_price   DECIMAL(10,2) DEFAULT NULL,
  cost_price      DECIMAL(10,2) DEFAULT NULL,
  stock_quantity  INT NOT NULL DEFAULT 0,
  low_stock_alert INT DEFAULT 5,
  weight          DECIMAL(8,2) DEFAULT NULL,
  unit            VARCHAR(50) DEFAULT 'pcs',
  image           VARCHAR(500),
  images          TEXT,           -- JSON array
  brand           VARCHAR(200),
  tags            TEXT,           -- JSON array
  attributes      TEXT,           -- JSON object {colour:[], size:[], ...}
  is_featured     TINYINT DEFAULT 0,
  status          ENUM('active','inactive','draft') DEFAULT 'active',
  seo_title       VARCHAR(255),
  seo_desc        TEXT,
  rating_avg      DECIMAL(3,2) DEFAULT 0,
  rating_count    INT DEFAULT 0,
  views           INT DEFAULT 0,
  sort_order      INT DEFAULT 0,
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_shop_status (shop_id, status),
  INDEX idx_category (category_id),
  INDEX idx_featured (shop_id, is_featured),
  FULLTEXT idx_search (name, description, sku, brand)
);

-- ═══════════════════════════════════════════
-- CATEGORIES
-- ═══════════════════════════════════════════
CREATE TABLE categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT NOT NULL,
  parent_id   INT DEFAULT NULL,
  name        VARCHAR(255) NOT NULL,
  slug        VARCHAR(255),
  description TEXT,
  image       VARCHAR(500),
  is_active   TINYINT DEFAULT 1,
  sort_order  INT DEFAULT 0,
  seo_title   VARCHAR(255),
  seo_desc    TEXT,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_shop (shop_id),
  INDEX idx_parent (parent_id)
);

-- ═══════════════════════════════════════════
-- ONLINE ORDERS
-- ═══════════════════════════════════════════
CREATE TABLE online_orders (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  shop_id          INT NOT NULL,
  order_number     VARCHAR(50) UNIQUE NOT NULL,
  customer_name    VARCHAR(200) NOT NULL,
  customer_phone   VARCHAR(30) NOT NULL,
  customer_email   VARCHAR(200),
  customer_address TEXT NOT NULL,
  customer_note    TEXT,
  items            LONGTEXT NOT NULL,   -- JSON array of order items
  subtotal         DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount         DECIMAL(10,2) DEFAULT 0,
  delivery_charge  DECIMAL(10,2) DEFAULT 0,
  total            DECIMAL(10,2) NOT NULL DEFAULT 0,
  coupon_code      VARCHAR(50),
  payment_method   VARCHAR(50) DEFAULT 'cod',
  payment_status   ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  source           ENUM('store','whatsapp','phone','pos','manual') DEFAULT 'store',
  status           ENUM('pending','confirmed','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
  tracking_number  VARCHAR(200),
  carrier          VARCHAR(100),
  notes            TEXT,
  cancelled_reason TEXT,
  created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_shop_status (shop_id, status),
  INDEX idx_customer_phone (customer_phone),
  INDEX idx_order_number (order_number),
  INDEX idx_created (created_at)
);

-- ═══════════════════════════════════════════
-- PRODUCT REVIEWS
-- ═══════════════════════════════════════════
CREATE TABLE product_reviews (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  shop_id        INT NOT NULL,
  product_id     INT NOT NULL,
  order_id       INT DEFAULT NULL,
  reviewer_name  VARCHAR(200) NOT NULL,
  reviewer_email VARCHAR(200),
  rating         TINYINT NOT NULL,
  title          VARCHAR(255),
  body           TEXT,
  images         TEXT,
  is_verified    TINYINT DEFAULT 0,
  is_approved    TINYINT DEFAULT 0,
  helpful_yes    INT DEFAULT 0,
  created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_product (product_id, is_approved),
  INDEX idx_shop (shop_id)
);

-- ═══════════════════════════════════════════
-- COUPONS
-- ═══════════════════════════════════════════
CREATE TABLE coupons (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  shop_id      INT NOT NULL,
  code         VARCHAR(50) NOT NULL,
  type         ENUM('percent','fixed','free_shipping') DEFAULT 'percent',
  value        DECIMAL(10,2) NOT NULL,
  min_order    DECIMAL(10,2) DEFAULT 0,
  max_discount DECIMAL(10,2) DEFAULT NULL,
  usage_limit  INT DEFAULT NULL,
  used_count   INT DEFAULT 0,
  valid_from   DATETIME DEFAULT NULL,
  valid_until  DATETIME DEFAULT NULL,
  is_active    TINYINT DEFAULT 1,
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_code (shop_id, code)
);

-- ═══════════════════════════════════════════
-- SEARCH LOGS (for analytics)
-- ═══════════════════════════════════════════
CREATE TABLE search_logs (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT NOT NULL,
  query         VARCHAR(255) NOT NULL,
  results_count INT DEFAULT 0,
  ip_hash       VARCHAR(64),
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_shop_query (shop_id, query),
  INDEX idx_created (created_at)
);
```

### 2.2 Database Design Rules
```
1. Every table has: id (AUTO_INCREMENT PK), created_at, updated_at
2. Every multi-tenant table has: shop_id INT NOT NULL
3. shop_id is NEVER passed in URLs or POST — always from $_SESSION
4. All monetary values: DECIMAL(10,2) — never FLOAT
5. All JSON data: TEXT column, validated on read, stored as compact JSON
6. All enum fields: document possible values in comments
7. All text from users: stored sanitized (strip_tags + trim)
8. All passwords: bcrypt (password_hash PHP function) — never MD5/SHA1
9. Indexes: on all foreign key columns + frequently filtered columns
10. Unique constraints: enforce business rules at DB level, not just PHP
```

### 2.3 Settings Key Naming Convention
```
store_*         — Customer-facing store configuration
seo_*           — SEO configuration
shop_*          — Internal shop owner configuration
theme_*         — Theme engine data
custom_*        — Custom pages, sections
analytics_*     — Analytics integrations
payment_*       — Payment gateway configuration

Examples:
  store_slug            store_name            store_tagline
  store_theme           store_theme_id        store_theme_rollback
  store_accent_color    store_font            store_hero_style
  store_launched        store_currency        store_whatsapp
  store_facebook        store_instagram       store_announcement
  store_announcement_on store_footer_text     store_free_delivery_min
  seo_home_title        seo_home_desc         seo_robots
  theme_favourites      theme_backups         theme_version_history
  custom_themes
```

---

## 3. AJAX ARCHITECTURE

### 3.1 Standard AJAX Response Format
```php
/* ALL AJAX responses follow this contract — no exceptions */

// Success response
ob_clean();
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Operation completed successfully',
    // ... additional data fields
]);
exit;

// Error response
ob_clean();
header('Content-Type: application/json');
echo json_encode([
    'success' => false,
    'message' => 'Human-readable error description',
    'code'    => 'ERROR_CODE_IF_NEEDED'  // optional
]);
exit;
```

### 3.2 AJAX Security Rules
```php
/* 1. Always ob_clean() first — prevent partial HTML contaminating JSON */
ob_clean();

/* 2. Always set Content-Type */
header('Content-Type: application/json');

/* 3. Never trust $_POST['shop_id'] — use session */
$shopId = (int)$_SESSION['shop_id'];  // CORRECT
// $shopId = (int)$_POST['shop_id'];  // NEVER

/* 4. Validate action whitelist */
$allowedActions = ['save_theme','rollback_theme','toggle_fav','export_theme','import_theme'];
if (!in_array($_POST['action'] ?? '', $allowedActions)) {
    echo json_encode(['success'=>false,'message'=>'Unknown action']);
    exit;
}

/* 5. Try/catch all DB operations */
try {
    // ... DB operation
    echo json_encode(['success'=>true]);
} catch (PDOException $e) {
    logError('ajax_handler', $e);
    echo json_encode(['success'=>false,'message'=>'Database error']);
}
exit;
```

### 3.3 Frontend Fetch Pattern
```javascript
/**
 * Standard API call wrapper for all AJAX in Stockora
 * Matches the backend JSON contract
 */
async function apiCall(action, data = {}, options = {}) {
  const fd = new URLSearchParams();
  fd.append('action', action);
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));

  try {
    const res = await fetch(options.url || window.location.pathname, {
      method: 'POST',
      body: fd.toString(),
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      signal: options.signal || null
    });

    if (!res.ok) throw new Error(`HTTP ${res.status}`);

    const data = await res.json();
    return data;

  } catch (err) {
    console.error(`apiCall[${action}]`, err);
    return { success: false, message: err.message || 'Network error' };
  }
}

// Usage:
const result = await apiCall('save_theme', { theme_name: 'Luxury Fashion', theme_id: 'luxury-fashion' });
if (result.success) { showToast(result.message, 'success'); }
else                { showToast(result.message, 'error'); }
```

---

## 4. THEME JSON ENGINE

### 4.1 Theme Engine Architecture
```
The Theme Engine is a pure data transformation pipeline:

Input:  theme_name (from settings table)
         └── "Luxury Fashion"

Step 1: Resolve theme name → theme config object
         └── PHP: $themeMap[$themeName] ?? $themeMap['Luxe Dark']

Step 2: Config object → CSS custom properties
         └── PHP injects <style>:root{ --bg:X; --acc:Y; ... }</style>

Step 3: CSS custom properties → all component CSS
         └── Components reference var(--acc), var(--bg), etc.

Output: Fully themed storefront with zero hardcoded colours

Key principle:
  Adding a new theme = adding ONE entry to $themeMap
  Zero PHP changes, zero CSS changes, zero JS changes
  Complete forward compatibility guaranteed
```

### 4.2 Theme Config Object Standard
```php
/* Every theme MUST have all these keys — no partial configs */
$themeTemplate = [
    'bg'        => '#xxxxxx',    // Page background (darkest)
    'card'      => '#xxxxxx',    // Card/panel surface
    'nav'       => '#xxxxxx',    // Navigation bar background
    'hero_from' => '#xxxxxx',    // Hero gradient start colour
    'hero_to'   => '#xxxxxx',    // Hero gradient end colour
    'acc'       => '#xxxxxx',    // Primary accent / CTA colour
    'acc2'      => '#xxxxxx',    // Secondary accent / gradient partner
    'txt'       => '#xxxxxx',    // Primary text colour
    'txt2'      => 'rgba(...)',  // Secondary text (55% opacity)
    'txt3'      => 'rgba(...)',  // Tertiary text (25% opacity)
    'border'    => 'rgba(...)',  // Border colour
    'is_light'  => false,        // true = light theme (inverts some text defaults)
];

/* Derived tokens (computed in PHP, not stored): */
// acc_hover = color-mix(in srgb, acc 88%, #000) [CSS only]
// acc_muted = color-mix(in srgb, acc 12%, transparent) [CSS only]
// card2     = color-mix(in srgb, card 85%, #fff) [CSS only]
// border2   = color-mix(in srgb, acc 38%, transparent) [CSS only]
```

### 4.3 Theme Validation
```php
function validateThemeConfig(array $config): array {
    $required = ['bg','card','nav','hero_from','hero_to','acc','acc2',
                 'txt','txt2','txt3','border','is_light'];
    $missing = array_diff($required, array_keys($config));
    if ($missing) throw new InvalidArgumentException('Theme missing keys: '.implode(',',$missing));

    // Validate hex colours
    foreach (['bg','card','nav','hero_from','hero_to','acc','acc2','txt'] as $key) {
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $config[$key]))
            throw new InvalidArgumentException("Invalid hex colour for $key: {$config[$key]}");
    }
    return $config;
}
```

### 4.4 Future Theme Compatibility Contract
```
Any future theme added to the marketplace MUST:
  1. Add ONE entry to $themeMap in store.php
  2. Follow the exact 12-key config schema above
  3. Pass validateThemeConfig() without errors
  4. NOT require any changes to:
     - Component CSS (uses var() tokens)
     - JavaScript (theme-agnostic)
     - PHP logic (data transformation only)
     - Template HTML (semantic, no colour classes)

This is the "Theme Engine Forward Compatibility Contract"
Breaking this contract = breaking existing themes.
```

---

## 5. ES6 MODULE ARCHITECTURE

### 5.1 Module Pattern for Store JS
```javascript
/**
 * Stockora Store JavaScript Architecture v3.0
 * All modules use IIFE or ES6 class pattern.
 * Zero global pollution. Zero jQuery.
 */

// ── Module: Cart ──────────────────────────────────────────
const Cart = (() => {
  'use strict';

  // Private state
  let _items   = [];
  let _coupon  = null;
  let _slug    = '';

  // Private functions
  function _save()  { sessionStorage.setItem(`cart_${_slug}`, JSON.stringify({items:_items,coupon:_coupon})); }
  function _load()  { try { const s=sessionStorage.getItem(`cart_${_slug}`); if(s){const d=JSON.parse(s);_items=d.items||[];_coupon=d.coupon||null;} } catch(e){} }
  function _count() { return _items.reduce((sum,i)=>sum+i.qty,0); }
  function _total() { return _items.reduce((sum,i)=>sum+(i.price*i.qty),0); }

  // Public API
  return {
    init(slug) { _slug=slug; _load(); Cart.updateUI(); },

    add(product, qty=1) { /* ... */ _save(); Cart.updateUI(); },
    remove(id)          { /* ... */ _save(); Cart.updateUI(); },
    updateQty(id, qty)  { /* ... */ _save(); Cart.updateUI(); },
    clear()             { _items=[]; _coupon=null; _save(); Cart.updateUI(); },

    getItems()    { return [..._items]; },
    getCount()    { return _count(); },
    getSubtotal() { return _total(); },

    updateUI() {
      // Update count badges
      document.querySelectorAll('.cart-count').forEach(el => {
        el.textContent = _count();
        el.style.display = _count() > 0 ? 'flex' : 'none';
      });
      // Re-render cart panel
      const panel = document.getElementById('cartPanel');
      if (panel) Cart.renderPanel(panel);
    },

    renderPanel(container) { /* ... render cart items HTML ... */ }
  };
})();

// ── Module: Wishlist ───────────────────────────────────────
const Wishlist = (() => {
  'use strict';
  let _ids  = [];
  let _slug = '';

  return {
    init(slug) { _slug=slug; try{_ids=JSON.parse(localStorage.getItem(`wishlist_${_slug}`)||'[]');}catch(e){} Wishlist.updateUI(); },
    toggle(id) { const idx=_ids.indexOf(String(id)); if(idx>-1)_ids.splice(idx,1); else _ids.push(String(id)); localStorage.setItem(`wishlist_${_slug}`,JSON.stringify(_ids)); Wishlist.updateUI(); },
    has(id)    { return _ids.includes(String(id)); },
    count()    { return _ids.length; },
    updateUI() { /* sync all [data-wishlist-id] buttons + count badges */ }
  };
})();

// ── Module: Compare ────────────────────────────────────────
const Compare = (() => {
  'use strict';
  let _items = [];
  const MAX  = 4;

  return {
    add(product)   { if(_items.length>=MAX){showToast(`Max ${MAX}`,'warning');return;} if(!_items.find(i=>i.id===product.id)) { _items.push(product); Compare.updateBar(); } },
    remove(id)     { _items=_items.filter(i=>i.id!==id); Compare.updateBar(); },
    getItems()     { return [..._items]; },
    count()        { return _items.length; },
    updateBar()    { /* show/hide floating bar, render thumbnails */ }
  };
})();

// ── Module: Search ─────────────────────────────────────────
const Search = (() => {
  'use strict';
  let _debounce = null;
  let _open     = false;

  return {
    init() {
      document.addEventListener('keydown', e => { if(e.key==='/'&&!e.ctrlKey&&!e.metaKey&&document.activeElement.tagName!=='INPUT') { e.preventDefault(); Search.open(); } });
    },
    open()  { _open=true;  /* expand search bar */ document.getElementById('searchInput')?.focus(); },
    close() { _open=false; /* collapse search bar */ Search.clearResults(); },
    query(q) {
      clearTimeout(_debounce);
      if (q.length < 2) { Search.clearResults(); return; }
      _debounce = setTimeout(() => Search.fetchResults(q), 180);
    },
    async fetchResults(q) { /* AJAX search */ },
    renderResults(items)  { /* render dropdown */ },
    clearResults()        { /* hide dropdown */ }
  };
})();
```

### 5.2 DOM Event Architecture
```javascript
/* RULE: Use event delegation — never per-element listeners */

// WRONG:
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.addEventListener('click', () => Cart.add(btn.dataset.productId));
});

// CORRECT:
document.addEventListener('click', e => {
  // Add to cart
  const atcBtn = e.target.closest('[data-action="add-to-cart"]');
  if (atcBtn) {
    Cart.add({
      id:    atcBtn.dataset.id,
      name:  atcBtn.dataset.name,
      price: parseFloat(atcBtn.dataset.price),
      image: atcBtn.dataset.image,
      stock: parseInt(atcBtn.dataset.stock)
    });
    return;
  }

  // Wishlist toggle
  const wlBtn = e.target.closest('[data-action="wishlist"]');
  if (wlBtn) { Wishlist.toggle(wlBtn.dataset.id); return; }

  // Compare toggle
  const cmpBtn = e.target.closest('[data-action="compare"]');
  if (cmpBtn) { Compare.add({ id: cmpBtn.dataset.id, name: cmpBtn.dataset.name }); return; }
});
```

---

## 6. CSS FRAMEWORK ARCHITECTURE

### 6.1 Custom CSS Framework Structure
```css
/*
 * Stockora CSS Framework v3.0
 * Zero Bootstrap. 100% custom. Theme-token driven.
 * Layer order: reset → tokens → layout → components → utilities
 */

/* ── 1. Minimal Reset ─────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
img, video { max-width: 100%; display: block; }
button, input, select, textarea { font: inherit; }

/* ── 2. Theme Tokens (injected by PHP) ──────────────────────── */
:root {
  --bg: #060d1a; --card: #0d1626; --nav-bg: #080f1e;
  /* ... all tokens ... */
}

/* ── 3. Base Styles ─────────────────────────────────────────── */
body {
  background: var(--bg);
  color: var(--txt);
  font-family: var(--font);
  font-size: 15px;
  line-height: 1.65;
  -webkit-font-smoothing: antialiased;
}
a { color: var(--acc); text-decoration: none; }
a:hover { text-decoration: underline; }

/* ── 4. Layout ──────────────────────────────────────────────── */
.container   { max-width: var(--max-w, 1320px); margin: 0 auto; padding: 0 1.5rem; }
.grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
.grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; }
.flex-center { display: flex; align-items: center; justify-content: center; }
.flex-between { display: flex; align-items: center; justify-content: space-between; }

/* ── 5. Typography ──────────────────────────────────────────── */
h1,h2,h3,h4,h5,h6 { font-family: var(--font-head, var(--font)); font-weight: 700; line-height: 1.25; color: var(--txt); }

/* ── 6. Buttons (framework) ─────────────────────────────────── */
.btn           { display:inline-flex;align-items:center;gap:.45rem;padding:.65rem 1.35rem;border-radius:var(--radius-sm);font-weight:700;font-size:.88rem;cursor:pointer;border:none;transition:all .18s; }
.btn-primary   { background:var(--acc);color:#fff; }
.btn-primary:hover  { background:var(--acc-hover,color-mix(in srgb,var(--acc) 88%,#000));transform:translateY(-1px);box-shadow:var(--shadow-sm); }
.btn-secondary { background:var(--acc-muted);color:var(--acc);border:1px solid color-mix(in srgb,var(--acc) 28%,transparent); }
.btn-ghost     { background:transparent;color:var(--txt2);border:1px solid var(--border); }
.btn:disabled  { opacity:.4;cursor:not-allowed;pointer-events:none; }
.btn:focus-visible { outline:2px solid var(--acc);outline-offset:3px; }

/* ── 7. Form Inputs ─────────────────────────────────────────── */
.input  { width:100%;background:var(--card);border:1.5px solid var(--border);border-radius:var(--radius-sm);color:var(--txt);padding:.6rem 1rem;transition:border-color .18s,box-shadow .18s; }
.input:focus { border-color:var(--acc);box-shadow:0 0 0 3px var(--acc-muted,color-mix(in srgb,var(--acc) 12%,transparent));outline:none; }
.input::placeholder { color:var(--txt3); }

/* ── 8. Card base ───────────────────────────────────────────── */
.card  { background:var(--card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden; }
.card2 { background:var(--card2,color-mix(in srgb,var(--card) 85%,#fff));border:1px solid var(--border); }
```

---

## 7. SECURITY ARCHITECTURE

### 7.1 Input Validation Matrix
```
All inputs classified as:
  SAFE_STRING  : strip_tags + trim + htmlspecialchars → for names, titles
  SAFE_INT     : (int) cast + range check → for IDs, quantities
  SAFE_FLOAT   : (float) cast + range check → for prices
  SAFE_SLUG    : preg_replace(/[^a-z0-9-]/,'') → for URL slugs
  SAFE_EMAIL   : filter_var(FILTER_VALIDATE_EMAIL) → for emails
  SAFE_PHONE   : preg_replace(/[^0-9+]/, '') + length check → for phones
  SAFE_JSON    : json_decode + validation → for JSON inputs
  SAFE_ENUM    : in_array() whitelist → for select/enum values

NEVER:
  × eval() any input
  × Use $_GET/$_POST directly in SQL (even with prepared statements — always bind)
  × Trust $_FILES['type'] (re-check MIME with finfo)
  × Accept HTML from user (strip_tags before store)
```

### 7.2 Authentication Security
```php
// Session fixation prevention
session_regenerate_id(true);  // On successful login

// Brute force protection (simple, no Redis required)
$attempts = (int)($_SESSION['login_attempts'] ?? 0);
$lastAttempt = (int)($_SESSION['last_attempt'] ?? 0);
if ($attempts >= 5 && (time() - $lastAttempt) < 300) {
    die(json_encode(['success'=>false,'message'=>'Too many attempts. Wait 5 minutes.']));
}

// Password verification
if (!password_verify($inputPassword, $storedHash)) {
    $_SESSION['login_attempts'] = $attempts + 1;
    $_SESSION['last_attempt'] = time();
    // Do NOT reveal whether email or password was wrong
    echo json_encode(['success'=>false,'message'=>'Invalid credentials']);
    exit;
}

// On success:
$_SESSION['login_attempts'] = 0;
session_regenerate_id(true);
```

### 7.3 File Upload Security
```php
// MIME type validation (not just extension)
$finfo   = finfo_open(FILEINFO_MIME_TYPE);
$mime    = finfo_file($finfo, $file['tmp_name']);
$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
if (!in_array($mime, $allowed)) { die('Invalid file type'); }

// Rename file to prevent path traversal
$ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
$safeExt  = preg_replace('/[^a-z0-9]/', '', strtolower($ext));
$filename = uniqid('img_', true) . '.' . $safeExt;

// Store outside web root if possible, or in non-executable directory
$uploadDir = __DIR__ . '/../assets/uploads/';
// .htaccess in uploads/: "php_flag engine off" + "Options -ExecCGI"
```

### 7.4 XSS Prevention
```php
// Output escaping — always
echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');

// In HTML attributes:
echo ' data-name="' . htmlspecialchars($name, ENT_QUOTES) . '"';

// In JavaScript context (JSON-encoded):
echo '<script>var DATA = ' . json_encode($phpData, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';

// NEVER:
echo $userInput;            // Direct echo
echo "<div>$userInput</div>"; // Inline interpolation
```

---

## 8. PERFORMANCE ARCHITECTURE

### 8.1 PHP Performance Rules
```php
/* 1. Batch DB queries — never query in loops */
// WRONG:
foreach ($productIds as $id) {
    $p = $db->query("SELECT * FROM products WHERE id=$id")->fetch();
}

// CORRECT:
$in  = implode(',', array_fill(0, count($productIds), '?'));
$ps  = $db->prepare("SELECT * FROM products WHERE id IN($in)");
$ps->execute($productIds);
$products = $ps->fetchAll();

/* 2. Select only needed columns */
// WRONG: SELECT * FROM products
// CORRECT: SELECT id, name, retail_price, image, stock_quantity FROM products

/* 3. Use LIMIT on all list queries */
/* 4. Index-covered queries for hot paths */
/* 5. Avoid subqueries where JOIN works */
/* 6. Use COUNT(*) not COUNT(id) for existence checks */
```

### 8.2 PHP Output Buffering
```php
// Always start output buffering at top of every file
ob_start();

// This ensures:
// 1. Headers can be set anywhere (for AJAX redirects)
// 2. Error output doesn't corrupt JSON responses
// 3. Gzip compression can be applied to full output
```

### 8.3 Database Indexes (Critical Paths)
```sql
-- Products hot path (store homepage, category page)
CREATE INDEX idx_products_hot ON products (shop_id, status, is_featured, created_at DESC);

-- Orders hot path (dashboard, notification count)
CREATE INDEX idx_orders_dashboard ON online_orders (shop_id, status, created_at DESC);

-- Settings hot path (every page load)
-- Already indexed via UNIQUE KEY uq_shop_key (shop_id, setting_key)

-- Search path
-- FULLTEXT idx_search already defined in products table
```

---

## 9. ERROR HANDLING & LOGGING

### 9.1 Error Handling Pattern
```php
// Wrap all critical operations
try {
    $db->beginTransaction();
    // ... operations
    $db->commit();
    echo json_encode(['success'=>true]);
} catch (PDOException $e) {
    $db->rollBack();
    logError('order_placement', $e);
    echo json_encode(['success'=>false,'message'=>'Failed to process. Please try again.']);
} catch (Exception $e) {
    logError('general', $e);
    echo json_encode(['success'=>false,'message'=>'An error occurred.']);
}
exit;
```

### 9.2 Log Levels
```
ERROR   — Exceptions, DB failures, payment errors
WARNING — Invalid input, deprecated usage, stock alerts
INFO    — Successful orders, theme switches, logins
DEBUG   — Detailed flow (development only, not production)
```

### 9.3 Log Format
```
[2025-07-29 14:32:01] [ERROR] [order_placement] PDOException: Duplicate entry 'ORD-A250729-XXXXX'
  in /home/user/stockora/store.php:57
  Stack trace:
    #0 PDO->execute(...)
    #1 ...
```

---

## 10. CODE STANDARDS & STYLE

### 10.1 PHP Standards (PSR-12 Extended)
```php
<?php
/* File header comment required */

// Declare strict types for all new files (backward compatible)
declare(strict_types=1);

// Naming conventions:
$camelCase     = 'variables and properties';
function camelCase() {}           // Functions
class PascalCase {}               // Classes
const UPPER_SNAKE = 'constants';  // Constants
$snake_case = 'DB column names mirroring'; // When reflecting DB column names

// Line length: max 120 characters
// Indentation: 4 spaces (no tabs in PHP)
// Opening brace: same line for control structures, next line for classes/functions
// Comparison: strict === and !== (never == or !=)
// Ternary: use only for simple assignments, not for complex logic
```

### 10.2 JavaScript Standards (ES2020+)
```javascript
'use strict'; // Always first line of every JS block

// Naming:
const camelCase = 'variables, functions, module properties';
const PascalCase = 'constructors, classes';
const UPPER_SNAKE = 'module-level constants';

// Declarations:
const  // Preferred — immutable binding
let    // When reassignment needed
// var  — NEVER

// Functions:
const doThing = (param) => { /* ... */ };  // Arrow for non-methods
function doThing(param) { /* ... */ }       // Named for hoisted/recursive

// Async:
// Always use async/await over .then() chains
// Always handle errors with try/catch or .catch()

// Indentation: 2 spaces
// Semicolons: always
// Quotes: single quotes for strings, template literals for interpolation
// Trailing comma: always in multi-line arrays/objects
```

---

## 11. ENTERPRISE VALIDATION RULES

### 11.1 Pre-Commit Validation (Mental Checklist)
Before committing any PHP file:
- [ ] No syntax errors (`php -l filename.php`)
- [ ] No hardcoded credentials or API keys
- [ ] No direct `$_GET`/`$_POST` values in SQL
- [ ] All `echo` output is `htmlspecialchars()`-wrapped
- [ ] All AJAX responses start with `ob_clean(); header('Content-Type: application/json');`
- [ ] No `display_errors = On` in production config
- [ ] No `die()` calls that output HTML in AJAX handlers
- [ ] All uploaded files validated by MIME type (not extension only)
- [ ] No `SELECT *` in performance-critical paths
- [ ] All monetary values use DECIMAL arithmetic (not float)

Before committing any JavaScript file:
- [ ] No `var` declarations
- [ ] No `document.write()`
- [ ] No `innerHTML` with user data (use `textContent` or sanitize)
- [ ] No jQuery dependencies
- [ ] All fetch() calls have .catch() or try/catch
- [ ] All event listeners use event delegation
- [ ] No `console.log()` in production paths (use conditional logging)

Before committing any CSS file:
- [ ] No Bootstrap class references
- [ ] No hardcoded hex colours in component CSS (use var() tokens)
- [ ] No `!important` outside utility/accessibility context
- [ ] All layout uses `transform` not positional animations
- [ ] `prefers-reduced-motion` respected
- [ ] No z-index > 9999

---

## 12. ANTI-TEMPLATE RULES

```
The following patterns indicate template-thinking. Reject immediately.

PHP Anti-Patterns:
  × Copying code blocks between files without extracting to functions
  × Using include() for shared logic instead of require_once() functions.php
  × Mixing PHP logic and HTML output in the same block (no separation)
  × Using heredoc for HTML (use proper PHP/HTML alternation)
  × Storing session data arrays as serialized PHP (use JSON)
  × Using die() with HTML content for errors

JS Anti-Patterns:
  × Attaching click handlers in PHP-generated onclick="..." attributes
  × Rebuilding entire DOM sections instead of diffing/updating
  × Loading all JS at page top (blocking render)
  × Having business logic in HTML-attribute callbacks
  × Using window.location.reload() for cart updates

CSS Anti-Patterns:
  × One class per visual property (.red, .bold, .mt20)
  × Deep nesting (.nav .nav-list .nav-item .nav-link span i) > 3 levels
  × Pixel breakpoints that don't match the established breakpoint system
  × Media queries inside component files (centralize in responsive section)

Architecture Anti-Patterns:
  × One God PHP file with 5000+ lines handling 20 different features
  × Logic in layout files (shop_layout.php is for layout only)
  × Direct DB calls in layout/template files (load data in page file, pass to layout)
  × Magic numbers without named constants
  × Feature flags hardcoded as if (true) { ... }
```

---

## 13. PRODUCTION READY RULES

### 13.1 Deployment Checklist
```
PHP:
  [ ] display_errors = Off
  [ ] error_reporting = E_ALL (logs only)
  [ ] PHP version ≥ 8.1
  [ ] PDO extension enabled
  [ ] mbstring extension enabled
  [ ] fileinfo extension enabled
  [ ] session.cookie_httponly = 1
  [ ] session.cookie_secure = 1 (if HTTPS)

MySQL:
  [ ] All tables created with correct charset (utf8mb4)
  [ ] All indexes created (check EXPLAIN on hot queries)
  [ ] Regular backups scheduled
  [ ] Unique constraints in place

Server:
  [ ] HTTPS enforced (HTTP → HTTPS redirect)
  [ ] Security headers set:
        X-Content-Type-Options: nosniff
        X-Frame-Options: SAMEORIGIN
        X-XSS-Protection: 1; mode=block
        Referrer-Policy: strict-origin-when-cross-origin
  [ ] File permissions: 644 for files, 755 for directories
  [ ] .htaccess protects sensitive paths
  [ ] /logs/ directory not web-accessible
  [ ] /includes/ directory not web-accessible

Application:
  [ ] Default admin password changed
  [ ] All test/debug code removed
  [ ] All TODO comments resolved or logged
  [ ] All routes tested (200/302 as expected)
  [ ] Cart flow tested end-to-end
  [ ] Order placement tested
  [ ] Email notifications tested (if configured)
```

### 13.2 .htaccess Security
```apache
# Protect sensitive directories
<Directory /includes>
  Order deny,allow
  Deny from all
</Directory>

<Directory /logs>
  Order deny,allow
  Deny from all
</Directory>

# Prevent PHP execution in uploads
<Directory /assets/uploads>
  php_flag engine off
  Options -ExecCGI
  AddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi
</Directory>

# Security headers
<IfModule mod_headers.c>
  Header always set X-Content-Type-Options "nosniff"
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set X-XSS-Protection "1; mode=block"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>

# Force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

---

## 14. SCALABILITY ARCHITECTURE

### 14.1 Horizontal Scaling Path
```
Current (Phase 1 — Single Server):
  PHP-FPM + Nginx + MySQL on one server
  Sessions: file-based
  Cache: none
  Assets: local filesystem

Phase 2 — Vertical Scale:
  MySQL: InnoDB + query cache enabled
  PHP: OPcache enabled
  Sessions: file-based (fast enough up to 1K concurrent)
  Static assets: separate Nginx location block with long cache headers

Phase 3 — Horizontal Scale:
  Load balancer (Nginx) → multiple PHP-FPM instances
  Sessions: Redis (session.save_handler = redis)
  Cache: Redis for DB query results (hot paths only)
  Assets: CDN (Cloudflare / AWS CloudFront)
  DB: MySQL with read replicas for reporting queries

Phase 4 — Enterprise:
  DB: PlanetScale / Aurora MySQL compatible
  Cache: Redis Cluster
  Queue: Background jobs via Redis Queue (email, analytics)
  Search: Elasticsearch for product search
  Files: S3/R2 for media storage
```

### 14.2 Multi-Tenant Performance Rules
```sql
-- Every shop's data is isolated by shop_id.
-- Cross-shop queries are architecturally impossible (shop_id always from session).
-- Index on (shop_id, ...) ensures each shop's queries never scan other shops' data.

-- Tenant data isolation check:
EXPLAIN SELECT * FROM products WHERE shop_id=1 AND status='active';
-- Must use index, never full table scan on production table with 100K+ rows.
```

---

## 15. FINAL AI GENERATION CONSTRAINTS

When generating any code for Stockora, the AI MUST:

1. **Read the relevant Part document** before generating:
   - UI/HTML/CSS → Part 1 (UI/UX)
   - Builder features → Part 2 (Builder)
   - Ecommerce features → Part 3 (Ecommerce)
   - PHP/DB/Security → Part 4 (Architecture — this file)

2. **Never generate code that violates**:
   - Bootstrap in storefront
   - Hardcoded hex colours in component CSS
   - `$_POST['shop_id']` for authentication
   - `SELECT *` queries
   - SQL concatenation (always use prepared statements)
   - `display_errors = On` in config
   - `window.myVar` global pollution
   - `var` declarations in JavaScript

3. **Always generate code that includes**:
   - `ob_clean()` before JSON headers
   - `htmlspecialchars()` on all echoed user data
   - `try/catch` around DB operations
   - Semantic HTML with ARIA attributes on interactive elements
   - `loading="lazy"` on below-fold images
   - `:focus-visible` CSS on all interactive elements
   - Mobile-first CSS

4. **Every feature must have**:
   - Validation (client + server)
   - Error state (empty state, failed state)
   - Loading state (spinner or skeleton)
   - Success feedback (toast or inline)

5. **Theme engine contract**:
   - New themes: add to `$themeMap` only
   - All CSS references `var(--token)` never hardcoded colour
   - `is_light` flag controls text colour inversions

6. **PHP syntax check required**:
   - `php -l filename.php` must pass before commit
   - HTTP 200/302 response test after every change

---

*End of Part 4 — Enterprise Architecture*
*Word count: ~7,200 words*
