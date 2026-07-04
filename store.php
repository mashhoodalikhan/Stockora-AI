<?php
/**
 * Stockora — Public Store Page
 * URL: /store.php?s={slug}
 * Shows the shop's public-facing online store with products
 */
require_once 'includes/functions.php';
startSession();

$db   = getDB();
$slug = trim($_GET['s'] ?? '');

// ── Find shop by slug ──────────────────────────────────────
$shop     = null;
$settings = [];

if ($slug !== '') {
    // Find in settings table: store_slug = slug
    $row = $db->prepare("SELECT shop_id FROM settings WHERE setting_key='store_slug' AND setting_value=? LIMIT 1");
    $row->execute([$slug]);
    $row = $row->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $shopId = (int)$row['shop_id'];

        // Load shop info
        $shop = $db->prepare("SELECT * FROM shops WHERE id=? LIMIT 1");
        $shop->execute([$shopId]);
        $shop = $shop->fetch(PDO::FETCH_ASSOC);

        // Load all store_* settings
        $sRows = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE shop_id=? AND setting_key LIKE 'store_%'");
        $sRows->execute([$shopId]);
        foreach ($sRows->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }
    }
}

// ── If not found or not launched ──────────────────────────
$notFound   = !$shop;
$notLaunched = $shop && empty($settings['store_launched']);

// ── Load products (if store found & launched) ──────────────
$products = [];
if ($shop && !$notLaunched) {
    $shopId   = (int)$shop['id'];
    $prodRows = $db->prepare("
        SELECT p.*, c.name AS cat_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.shop_id = ? AND p.stock_quantity > 0
        ORDER BY p.name ASC
        LIMIT 60
    ");
    $prodRows->execute([$shopId]);
    $products = $prodRows->fetchAll(PDO::FETCH_ASSOC);
}

$storeName    = htmlspecialchars($settings['store_name']    ?? ($shop['name'] ?? 'Online Store'));
$storeTheme   = $settings['store_theme']   ?? 'Tech Pro';
$storeCity    = htmlspecialchars($settings['store_city']    ?? '');
$storePhone   = htmlspecialchars($settings['store_phone']   ?? '');
$storeWa      = htmlspecialchars($settings['store_whatsapp'] ?? $settings['store_phone'] ?? '');
$storeCat     = htmlspecialchars($settings['store_category'] ?? 'general');
$storeDesc    = htmlspecialchars($settings['store_description'] ?? '');
$shopLogo     = !empty($shop['logo']) ? '/assets/uploads/' . $shop['logo'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $storeName ?> — Online Store</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; }
body {
  font-family: 'Inter', system-ui, sans-serif;
  background: #0a0f1e;
  color: #e2e8f0;
  min-height: 100vh;
  margin: 0;
}

/* ── STORE HEADER ── */
.store-header {
  background: linear-gradient(135deg, #0d1b2a 0%, #1a1040 50%, #0d1b2a 100%);
  border-bottom: 1px solid rgba(99,102,241,.25);
  padding: 1rem 1.5rem;
  position: sticky; top: 0; z-index: 100;
  backdrop-filter: blur(12px);
  display: flex; align-items: center; gap: 1rem;
}
.store-logo {
  width: 44px; height: 44px; border-radius: 12px;
  background: linear-gradient(135deg, #6366f1, #8b5cf6);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.3rem; color: #fff; font-weight: 900;
  flex-shrink: 0; overflow: hidden;
}
.store-logo img { width: 100%; height: 100%; object-fit: cover; }
.store-name-h { font-size: 1.05rem; font-weight: 800; color: #fff; margin: 0; }
.store-subtitle { font-size: .7rem; color: rgba(255,255,255,.4); margin: 0; }
.store-header-right { margin-left: auto; display: flex; align-items: center; gap: .5rem; }
.live-badge {
  background: rgba(16,185,129,.15);
  color: #34d399;
  border: 1px solid rgba(16,185,129,.3);
  border-radius: 20px; padding: .2rem .65rem;
  font-size: .68rem; font-weight: 700;
  display: flex; align-items: center; gap: .3rem;
}
.live-dot-anim {
  width: 7px; height: 7px; border-radius: 50%;
  background: #34d399;
  animation: livePulse 1.5s ease-in-out infinite;
}
@keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(.8)} }

/* ── HERO ── */
.store-hero {
  background: linear-gradient(135deg, #0f172a 0%, #1e1045 60%, #0f172a 100%);
  padding: 2.5rem 1.5rem 2rem;
  text-align: center;
  border-bottom: 1px solid rgba(99,102,241,.15);
  position: relative; overflow: hidden;
}
.store-hero::before {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse 60% 50% at 50% 0%, rgba(99,102,241,.12), transparent);
  pointer-events: none;
}
.hero-title { font-size: 2rem; font-weight: 900; color: #fff; margin-bottom: .4rem; letter-spacing: -.04em; }
.hero-sub { font-size: .9rem; color: rgba(255,255,255,.5); margin-bottom: 1rem; }
.hero-pills { display: flex; gap: .5rem; justify-content: center; flex-wrap: wrap; }
.hero-pill {
  background: rgba(99,102,241,.1); border: 1px solid rgba(99,102,241,.25);
  color: #a5b4fc; border-radius: 20px; padding: .25rem .75rem;
  font-size: .72rem; font-weight: 600; display: flex; align-items: center; gap: .3rem;
}

/* ── SEARCH ── */
.store-search-wrap { padding: 1rem 1.5rem .5rem; max-width: 640px; margin: 0 auto; }
.store-search {
  background: rgba(255,255,255,.05);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 12px; color: #fff;
  padding: .65rem 1rem .65rem 2.6rem;
  width: 100%; font-size: .88rem; outline: none;
  transition: border-color .2s, background .2s;
}
.store-search::placeholder { color: rgba(255,255,255,.3); }
.store-search:focus { border-color: rgba(99,102,241,.5); background: rgba(255,255,255,.07); }
.search-icon { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,.3); font-size: .9rem; pointer-events: none; }

/* ── PRODUCTS GRID ── */
.products-section { padding: .75rem 1.25rem 2rem; max-width: 1200px; margin: 0 auto; }
.section-label { font-size: .75rem; font-weight: 700; color: rgba(255,255,255,.3); text-transform: uppercase; letter-spacing: 1px; margin-bottom: .75rem; padding: 0 .25rem; }
.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
  gap: .85rem;
}

.product-card {
  background: rgba(255,255,255,.04);
  border: 1px solid rgba(255,255,255,.07);
  border-radius: 14px; padding: .9rem .85rem 1rem;
  cursor: pointer; transition: all .2s;
  position: relative;
}
.product-card:hover {
  background: rgba(99,102,241,.08);
  border-color: rgba(99,102,241,.3);
  transform: translateY(-3px);
  box-shadow: 0 8px 28px rgba(0,0,0,.3);
}
.product-icon {
  width: 100%; aspect-ratio: 1;
  background: linear-gradient(135deg, rgba(99,102,241,.12), rgba(139,92,246,.08));
  border-radius: 10px; margin-bottom: .65rem;
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem; overflow: hidden;
}
.product-icon img { width: 100%; height: 100%; object-fit: cover; border-radius: 10px; }
.product-name { font-size: .82rem; font-weight: 700; color: rgba(255,255,255,.9); margin-bottom: .25rem; line-height: 1.3; }
.product-price { font-size: 1rem; font-weight: 800; color: #6ee7b7; }
.product-price small { font-size: .68rem; color: rgba(255,255,255,.3); font-weight: 400; margin-left: 2px; }
.product-cat { font-size: .65rem; color: rgba(255,255,255,.3); margin-top: .2rem; }
.add-btn {
  position: absolute; bottom: .7rem; right: .7rem;
  width: 28px; height: 28px; border-radius: 8px;
  background: rgba(99,102,241,.8); border: none; color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: .85rem; cursor: pointer; transition: all .18s;
  opacity: 0;
}
.product-card:hover .add-btn { opacity: 1; }
.add-btn:hover { background: #6366f1; transform: scale(1.1); }

/* ── CART ── */
.cart-fab {
  position: fixed; bottom: 1.5rem; right: 1.5rem;
  background: linear-gradient(135deg, #6366f1, #8b5cf6);
  color: #fff; border: none; border-radius: 50px;
  padding: .75rem 1.4rem; font-size: .88rem; font-weight: 700;
  display: flex; align-items: center; gap: .5rem;
  box-shadow: 0 6px 24px rgba(99,102,241,.45);
  cursor: pointer; transition: all .2s;
  z-index: 99; opacity: 0; pointer-events: none;
  transform: translateY(10px);
}
.cart-fab.show { opacity: 1; pointer-events: auto; transform: translateY(0); }
.cart-fab:hover { transform: translateY(-2px); box-shadow: 0 10px 32px rgba(99,102,241,.55); }
.cart-count {
  background: #ef4444; color: #fff;
  width: 20px; height: 20px; border-radius: 50%;
  font-size: .65rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
}

/* ── WHATSAPP ORDER ── */
.wa-btn {
  background: linear-gradient(135deg, #22c55e, #16a34a);
  color: #fff; border: none; border-radius: 12px;
  padding: .75rem 1.5rem; font-size: .88rem; font-weight: 700;
  display: flex; align-items: center; gap: .5rem;
  cursor: pointer; width: 100%; justify-content: center;
  transition: all .2s;
}
.wa-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(34,197,94,.35); }

/* ── MODAL ── */
.order-modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,.75); backdrop-filter: blur(8px);
  z-index: 999; display: flex; align-items: flex-end; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .25s;
}
.order-modal-overlay.show { opacity: 1; pointer-events: auto; }
.order-modal {
  background: linear-gradient(180deg, #1a1040, #0f172a);
  border: 1px solid rgba(99,102,241,.25);
  border-radius: 20px 20px 0 0;
  padding: 1.5rem; width: 100%; max-width: 540px;
  max-height: 80vh; overflow-y: auto;
  transform: translateY(40px); transition: transform .3s;
}
.order-modal-overlay.show .order-modal { transform: translateY(0); }
.modal-handle { width: 40px; height: 4px; background: rgba(255,255,255,.15); border-radius: 2px; margin: 0 auto 1.2rem; }
.cart-item {
  display: flex; align-items: center; gap: .75rem;
  padding: .65rem 0; border-bottom: 1px solid rgba(255,255,255,.06);
}
.cart-item-name { flex: 1; font-size: .84rem; font-weight: 600; color: rgba(255,255,255,.88); }
.cart-item-price { font-size: .88rem; font-weight: 800; color: #6ee7b7; }
.qty-ctrl { display: flex; align-items: center; gap: .4rem; }
.qty-btn { width: 26px; height: 26px; border-radius: 7px; border: 1px solid rgba(255,255,255,.15); background: rgba(255,255,255,.07); color: #fff; font-size: .85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: 700; }
.qty-btn:hover { background: rgba(99,102,241,.3); }
.qty-val { font-size: .82rem; font-weight: 700; min-width: 18px; text-align: center; }

/* ── NOT FOUND / ERROR STATE ── */
.not-found {
  min-height: 100vh;
  display: flex; align-items: center; justify-content: center;
  text-align: center; padding: 2rem;
}
.not-found-inner { max-width: 420px; }
.not-found-icon { font-size: 4rem; margin-bottom: 1rem; opacity: .3; }
.not-found h2 { font-size: 1.5rem; font-weight: 800; color: rgba(255,255,255,.8); margin-bottom: .5rem; }
.not-found p { color: rgba(255,255,255,.4); font-size: .9rem; margin-bottom: 1.5rem; }

/* ── EMPTY STATE ── */
.empty-products { text-align: center; padding: 3rem 1rem; color: rgba(255,255,255,.3); }
.empty-products i { font-size: 3rem; display: block; margin-bottom: .75rem; opacity: .2; }

@media (max-width: 576px) {
  .products-grid { grid-template-columns: repeat(2, 1fr); gap: .65rem; }
  .hero-title { font-size: 1.5rem; }
  .store-header { padding: .75rem 1rem; }
  .products-section { padding: .65rem .85rem 5rem; }
}
</style>
</head>
<body>

<?php if ($notFound): ?>
<!-- ════ STORE NOT FOUND ════ -->
<div class="not-found">
  <div class="not-found-inner">
    <div class="not-found-icon"><i class="bi bi-shop-window"></i></div>
    <h2>Store Not Found</h2>
    <p>We couldn't find a store with that URL. It may have been renamed or not yet launched.</p>
    <a href="/landing.php" class="btn btn-outline-light btn-sm rounded-pill px-4">← Back to Stockora</a>
  </div>
</div>

<?php elseif ($notLaunched): ?>
<!-- ════ NOT LAUNCHED YET ════ -->
<div class="not-found">
  <div class="not-found-inner">
    <div class="not-found-icon"><i class="bi bi-rocket-takeoff"></i></div>
    <h2>Coming Soon</h2>
    <p><strong><?= $storeName ?></strong> is still setting up their store. Please check back soon!</p>
    <a href="/landing.php" class="btn btn-outline-light btn-sm rounded-pill px-4">← Back to Stockora</a>
  </div>
</div>

<?php else: ?>
<!-- ════ LIVE STORE ════ -->

<!-- HEADER -->
<header class="store-header">
  <div class="store-logo">
    <?php if ($shopLogo): ?>
      <img src="<?= htmlspecialchars($shopLogo) ?>" alt="Logo">
    <?php else: ?>
      <?= mb_strtoupper(mb_substr($storeName, 0, 1)) ?>
    <?php endif; ?>
  </div>
  <div>
    <div class="store-name-h"><?= $storeName ?></div>
    <div class="store-subtitle"><?= $storeCat ?: 'Online Store' ?><?= $storeCity ? ' · ' . $storeCity : '' ?></div>
  </div>
  <div class="store-header-right">
    <div class="live-badge"><div class="live-dot-anim"></div>Live</div>
    <?php if ($storePhone || $storeWa): ?>
    <a href="<?= $storeWa ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $storeWa) : 'tel:' . $storePhone ?>"
       class="btn btn-success btn-sm rounded-pill d-none d-sm-flex align-items-center gap-1 px-3"
       style="font-size:.72rem;font-weight:700;" target="_blank">
      <i class="bi bi-whatsapp"></i> Order
    </a>
    <?php endif; ?>
  </div>
</header>

<!-- HERO -->
<div class="store-hero">
  <div class="hero-title"><?= $storeName ?></div>
  <?php if ($storeDesc): ?>
  <div class="hero-sub"><?= $storeDesc ?></div>
  <?php else: ?>
  <div class="hero-sub">Browse our products and place your order</div>
  <?php endif; ?>
  <div class="hero-pills">
    <?php if ($storeCity): ?><span class="hero-pill"><i class="bi bi-geo-alt-fill"></i><?= $storeCity ?></span><?php endif; ?>
    <?php if ($storePhone): ?><span class="hero-pill"><i class="bi bi-telephone-fill"></i><?= $storePhone ?></span><?php endif; ?>
    <span class="hero-pill"><i class="bi bi-box-seam-fill"></i><?= count($products) ?> Products</span>
  </div>
</div>

<!-- SEARCH -->
<div class="store-search-wrap position-relative">
  <i class="bi bi-search search-icon"></i>
  <input type="text" class="store-search" id="storeSearch" placeholder="Search products…" oninput="filterProducts(this.value)">
</div>

<!-- PRODUCTS -->
<div class="products-section">
  <?php if (empty($products)): ?>
  <div class="empty-products">
    <i class="bi bi-box-seam"></i>
    <p>No products available yet. Check back soon!</p>
  </div>
  <?php else: ?>
  <div class="section-label"><?= count($products) ?> Products Available</div>
  <div class="products-grid" id="productsGrid">
    <?php foreach ($products as $p):
      $pName  = htmlspecialchars($p['name']);
      $pPrice = number_format((float)($p['selling_price'] ?? $p['price'] ?? 0), 0);
      $pCat   = htmlspecialchars($p['cat_name'] ?? '');
      $pId    = (int)$p['id'];
      $pImg   = !empty($p['image']) ? '/assets/uploads/' . $p['image'] : null;
      $rawPrice = (float)($p['selling_price'] ?? $p['price'] ?? 0);
    ?>
    <div class="product-card" data-name="<?= $pName ?>" onclick="addToCart(<?= $pId ?>, '<?= addslashes($pName) ?>', <?= $rawPrice ?>)">
      <div class="product-icon">
        <?php if ($pImg): ?>
          <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= $pName ?>">
        <?php else: ?>
          📦
        <?php endif; ?>
      </div>
      <div class="product-name"><?= $pName ?></div>
      <div class="product-price">Rs <?= $pPrice ?><small>/-</small></div>
      <?php if ($pCat): ?><div class="product-cat"><?= $pCat ?></div><?php endif; ?>
      <button class="add-btn" onclick="event.stopPropagation();addToCart(<?= $pId ?>, '<?= addslashes($pName) ?>', <?= $rawPrice ?>)">
        <i class="bi bi-plus"></i>
      </button>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- CART FAB -->
<button class="cart-fab" id="cartFab" onclick="openOrder()">
  <i class="bi bi-bag-fill"></i>
  <span id="cartLabel">My Cart</span>
  <span class="cart-count" id="cartCount">0</span>
</button>

<!-- ORDER MODAL -->
<div class="order-modal-overlay" id="orderModal" onclick="if(event.target===this)closeOrder()">
  <div class="order-modal">
    <div class="modal-handle"></div>
    <h6 style="font-weight:800;margin-bottom:1rem;color:#fff;"><i class="bi bi-bag-fill me-2" style="color:#6366f1;"></i>Your Order</h6>
    <div id="cartItemsList"></div>
    <div style="padding:.65rem 0;display:flex;justify-content:space-between;align-items:center;border-top:1px solid rgba(255,255,255,.1);margin-top:.5rem;">
      <span style="font-weight:700;color:rgba(255,255,255,.7);">Total</span>
      <span style="font-size:1.15rem;font-weight:900;color:#6ee7b7;" id="cartTotal">Rs 0</span>
    </div>

    <!-- Customer name + note -->
    <div style="margin-top:.85rem;">
      <input type="text" id="custName" class="store-search" placeholder="Your name (optional)" style="margin-bottom:.5rem;">
      <input type="text" id="custNote" class="store-search" placeholder="Note / address (optional)">
    </div>

    <?php if ($storeWa): ?>
    <button class="wa-btn mt-3" onclick="sendWhatsApp()">
      <i class="bi bi-whatsapp"></i> Send Order via WhatsApp
    </button>
    <?php elseif ($storePhone): ?>
    <a href="tel:<?= preg_replace('/[^0-9+]/','',$storePhone) ?>" class="wa-btn mt-3" style="text-decoration:none;">
      <i class="bi bi-telephone-fill"></i> Call to Order: <?= $storePhone ?>
    </a>
    <?php endif; ?>

    <button onclick="closeOrder()" style="width:100%;margin-top:.6rem;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.5);border-radius:10px;padding:.55rem;font-size:.82rem;cursor:pointer;">Close</button>
  </div>
</div>

<script>
// ── Cart logic ──────────────────────────────────────────
var cart   = {};
var waNum  = '<?= preg_replace('/[^0-9]/', '', $storeWa ?: $storePhone) ?>';
var shopNm = '<?= addslashes($storeName) ?>';

function addToCart(id, name, price) {
  if (!cart[id]) cart[id] = { id, name, price, qty: 0 };
  cart[id].qty++;
  updateCartUI();

  // Flash feedback
  var toast = document.createElement('div');
  toast.style.cssText = 'position:fixed;bottom:5.5rem;right:1.5rem;background:#6366f1;color:#fff;padding:.5rem 1rem;border-radius:10px;font-size:.8rem;font-weight:700;z-index:9999;opacity:0;transition:opacity .2s;pointer-events:none;';
  toast.textContent = '+ ' + name;
  document.body.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '1'; }, 10);
  setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 1200);
}

function removeFromCart(id) {
  if (cart[id]) { cart[id].qty--; if (cart[id].qty <= 0) delete cart[id]; }
  updateCartUI();
}

function updateCartUI() {
  var total = 0, count = 0;
  Object.values(cart).forEach(function(item) { total += item.price * item.qty; count += item.qty; });

  var fab = document.getElementById('cartFab');
  document.getElementById('cartCount').textContent = count;
  document.getElementById('cartLabel').textContent = count > 0 ? 'Cart (' + count + ')' : 'My Cart';
  if (count > 0) { fab.classList.add('show'); } else { fab.classList.remove('show'); }

  // Update modal list
  var list = document.getElementById('cartItemsList');
  if (!list) return;
  if (Object.keys(cart).length === 0) {
    list.innerHTML = '<p style="text-align:center;color:rgba(255,255,255,.3);font-size:.85rem;padding:.75rem 0;">Cart is empty</p>';
  } else {
    list.innerHTML = Object.values(cart).map(function(item) {
      return '<div class="cart-item">' +
        '<div class="cart-item-name">' + item.name + '</div>' +
        '<div class="qty-ctrl">' +
          '<button class="qty-btn" onclick="removeFromCart(' + item.id + ')">−</button>' +
          '<span class="qty-val">' + item.qty + '</span>' +
          '<button class="qty-btn" onclick="addToCart(' + item.id + ',\'' + item.name.replace(/'/g,"\\'") + '\',' + item.price + ')">+</button>' +
        '</div>' +
        '<div class="cart-item-price">Rs ' + (item.price * item.qty).toLocaleString() + '</div>' +
      '</div>';
    }).join('');
  }
  document.getElementById('cartTotal').textContent = 'Rs ' + total.toLocaleString();
}

function openOrder() { document.getElementById('orderModal').classList.add('show'); updateCartUI(); }
function closeOrder() { document.getElementById('orderModal').classList.remove('show'); }

function sendWhatsApp() {
  var items = Object.values(cart);
  if (!items.length) { alert('Your cart is empty!'); return; }
  var total = items.reduce(function(s,i){return s+i.price*i.qty;},0);
  var custName = document.getElementById('custName').value.trim();
  var custNote = document.getElementById('custNote').value.trim();

  var msg  = '🛍 *New Order — ' + shopNm + '*\n\n';
  items.forEach(function(i){ msg += '• ' + i.name + ' × ' + i.qty + ' — Rs ' + (i.price*i.qty).toLocaleString() + '\n'; });
  msg += '\n*Total: Rs ' + total.toLocaleString() + '*';
  if (custName) msg += '\n👤 ' + custName;
  if (custNote) msg += '\n📝 ' + custNote;

  var url = 'https://wa.me/' + waNum + '?text=' + encodeURIComponent(msg);
  window.open(url, '_blank');
}

// ── Search ──────────────────────────────────────────────
function filterProducts(q) {
  var cards = document.querySelectorAll('.product-card');
  q = q.toLowerCase().trim();
  cards.forEach(function(c) {
    var name = (c.dataset.name || '').toLowerCase();
    c.style.display = (!q || name.includes(q)) ? '' : 'none';
  });
}
</script>

<?php endif; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</body>
</html>
