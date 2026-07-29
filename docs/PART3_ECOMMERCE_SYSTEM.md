# PART 3 — COMPLETE ECOMMERCE SYSTEM
## Home Page · Product · Category · Cart · Checkout · Customer Dashboard · SEO · Analytics · Multi-Currency

> **Scope:** This document defines every ecommerce feature, page specification, data model, business logic, and UI rule for the Stockora storefront. It covers the complete customer journey from landing to post-purchase. Every AI code generation session building ecommerce features MUST read and follow this document in full.

---

## 0. ECOMMERCE PRIME DIRECTIVES

1. **Data integrity over speed** — All cart/order operations are server-validated. Client-side cart is a UI cache only. Final order total is always re-calculated server-side.
2. **No page reloads for cart** — All cart operations (add, update, remove) are AJAX. Cart state lives in `sessionStorage` + server-side session.
3. **Stock validation is dual-layer** — Client checks `data-stock` attribute before AJAX. Server re-validates stock on order placement.
4. **Zero-configuration multi-currency** — Currency is a display-only transformation (multiply by rate). All DB values stored in base currency.
5. **SEO is built-in, not bolted-on** — Every product, category, and custom page has structured data (JSON-LD), canonical URL, and OG tags generated from PHP.
6. **Analytics are passive** — View tracking, cart events, and conversion events are fire-and-forget AJAX pings that never block the UI.
7. **All monetary values** — Stored as DECIMAL(10,2) in base currency. Display currency is always formatted with `store_currency` token.

---

## 1. HOME PAGE

### 1.1 Home Page Anatomy
```
├── Announcement Bar (optional)
├── Navigation (sticky)
├── Hero Section (6 variants — see Part 1)
├── Category Showcase (4–8 tiles)
├── Featured Products (8–16 cards)
├── Flash Deal Section (optional, with countdown)
├── Social Proof Row (stats: customers, orders, rating)
├── Testimonials / Reviews Carousel
├── Newsletter Signup
├── Brand Logos (optional)
└── Footer
```

### 1.2 Home Page Data Loading
```php
/* Home page PHP data queries */

// 1. Featured products (first 12 active, stock > 0)
$featured = $db->prepare("
  SELECT p.id, p.name, p.retail_price, p.compare_price, p.stock_quantity,
         p.image, p.description, p.is_featured, p.rating_avg, p.rating_count,
         c.id AS cat_id, c.name AS cat_name, c.slug AS cat_slug
  FROM products p
  LEFT JOIN categories c ON c.id = p.category_id
  WHERE p.shop_id=? AND p.status='active' AND p.stock_quantity > 0
  ORDER BY p.is_featured DESC, p.created_at DESC
  LIMIT 12
");

// 2. Categories with product counts
$cats = $db->prepare("
  SELECT c.id, c.name, c.slug, c.image, c.description,
         COUNT(p.id) AS product_count
  FROM categories c
  LEFT JOIN products p ON p.category_id=c.id AND p.status='active' AND p.stock_quantity>0
  WHERE c.shop_id=? AND c.is_active=1
  GROUP BY c.id
  ORDER BY c.sort_order ASC, c.name ASC
  LIMIT 8
");

// 3. Flash deal (product with sale price set)
$flashDeal = $db->prepare("
  SELECT p.*, (p.compare_price - p.retail_price) / p.compare_price * 100 AS discount_pct
  FROM products p
  WHERE p.shop_id=? AND p.compare_price > p.retail_price AND p.status='active'
  ORDER BY discount_pct DESC
  LIMIT 1
");

// 4. Store stats for social proof
$stats = [
  'total_customers' => countQuery($db, $shopId, 'online_orders', 'DISTINCT customer_phone'),
  'total_orders'    => countQuery($db, $shopId, 'online_orders', 'id', "status != 'cancelled'"),
  'avg_rating'      => avgQuery($db, $shopId, 'product_reviews', 'rating')
];
```

### 1.3 Category Showcase CSS
```css
.categories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 1rem;
}
.cat-tile {
  position: relative;
  border-radius: var(--radius);
  overflow: hidden;
  aspect-ratio: 1/1;
  cursor: pointer;
  transition: transform .22s var(--ease-out), box-shadow .22s;
}
.cat-tile:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow);
}
.cat-tile__image {
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform .4s var(--ease-out);
}
.cat-tile:hover .cat-tile__image { transform: scale(1.06); }
.cat-tile__overlay {
  position: absolute; inset: 0;
  background: linear-gradient(to top, rgba(0,0,0,.72) 0%, transparent 60%);
  display: flex; align-items: flex-end;
  padding: 1rem;
}
.cat-tile__name {
  color: #fff;
  font-weight: 700;
  font-size: .95rem;
}
.cat-tile__count {
  font-size: .72rem;
  color: rgba(255,255,255,.65);
  margin-top: .1rem;
}
```

---

## 2. PRODUCT PAGE

### 2.1 URL Structure
```
/store.php?s={slug}&product={product-id}
OR (with URL rewriting):
/{slug}/product/{product-slug}
```

### 2.2 Product Data Object
```php
$product = [
  'id'             => INT,
  'name'           => STRING,
  'description'    => TEXT (HTML-safe),
  'short_desc'     => TEXT,
  'retail_price'   => DECIMAL(10,2),
  'compare_price'  => DECIMAL(10,2) | NULL,
  'cost_price'     => DECIMAL(10,2) | NULL,
  'sku'            => STRING,
  'barcode'        => STRING,
  'stock_quantity' => INT,
  'weight'         => DECIMAL(8,2),
  'unit'           => STRING,
  'image'          => STRING (filename),
  'images'         => JSON array of filenames,
  'category_id'    => INT,
  'brand'          => STRING,
  'tags'           => JSON array,
  'attributes'     => JSON (colour, size, material, etc.),
  'is_featured'    => TINYINT,
  'status'         => ENUM(active, inactive, draft),
  'seo_title'      => STRING,
  'seo_desc'       => TEXT,
  'rating_avg'     => DECIMAL(3,2),
  'rating_count'   => INT,
  'views'          => INT,
  'created_at'     => DATETIME,
];
```

### 2.3 Product Page Sections
```
1. Breadcrumb:    Home > Category > Product Name
2. Image Gallery: Main + thumbnails + zoom
3. Product Info:
   - Name (H1)
   - SKU / Brand
   - Rating row (stars + count + anchor to reviews)
   - Price block:
       * If compare_price exists: show crossed-out compare + current + "%X OFF" badge
       * If no compare_price: show retail_price only
   - Short description
   - Attributes (colour, size as selectors if variants exist)
   - Quantity stepper:
       * Min: 1, Max: stock_quantity
       * Live updates "X left in stock" below stepper
   - CTA group:
       * [Add to Cart] — primary
       * [♥ Wishlist] — secondary
       * [⇆ Compare] — ghost
   - Trust row:
       * Secure Payment · Free Returns · Fast Delivery
   - Delivery estimate (calculate from settings)
4. Product Tabs:
   - Description (full HTML content)
   - Specifications (key-value table from attributes)
   - Reviews (list + write review form)
   - Shipping & Returns (from store settings)
5. Related Products (4 from same category)
6. Recently Viewed (from localStorage, up to 8)
```

### 2.4 Add to Cart Logic
```javascript
async function addToCart(productId, qty = 1) {
  const btn = document.getElementById('btn-atc');
  const stock = parseInt(document.querySelector(`[data-product-id="${productId}"]`).dataset.stock);
  const currentQty = cart.items.find(i => i.id === productId)?.qty || 0;

  // Client-side stock check
  if (currentQty + qty > stock) {
    showToast(`Only ${stock} items in stock`, 'warning');
    return;
  }

  setLoading(btn, true);

  // Update cart state
  const item = cart.items.find(i => i.id === productId);
  if (item) { item.qty += qty; }
  else {
    cart.items.push({
      id: productId,
      name: document.getElementById('product-name').textContent,
      price: parseFloat(document.getElementById('product-price').dataset.price),
      qty: qty,
      image: document.getElementById('product-main-image').src,
      stock: stock
    });
  }

  saveCart();
  updateCartUI();
  animateToCart(btn);    // product image flies to cart icon
  openCartPanel();
  setLoading(btn, false);
  showToast('Added to cart!', 'success');
}
```

---

## 3. CATEGORY / COLLECTION PAGE

### 3.1 URL Structure
```
/store.php?s={slug}&cat={category-id}
OR:
/{slug}/category/{cat-slug}
```

### 3.2 Filter System
```php
// Filter parameters
$filters = [
  'cat'     => safeInt($_GET['cat'] ?? 0),
  'min'     => safeFloat($_GET['min'] ?? 0),
  'max'     => safeFloat($_GET['max'] ?? 999999),
  'sort'    => sanitize($_GET['sort'] ?? 'popular'),
  'brand'   => sanitize($_GET['brand'] ?? ''),
  'rating'  => safeInt($_GET['rating'] ?? 0),
  'in_stock'=> !empty($_GET['in_stock']),
  'on_sale' => !empty($_GET['on_sale']),
  'page'    => max(1, safeInt($_GET['page'] ?? 1)),
  'per'     => min(48, max(12, safeInt($_GET['per'] ?? 24))),
];

// Dynamic query builder
$where = ['p.shop_id = ?', 'p.status = "active"'];
$params = [$shopId];

if ($filters['cat'])    { $where[] = 'p.category_id = ?'; $params[] = $filters['cat']; }
if ($filters['min'])    { $where[] = 'p.retail_price >= ?'; $params[] = $filters['min']; }
if ($filters['max'] < 999999) { $where[] = 'p.retail_price <= ?'; $params[] = $filters['max']; }
if ($filters['in_stock']) { $where[] = 'p.stock_quantity > 0'; }
if ($filters['on_sale'])  { $where[] = 'p.compare_price > p.retail_price'; }
if ($filters['rating'])   { $where[] = 'p.rating_avg >= ?'; $params[] = $filters['rating']; }
if ($filters['brand'])    { $where[] = 'p.brand = ?'; $params[] = $filters['brand']; }

$sortMap = [
  'popular'   => 'p.views DESC, p.rating_avg DESC',
  'newest'    => 'p.created_at DESC',
  'price_asc' => 'p.retail_price ASC',
  'price_desc'=> 'p.retail_price DESC',
  'rating'    => 'p.rating_avg DESC',
  'name'      => 'p.name ASC',
];
$orderBy = $sortMap[$filters['sort']] ?? $sortMap['popular'];
```

### 3.3 Pagination
```php
$totalRows = countWithFilters($db, $where, $params);
$totalPages = ceil($totalRows / $filters['per']);
$offset = ($filters['page'] - 1) * $filters['per'];

// URL-preserving pagination links
function paginationLink($page, $currentFilters) {
    $params = array_merge($currentFilters, ['page' => $page]);
    return '?' . http_build_query($params);
}
```

### 3.4 Filter Sidebar UI
```
Price Range:
  ├── Rs [___] to Rs [___]  (text inputs + dual-range slider)
  └── Price range histogram (optional)

Ratings:
  [★★★★★ 5] [★★★★☆ 4+] [★★★☆☆ 3+]

Availability:
  [☑] In Stock Only
  [☑] On Sale Only

Brands (if present):
  Checkbox list (max 8, "Show all +" expander)

Sort (mobile, replaces sidebar):
  [Newest] [Price: Low] [Price: High] [Ratings] [Popular]
```

---

## 4. SEARCH SYSTEM

### 4.1 Search Architecture
```
Search types:
  1. Predictive search   — AJAX, shows results dropdown as user types
  2. Full search page    — /store.php?s={slug}&search={query}
  3. Voice search        — Web Speech API (optional, webkit only)

AJAX endpoint:
  POST /store.php?s={slug}&action=search
  body: { q: string, limit: 10 }
  returns: { products: [...], categories: [...], total: int }
```

### 4.2 Search Query
```sql
-- Full-text search across name, description, tags, SKU, brand
SELECT p.id, p.name, p.retail_price, p.image, p.stock_quantity,
       c.name AS cat_name, p.rating_avg
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
WHERE p.shop_id = ?
  AND p.status = 'active'
  AND (
    p.name LIKE ? OR
    p.description LIKE ? OR
    p.sku LIKE ? OR
    p.brand LIKE ? OR
    p.tags LIKE ?
  )
ORDER BY
  CASE WHEN p.name LIKE ? THEN 0 ELSE 1 END,  -- Exact name match first
  p.is_featured DESC,
  p.views DESC
LIMIT ?
```

### 4.3 Search Analytics
```sql
-- Track all searches (for popular search suggestions)
INSERT INTO search_logs (shop_id, query, results_count, ip_hash, created_at)
VALUES (?, ?, ?, SHA2(?, 256), NOW());
```

---

## 5. WISHLIST SYSTEM

### 5.1 Wishlist Data Model
```
Guest wishlist: localStorage key = 'wishlist_{slug}'
Logged-in wishlist: settings table, key = 'customer_wishlist_{customerId}'

Format: JSON array of product IDs
['123', '456', '789']
```

### 5.2 Wishlist Operations
```javascript
const Wishlist = {
  key: `wishlist_${STORE_SLUG}`,

  getAll() { return JSON.parse(localStorage.getItem(this.key) || '[]'); },

  toggle(productId) {
    const list = this.getAll();
    const idx = list.indexOf(String(productId));
    if (idx > -1) { list.splice(idx, 1); this.onRemove(productId); }
    else           { list.push(String(productId)); this.onAdd(productId); }
    localStorage.setItem(this.key, JSON.stringify(list));
    this.updateUI();
  },

  has(productId) { return this.getAll().includes(String(productId)); },
  count()        { return this.getAll().length; },

  updateUI() {
    document.querySelectorAll('[data-wishlist-id]').forEach(btn => {
      const id = btn.dataset.wishlistId;
      const active = this.has(id);
      btn.classList.toggle('active', active);
      const icon = btn.querySelector('i');
      if (icon) icon.className = active ? 'bi bi-heart-fill' : 'bi bi-heart';
    });
    const count = this.count();
    document.querySelectorAll('.wishlist-count').forEach(el => {
      el.textContent = count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  }
};
```

### 5.3 Wishlist Page
```
/store.php?s={slug}&page=wishlist

Displays: Product grid of saved items
Empty state: "Your wishlist is empty" + "Continue Shopping" CTA
Actions per card:
  - [Move to Cart]
  - [Remove from Wishlist]
  - [Share Wishlist] (copy link with product IDs in URL)
```

---

## 6. COMPARE SYSTEM

### 6.1 Compare State
```javascript
const Compare = {
  MAX: 4,
  items: [],    // Array of {id, name, price, image, specs}

  add(product) {
    if (this.items.length >= this.MAX) {
      showToast(`Max ${this.MAX} products for comparison`, 'warning');
      return;
    }
    if (!this.items.find(i => i.id === product.id)) {
      this.items.push(product);
      this.updateBar();
    }
  },

  remove(id) {
    this.items = this.items.filter(i => i.id !== id);
    this.updateBar();
    if (this.items.length === 0) this.hideBar();
  },

  updateBar() {
    const bar = document.getElementById('compareBar');
    if (this.items.length >= 2) bar.classList.add('visible');
    else bar.classList.remove('visible');
    // Render thumbnails in bar
    document.getElementById('compareItems').innerHTML =
      this.items.map(i => `
        <div class="cmp-mini-item">
          <img src="${i.image}" alt="${i.name}">
          <button onclick="Compare.remove('${i.id}')" aria-label="Remove">×</button>
        </div>
      `).join('');
    document.getElementById('compareCnt').textContent = this.items.length;
  }
};
```

### 6.2 Compare Page Table
```
/store.php?s={slug}&page=compare&ids=1,2,3,4

Table structure:
  Row 0: Product images + names + prices + ATC buttons
  Row 1: Rating
  Row 2: Category
  Row 3: Brand
  Row 4: Stock
  Row 5+: Each attribute key (dynamic from products)

Rules:
  - Winning value in each row: highlighted with accent colour
  - Missing values: shown as "—"
  - Max 4 columns
  - Mobile: horizontal scroll
```

---

## 7. CART SYSTEM

### 7.1 Cart Data Model
```javascript
const CART = {
  items: [
    {
      id:    INT,
      name:  STRING,
      price: DECIMAL,
      qty:   INT,
      stock: INT,
      image: STRING,
      attrs: {}    // selected attributes (size, colour etc.)
    }
  ],
  coupon_code:   STRING | null,
  coupon_discount: DECIMAL | null,
  currency:      STRING,
  currency_rate: DECIMAL
};
```

### 7.2 Cart Sidebar (Slide-in Panel)
```
Width: var(--cart-w) = 400px (280px on mobile)
Position: fixed right: 0, top: 0, bottom: 0
z-index: 9000

Structure:
  ├── Header: "Shopping Cart (N items)" + [×] close
  ├── Items list (scrollable)
  │     Each item:
  │       [image] [name] [attr pills] [price/qty stepper] [×]
  │       Stock warning if qty approaching limit
  ├── Coupon row: [input] [Apply]
  ├── Order summary:
  │     Subtotal: Rs X,XXX
  │     Discount: -Rs XXX (if coupon)
  │     Delivery: Free / Rs XXX (based on setting)
  │     ─────────────────
  │     Total: Rs X,XXX
  ├── Free delivery progress bar (if configured)
  └── CTAs:
        [View Cart] [Proceed to Checkout →]
```

### 7.3 Cart Persistence
```javascript
// Save cart to sessionStorage
function saveCart() {
  sessionStorage.setItem(`cart_${STORE_SLUG}`, JSON.stringify(CART));
}

// Load cart on page load
function loadCart() {
  const saved = sessionStorage.getItem(`cart_${STORE_SLUG}`);
  if (saved) {
    try { CART = JSON.parse(saved); }
    catch (e) { CART = { items: [] }; }
  }
  validateCartStock();  // Remove out-of-stock items silently
  updateCartUI();
}

// Validate all items against current stock (after loading)
async function validateCartStock() {
  const ids = CART.items.map(i => i.id);
  if (!ids.length) return;
  const res = await fetch(`/store.php?s=${STORE_SLUG}&action=check_stock`, {
    method: 'POST',
    body: JSON.stringify({ ids }),
    headers: { 'Content-Type': 'application/json' }
  });
  const data = await res.json();
  CART.items = CART.items.filter(item => {
    const serverStock = data.stocks[item.id] ?? 0;
    if (serverStock === 0) { showToast(`"${item.name}" is out of stock and was removed`, 'warning'); return false; }
    if (item.qty > serverStock) { item.qty = serverStock; showToast(`"${item.name}" qty adjusted to ${serverStock}`, 'info'); }
    return true;
  });
  saveCart();
  updateCartUI();
}
```

---

## 8. CHECKOUT SYSTEM

### 8.1 Checkout Flow
```
Step 1: Customer Info
  ├── Full Name (required)
  ├── Phone (required, with WhatsApp option)
  ├── Email (optional)
  └── Delivery Address (required)

Step 2: Delivery Method
  ├── Home Delivery
  │     └── Delivery charge (from settings or calculated by zone)
  └── Store Pickup (if enabled)

Step 3: Payment Method
  ├── Cash on Delivery (always available)
  ├── WhatsApp Order (generates WA message, click to send)
  ├── Bank Transfer (shows bank details from settings)
  └── Online Payment (Stripe / Razorpay / JazzCash — if configured)

Step 4: Order Summary + Place Order
  ├── Full item list
  ├── Price breakdown
  ├── Coupon field (if not applied)
  └── [Place Order] button
```

### 8.2 Order Placement AJAX
```javascript
async function placeOrder() {
  const btn = document.getElementById('btn-place-order');
  setLoading(btn, true);

  const payload = {
    slug: STORE_SLUG,
    customer_name:    document.getElementById('cust-name').value.trim(),
    customer_phone:   document.getElementById('cust-phone').value.trim(),
    customer_address: document.getElementById('cust-addr').value.trim(),
    customer_note:    document.getElementById('cust-note').value.trim(),
    payment_method:   document.querySelector('[name="payment"]:checked').value,
    coupon_code:      CART.coupon_code || '',
    items: CART.items.map(i => ({ id: i.id, qty: i.qty }))
  };

  const res = await fetch(`/store.php?s=${STORE_SLUG}&action=place_order`, {
    method: 'POST',
    body: JSON.stringify(payload),
    headers: { 'Content-Type': 'application/json' }
  });
  const data = await res.json();

  if (data.success) {
    CART = { items: [] };
    saveCart();
    updateCartUI();
    showOrderConfirmation(data.order_number, data.total);
    trackConversion(data.order_number, data.total);
  } else {
    showToast(data.message || 'Order failed. Please try again.', 'error');
    setLoading(btn, false);
  }
}
```

### 8.3 Order Confirmation Page
```
Modal or page with:
  ├── ✓ Large success checkmark (animated)
  ├── "Order Placed Successfully!"
  ├── Order number: ORD-X-XXXXX
  ├── Items summary table
  ├── Total amount
  ├── Estimated delivery (if configured)
  ├── [Track Order] button
  └── [Continue Shopping] button

WhatsApp confirmation (if whatsapp number set):
  Generates pre-filled WA message with order details
  [Confirm on WhatsApp] CTA (opens wa.me link)
```

---

## 9. COUPON / DISCOUNT SYSTEM

### 9.1 Coupon Table
```sql
CREATE TABLE coupons (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT NOT NULL,
  code          VARCHAR(50) NOT NULL,
  type          ENUM('percent','fixed','free_shipping') DEFAULT 'percent',
  value         DECIMAL(10,2) NOT NULL,
  min_order     DECIMAL(10,2) DEFAULT 0,
  max_discount  DECIMAL(10,2) DEFAULT NULL,
  usage_limit   INT DEFAULT NULL,
  used_count    INT DEFAULT 0,
  valid_from    DATETIME DEFAULT NULL,
  valid_until   DATETIME DEFAULT NULL,
  applies_to    ENUM('all','categories','products') DEFAULT 'all',
  applies_ids   TEXT DEFAULT NULL,
  is_active     TINYINT DEFAULT 1,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_code (shop_id, code)
);
```

### 9.2 Coupon Validation Logic
```php
function validateCoupon($db, $shopId, $code, $cartSubtotal, $items) {
  $c = $db->prepare("
    SELECT * FROM coupons
    WHERE shop_id=? AND code=? AND is_active=1
      AND (valid_from IS NULL OR valid_from <= NOW())
      AND (valid_until IS NULL OR valid_until >= NOW())
      AND (usage_limit IS NULL OR used_count < usage_limit)
    LIMIT 1
  ");
  $c->execute([$shopId, strtoupper($code)]);
  $coupon = $c->fetch(PDO::FETCH_ASSOC);

  if (!$coupon) return ['valid'=>false, 'message'=>'Invalid or expired coupon'];
  if ($cartSubtotal < $coupon['min_order'])
    return ['valid'=>false, 'message'=>"Minimum order Rs {$coupon['min_order']} required"];

  $discount = 0;
  if ($coupon['type']==='percent')
    $discount = $cartSubtotal * ($coupon['value'] / 100);
  elseif ($coupon['type']==='fixed')
    $discount = $coupon['value'];
  elseif ($coupon['type']==='free_shipping')
    $discount = 0;  // Applied at delivery step

  if ($coupon['max_discount'] && $discount > $coupon['max_discount'])
    $discount = $coupon['max_discount'];

  return [
    'valid'    => true,
    'code'     => $coupon['code'],
    'type'     => $coupon['type'],
    'discount' => round($discount, 2),
    'message'  => "Coupon applied! You save Rs ".number_format($discount,2)
  ];
}
```

---

## 10. ORDER TRACKING

### 10.1 Tracking Page
```
/store.php?s={slug}&track={order_number}

Order status timeline:
  [●] Order Placed    — created_at timestamp
  [●] Confirmed       — when status = 'confirmed'
  [●] Processing      — when status = 'processing'
  [●] Shipped         — when status = 'shipped' (with tracking number if set)
  [●] Delivered       — when status = 'delivered'

Cancelled: red status with reason
Refunded: orange status

Also shows:
  - Order items with images and prices
  - Customer info (masked phone: 03XX-XXXXX)
  - Payment method + status
  - Delivery address
```

---

## 11. REVIEWS SYSTEM

### 11.1 Reviews Table
```sql
CREATE TABLE product_reviews (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT NOT NULL,
  product_id  INT NOT NULL,
  order_id    INT DEFAULT NULL,
  reviewer_name  VARCHAR(200) NOT NULL,
  reviewer_email VARCHAR(200) DEFAULT NULL,
  rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  title       VARCHAR(255),
  body        TEXT,
  images      TEXT,  -- JSON array of uploaded image filenames
  is_verified TINYINT DEFAULT 0,  -- Verified purchase
  is_approved TINYINT DEFAULT 0,
  helpful_yes INT DEFAULT 0,
  helpful_no  INT DEFAULT 0,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### 11.2 Review Submission
```php
if ($_POST['action']==='submit_review') {
  ob_clean(); header('Content-Type: application/json');
  $name   = sanitize($_POST['name'] ?? '');
  $rating = safeInt($_POST['rating'] ?? 0);
  $title  = sanitize($_POST['title'] ?? '');
  $body   = sanitize($_POST['body'] ?? '');
  $pid    = safeInt($_POST['product_id'] ?? 0);

  if (!$name || !$rating || !$pid) {
    echo json_encode(['success'=>false,'message'=>'Name and rating required']);
    exit;
  }

  $db->prepare("INSERT INTO product_reviews
    (shop_id,product_id,reviewer_name,rating,title,body,is_approved,created_at)
    VALUES (?,?,?,?,?,?,?,NOW())")
    ->execute([$shopId,$pid,$name,$rating,$title,$body,
               $settings['review_auto_approve']??0]);

  // Update product average rating
  $avg = $db->prepare("SELECT AVG(rating), COUNT(*) FROM product_reviews
                       WHERE product_id=? AND is_approved=1");
  $avg->execute([$pid]);
  [$newAvg, $newCount] = $avg->fetch(PDO::FETCH_NUM);
  $db->prepare("UPDATE products SET rating_avg=?, rating_count=? WHERE id=?")
     ->execute([$newAvg, $newCount, $pid]);

  echo json_encode(['success'=>true,'message'=>'Review submitted!']);
  exit;
}
```

---

## 12. SEO SYSTEM

### 12.1 SEO Meta Generation
```php
/* Every page type generates its own SEO block */
function generateSEO($type, $data, $settings) {
  $title    = '';
  $desc     = '';
  $og_image = '';
  $canonical = '';
  $schema   = '';

  switch ($type) {
    case 'home':
      $title = ($settings['seo_home_title'] ?: $data['store_name'].' — Online Store');
      $desc  = ($settings['seo_home_desc'] ?: $data['store_tagline']);
      $og_image = $data['logo'] ?? '';
      $schema = json_encode([
        '@context'=>'https://schema.org',
        '@type'=>'WebSite',
        'name'=>$data['store_name'],
        'url'=>$data['store_url'],
        'potentialAction'=>[
          '@type'=>'SearchAction',
          'target'=>$data['store_url'].'&search={search_term_string}',
          'query-input'=>'required name=search_term_string'
        ]
      ]);
      break;

    case 'product':
      $p = $data['product'];
      $title = ($p['seo_title'] ?: $p['name'].' — '.$data['store_name']);
      $desc  = ($p['seo_desc']  ?: strip_tags(substr($p['description'],0,155)));
      $og_image = $p['image'] ? '/assets/uploads/'.$p['image'] : '';
      $schema = json_encode([
        '@context'=>'https://schema.org',
        '@type'=>'Product',
        'name'=>$p['name'],
        'description'=>strip_tags($p['description']),
        'image'=>$og_image,
        'sku'=>$p['sku'],
        'brand'=>['@type'=>'Brand','name'=>$p['brand']??$data['store_name']],
        'offers'=>[
          '@type'=>'Offer',
          'price'=>$p['retail_price'],
          'priceCurrency'=>'PKR',
          'availability'=>$p['stock_quantity']>0?'https://schema.org/InStock':'https://schema.org/OutOfStock'
        ],
        'aggregateRating'=>$p['rating_count']>0?[
          '@type'=>'AggregateRating',
          'ratingValue'=>$p['rating_avg'],
          'reviewCount'=>$p['rating_count']
        ]:null
      ]);
      break;

    case 'category':
      $cat = $data['category'];
      $title = $cat['name'].' — '.$data['store_name'];
      $desc  = $cat['description'] ?: $cat['name'].' products at '.$data['store_name'];
      break;
  }

  return compact('title','desc','og_image','canonical','schema');
}
```

### 12.2 SEO Settings (stored in settings table)
```
seo_home_title      — Custom homepage title
seo_home_desc       — Custom homepage meta description
seo_robots          — robots meta (index,follow | noindex | nofollow)
seo_sitemap_enabled — Auto-generate sitemap.xml
seo_og_image        — Default OG image for all pages
seo_canonical_base  — Base URL for canonical tags
seo_schema_org      — Enable/disable JSON-LD schema
```

---

## 13. ANALYTICS SYSTEM

### 13.1 Analytics Tracking
```php
// Track page view (fire-and-forget AJAX on every page load)
// Frontend JS:
navigator.sendBeacon('/store.php?s='+STORE_SLUG+'&action=track', JSON.stringify({
  type:    'view',
  page:    window.location.href,
  ref:     document.referrer,
  product: PRODUCT_ID || null,
  cat:     CAT_ID || null,
  ts:      Date.now()
}));
```

### 13.2 Analytics Table
```sql
CREATE TABLE store_analytics (
  id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  shop_id    INT NOT NULL,
  event_type ENUM('view','search','add_cart','wishlist','checkout_start','order') NOT NULL,
  product_id INT DEFAULT NULL,
  cat_id     INT DEFAULT NULL,
  order_id   INT DEFAULT NULL,
  search_q   VARCHAR(255) DEFAULT NULL,
  ref_url    VARCHAR(500) DEFAULT NULL,
  device     ENUM('desktop','tablet','mobile') DEFAULT 'desktop',
  country    VARCHAR(2) DEFAULT NULL,
  session_id VARCHAR(64) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_shop_type (shop_id, event_type, created_at),
  INDEX idx_product (product_id),
  INDEX idx_created (created_at)
);
```

### 13.3 Analytics Dashboard Data
```
Revenue Report:
  - Today vs Yesterday
  - This Week vs Last Week
  - This Month vs Last Month
  - Revenue chart (7/30/90 days)

Order Report:
  - Total orders by status
  - Average order value
  - Orders by payment method
  - Pending fulfilment queue

Product Report:
  - Top 10 products by revenue
  - Top 10 by views
  - Out-of-stock alerts
  - Slow-moving inventory

Customer Report:
  - New customers per period
  - Repeat customers
  - Customer city/location distribution

Traffic Report:
  - Page views
  - Bounce rate proxy (single-page sessions)
  - Top referrers
  - Device breakdown
  - Popular search terms
```

### 13.4 Third-Party Analytics Integration
```php
// Google Tag Manager (from settings)
if (!empty($settings['gtm_id'])) {
    $gtm = htmlspecialchars($settings['gtm_id']);
    echo "<!-- GTM Head -->\n<script>(function(w,d,s,l,i){...})(window,document,'script','dataLayer','{$gtm}');</script>";
}

// Meta Pixel (from settings)
if (!empty($settings['meta_pixel_id'])) {
    $pixel = htmlspecialchars($settings['meta_pixel_id']);
    echo "<!-- Meta Pixel -->\n<script>!function(f,b,e,v,n,t,s)...fbq('init','{$pixel}');fbq('track','PageView');</script>";
}

// Google Analytics 4
if (!empty($settings['ga4_id'])) {
    $ga4 = htmlspecialchars($settings['ga4_id']);
    echo "<script async src='https://www.googletagmanager.com/gtag/js?id={$ga4}'></script>";
    echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$ga4}');</script>";
}
```

---

## 14. MULTI-CURRENCY SYSTEM

### 14.1 Currency Configuration
```php
// settings table keys:
// store_currency         — Base display symbol (Rs, $, £, €, ₹)
// store_currency_code    — ISO code (PKR, USD, GBP, EUR, INR)
// store_currencies       — JSON array of enabled currencies
// store_currency_rates   — JSON object of rates relative to base

$currencies = json_decode($settings['store_currencies'] ?? '[]', true);
$rates      = json_decode($settings['store_currency_rates'] ?? '{}', true);

// Example rates (PKR base):
// { "USD": 0.0036, "GBP": 0.0028, "AED": 0.013 }
```

### 14.2 Currency Display
```javascript
// Currency switcher in nav
let ACTIVE_CURRENCY = localStorage.getItem('currency_'+STORE_SLUG) || BASE_CURRENCY;
let ACTIVE_RATE = 1;

function setCurrency(code, rate, symbol) {
  ACTIVE_CURRENCY = code;
  ACTIVE_RATE = parseFloat(rate);
  ACTIVE_SYMBOL = symbol;
  localStorage.setItem('currency_'+STORE_SLUG, code);
  // Refresh all price displays
  document.querySelectorAll('[data-price]').forEach(el => {
    const basePrice = parseFloat(el.dataset.price);
    el.textContent = ACTIVE_SYMBOL + ' ' + (basePrice * ACTIVE_RATE).toFixed(2);
  });
}
```

---

## 15. MULTI-LANGUAGE SYSTEM

### 15.1 Language Architecture
```
Languages are stored as JSON translation files:
  /lang/en.json   — English (default)
  /lang/ur.json   — Urdu
  /lang/ar.json   — Arabic
  /lang/hi.json   — Hindi
  /lang/fr.json   — French

Translation key format:
  { "add_to_cart": "Add to Cart",
    "out_of_stock": "Out of Stock",
    "search_placeholder": "Search products...",
    ... }

RTL support:
  Arabic/Urdu: <html dir="rtl" lang="ar">
  RTL CSS file: /assets/css/rtl.css (mirrors all left/right properties)
```

### 15.2 PHP Translation
```php
function t($key, $lang = null) {
  global $translations;
  return $translations[$key] ?? $key;
}

// Usage:
echo '<button>' . t('add_to_cart') . '</button>';
```

---

## 16. CUSTOMER DASHBOARD

### 16.1 Dashboard Sections
```
/store.php?s={slug}&page=dashboard

(requires customer session — email + phone verification)

├── Overview: Recent orders, points, saved addresses
├── My Orders: Full order history with status + track
├── Wishlist: Saved products grid
├── Addresses: Saved delivery addresses (CRUD)
├── Reviews: Reviews given by customer
├── Profile: Edit name, email, phone, password
└── Notifications: Order status email/WhatsApp prefs
```

### 16.2 Customer Session
```php
// Customer login (phone OTP or email magic link)
// Simpler: phone + order number verification
function verifyCustomer($db, $shopId, $phone, $orderNum) {
  $r = $db->prepare("SELECT DISTINCT customer_phone, customer_name
                     FROM online_orders
                     WHERE shop_id=? AND customer_phone=? AND order_number=?
                     LIMIT 1");
  $r->execute([$shopId, $phone, $orderNum]);
  $customer = $r->fetch(PDO::FETCH_ASSOC);
  if ($customer) {
    $_SESSION['customer_phone_'.$shopId] = $customer['customer_phone'];
    $_SESSION['customer_name_'.$shopId]  = $customer['customer_name'];
    return true;
  }
  return false;
}
```

---

## 17. INVENTORY INTEGRATION

### 17.1 Stock Sync Rules
```
Store stock is directly linked to the POS inventory:
  - Store reads from `products.stock_quantity`
  - POS sales reduce stock immediately
  - Online orders reduce stock on confirmation (not on placement)
  - Draft orders do NOT reduce stock
  - Cancelled orders restore stock

Stock reservation (on order placement):
  stock_quantity -= qty  (optimistic, immediate)
  On cancellation: stock_quantity += qty
```

### 17.2 Low Stock Alerts
```php
// In store display: show "Only X left!" when stock <= low_stock_threshold
$lowStockThreshold = (int)($settings['low_stock_threshold'] ?? 5);
if ($p['stock_quantity'] <= $lowStockThreshold && $p['stock_quantity'] > 0) {
    echo '<span class="low-stock-badge">Only '.(int)$p['stock_quantity'].' left!</span>';
}
```

---

## 18. ECOMMERCE QUALITY CHECKLIST

Before marking ecommerce complete, verify:

- [ ] Cart persists across page refreshes (sessionStorage)
- [ ] Cart validates stock on load (removes out-of-stock items)
- [ ] Add to cart animates correctly (cart icon bounce + count update)
- [ ] Checkout validates all required fields before submission
- [ ] Order number format: ORD-{initial}{YYMMDD}-{XXXXX}
- [ ] Order confirmation shows full summary + WhatsApp option
- [ ] Coupon: percent and fixed types work correctly
- [ ] Coupon: expiry, min order, usage limit enforced server-side
- [ ] Product page: quantity stepper respects max = stock_quantity
- [ ] Category page: filters and sort preserve other query params
- [ ] Search: results highlight matched term, keyboard navigable
- [ ] Wishlist: persists across page loads (localStorage)
- [ ] Compare: max 4 items enforced, floating bar shows
- [ ] Reviews: auto-approve flag works; average recalculated on submit
- [ ] SEO: JSON-LD present on product and home pages
- [ ] Analytics: page views tracked without blocking render
- [ ] GTM / Meta Pixel / GA4 codes inject correctly from settings
- [ ] Free delivery progress bar calculates correctly
- [ ] Currency switcher updates all price displays instantly
- [ ] Order tracking page works with valid order number

---

*End of Part 3 — Complete Ecommerce System*
*Word count: ~5,800 words*
