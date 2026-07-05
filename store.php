<?php
/**
 * Stockora — Professional Public Store
 * URL: /store.php?s={slug}
 */
require_once 'includes/functions.php';
startSession();

$db   = getDB();
$slug = trim($_GET['s'] ?? '');

/* ════════════════════════════════════════════
   AJAX: Place Order
   POST store.php?s=slug&action=place_order
════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'place_order') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $ajaxSlug    = trim($input['slug'] ?? $slug);

    // Resolve shopId from slug
    $sRow = $db->prepare("SELECT shop_id FROM settings WHERE setting_key='store_slug' AND setting_value=? LIMIT 1");
    $sRow->execute([$ajaxSlug]);
    $sRow = $sRow->fetch(PDO::FETCH_ASSOC);
    if (!$sRow) { echo json_encode(['success'=>false,'message'=>'Store not found']); exit; }
    $shopId = (int)$sRow['shop_id'];

    $custName  = trim($input['customer_name']  ?? '');
    $custPhone = trim($input['customer_phone'] ?? '');
    $custAddr  = trim($input['customer_address']?? '');
    $custNote  = trim($input['customer_note']  ?? '');
    $payMethod = trim($input['payment_method'] ?? 'cod');
    $items     = $input['items'] ?? [];

    if (empty($items)) { echo json_encode(['success'=>false,'message'=>'Cart is empty']); exit; }

    // Calc totals
    $subtotal = 0;
    $itemsClean = [];
    foreach ($items as $it) {
        $pid   = (int)($it['id'] ?? 0);
        $qty   = max(1,(int)($it['qty']??1));
        $price = (float)($it['price']??0);
        $pRow  = $db->prepare("SELECT name,retail_price,stock_quantity FROM products WHERE id=? AND shop_id=?");
        $pRow->execute([$pid, $shopId]);
        $pRow  = $pRow->fetch(PDO::FETCH_ASSOC);
        if (!$pRow) continue;
        $lineTotal = $pRow['retail_price'] * $qty;
        $subtotal += $lineTotal;
        $itemsClean[] = [
            'id'        => $pid,
            'name'      => $pRow['name'],
            'price'     => (float)$pRow['retail_price'],
            'qty'       => $qty,
            'line_total'=> $lineTotal,
        ];
    }

    $orderNum = 'ORD-' . strtoupper($ajaxSlug[0] ?? 'S') . date('ymd') . '-' . strtoupper(substr(md5(uniqid()),0,5));
    $db->prepare("INSERT INTO online_orders
        (shop_id,order_number,customer_name,customer_phone,customer_address,customer_note,items,subtotal,total,payment_method,source,status)
        VALUES (?,?,?,?,?,?,?,?,?,'cod','store','pending')")
       ->execute([
           $shopId, $orderNum, $custName, $custPhone, $custAddr, $custNote,
           json_encode($itemsClean, JSON_UNESCAPED_UNICODE),
           $subtotal, $subtotal
       ]);

    echo json_encode(['success'=>true,'order_number'=>$orderNum,'total'=>$subtotal]);
    exit;
}

/* ════════════════════════════════════════════
   LOAD STORE DATA
════════════════════════════════════════════ */
$shop     = null;
$settings = [];
$shopId   = 0;

if ($slug !== '') {
    $sRow = $db->prepare("SELECT shop_id FROM settings WHERE setting_key='store_slug' AND setting_value=? LIMIT 1");
    $sRow->execute([$slug]);
    $sRow = $sRow->fetch(PDO::FETCH_ASSOC);
    if ($sRow) {
        $shopId = (int)$sRow['shop_id'];
        $shop   = $db->prepare("SELECT * FROM shops WHERE id=? LIMIT 1");
        $shop->execute([$shopId]);
        $shop   = $shop->fetch(PDO::FETCH_ASSOC);
        $sRows  = $db->prepare("SELECT setting_key,setting_value FROM settings WHERE shop_id=? AND setting_key LIKE 'store_%'");
        $sRows->execute([$shopId]);
        foreach ($sRows->fetchAll(PDO::FETCH_ASSOC) as $r) $settings[$r['setting_key']] = $r['setting_value'];
    }
}

$notFound    = !$shop;
$notLaunched = $shop && empty($settings['store_launched']);

/* ── Load Products & Categories ── */
$products   = [];
$categories = [];
if ($shop && !$notLaunched) {
    $prodRows = $db->prepare("
        SELECT p.id, p.name, p.retail_price, p.stock_quantity, p.image, p.description, p.unit,
               c.id AS cat_id, c.name AS cat_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.shop_id=? AND p.status='active' AND p.stock_quantity > 0
        ORDER BY c.name ASC, p.name ASC
        LIMIT 120
    ");
    $prodRows->execute([$shopId]);
    $products = $prodRows->fetchAll(PDO::FETCH_ASSOC);

    // Extract unique categories
    foreach ($products as $p) {
        if (!empty($p['cat_id']) && !isset($categories[$p['cat_id']]))
            $categories[$p['cat_id']] = $p['cat_name'];
    }
}

/* ── Store meta vars ── */
$storeName  = htmlspecialchars($settings['store_name']        ?? ($shop['name'] ?? 'Online Store'));
$storeTheme = $settings['store_theme']   ?? 'Tech Pro';
$storeCity  = htmlspecialchars($settings['store_city']        ?? '');
$storePhone = htmlspecialchars($settings['store_phone']       ?? '');
$storeWa    = htmlspecialchars($settings['store_whatsapp']    ?? $storePhone);
$storeCat   = htmlspecialchars($settings['store_category']    ?? 'General Store');
$storeDesc  = htmlspecialchars($settings['store_description'] ?? '');
$shopLogo   = !empty($shop['logo']) ? '/assets/uploads/' . $shop['logo'] : null;
$waNumRaw   = preg_replace('/[^0-9]/', '', $storeWa ?: $storePhone);

/* ── Theme palette ── */
$themes = [
    'Tech Pro'    => ['bg'=>'#060d1a','card'=>'#0d1626','accent'=>'#6366f1','accent2'=>'#8b5cf6','text'=>'#e2e8f0'],
    'Emerald'     => ['bg'=>'#071812','card'=>'#0d2318','accent'=>'#10b981','accent2'=>'#34d399','text'=>'#d1fae5'],
    'Crimson'     => ['bg'=>'#170808','card'=>'#220f0f','accent'=>'#ef4444','accent2'=>'#f87171','text'=>'#fee2e2'],
    'Ocean'       => ['bg'=>'#040e1e','card'=>'#071525','accent'=>'#0ea5e9','accent2'=>'#38bdf8','text'=>'#e0f2fe'],
    'Gold'        => ['bg'=>'#130e03','card'=>'#1c1404','accent'=>'#f59e0b','accent2'=>'#fbbf24','text'=>'#fef3c7'],
    'Rose'        => ['bg'=>'#170611','card'=>'#210b18','accent'=>'#ec4899','accent2'=>'#f472b6','text'=>'#fce7f3'],
];
$t = $themes[$storeTheme] ?? $themes['Tech Pro'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=5">
<meta name="theme-color" content="<?= $t['bg'] ?>">
<title><?= $storeName ?> — Online Store</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
/* ══════════════════════════════════════════════════════
   STOCKORA STORE — Professional Storefront v2.0
   Dynamic theme · Cart sidebar · WhatsApp + DB orders
   ══════════════════════════════════════════════════════ */
:root {
  --bg:      <?= $t['bg'] ?>;
  --card:    <?= $t['card'] ?>;
  --acc:     <?= $t['accent'] ?>;
  --acc2:    <?= $t['accent2'] ?>;
  --txt:     <?= $t['text'] ?>;
  --txt2:    rgba(255,255,255,.55);
  --txt3:    rgba(255,255,255,.25);
  --border:  rgba(255,255,255,.08);
  --border2: color-mix(in srgb, var(--acc) 30%, transparent);
  --shadow:  0 8px 32px rgba(0,0,0,.45);
  --radius:  16px;
  --radius-sm: 10px;
  --nav-h: 68px;
  --cart-w: 380px;
}

*,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }

html { scroll-behavior:smooth; }

body {
  font-family:'Inter',system-ui,sans-serif;
  background: var(--bg);
  color: var(--txt);
  min-height:100vh;
  overflow-x:hidden;
}

/* ═══════════════════ NAVBAR ═══════════════════ */
.s-nav {
  height: var(--nav-h);
  background: color-mix(in srgb, var(--card) 95%, transparent);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border);
  position: sticky; top:0; z-index:200;
  display:flex; align-items:center;
  padding:0 1.5rem; gap:1rem;
}
.s-nav-logo {
  width:40px; height:40px; border-radius:12px;
  background: linear-gradient(135deg,var(--acc),var(--acc2));
  display:flex; align-items:center; justify-content:center;
  font-size:1.1rem; font-weight:900; color:#fff;
  flex-shrink:0; overflow:hidden; text-decoration:none;
  box-shadow: 0 4px 16px color-mix(in srgb, var(--acc) 40%, transparent);
}
.s-nav-logo img { width:100%; height:100%; object-fit:cover; border-radius:12px; }
.s-nav-brand { flex:1; min-width:0; }
.s-nav-name { font-size:.95rem; font-weight:800; color:#fff; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.s-nav-sub  { font-size:.65rem; color:var(--txt2); }
.s-nav-right { display:flex; align-items:center; gap:.5rem; flex-shrink:0; }

.live-chip {
  display:flex; align-items:center; gap:.3rem;
  background: rgba(16,185,129,.12); border:1px solid rgba(16,185,129,.25);
  border-radius:20px; padding:.22rem .65rem;
  font-size:.65rem; font-weight:700; color:#34d399;
}
.live-dot { width:6px; height:6px; border-radius:50%; background:#34d399; animation:livePulse 1.4s ease-in-out infinite; }
@keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.75)} }

.nav-btn {
  height:38px; min-width:38px; border-radius:10px;
  border:1px solid var(--border);
  background:rgba(255,255,255,.04); color:var(--txt2);
  display:flex; align-items:center; justify-content:center; gap:.4rem;
  font-size:.8rem; font-weight:600; cursor:pointer;
  transition:all .18s; padding:0 .75rem; text-decoration:none;
  flex-shrink:0;
}
.nav-btn:hover { background:color-mix(in srgb,var(--acc) 15%,transparent); border-color:var(--border2); color:var(--acc); }
.nav-btn.wa { background:rgba(16,185,129,.12); border-color:rgba(16,185,129,.25); color:#34d399; }
.nav-btn.wa:hover { background:rgba(16,185,129,.22); }
.cart-btn-count {
  background:var(--acc); color:#fff;
  width:18px; height:18px; border-radius:50%;
  font-size:.58rem; font-weight:800; line-height:1;
  display:flex; align-items:center; justify-content:center;
}

/* ═══════════════════ HERO BANNER ═══════════════════ */
.s-hero {
  position:relative; overflow:hidden;
  background: linear-gradient(160deg, color-mix(in srgb,var(--acc) 18%,var(--bg)) 0%, var(--bg) 70%);
  padding: 3.5rem 2rem 2.5rem;
  text-align:center;
}
.s-hero::before {
  content:'';
  position:absolute; inset:0; pointer-events:none;
  background: radial-gradient(ellipse 70% 60% at 50% -10%, color-mix(in srgb,var(--acc) 20%,transparent), transparent 65%);
}
.s-hero::after {
  content:'';
  position:absolute; top:0; left:0; right:0; height:1px;
  background: linear-gradient(90deg,transparent 5%,var(--acc2) 50%,transparent 95%);
  opacity:.4;
}
.hero-eyebrow {
  display:inline-flex; align-items:center; gap:.4rem;
  background:color-mix(in srgb,var(--acc) 12%,transparent);
  border:1px solid color-mix(in srgb,var(--acc) 25%,transparent);
  border-radius:20px; padding:.28rem .9rem;
  font-size:.68rem; font-weight:700; color:var(--acc2);
  margin-bottom:1rem; letter-spacing:.3px;
}
.hero-title {
  font-size:clamp(1.8rem,5vw,3rem); font-weight:900;
  color:#fff; letter-spacing:-.05em; line-height:1.1;
  margin-bottom:.6rem;
}
.hero-title span { color:var(--acc); }
.hero-desc { font-size:.92rem; color:var(--txt2); max-width:520px; margin:0 auto 1.5rem; line-height:1.6; }
.hero-meta { display:flex; gap:.6rem; justify-content:center; flex-wrap:wrap; }
.hero-meta-item {
  display:flex; align-items:center; gap:.35rem;
  background:rgba(255,255,255,.05); border:1px solid var(--border);
  border-radius:20px; padding:.28rem .8rem;
  font-size:.72rem; color:var(--txt2);
}
.hero-meta-item i { color:var(--acc); }

/* ═══════════════════ STICKY SEARCH + CATEGORIES ═══════════════════ */
.s-toolbar {
  background: color-mix(in srgb,var(--bg) 92%,transparent);
  backdrop-filter:blur(12px);
  border-bottom:1px solid var(--border);
  padding:.85rem 1.25rem;
  position:sticky; top: var(--nav-h); z-index:190;
}
.s-toolbar-inner { max-width:1280px; margin:0 auto; display:flex; flex-direction:column; gap:.65rem; }

.s-search-wrap { position:relative; }
.s-search {
  width:100%; padding:.65rem 1rem .65rem 2.75rem;
  background:rgba(255,255,255,.05); border:1.5px solid var(--border);
  border-radius:12px; color:#fff; font-size:.875rem; outline:none;
  font-family:'Inter',sans-serif; transition:all .2s;
}
.s-search::placeholder { color:var(--txt3); }
.s-search:focus { border-color:var(--border2); background:rgba(255,255,255,.07); box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 12%,transparent); }
.s-search-ico { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); color:var(--txt3); font-size:.9rem; pointer-events:none; }
.s-search-clear { position:absolute; right:.75rem; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--txt2); cursor:pointer; display:none; font-size:.9rem; padding:.2rem; }

.cat-scroll { display:flex; gap:.45rem; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
.cat-scroll::-webkit-scrollbar { display:none; }
.cat-pill {
  flex-shrink:0; padding:.32rem .9rem; border-radius:20px;
  border:1.5px solid var(--border); background:rgba(255,255,255,.03);
  font-size:.75rem; font-weight:600; cursor:pointer;
  transition:all .18s; color:var(--txt2); white-space:nowrap;
}
.cat-pill:hover { border-color:var(--border2); color:var(--acc); }
.cat-pill.active { background:var(--acc); border-color:var(--acc); color:#fff; }

/* ═══════════════════ PRODUCTS GRID ═══════════════════ */
.s-main { max-width:1280px; margin:0 auto; padding:1.5rem 1.25rem 6rem; }

.s-grid-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; }
.s-grid-count { font-size:.78rem; color:var(--txt2); font-weight:600; }
.s-grid-sort { background:rgba(255,255,255,.04); border:1px solid var(--border); border-radius:8px; color:var(--txt2); font-size:.75rem; padding:.3rem .6rem; outline:none; font-family:'Inter',sans-serif; cursor:pointer; }
.s-grid-sort option { background:#1a1a2e; }

.s-grid {
  display:grid;
  grid-template-columns: repeat(auto-fill,minmax(190px,1fr));
  gap:1rem;
}

.p-card {
  background:var(--card); border:1.5px solid var(--border);
  border-radius:var(--radius); overflow:hidden;
  cursor:pointer; transition:all .22s; position:relative;
  display:flex; flex-direction:column;
}
.p-card:hover {
  border-color:var(--border2);
  transform:translateY(-4px);
  box-shadow: 0 12px 36px rgba(0,0,0,.4), 0 0 0 1px color-mix(in srgb,var(--acc) 20%,transparent);
}
.p-card-img {
  width:100%; aspect-ratio:1; overflow:hidden;
  background:linear-gradient(135deg, color-mix(in srgb,var(--acc) 8%,var(--card)), var(--card));
  display:flex; align-items:center; justify-content:center; position:relative;
}
.p-card-img img { width:100%; height:100%; object-fit:cover; transition:transform .3s; }
.p-card:hover .p-card-img img { transform:scale(1.06); }
.p-card-emoji { font-size:2.5rem; opacity:.5; }
.p-card-badge {
  position:absolute; top:.5rem; left:.5rem;
  background:var(--acc); color:#fff;
  border-radius:6px; padding:.18rem .45rem;
  font-size:.6rem; font-weight:700; letter-spacing:.3px;
}
.p-card-body { padding:.85rem .8rem 1rem; flex:1; display:flex; flex-direction:column; }
.p-card-cat { font-size:.62rem; font-weight:600; color:var(--acc2); text-transform:uppercase; letter-spacing:.5px; margin-bottom:.3rem; }
.p-card-name { font-size:.85rem; font-weight:700; color:#fff; line-height:1.35; margin-bottom:.4rem; flex:1; }
.p-card-desc { font-size:.7rem; color:var(--txt2); line-height:1.4; margin-bottom:.5rem; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.p-card-footer { display:flex; align-items:center; justify-content:space-between; margin-top:auto; }
.p-price { font-size:1.05rem; font-weight:900; color:var(--acc2); }
.p-price sub { font-size:.65rem; font-weight:500; color:var(--txt2); vertical-align:baseline; }
.p-unit { font-size:.62rem; color:var(--txt3); margin-top:.1rem; }
.p-add {
  width:34px; height:34px; border-radius:9px;
  background:var(--acc); border:none; color:#fff;
  display:flex; align-items:center; justify-content:center;
  font-size:1rem; cursor:pointer; transition:all .18s; flex-shrink:0;
  box-shadow: 0 4px 12px color-mix(in srgb,var(--acc) 35%,transparent);
}
.p-add:hover { background:var(--acc2); transform:scale(1.1); }
.p-add.added { background:rgba(16,185,129,.8); }

/* Qty control on card (when added to cart) */
.p-qty-ctrl { display:none; align-items:center; gap:.35rem; }
.p-card.in-cart .p-add { display:none; }
.p-card.in-cart .p-qty-ctrl { display:flex; }
.p-qty-btn { width:28px; height:28px; border-radius:7px; border:1px solid var(--border); background:rgba(255,255,255,.06); color:#fff; font-size:.85rem; cursor:pointer; display:flex; align-items:center; justify-content:center; font-weight:700; transition:all .15s; }
.p-qty-btn:hover { background:color-mix(in srgb,var(--acc) 25%,transparent); border-color:var(--border2); }
.p-qty-num { font-size:.82rem; font-weight:800; min-width:18px; text-align:center; color:#fff; }

/* ═══════════════════ CART SIDEBAR ═══════════════════ */
.cart-overlay {
  position:fixed; inset:0; background:rgba(0,0,0,.6);
  backdrop-filter:blur(6px); z-index:500;
  opacity:0; pointer-events:none; transition:opacity .28s;
}
.cart-overlay.open { opacity:1; pointer-events:auto; }

.cart-drawer {
  position:fixed; top:0; right:0; bottom:0;
  width:min(var(--cart-w), 100vw);
  background: linear-gradient(180deg, color-mix(in srgb,var(--card) 98%,var(--acc)) 0%, var(--card) 100%);
  border-left:1px solid var(--border);
  z-index:501; display:flex; flex-direction:column;
  transform:translateX(100%); transition:transform .32s cubic-bezier(.22,.68,0,1.2);
  box-shadow:-12px 0 48px rgba(0,0,0,.5);
}
.cart-drawer.open { transform:translateX(0); }

.cart-head {
  padding:1.2rem 1.4rem;
  border-bottom:1px solid var(--border);
  display:flex; align-items:center; gap:.75rem;
}
.cart-head-title { flex:1; font-size:1rem; font-weight:800; color:#fff; }
.cart-head-count { background:var(--acc); color:#fff; border-radius:20px; padding:.15rem .55rem; font-size:.68rem; font-weight:800; }
.cart-close { background:rgba(255,255,255,.06); border:1px solid var(--border); color:var(--txt2); width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:.95rem; transition:all .18s; flex-shrink:0; }
.cart-close:hover { background:rgba(239,68,68,.15); border-color:rgba(239,68,68,.3); color:#f87171; }

.cart-items { flex:1; overflow-y:auto; padding:1rem 1.4rem; }
.cart-items::-webkit-scrollbar { width:4px; }
.cart-items::-webkit-scrollbar-thumb { background:rgba(255,255,255,.1); border-radius:4px; }

.cart-empty { text-align:center; padding:3rem 1rem; color:var(--txt2); }
.cart-empty i { font-size:3rem; display:block; margin-bottom:.75rem; opacity:.2; }
.cart-empty p { font-size:.85rem; }

.ci { display:flex; gap:.75rem; padding:.75rem 0; border-bottom:1px solid var(--border); align-items:center; }
.ci-img { width:52px; height:52px; border-radius:10px; overflow:hidden; flex-shrink:0;
  background:color-mix(in srgb,var(--acc) 8%,var(--card)); display:flex; align-items:center; justify-content:center; }
.ci-img img { width:100%; height:100%; object-fit:cover; }
.ci-img span { font-size:1.5rem; }
.ci-info { flex:1; min-width:0; }
.ci-name { font-size:.82rem; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ci-price { font-size:.78rem; color:var(--acc2); font-weight:700; margin-top:.18rem; }
.ci-qty { display:flex; align-items:center; gap:.35rem; flex-shrink:0; }
.ci-btn { width:26px; height:26px; border-radius:7px; border:1px solid var(--border); background:rgba(255,255,255,.05); color:#fff; font-size:.82rem; cursor:pointer; display:flex; align-items:center; justify-content:center; font-weight:700; transition:all .15s; }
.ci-btn:hover { background:color-mix(in srgb,var(--acc) 22%,transparent); border-color:var(--border2); }
.ci-n { font-size:.82rem; font-weight:800; min-width:20px; text-align:center; }

.cart-foot { padding:1.2rem 1.4rem; border-top:1px solid var(--border); display:flex; flex-direction:column; gap:.75rem; }
.cart-total-row { display:flex; justify-content:space-between; align-items:center; }
.cart-total-lbl { font-size:.82rem; color:var(--txt2); font-weight:600; }
.cart-total-val { font-size:1.3rem; font-weight:900; color:#fff; }
.cart-total-val span { color:var(--acc2); }

.btn-checkout {
  width:100%; padding:.85rem; border-radius:12px;
  background:linear-gradient(135deg,var(--acc),var(--acc2));
  border:none; color:#fff; font-size:.9rem; font-weight:800;
  cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:.5rem;
  box-shadow:0 6px 20px color-mix(in srgb,var(--acc) 35%,transparent);
  font-family:'Inter',sans-serif;
}
.btn-checkout:hover { transform:translateY(-1px); box-shadow:0 10px 28px color-mix(in srgb,var(--acc) 45%,transparent); }
.btn-checkout:disabled { opacity:.5; cursor:not-allowed; transform:none; }

/* ═══════════════════ ORDER BOTTOM SHEET ═══════════════════ */
.order-overlay {
  position:fixed; inset:0; background:rgba(0,0,0,.7);
  backdrop-filter:blur(8px); z-index:600;
  display:flex; align-items:flex-end; justify-content:center;
  opacity:0; pointer-events:none; transition:opacity .25s;
}
.order-overlay.open { opacity:1; pointer-events:auto; }

.order-sheet {
  width:100%; max-width:580px;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:24px 24px 0 0;
  padding:1.5rem;
  transform:translateY(60px); transition:transform .32s cubic-bezier(.22,.68,0,1.2);
  max-height:90vh; overflow-y:auto;
}
.order-sheet::-webkit-scrollbar { width:4px; }
.order-sheet::-webkit-scrollbar-thumb { background:rgba(255,255,255,.1); border-radius:4px; }
.order-overlay.open .order-sheet { transform:translateY(0); }
.sheet-handle { width:36px; height:4px; background:rgba(255,255,255,.12); border-radius:2px; margin:0 auto 1.25rem; }
.sheet-title { font-size:1.05rem; font-weight:800; color:#fff; margin-bottom:1.25rem; display:flex; align-items:center; gap:.5rem; }
.sheet-title i { color:var(--acc); }

.form-field { margin-bottom:.85rem; }
.form-lbl { font-size:.72rem; font-weight:700; color:var(--txt2); margin-bottom:.35rem; display:block; text-transform:uppercase; letter-spacing:.4px; }
.form-inp {
  width:100%; padding:.65rem .9rem;
  background:rgba(255,255,255,.04); border:1.5px solid var(--border);
  border-radius:10px; color:#fff; font-size:.875rem;
  outline:none; font-family:'Inter',sans-serif; transition:all .18s;
}
.form-inp::placeholder { color:var(--txt3); }
.form-inp:focus { border-color:var(--border2); background:rgba(255,255,255,.06); }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; }

.pay-opts { display:flex; gap:.5rem; flex-wrap:wrap; }
.pay-opt {
  flex:1; min-width:100px;
  padding:.6rem .75rem; border-radius:10px;
  border:1.5px solid var(--border); background:rgba(255,255,255,.03);
  cursor:pointer; transition:all .18s; text-align:center;
}
.pay-opt:hover { border-color:var(--border2); }
.pay-opt.selected { border-color:var(--acc); background:color-mix(in srgb,var(--acc) 12%,transparent); }
.pay-opt i { font-size:1.2rem; display:block; margin-bottom:.2rem; }
.pay-opt span { font-size:.7rem; font-weight:700; color:var(--txt2); }
.pay-opt.selected span { color:var(--acc2); }

.order-summary-mini { background:rgba(255,255,255,.03); border:1px solid var(--border); border-radius:12px; padding:.85rem 1rem; margin-bottom:1rem; }
.osm-row { display:flex; justify-content:space-between; font-size:.78rem; color:var(--txt2); padding:.2rem 0; }
.osm-total { font-size:.95rem; font-weight:800; color:#fff; border-top:1px solid var(--border); margin-top:.4rem; padding-top:.5rem; }

.btn-wa {
  width:100%; padding:.85rem; border-radius:12px;
  background:linear-gradient(135deg,#22c55e,#16a34a);
  border:none; color:#fff; font-size:.9rem; font-weight:800;
  cursor:pointer; display:flex; align-items:center; justify-content:center; gap:.6rem;
  transition:all .2s; font-family:'Inter',sans-serif;
  box-shadow:0 6px 20px rgba(34,197,94,.3); margin-bottom:.5rem;
}
.btn-wa:hover { transform:translateY(-1px); box-shadow:0 10px 28px rgba(34,197,94,.4); }
.btn-db {
  width:100%; padding:.75rem; border-radius:12px;
  background:color-mix(in srgb,var(--acc) 15%,rgba(255,255,255,.04));
  border:1.5px solid var(--border2); color:var(--acc2);
  font-size:.82rem; font-weight:700; cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:.5rem;
  transition:all .2s; font-family:'Inter',sans-serif;
}
.btn-db:hover { background:color-mix(in srgb,var(--acc) 22%,transparent); }

/* ═══════════════════ SUCCESS STATE ═══════════════════ */
.success-screen {
  text-align:center; padding:2rem 1rem;
  display:none; flex-direction:column; align-items:center;
}
.success-screen.show { display:flex; }
.success-icon {
  width:72px; height:72px; border-radius:50%;
  background:linear-gradient(135deg,#22c55e,#4ade80);
  display:flex; align-items:center; justify-content:center;
  font-size:2rem; margin-bottom:1rem;
  box-shadow:0 8px 24px rgba(34,197,94,.35);
  animation:popIn .4s cubic-bezier(.175,.885,.32,1.275) forwards;
}
@keyframes popIn { from{transform:scale(.5);opacity:0} to{transform:scale(1);opacity:1} }
.success-title { font-size:1.2rem; font-weight:900; color:#fff; margin-bottom:.4rem; }
.success-sub { font-size:.85rem; color:var(--txt2); margin-bottom:1rem; line-height:1.5; }
.order-badge {
  background:rgba(255,255,255,.05); border:1px solid var(--border);
  border-radius:10px; padding:.6rem 1.2rem; font-size:.9rem;
  font-weight:800; color:var(--acc2); font-family:monospace;
  letter-spacing:.5px; margin-bottom:1.5rem;
}

/* ═══════════════════ TOAST ═══════════════════ */
.s-toast {
  position:fixed; bottom:1.5rem; left:50%; transform:translateX(-50%) translateY(80px);
  background:var(--card); border:1px solid var(--border2);
  border-radius:14px; padding:.6rem 1.2rem;
  display:flex; align-items:center; gap:.5rem;
  font-size:.82rem; font-weight:600; color:#fff;
  z-index:9999; transition:transform .3s cubic-bezier(.22,.68,0,1.2), opacity .3s;
  opacity:0; white-space:nowrap;
  box-shadow:0 8px 24px rgba(0,0,0,.4);
}
.s-toast.show { transform:translateX(-50%) translateY(0); opacity:1; }

/* ═══════════════════ NOT FOUND ═══════════════════ */
.nf-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; text-align:center; padding:2rem; }
.nf-box { max-width:420px; }
.nf-icon { font-size:4.5rem; opacity:.15; display:block; margin-bottom:1.25rem; }
.nf-title { font-size:1.6rem; font-weight:900; color:rgba(255,255,255,.8); margin-bottom:.5rem; }
.nf-text  { font-size:.9rem; color:var(--txt2); margin-bottom:1.5rem; line-height:1.6; }
.nf-btn {
  display:inline-flex; align-items:center; gap:.4rem;
  border:1.5px solid var(--border); border-radius:12px;
  padding:.65rem 1.5rem; color:var(--txt2); text-decoration:none;
  font-size:.85rem; font-weight:600; transition:all .2s;
}
.nf-btn:hover { border-color:var(--border2); color:var(--acc); }

/* ═══════════════════ FOOTER ═══════════════════ */
.s-footer {
  border-top:1px solid var(--border);
  text-align:center; padding:1.5rem 1rem;
  font-size:.72rem; color:var(--txt3); margin-top:2rem;
}
.s-footer a { color:var(--acc2); text-decoration:none; }

/* ═══════════════════ RESPONSIVE ═══════════════════ */
@media (max-width:640px) {
  .s-grid { grid-template-columns:repeat(2,1fr); gap:.65rem; }
  .s-hero { padding:2.5rem 1.2rem 2rem; }
  .hero-title { font-size:1.65rem; }
  .s-main { padding:1.25rem .85rem 6rem; }
  .s-nav { padding:0 1rem; }
  .live-chip span { display:none; }
  .form-row { grid-template-columns:1fr; gap:.65rem; }
  :root { --cart-w: 100vw; }
}
@media (max-width:400px) {
  .p-card-body { padding:.65rem .65rem .75rem; }
  .p-price { font-size:.95rem; }
}
</style>
</head>
<body>

<?php if ($notFound): ?>
<div class="nf-wrap">
  <div class="nf-box">
    <i class="bi bi-shop-window nf-icon"></i>
    <div class="nf-title">Store Not Found</div>
    <p class="nf-text">No store found with this URL. It may have been renamed or not launched yet.</p>
    <a href="/landing.php" class="nf-btn"><i class="bi bi-arrow-left"></i> Back to Stockora</a>
  </div>
</div>

<?php elseif ($notLaunched): ?>
<div class="nf-wrap">
  <div class="nf-box">
    <i class="bi bi-rocket-takeoff nf-icon"></i>
    <div class="nf-title">Coming Soon</div>
    <p class="nf-text"><strong style="color:#fff;"><?= $storeName ?></strong> is setting up their store. Please check back soon!</p>
    <a href="/landing.php" class="nf-btn"><i class="bi bi-arrow-left"></i> Back to Stockora</a>
  </div>
</div>

<?php else: ?>

<!-- ═══════════════ NAVBAR ═══════════════ -->
<nav class="s-nav">
  <div class="s-nav-logo" aria-label="Store">
    <?php if ($shopLogo): ?>
      <img src="<?= htmlspecialchars($shopLogo) ?>" alt="Logo">
    <?php else: ?>
      <?= mb_strtoupper(mb_substr($storeName,0,1)) ?>
    <?php endif; ?>
  </div>
  <div class="s-nav-brand">
    <div class="s-nav-name"><?= $storeName ?></div>
    <div class="s-nav-sub"><?= $storeCat ?><?= $storeCity ? ' · '.$storeCity : '' ?></div>
  </div>
  <div class="s-nav-right">
    <div class="live-chip"><div class="live-dot"></div><span>Live</span></div>
    <?php if ($storeWa || $storePhone): ?>
    <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" class="nav-btn wa d-none d-sm-flex">
      <i class="bi bi-whatsapp"></i><span class="d-none d-md-inline">WhatsApp</span>
    </a>
    <?php endif; ?>
    <button class="nav-btn" onclick="openCart()" aria-label="Cart" id="cartNavBtn">
      <i class="bi bi-bag-fill"></i>
      <span class="cart-btn-count" id="cartNavCount" style="display:none">0</span>
    </button>
  </div>
</nav>

<!-- ═══════════════ HERO ═══════════════ -->
<section class="s-hero">
  <div class="hero-eyebrow"><i class="bi bi-shop-window"></i><?= $storeCat ?></div>
  <h1 class="hero-title"><?= $storeName ?></h1>
  <?php if ($storeDesc): ?>
  <p class="hero-desc"><?= $storeDesc ?></p>
  <?php else: ?>
  <p class="hero-desc">Discover our full range of products at the best prices. Fast delivery &amp; easy ordering.</p>
  <?php endif; ?>
  <div class="hero-meta">
    <?php if ($storeCity): ?><div class="hero-meta-item"><i class="bi bi-geo-alt-fill"></i><?= $storeCity ?></div><?php endif; ?>
    <?php if ($storePhone): ?><div class="hero-meta-item"><i class="bi bi-telephone-fill"></i><?= $storePhone ?></div><?php endif; ?>
    <div class="hero-meta-item"><i class="bi bi-box-seam-fill"></i><?= count($products) ?> Products</div>
    <div class="hero-meta-item"><i class="bi bi-truck"></i>Cash on Delivery</div>
  </div>
</section>

<!-- ═══════════════ SEARCH + CATEGORIES ═══════════════ -->
<div class="s-toolbar">
  <div class="s-toolbar-inner">
    <div class="s-search-wrap">
      <i class="bi bi-search s-search-ico"></i>
      <input type="search" class="s-search" id="sSearch" placeholder="Search products…" oninput="doSearch(this.value)" onsearch="doSearch(this.value)">
      <button class="s-search-clear" id="searchClear" onclick="clearSearch()"><i class="bi bi-x-circle-fill"></i></button>
    </div>
    <?php if (!empty($categories)): ?>
    <div class="cat-scroll" id="catScroll">
      <div class="cat-pill active" onclick="filterCat('all',this)">All</div>
      <?php foreach ($categories as $cid => $cname): ?>
      <div class="cat-pill" onclick="filterCat('<?= $cid ?>',this)"><?= htmlspecialchars($cname) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ═══════════════ PRODUCT GRID ═══════════════ -->
<main class="s-main">
  <?php if (empty($products)): ?>
  <div style="text-align:center;padding:4rem 1rem;color:var(--txt2);">
    <i class="bi bi-box-seam" style="font-size:3rem;display:block;margin-bottom:.75rem;opacity:.15;"></i>
    <p style="font-size:.9rem;">No products available yet. Check back soon!</p>
  </div>
  <?php else: ?>
  <div class="s-grid-header">
    <span class="s-grid-count" id="gridCount"><?= count($products) ?> products</span>
    <select class="s-grid-sort" onchange="sortGrid(this.value)">
      <option value="default">Default</option>
      <option value="price_asc">Price: Low → High</option>
      <option value="price_desc">Price: High → Low</option>
      <option value="name_asc">Name A → Z</option>
    </select>
  </div>
  <div class="s-grid" id="prodGrid">
    <?php foreach ($products as $p):
      $pid      = (int)$p['id'];
      $pName    = htmlspecialchars($p['name']);
      $pPrice   = (float)$p['retail_price'];
      $pPriceFmt= number_format($pPrice, 0);
      $pCat     = htmlspecialchars($p['cat_name'] ?? '');
      $pCatId   = (int)($p['cat_id'] ?? 0);
      $pDesc    = htmlspecialchars($p['description'] ?? '');
      $pUnit    = htmlspecialchars($p['unit'] ?? 'pcs');
      $pImg     = !empty($p['image']) ? '/assets/uploads/'.htmlspecialchars($p['image']) : null;
      $pStock   = (int)$p['stock_quantity'];
      $safeNm   = addslashes($pName);
    ?>
    <div class="p-card"
         id="pcard-<?= $pid ?>"
         data-id="<?= $pid ?>"
         data-name="<?= htmlspecialchars($pName, ENT_QUOTES) ?>"
         data-price="<?= $pPrice ?>"
         data-cat="<?= $pCatId ?>"
         onclick="cardClick(<?= $pid ?>, '<?= $safeNm ?>', <?= $pPrice ?>)">

      <div class="p-card-img">
        <?php if ($pImg): ?>
          <img src="<?= $pImg ?>" alt="<?= $pName ?>" loading="lazy">
        <?php else: ?>
          <span class="p-card-emoji">🛒</span>
        <?php endif; ?>
        <?php if ($pStock <= 5): ?><div class="p-card-badge">Low Stock</div><?php endif; ?>
      </div>

      <div class="p-card-body">
        <?php if ($pCat): ?><div class="p-card-cat"><?= $pCat ?></div><?php endif; ?>
        <div class="p-card-name"><?= $pName ?></div>
        <?php if ($pDesc): ?><div class="p-card-desc"><?= $pDesc ?></div><?php endif; ?>
        <div class="p-card-footer">
          <div>
            <div class="p-price">Rs <?= $pPriceFmt ?><sub>/<?= $pUnit ?></sub></div>
          </div>
          <div class="p-qty-ctrl" id="qctrl-<?= $pid ?>">
            <button class="p-qty-btn" onclick="event.stopPropagation();chQty(<?= $pid ?>,-1)">−</button>
            <span class="p-qty-num" id="qnum-<?= $pid ?>">1</span>
            <button class="p-qty-btn" onclick="event.stopPropagation();chQty(<?= $pid ?>,1)">+</button>
          </div>
          <button class="p-add" id="padd-<?= $pid ?>"
                  onclick="event.stopPropagation();addToCart(<?= $pid ?>, '<?= $safeNm ?>', <?= $pPrice ?>)"
                  aria-label="Add to cart">
            <i class="bi bi-plus-lg"></i>
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>

<!-- Footer -->
<footer class="s-footer">
  Powered by <a href="/landing.php" target="_blank">Stockora AI</a> · &copy; <?= date('Y') ?> <?= $storeName ?>
</footer>

<!-- ═══════════════ CART DRAWER ═══════════════ -->
<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>
<aside class="cart-drawer" id="cartDrawer">
  <div class="cart-head">
    <i class="bi bi-bag-fill" style="color:var(--acc);font-size:1.1rem;"></i>
    <div class="cart-head-title">Your Cart</div>
    <span class="cart-head-count" id="cartHeadCount">0</span>
    <button class="cart-close" onclick="closeCart()"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="cart-items" id="cartItemsEl">
    <div class="cart-empty" id="cartEmptyMsg">
      <i class="bi bi-bag"></i><p>Your cart is empty.<br>Tap any product to add it!</p>
    </div>
  </div>
  <div class="cart-foot" id="cartFoot" style="display:none;">
    <div class="cart-total-row">
      <span class="cart-total-lbl">Total Amount</span>
      <div class="cart-total-val"><span id="cartTotalVal">Rs 0</span></div>
    </div>
    <button class="btn-checkout" onclick="openOrder()">
      <i class="bi bi-credit-card-fill"></i> Proceed to Order
    </button>
  </div>
</aside>

<!-- ═══════════════ ORDER SHEET ═══════════════ -->
<div class="order-overlay" id="orderOverlay">
  <div class="order-sheet" onclick="event.stopPropagation()">
    <div class="sheet-handle"></div>

    <!-- Form -->
    <div id="orderFormWrap">
      <div class="sheet-title"><i class="bi bi-clipboard-check-fill"></i> Complete Your Order</div>

      <!-- Mini Summary -->
      <div class="order-summary-mini" id="orderSummaryMini"></div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-lbl" for="custName">Your Name *</label>
          <input type="text" class="form-inp" id="custName" placeholder="e.g. Ahmed Ali" required>
        </div>
        <div class="form-field">
          <label class="form-lbl" for="custPhone">Phone *</label>
          <input type="tel" class="form-inp" id="custPhone" placeholder="03XX-XXXXXXX" required>
        </div>
      </div>

      <div class="form-field">
        <label class="form-lbl" for="custAddr">Delivery Address</label>
        <input type="text" class="form-inp" id="custAddr" placeholder="House #, Street, Area, City">
      </div>

      <div class="form-field">
        <label class="form-lbl" for="custNote">Order Note</label>
        <input type="text" class="form-inp" id="custNote" placeholder="Any special request...">
      </div>

      <div class="form-field">
        <label class="form-lbl">Payment Method</label>
        <div class="pay-opts">
          <div class="pay-opt selected" onclick="selectPay('cod',this)" id="pay-cod">
            <i class="bi bi-cash-coin" style="color:#f59e0b;"></i>
            <span>Cash on Delivery</span>
          </div>
          <div class="pay-opt" onclick="selectPay('easypaisa',this)" id="pay-easypaisa">
            <i class="bi bi-phone-fill" style="color:#22c55e;"></i>
            <span>EasyPaisa</span>
          </div>
          <div class="pay-opt" onclick="selectPay('bank',this)" id="pay-bank">
            <i class="bi bi-bank2" style="color:#60a5fa;"></i>
            <span>Bank Transfer</span>
          </div>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:.5rem;margin-top:.25rem;">
        <?php if ($waNumRaw): ?>
        <button class="btn-wa" id="btnWA" onclick="placeOrderWA()">
          <i class="bi bi-whatsapp"></i> Order via WhatsApp
        </button>
        <?php endif; ?>
        <button class="btn-db" id="btnDB" onclick="placeOrderDB()">
          <i class="bi bi-send-fill"></i> Send Order to Store
        </button>
      </div>
      <button onclick="closeOrder()" style="width:100%;margin-top:.5rem;background:none;border:none;color:var(--txt2);font-size:.8rem;cursor:pointer;padding:.4rem;font-family:inherit;">← Back to Cart</button>
    </div>

    <!-- Success Screen -->
    <div class="success-screen" id="orderSuccess">
      <div class="success-icon">✓</div>
      <div class="success-title">Order Placed! 🎉</div>
      <p class="success-sub">Your order has been received.<br>The store will contact you soon.</p>
      <div class="order-badge" id="successOrderNum">ORD-XXXXX</div>
      <?php if ($waNumRaw): ?>
      <a id="successWaBtn" href="#" target="_blank" class="btn-wa" style="text-decoration:none;display:flex;margin-bottom:.5rem;">
        <i class="bi bi-whatsapp"></i> Chat with Store on WhatsApp
      </a>
      <?php endif; ?>
      <button onclick="closeAllModals()" class="btn-db">
        <i class="bi bi-arrow-left"></i> Continue Shopping
      </button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="s-toast" id="sToast">
  <i class="bi bi-check-circle-fill" style="color:#34d399;"></i>
  <span id="sToastMsg">Added to cart</span>
</div>

<script>
/* ═══════════════════════════════════════════
   STOCKORA STORE JS — Cart + Orders
   ═══════════════════════════════════════════ */
var CART = {};        // {id: {id,name,price,qty}}
var PAY  = 'cod';
var SLUG = '<?= addslashes($slug) ?>';
var WA   = '<?= $waNumRaw ?>';
var SHOP_NM = '<?= addslashes($storeName) ?>';

/* ── Add / Change Qty ── */
function addToCart(id, name, price) {
  if (!CART[id]) {
    CART[id] = {id:id, name:name, price:parseFloat(price), qty:1};
    var card = document.getElementById('pcard-'+id);
    if (card) { card.classList.add('in-cart'); document.getElementById('qnum-'+id).textContent = 1; }
  } else {
    CART[id].qty++;
    var el = document.getElementById('qnum-'+id);
    if (el) el.textContent = CART[id].qty;
  }
  updateCartUI();
  toast('✓ Added: '+name);
}

function chQty(id, delta) {
  if (!CART[id]) return;
  CART[id].qty = Math.max(0, CART[id].qty + delta);
  if (CART[id].qty === 0) {
    delete CART[id];
    var card = document.getElementById('pcard-'+id);
    if (card) { card.classList.remove('in-cart'); document.getElementById('qnum-'+id).textContent = 1; }
  } else {
    var el = document.getElementById('qnum-'+id);
    if (el) el.textContent = CART[id].qty;
  }
  updateCartUI();
}

function cartInc(id) { if(CART[id]) { CART[id].qty++; renderCartItems(); updateCartUI(); } }
function cartDec(id) {
  if (!CART[id]) return;
  CART[id].qty--;
  if (CART[id].qty <= 0) {
    delete CART[id];
    var card = document.getElementById('pcard-'+id);
    if (card) { card.classList.remove('in-cart'); var qn=document.getElementById('qnum-'+id); if(qn)qn.textContent=1; }
  }
  renderCartItems(); updateCartUI();
}

function cardClick(id, name, price) {
  if (CART[id]) { openCart(); }
  else { addToCart(id, name, price); }
}

/* ── Cart UI ── */
function updateCartUI() {
  var total=0, count=0;
  Object.values(CART).forEach(function(i){total+=i.price*i.qty; count+=i.qty;});

  // Nav
  var nc = document.getElementById('cartNavCount');
  if (nc) { nc.textContent=count; nc.style.display=count>0?'flex':'none'; }

  // Head count
  var hc=document.getElementById('cartHeadCount');
  if(hc) hc.textContent=count;

  // Total
  var tv=document.getElementById('cartTotalVal');
  if(tv) tv.textContent='Rs '+total.toLocaleString();

  // Footer
  var foot=document.getElementById('cartFoot');
  var empt=document.getElementById('cartEmptyMsg');
  if (count>0) {
    if(foot) foot.style.display='flex';
    if(empt) empt.style.display='none';
    renderCartItems();
  } else {
    if(foot) foot.style.display='none';
    if(empt) empt.style.display='block';
    var ci=document.getElementById('cartItemsEl');
    if(ci) ci.innerHTML='<div class="cart-empty" id="cartEmptyMsg"><i class="bi bi-bag"></i><p>Your cart is empty.<br>Tap any product to add it!</p></div>';
  }
}

function renderCartItems() {
  var el = document.getElementById('cartItemsEl');
  if (!el) return;
  var items = Object.values(CART);
  if (!items.length) { updateCartUI(); return; }
  el.innerHTML = items.map(function(i) {
    return '<div class="ci">'+
      '<div class="ci-img"><span>🛒</span></div>'+
      '<div class="ci-info">'+
        '<div class="ci-name">'+escHtml(i.name)+'</div>'+
        '<div class="ci-price">Rs '+(i.price*i.qty).toLocaleString()+' ('+i.qty+' × Rs '+i.price.toLocaleString()+')</div>'+
      '</div>'+
      '<div class="ci-qty">'+
        '<button class="ci-btn" onclick="cartDec('+i.id+')">−</button>'+
        '<span class="ci-n">'+i.qty+'</span>'+
        '<button class="ci-btn" onclick="cartInc('+i.id+')">+</button>'+
      '</div>'+
    '</div>';
  }).join('');
}

/* ── Cart open/close ── */
function openCart() {
  document.getElementById('cartOverlay').classList.add('open');
  document.getElementById('cartDrawer').classList.add('open');
  document.body.style.overflow='hidden';
  renderCartItems();
}
function closeCart() {
  document.getElementById('cartOverlay').classList.remove('open');
  document.getElementById('cartDrawer').classList.remove('open');
  document.body.style.overflow='';
}

/* ── Order sheet ── */
function openOrder() {
  closeCart();
  buildOrderSummary();
  document.getElementById('orderFormWrap').style.display='block';
  document.getElementById('orderSuccess').classList.remove('show');
  document.getElementById('orderOverlay').classList.add('open');
  document.body.style.overflow='hidden';
}
function closeOrder() { document.getElementById('orderOverlay').classList.remove('open'); document.body.style.overflow=''; }
function closeAllModals() { closeOrder(); closeCart(); cart={}; CART={}; updateCartUI(); }

function buildOrderSummary() {
  var items=Object.values(CART);
  var total=items.reduce(function(s,i){return s+i.price*i.qty;},0);
  var html='';
  items.slice(0,4).forEach(function(i){ html+='<div class="osm-row"><span>'+escHtml(i.name)+' ×'+i.qty+'</span><span>Rs '+((i.price*i.qty).toLocaleString())+'</span></div>'; });
  if(items.length>4) html+='<div class="osm-row"><span>+ '+(items.length-4)+' more items</span><span></span></div>';
  html+='<div class="osm-row osm-total"><span>Total</span><span style="color:var(--acc2)">Rs '+total.toLocaleString()+'</span></div>';
  document.getElementById('orderSummaryMini').innerHTML=html;
}

function selectPay(val, el) {
  PAY=val;
  document.querySelectorAll('.pay-opt').forEach(function(e){e.classList.remove('selected');});
  el.classList.add('selected');
}

/* ── Place Order via WhatsApp ── */
function placeOrderWA() {
  var name  = document.getElementById('custName').value.trim();
  var phone = document.getElementById('custPhone').value.trim();
  if (!name || !phone) { toast('⚠ Please enter name & phone','warn'); return; }
  var items = Object.values(CART);
  if (!items.length) { toast('Cart is empty'); return; }
  var total = items.reduce(function(s,i){return s+i.price*i.qty;},0);
  var addr  = document.getElementById('custAddr').value.trim();
  var note  = document.getElementById('custNote').value.trim();

  var msg = '🛍 *New Order — '+SHOP_NM+'*\n';
  msg += '━━━━━━━━━━━━━━━━\n';
  items.forEach(function(i){ msg+='• '+i.name+' × '+i.qty+' — *Rs '+(i.price*i.qty).toLocaleString()+'*\n'; });
  msg += '━━━━━━━━━━━━━━━━\n';
  msg += '💰 *Total: Rs '+total.toLocaleString()+'*\n';
  msg += '💳 Payment: '+PAY.toUpperCase()+'\n';
  msg += '👤 Name: '+name+'\n';
  msg += '📞 Phone: '+phone+'\n';
  if(addr) msg += '📍 Address: '+addr+'\n';
  if(note) msg += '📝 Note: '+note+'\n';

  window.open('https://wa.me/'+WA+'?text='+encodeURIComponent(msg),'_blank');

  // Also save to DB silently
  placeOrderDB(true);
}

/* ── Place Order to DB ── */
function placeOrderDB(silent) {
  var name  = document.getElementById('custName').value.trim();
  var phone = document.getElementById('custPhone').value.trim();
  if (!silent && (!name || !phone)) { toast('⚠ Name & phone required','warn'); return; }
  var items = Object.values(CART);
  if (!items.length) { toast('Cart is empty'); return; }

  var btn = document.getElementById('btnDB');
  if(!silent && btn) { btn.innerHTML='<i class="bi bi-hourglass-split"></i> Sending...'; btn.disabled=true; }

  fetch(window.location.pathname+'?s='+encodeURIComponent(SLUG)+'&action=place_order', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({
      slug:           SLUG,
      customer_name:  name,
      customer_phone: phone,
      customer_address: document.getElementById('custAddr').value.trim(),
      customer_note:  document.getElementById('custNote').value.trim(),
      payment_method: PAY,
      items:          items.map(function(i){return{id:i.id,name:i.name,price:i.price,qty:i.qty};})
    })
  })
  .then(function(r){return r.json();})
  .then(function(d){
    if(!silent && btn){ btn.innerHTML='<i class="bi bi-send-fill"></i> Send Order to Store'; btn.disabled=false; }
    if(!silent){
      if(d.success){
        document.getElementById('successOrderNum').textContent = d.order_number;
        <?php if ($waNumRaw): ?>
        document.getElementById('successWaBtn').href = 'https://wa.me/<?= $waNumRaw ?>?text='+encodeURIComponent('Hi! I just placed order '+d.order_number+' for Rs '+parseFloat(d.total).toLocaleString());
        <?php endif; ?>
        document.getElementById('orderFormWrap').style.display='none';
        document.getElementById('orderSuccess').classList.add('show');
        CART={};
        document.querySelectorAll('.p-card').forEach(function(c){c.classList.remove('in-cart');});
        document.querySelectorAll('.p-qty-num').forEach(function(q){q.textContent='1';});
        updateCartUI();
      } else {
        toast('⚠ '+d.message,'warn');
      }
    }
  })
  .catch(function(e){
    if(!silent && btn){ btn.innerHTML='<i class="bi bi-send-fill"></i> Send Order to Store'; btn.disabled=false; }
    if(!silent) toast('⚠ Connection error','warn');
  });
}

/* ── Search + Filter ── */
function doSearch(q) {
  q=q.toLowerCase().trim();
  var cl=document.getElementById('searchClear');
  if(cl) cl.style.display=q?'block':'none';
  var cards=document.querySelectorAll('.p-card');
  var vis=0;
  cards.forEach(function(c){
    var nm=(c.dataset.name||'').toLowerCase();
    var show=!q||nm.includes(q);
    c.style.display=show?'':'none';
    if(show) vis++;
  });
  var gc=document.getElementById('gridCount');
  if(gc) gc.textContent=vis+' product'+(vis!==1?'s':'');
}
function clearSearch() {
  var inp=document.getElementById('sSearch'); if(inp)inp.value='';
  var cl=document.getElementById('searchClear'); if(cl)cl.style.display='none';
  doSearch('');
}

var _curCat='all';
function filterCat(cat,el) {
  _curCat=cat;
  document.querySelectorAll('.cat-pill').forEach(function(p){p.classList.remove('active');});
  el.classList.add('active');
  var cards=document.querySelectorAll('.p-card');
  var vis=0;
  cards.forEach(function(c){
    var show = cat==='all' || c.dataset.cat===cat;
    c.style.display=show?'':'none';
    if(show)vis++;
  });
  var gc=document.getElementById('gridCount');
  if(gc) gc.textContent=vis+' product'+(vis!==1?'s':'');
}

function sortGrid(val) {
  var grid=document.getElementById('prodGrid'); if(!grid)return;
  var cards=Array.from(grid.querySelectorAll('.p-card'));
  cards.sort(function(a,b){
    if(val==='price_asc')  return parseFloat(a.dataset.price)-parseFloat(b.dataset.price);
    if(val==='price_desc') return parseFloat(b.dataset.price)-parseFloat(a.dataset.price);
    if(val==='name_asc')   return (a.dataset.name||'').localeCompare(b.dataset.name||'');
    return 0;
  });
  cards.forEach(function(c){grid.appendChild(c);});
}

/* ── Toast ── */
var _toastT;
function toast(msg, type) {
  var el=document.getElementById('sToast');
  var ic=el.querySelector('i');
  if(type==='warn') ic.className='bi bi-exclamation-triangle-fill'; else ic.className='bi bi-check-circle-fill';
  ic.style.color = type==='warn'?'#fbbf24':'#34d399';
  document.getElementById('sToastMsg').textContent=msg;
  el.classList.add('show');
  clearTimeout(_toastT);
  _toastT=setTimeout(function(){el.classList.remove('show');},2400);
}

/* ── Utility ── */
function escHtml(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(s)); return d.innerHTML; }

/* Close order sheet clicking outside */
document.getElementById('orderOverlay').addEventListener('click',function(e){
  if(e.target===this) closeOrder();
});
</script>

<?php endif; ?>
</body>
</html>
