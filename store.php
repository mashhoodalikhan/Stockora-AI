<?php
/**
 * Stockora — Professional Public Store v3.0
 * Shopify-quality storefront with full customizer support
 * URL: /store.php?s={slug}
 * Preview: /store.php?s={slug}&preview=1&theme=...&accent=...&font=...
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
    $input    = json_decode(file_get_contents('php://input'), true) ?? [];
    $ajaxSlug = trim($input['slug'] ?? $slug);

    $sRow = $db->prepare("SELECT shop_id FROM settings WHERE setting_key='store_slug' AND setting_value=? LIMIT 1");
    $sRow->execute([$ajaxSlug]);
    $sRow = $sRow->fetch(PDO::FETCH_ASSOC);
    if (!$sRow) { echo json_encode(['success'=>false,'message'=>'Store not found']); exit; }
    $shopId = (int)$sRow['shop_id'];

    $custName  = trim($input['customer_name']   ?? '');
    $custPhone = trim($input['customer_phone']  ?? '');
    $custAddr  = trim($input['customer_address']?? '');
    $custNote  = trim($input['customer_note']   ?? '');
    $payMethod = trim($input['payment_method']  ?? 'cod');
    $items     = $input['items'] ?? [];

    if (empty($items)) { echo json_encode(['success'=>false,'message'=>'Cart is empty']); exit; }

    $subtotal   = 0;
    $itemsClean = [];
    foreach ($items as $it) {
        $pid  = (int)($it['id']  ?? 0);
        $qty  = max(1,(int)($it['qty'] ?? 1));
        $pRow = $db->prepare("SELECT name,retail_price,stock_quantity FROM products WHERE id=? AND shop_id=?");
        $pRow->execute([$pid, $shopId]);
        $pRow = $pRow->fetch(PDO::FETCH_ASSOC);
        if (!$pRow) continue;
        $lineTotal   = $pRow['retail_price'] * $qty;
        $subtotal   += $lineTotal;
        $itemsClean[] = ['id'=>$pid,'name'=>$pRow['name'],'price'=>(float)$pRow['retail_price'],'qty'=>$qty,'line_total'=>$lineTotal];
    }

    $orderNum = 'ORD-'.strtoupper($ajaxSlug[0] ?? 'S').date('ymd').'-'.strtoupper(substr(md5(uniqid()),0,5));
    $db->prepare("INSERT INTO online_orders
        (shop_id,order_number,customer_name,customer_phone,customer_address,customer_note,items,subtotal,total,payment_method,source,status)
        VALUES (?,?,?,?,?,?,?,?,?,?,\'store\',\'pending\')")
       ->execute([$shopId,$orderNum,$custName,$custPhone,$custAddr,$custNote,json_encode($itemsClean,JSON_UNESCAPED_UNICODE),$subtotal,$subtotal,$payMethod]);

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
$isPreview   = !empty($_GET['preview']);

/* ── Preview mode: override settings from query params ── */
if ($isPreview) {
    if (isset($_GET['theme']))  $settings['store_theme']           = trim($_GET['theme']);
    if (isset($_GET['accent'])) $settings['store_accent_color']    = trim($_GET['accent']);
    if (isset($_GET['font']))   $settings['store_font']            = trim($_GET['font']);
    if (isset($_GET['name']))   $settings['store_name']            = trim($_GET['name']);
    if (isset($_GET['tagline'])) $settings['store_tagline']        = trim($_GET['tagline']);
    if (isset($_GET['hero']))   $settings['store_hero_style']      = trim($_GET['hero']);
    if (isset($_GET['ann']))    $settings['store_announcement']    = trim($_GET['ann']);
    if (isset($_GET['ann_on'])) $settings['store_announcement_on'] = trim($_GET['ann_on']);
    // Allow preview even if not launched
    $notLaunched = false;
}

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
        LIMIT 200
    ");
    $prodRows->execute([$shopId]);
    $products = $prodRows->fetchAll(PDO::FETCH_ASSOC);
    foreach ($products as $p) {
        if (!empty($p['cat_id']) && !isset($categories[$p['cat_id']]))
            $categories[$p['cat_id']] = $p['cat_name'];
    }
}

/* ═══════════════════════════════════════════
   RESOLVE ALL CUSTOMIZATION SETTINGS
═══════════════════════════════════════════ */
$storeName        = $settings['store_name']           ?? ($shop['name'] ?? 'Online Store');
$storeTagline     = $settings['store_tagline']        ?? '';
$storeTheme       = $settings['store_theme']          ?? 'Luxe Dark';
$storeAccent      = $settings['store_accent_color']   ?? '';
$storeFont        = $settings['store_font']           ?? 'Inter';
$storeCity        = $settings['store_city']           ?? '';
$storeAddress     = $settings['store_address']        ?? '';
$storePhone       = $settings['store_phone']          ?? '';
$storeWa          = $settings['store_whatsapp']       ?? $storePhone;
$storeDesc        = $settings['store_description']    ?? '';
$storeCat         = $settings['store_category']       ?? 'General Store';
$storeHero        = $settings['store_hero_style']     ?? 'gradient';
$storeGridCols    = (int)($settings['store_grid_columns']    ?? 4);
$storeShowSearch  = ($settings['store_show_search']   ?? '1') !== '0';
$storeShowCats    = ($settings['store_show_categories']?? '1') !== '0';
$storeShowFeatured= ($settings['store_show_featured'] ?? '1') !== '0';
$storeCurrency    = $settings['store_currency']       ?? 'Rs';
$storeFreeMin     = (float)($settings['store_free_delivery_min'] ?? 0);
$storeFooterTxt   = $settings['store_footer_text']    ?? '';
$storeAnn         = $settings['store_announcement']   ?? '';
$storeAnnOn       = !empty($settings['store_announcement_on']) && $settings['store_announcement_on'] === '1';
$storeFacebook    = $settings['store_facebook']       ?? '';
$storeInstagram   = $settings['store_instagram']      ?? '';
$storeTiktok      = $settings['store_tiktok']         ?? '';
$shopLogo         = !empty($shop['logo']) ? '/assets/uploads/' . $shop['logo'] : null;
$waNumRaw         = preg_replace('/[^0-9]/', '', $storeWa ?: $storePhone);

/* ═══════════════════════════════════════════
   THEME PALETTE SYSTEM — 6 themes
   Each theme: bg, card, nav, hero_from, hero_to, text
   accent can be overridden by store_accent_color
═══════════════════════════════════════════ */
$themeMap = [
    'Luxe Dark'  => [
        'bg'       => '#060d1a',
        'card'     => '#0d1626',
        'nav'      => '#080f1e',
        'hero_from'=> '#10173a',
        'hero_to'  => '#060d1a',
        'acc'      => '#6366f1',
        'acc2'     => '#a5b4fc',
        'txt'      => '#e2e8f0',
        'txt2'     => 'rgba(226,232,240,.55)',
        'txt3'     => 'rgba(226,232,240,.25)',
        'border'   => 'rgba(255,255,255,.08)',
        'is_light' => false,
    ],
    'Pure White' => [
        'bg'       => '#f8fafc',
        'card'     => '#ffffff',
        'nav'      => '#ffffff',
        'hero_from'=> '#eef2ff',
        'hero_to'  => '#f8fafc',
        'acc'      => '#6366f1',
        'acc2'     => '#4f46e5',
        'txt'      => '#0f172a',
        'txt2'     => 'rgba(15,23,42,.55)',
        'txt3'     => 'rgba(15,23,42,.3)',
        'border'   => 'rgba(0,0,0,.09)',
        'is_light' => true,
    ],
    'Neon City'  => [
        'bg'       => '#0d0d1a',
        'card'     => '#13132a',
        'nav'      => '#0a0a18',
        'hero_from'=> '#1a0533',
        'hero_to'  => '#0d0d1a',
        'acc'      => '#f0abfc',
        'acc2'     => '#c084fc',
        'txt'      => '#fdf4ff',
        'txt2'     => 'rgba(253,244,255,.55)',
        'txt3'     => 'rgba(253,244,255,.25)',
        'border'   => 'rgba(240,171,252,.08)',
        'is_light' => false,
    ],
    'Forest'     => [
        'bg'       => '#052e16',
        'card'     => '#063a1d',
        'nav'      => '#041f10',
        'hero_from'=> '#064e3b',
        'hero_to'  => '#052e16',
        'acc'      => '#4ade80',
        'acc2'     => '#22d3ee',
        'txt'      => '#f0fdf4',
        'txt2'     => 'rgba(240,253,244,.55)',
        'txt3'     => 'rgba(240,253,244,.25)',
        'border'   => 'rgba(74,222,128,.1)',
        'is_light' => false,
    ],
    'Sunset'     => [
        'bg'       => '#1c0a00',
        'card'     => '#261100',
        'nav'      => '#140700',
        'hero_from'=> '#431407',
        'hero_to'  => '#1c0a00',
        'acc'      => '#fb923c',
        'acc2'     => '#fbbf24',
        'txt'      => '#fff7ed',
        'txt2'     => 'rgba(255,247,237,.55)',
        'txt3'     => 'rgba(255,247,237,.25)',
        'border'   => 'rgba(251,146,60,.09)',
        'is_light' => false,
    ],
    'Ocean Blue' => [
        'bg'       => '#030d1f',
        'card'     => '#061525',
        'nav'      => '#020b18',
        'hero_from'=> '#0c2461',
        'hero_to'  => '#030d1f',
        'acc'      => '#38bdf8',
        'acc2'     => '#818cf8',
        'txt'      => '#e0f2fe',
        'txt2'     => 'rgba(224,242,254,.55)',
        'txt3'     => 'rgba(224,242,254,.25)',
        'border'   => 'rgba(56,189,248,.09)',
        'is_light' => false,
    ],
    // Legacy theme names (backward compat)
    'Tech Pro'   => ['bg'=>'#060d1a','card'=>'#0d1626','nav'=>'#080f1e','hero_from'=>'#10173a','hero_to'=>'#060d1a','acc'=>'#6366f1','acc2'=>'#8b5cf6','txt'=>'#e2e8f0','txt2'=>'rgba(226,232,240,.55)','txt3'=>'rgba(226,232,240,.25)','border'=>'rgba(255,255,255,.08)','is_light'=>false],
    'Emerald'    => ['bg'=>'#071812','card'=>'#0d2318','nav'=>'#040f0b','hero_from'=>'#064e3b','hero_to'=>'#071812','acc'=>'#10b981','acc2'=>'#34d399','txt'=>'#d1fae5','txt2'=>'rgba(209,250,229,.55)','txt3'=>'rgba(209,250,229,.25)','border'=>'rgba(16,185,129,.09)','is_light'=>false],
    'Crimson'    => ['bg'=>'#170808','card'=>'#220f0f','nav'=>'#100505','hero_from'=>'#450a0a','hero_to'=>'#170808','acc'=>'#ef4444','acc2'=>'#f87171','txt'=>'#fee2e2','txt2'=>'rgba(254,226,226,.55)','txt3'=>'rgba(254,226,226,.25)','border'=>'rgba(239,68,68,.09)','is_light'=>false],
    'Ocean'      => ['bg'=>'#040e1e','card'=>'#071525','nav'=>'#030b18','hero_from'=>'#0c2461','hero_to'=>'#040e1e','acc'=>'#0ea5e9','acc2'=>'#38bdf8','txt'=>'#e0f2fe','txt2'=>'rgba(224,242,254,.55)','txt3'=>'rgba(224,242,254,.25)','border'=>'rgba(14,165,233,.09)','is_light'=>false],
    'Gold'       => ['bg'=>'#130e03','card'=>'#1c1404','nav'=>'#0d0b02','hero_from'=>'#451a03','hero_to'=>'#130e03','acc'=>'#f59e0b','acc2'=>'#fbbf24','txt'=>'#fef3c7','txt2'=>'rgba(254,243,199,.55)','txt3'=>'rgba(254,243,199,.25)','border'=>'rgba(245,158,11,.09)','is_light'=>false],
    'Rose'       => ['bg'=>'#170611','card'=>'#210b18','nav'=>'#100409','hero_from'=>'#4a0d30','hero_to'=>'#170611','acc'=>'#ec4899','acc2'=>'#f472b6','txt'=>'#fce7f3','txt2'=>'rgba(252,231,243,.55)','txt3'=>'rgba(252,231,243,.25)','border'=>'rgba(236,72,153,.09)','is_light'=>false],
];

$t = $themeMap[$storeTheme] ?? $themeMap['Luxe Dark'];

// Override accent color if store has custom accent
if ($storeAccent && preg_match('/^#[0-9a-fA-F]{3,6}$/', $storeAccent)) {
    $t['acc']  = $storeAccent;
    $t['acc2'] = $storeAccent; // user-picked colour used for both
}

$isLight  = $t['is_light'];
$gridMap  = [3=>'repeat(auto-fill,minmax(220px,1fr))', 4=>'repeat(auto-fill,minmax(190px,1fr))', 5=>'repeat(auto-fill,minmax(165px,1fr))'];
$gridCss  = $gridMap[$storeGridCols] ?? $gridMap[4];

/* ── Google Fonts map ── */
$fontMap = [
    'Inter'           => 'Inter:wght@300;400;500;600;700;800;900',
    'Poppins'         => 'Poppins:wght@300;400;500;600;700;800;900',
    'Playfair Display'=> 'Playfair+Display:wght@400;600;700;800;900',
    'Space Grotesk'   => 'Space+Grotesk:wght@300;400;500;600;700',
    'Nunito'          => 'Nunito:wght@300;400;500;600;700;800;900',
    'Roboto'          => 'Roboto:wght@300;400;500;700;900',
];
$fontFamily    = htmlspecialchars($storeFont);
$fontQuery     = $fontMap[$storeFont] ?? 'Inter:wght@300;400;500;600;700;800;900';
$fontFallback  = "'{$fontFamily}',system-ui,sans-serif";
$fontStack     = $fontFallback;

// Light theme text adjustments
$navTextColor   = $isLight ? '#0f172a'            : '#fff';
$navSubColor    = $isLight ? 'rgba(15,23,42,.5)'  : 'var(--txt2)';
$navBtnColor    = $isLight ? 'rgba(15,23,42,.45)' : 'var(--txt2)';
$sortBg         = $isLight ? 'rgba(0,0,0,.04)'    : 'rgba(255,255,255,.04)';
$sortColor      = $isLight ? '#0f172a'            : 'var(--txt2)';
$sortOptBg      = $isLight ? '#fff'               : '#1a1a2e';
$cardBg         = $isLight ? '#fff'               : 'var(--card)';
$cardHoverShadow= $isLight ? '0 12px 36px rgba(0,0,0,.12)' : '0 12px 36px rgba(0,0,0,.4)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=5">
<meta name="theme-color" content="<?= $t['bg'] ?>">
<title><?= htmlspecialchars($storeName) ?> — Online Store</title>
<?php if ($storeFont && $storeFont !== 'Inter'): ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=<?= $fontQuery ?>&family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<?php else: ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
/* ══════════════════════════════════════════════════════
   STOCKORA STORE v3.0 — Professional Shopify-Quality
   Multi-theme · Custom accents · Google Fonts · Full Customizer
   ══════════════════════════════════════════════════════ */
:root {
  --bg:       <?= $t['bg'] ?>;
  --card:     <?= $t['card'] ?>;
  --nav-bg:   <?= $t['nav'] ?>;
  --acc:      <?= $t['acc'] ?>;
  --acc2:     <?= $t['acc2'] ?>;
  --txt:      <?= $t['txt'] ?>;
  --txt2:     <?= $t['txt2'] ?>;
  --txt3:     <?= $t['txt3'] ?>;
  --border:   <?= $t['border'] ?>;
  --border2:  color-mix(in srgb, var(--acc) 35%, transparent);
  --shadow:   0 8px 32px rgba(0,0,0,.45);
  --radius:   16px;
  --radius-sm:10px;
  --nav-h:    64px;
  --cart-w:   380px;
  --font:     <?= $fontStack ?>;
}

*,*::before,*::after { box-sizing:border-box; margin:0; padding:0; }
html { scroll-behavior:smooth; }
body {
  font-family: var(--font);
  background: var(--bg);
  color: var(--txt);
  min-height:100vh;
  overflow-x:hidden;
<?php if ($isLight): ?>
  -webkit-font-smoothing: subpixel-antialiased;
<?php endif; ?>
}

/* ─────────────────── ANNOUNCEMENT BAR ─────────────────── */
.ann-bar {
  background: linear-gradient(90deg, var(--acc), var(--acc2));
  color: #fff;
  text-align: center;
  padding: .42rem 1rem;
  font-size: .75rem;
  font-weight: 700;
  letter-spacing: .2px;
  position: sticky;
  top: 0;
  z-index: 201;
}
.ann-bar marquee { display: inline; }

/* ─────────────────── NAVBAR ─────────────────── */
.s-nav {
  height: var(--nav-h);
  background: color-mix(in srgb, var(--nav-bg) 96%, transparent);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border);
  position: sticky;
  top: <?php if ($storeAnnOn && $storeAnn): ?>calc(var(--nav-h) - var(--nav-h) + 34px)<?php else: ?>0<?php endif; ?>;
  z-index: 200;
  display: flex;
  align-items: center;
  padding: 0 1.5rem;
  gap: 1rem;
}
.s-nav-logo {
  width: 42px; height: 42px; border-radius: 12px;
  background: linear-gradient(135deg, var(--acc), var(--acc2));
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem; font-weight: 900; color: #fff;
  flex-shrink: 0; overflow: hidden; text-decoration: none;
  box-shadow: 0 4px 16px color-mix(in srgb, var(--acc) 40%, transparent);
  transition: transform .2s;
}
.s-nav-logo:hover { transform: scale(1.05); }
.s-nav-logo img { width: 100%; height: 100%; object-fit: cover; border-radius: 12px; }
.s-nav-brand { flex: 1; min-width: 0; }
.s-nav-name {
  font-size: .97rem; font-weight: 800;
  color: <?= $navTextColor ?>;
  line-height: 1.2; white-space: nowrap;
  overflow: hidden; text-overflow: ellipsis;
}
.s-nav-sub { font-size: .65rem; color: <?= $navSubColor ?>; }
.s-nav-right { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }

.live-chip {
  display: flex; align-items: center; gap: .3rem;
  background: rgba(16,185,129,.12); border: 1px solid rgba(16,185,129,.25);
  border-radius: 20px; padding: .22rem .65rem;
  font-size: .65rem; font-weight: 700; color: #34d399;
}
.live-dot { width: 6px; height: 6px; border-radius: 50%; background: #34d399; animation: livePulse 1.4s ease-in-out infinite; }
@keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.75)} }

.nav-btn {
  height: 38px; min-width: 38px; border-radius: 10px;
  border: 1px solid var(--border);
  background: <?= $isLight ? 'rgba(0,0,0,.03)' : 'rgba(255,255,255,.04)' ?>;
  color: <?= $navBtnColor ?>;
  display: flex; align-items: center; justify-content: center; gap: .4rem;
  font-size: .8rem; font-weight: 600; cursor: pointer;
  transition: all .18s; padding: 0 .75rem; text-decoration: none; flex-shrink: 0;
}
.nav-btn:hover { background: color-mix(in srgb,var(--acc) 15%,transparent); border-color: var(--border2); color: var(--acc); }
.nav-btn.wa { background: rgba(16,185,129,.12); border-color: rgba(16,185,129,.25); color: #34d399; }
.nav-btn.wa:hover { background: rgba(16,185,129,.22); }
.cart-btn-count {
  background: var(--acc); color: #fff;
  width: 18px; height: 18px; border-radius: 50%;
  font-size: .58rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
}

/* ─────────────────── HERO VARIANTS ─────────────────── */

/* --- GRADIENT hero (default) --- */
.s-hero-gradient {
  position: relative; overflow: hidden;
  background: linear-gradient(160deg, color-mix(in srgb,var(--acc) 20%, <?= $t['hero_from'] ?>) 0%, <?= $t['hero_to'] ?> 75%);
  padding: 4rem 2rem 3rem;
  text-align: center;
}
.s-hero-gradient::before {
  content: '';
  position: absolute; inset: 0; pointer-events: none;
  background: radial-gradient(ellipse 70% 60% at 50% -10%, color-mix(in srgb,var(--acc) 22%,transparent), transparent 65%);
}
.s-hero-gradient::after {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 2px;
  background: linear-gradient(90deg, transparent 5%, var(--acc) 35%, var(--acc2) 65%, transparent 95%);
  opacity: .6;
}

/* --- MINIMAL hero --- */
.s-hero-minimal {
  border-bottom: 1px solid var(--border);
  padding: 2.5rem 2rem 2rem;
  text-align: left;
  max-width: 1280px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 2rem;
}

/* --- BOLD hero --- */
.s-hero-bold {
  position: relative; overflow: hidden;
  background: linear-gradient(135deg, <?= $t['hero_from'] ?>, <?= $t['hero_to'] ?>);
  padding: 5rem 2rem 4rem;
  text-align: center;
}
.s-hero-bold::before {
  content: '';
  position: absolute; inset: 0; pointer-events: none;
  background:
    radial-gradient(circle at 20% 50%, color-mix(in srgb,var(--acc) 18%,transparent) 0%, transparent 50%),
    radial-gradient(circle at 80% 50%, color-mix(in srgb,var(--acc2) 12%,transparent) 0%, transparent 50%);
}
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: .4rem;
  background: color-mix(in srgb,var(--acc) 12%,transparent);
  border: 1px solid color-mix(in srgb,var(--acc) 28%,transparent);
  border-radius: 20px; padding: .28rem .9rem;
  font-size: .7rem; font-weight: 700; color: var(--acc2);
  margin-bottom: 1rem; letter-spacing: .3px;
}
.hero-title {
  font-size: clamp(1.85rem,5vw,3.2rem); font-weight: 900;
  color: <?= $isLight ? '#0f172a' : '#fff' ?>; letter-spacing: -.04em;
  line-height: 1.1; margin-bottom: .5rem;
}
.hero-title span { color: var(--acc); }
.hero-tagline {
  font-size: 1rem; font-weight: 500;
  color: <?= $isLight ? 'rgba(15,23,42,.6)' : 'var(--txt2)' ?>;
  margin-bottom: .6rem;
}
.hero-desc {
  font-size: .9rem;
  color: <?= $isLight ? 'rgba(15,23,42,.55)' : 'var(--txt2)' ?>;
  max-width: 540px; margin: 0 auto 1.75rem;
  line-height: 1.65;
}
.hero-meta { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; margin-top: .5rem; }
.hero-meta-item {
  display: flex; align-items: center; gap: .35rem;
  background: <?= $isLight ? 'rgba(0,0,0,.04)' : 'rgba(255,255,255,.05)' ?>;
  border: 1px solid var(--border);
  border-radius: 20px; padding: .28rem .85rem;
  font-size: .72rem; color: var(--txt2);
}
.hero-meta-item i { color: var(--acc); }
.hero-cta-btns { display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; margin-bottom: 1.5rem; }
.hero-cta-btn {
  display: inline-flex; align-items: center; gap: .45rem;
  background: linear-gradient(135deg, var(--acc), var(--acc2));
  color: #fff; border: none; border-radius: 12px;
  padding: .75rem 1.8rem; font-size: .9rem; font-weight: 800;
  cursor: pointer; text-decoration: none; transition: all .2s;
  box-shadow: 0 6px 20px color-mix(in srgb, var(--acc) 35%, transparent);
  font-family: var(--font);
}
.hero-cta-btn:hover { transform: translateY(-2px); color: #fff; box-shadow: 0 10px 28px color-mix(in srgb, var(--acc) 45%, transparent); }

/* ─────────────────── FREE DELIVERY BADGE ─────────────────── */
.free-del-badge {
  display: inline-flex; align-items: center; gap: .35rem;
  background: color-mix(in srgb,#10b981 12%,transparent);
  border: 1px solid rgba(16,185,129,.28);
  border-radius: 20px; padding: .3rem .9rem;
  font-size: .72rem; font-weight: 700; color: #34d399;
  margin: .75rem auto 0; display: flex; width: fit-content;
}

/* ─────────────────── SEARCH + CATEGORIES TOOLBAR ─────────────────── */
.s-toolbar {
  background: color-mix(in srgb, var(--bg) 94%, transparent);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border);
  padding: .85rem 1.25rem;
  position: sticky; top: var(--nav-h); z-index: 190;
}
.s-toolbar-inner { max-width: 1280px; margin: 0 auto; display: flex; flex-direction: column; gap: .65rem; }

.s-search-wrap { position: relative; }
.s-search {
  width: 100%; padding: .65rem 1rem .65rem 2.75rem;
  background: <?= $isLight ? '#fff' : 'rgba(255,255,255,.05)' ?>;
  border: 1.5px solid var(--border);
  border-radius: 12px; color: var(--txt); font-size: .875rem;
  outline: none; font-family: var(--font); transition: all .2s;
  box-shadow: <?= $isLight ? '0 1px 4px rgba(0,0,0,.06)' : 'none' ?>;
}
.s-search::placeholder { color: var(--txt3); }
.s-search:focus { border-color: var(--border2); box-shadow: 0 0 0 3px color-mix(in srgb,var(--acc) 12%,transparent); }
.s-search-ico { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: var(--txt3); font-size: .9rem; pointer-events: none; }
.s-search-clear { position: absolute; right: .75rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--txt2); cursor: pointer; display: none; font-size: .9rem; padding: .2rem; }

.cat-scroll { display: flex; gap: .45rem; overflow-x: auto; scrollbar-width: none; padding-bottom: 2px; }
.cat-scroll::-webkit-scrollbar { display: none; }
.cat-pill {
  flex-shrink: 0; padding: .32rem .95rem; border-radius: 20px;
  border: 1.5px solid var(--border);
  background: <?= $isLight ? 'rgba(0,0,0,.02)' : 'rgba(255,255,255,.03)' ?>;
  font-size: .75rem; font-weight: 600; cursor: pointer;
  transition: all .18s; color: var(--txt2); white-space: nowrap;
  font-family: var(--font);
}
.cat-pill:hover { border-color: var(--border2); color: var(--acc); }
.cat-pill.active { background: var(--acc); border-color: var(--acc); color: #fff; }

/* ─────────────────── FEATURED SECTION ─────────────────── */
.s-featured {
  max-width: 1280px; margin: 1.5rem auto 0; padding: 0 1.25rem;
}
.s-featured-title {
  font-size: .85rem; font-weight: 800;
  color: <?= $isLight ? '#0f172a' : '#fff' ?>;
  display: flex; align-items: center; gap: .45rem;
  margin-bottom: .85rem;
}
.s-featured-title i { color: var(--acc); }
.s-featured-scroll {
  display: flex; gap: .75rem; overflow-x: auto;
  scrollbar-width: none; padding-bottom: 4px;
}
.s-featured-scroll::-webkit-scrollbar { display: none; }
.feat-card {
  flex-shrink: 0; width: 150px;
  background: <?= $isLight ? '#fff' : 'var(--card)' ?>;
  border: 1.5px solid var(--border);
  border-radius: var(--radius-sm);
  overflow: hidden; cursor: pointer;
  transition: all .22s;
  box-shadow: <?= $isLight ? '0 2px 8px rgba(0,0,0,.06)' : 'none' ?>;
}
.feat-card:hover {
  border-color: var(--border2);
  transform: translateY(-3px);
  box-shadow: 0 8px 24px color-mix(in srgb, var(--acc) 15%, transparent);
}
.feat-img {
  width: 100%; height: 100px; overflow: hidden;
  background: color-mix(in srgb, var(--acc) 8%, var(--card));
  display: flex; align-items: center; justify-content: center;
}
.feat-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .3s; }
.feat-card:hover .feat-img img { transform: scale(1.08); }
.feat-img-placeholder { font-size: 2rem; opacity: .4; }
.feat-info { padding: .55rem .65rem; }
.feat-name { font-size: .72rem; font-weight: 700; color: <?= $isLight ? '#0f172a' : '#fff' ?>; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.feat-price { font-size: .78rem; font-weight: 900; color: var(--acc2); margin-top: .12rem; }

/* ─────────────────── PRODUCT GRID ─────────────────── */
.s-main { max-width: 1280px; margin: 0 auto; padding: 1.5rem 1.25rem 6rem; }

.s-grid-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
.s-grid-count { font-size: .78rem; color: var(--txt2); font-weight: 600; }
.s-grid-sort {
  background: <?= $sortBg ?>; border: 1px solid var(--border);
  border-radius: 8px; color: <?= $sortColor ?>; font-size: .75rem;
  padding: .3rem .6rem; outline: none; font-family: var(--font); cursor: pointer;
}
.s-grid-sort option { background: <?= $sortOptBg ?>; }

.s-grid {
  display: grid;
  grid-template-columns: <?= $gridCss ?>;
  gap: 1rem;
}

.p-card {
  background: <?= $isLight ? '#fff' : 'var(--card)' ?>;
  border: 1.5px solid var(--border);
  border-radius: var(--radius); overflow: hidden;
  cursor: pointer; transition: all .22s; position: relative;
  display: flex; flex-direction: column;
  box-shadow: <?= $isLight ? '0 2px 8px rgba(0,0,0,.06)' : 'none' ?>;
}
.p-card:hover {
  border-color: var(--border2);
  transform: translateY(-4px);
  box-shadow: <?= $cardHoverShadow ?>, 0 0 0 1px color-mix(in srgb,var(--acc) 18%,transparent);
}
.p-card-img {
  width: 100%; aspect-ratio: 1; overflow: hidden;
  background: color-mix(in srgb, var(--acc) 7%, <?= $isLight ? '#f8fafc' : 'var(--card)' ?>);
  display: flex; align-items: center; justify-content: center; position: relative;
}
.p-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .32s; }
.p-card:hover .p-card-img img { transform: scale(1.06); }
.p-card-emoji { font-size: 2.5rem; opacity: .4; }
.p-card-badge {
  position: absolute; top: .5rem; left: .5rem;
  background: var(--acc); color: #fff;
  border-radius: 6px; padding: .18rem .5rem;
  font-size: .6rem; font-weight: 700; letter-spacing: .3px;
}
.p-card-body { padding: .85rem .85rem 1rem; flex: 1; display: flex; flex-direction: column; }
.p-card-cat { font-size: .62rem; font-weight: 700; color: var(--acc2); text-transform: uppercase; letter-spacing: .5px; margin-bottom: .3rem; }
.p-card-name { font-size: .85rem; font-weight: 700; color: <?= $isLight ? '#0f172a' : '#fff' ?>; line-height: 1.35; margin-bottom: .4rem; flex: 1; }
.p-card-desc { font-size: .7rem; color: var(--txt2); line-height: 1.4; margin-bottom: .5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.p-card-footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; gap: .4rem; }
.p-price { font-size: 1.05rem; font-weight: 900; color: <?= $isLight ? 'var(--acc)' : 'var(--acc2)' ?>; line-height: 1.1; }
.p-price sub { font-size: .63rem; font-weight: 500; color: var(--txt2); vertical-align: baseline; }

.p-add {
  width: 36px; height: 36px; border-radius: 10px;
  background: var(--acc); border: none; color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.05rem; cursor: pointer; transition: all .18s; flex-shrink: 0;
  box-shadow: 0 4px 12px color-mix(in srgb,var(--acc) 35%,transparent);
}
.p-add:hover { background: var(--acc2); transform: scale(1.1); }

.p-qty-ctrl { display: none; align-items: center; gap: .35rem; }
.p-card.in-cart .p-add { display: none; }
.p-card.in-cart .p-qty-ctrl { display: flex; }
.p-qty-btn {
  width: 30px; height: 30px; border-radius: 8px;
  border: 1px solid var(--border);
  background: <?= $isLight ? 'rgba(0,0,0,.04)' : 'rgba(255,255,255,.06)' ?>;
  color: var(--txt); font-size: .9rem; cursor: pointer;
  display: flex; align-items: center; justify-content: center; font-weight: 700;
  transition: all .15s;
}
.p-qty-btn:hover { background: color-mix(in srgb,var(--acc) 22%,transparent); border-color: var(--border2); color: var(--acc); }
.p-qty-num { font-size: .85rem; font-weight: 800; min-width: 20px; text-align: center; color: <?= $isLight ? '#0f172a' : '#fff' ?>; }

/* ─────────────────── CART DRAWER ─────────────────── */
.cart-overlay {
  position: fixed; inset: 0; background: rgba(0,0,0,.6);
  backdrop-filter: blur(6px); z-index: 500;
  opacity: 0; pointer-events: none; transition: opacity .28s;
}
.cart-overlay.open { opacity: 1; pointer-events: auto; }
.cart-drawer {
  position: fixed; top: 0; right: 0; bottom: 0;
  width: min(var(--cart-w), 100vw);
  background: linear-gradient(180deg, <?= $t['card'] ?> 0%, <?= $t['bg'] ?> 100%);
  border-left: 1px solid var(--border);
  z-index: 501; display: flex; flex-direction: column;
  transform: translateX(100%); transition: transform .32s cubic-bezier(.22,.68,0,1.2);
  box-shadow: -12px 0 48px rgba(0,0,0,.45);
}
.cart-drawer.open { transform: translateX(0); }
.cart-head {
  padding: 1.2rem 1.4rem; border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: .75rem;
}
.cart-head-title { flex: 1; font-size: 1rem; font-weight: 800; color: <?= $isLight ? '#0f172a' : '#fff' ?>; }
.cart-head-count { background: var(--acc); color: #fff; border-radius: 20px; padding: .15rem .55rem; font-size: .68rem; font-weight: 800; }
.cart-close {
  background: <?= $isLight ? 'rgba(0,0,0,.05)' : 'rgba(255,255,255,.06)' ?>;
  border: 1px solid var(--border); color: var(--txt2);
  width: 32px; height: 32px; border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: .95rem; transition: all .18s; flex-shrink: 0;
}
.cart-close:hover { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.3); color: #f87171; }
.cart-items { flex: 1; overflow-y: auto; padding: 1rem 1.4rem; }
.cart-items::-webkit-scrollbar { width: 4px; }
.cart-items::-webkit-scrollbar-thumb { background: rgba(128,128,128,.15); border-radius: 4px; }
.cart-empty { text-align: center; padding: 3rem 1rem; color: var(--txt2); }
.cart-empty i { font-size: 3rem; display: block; margin-bottom: .75rem; opacity: .18; }
.ci { display: flex; gap: .75rem; padding: .75rem 0; border-bottom: 1px solid var(--border); align-items: center; }
.ci-img {
  width: 52px; height: 52px; border-radius: 10px; overflow: hidden; flex-shrink: 0;
  background: color-mix(in srgb,var(--acc) 8%, <?= $isLight ? '#f8fafc' : 'var(--card)' ?>);
  display: flex; align-items: center; justify-content: center;
}
.ci-img img { width: 100%; height: 100%; object-fit: cover; }
.ci-info { flex: 1; min-width: 0; }
.ci-name { font-size: .82rem; font-weight: 700; color: <?= $isLight ? '#0f172a' : '#fff' ?>; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ci-price { font-size: .78rem; color: var(--acc2); font-weight: 700; margin-top: .18rem; }
.ci-qty { display: flex; align-items: center; gap: .35rem; flex-shrink: 0; }
.ci-btn {
  width: 26px; height: 26px; border-radius: 7px;
  border: 1px solid var(--border);
  background: <?= $isLight ? 'rgba(0,0,0,.04)' : 'rgba(255,255,255,.05)' ?>;
  color: var(--txt); font-size: .82rem; cursor: pointer;
  display: flex; align-items: center; justify-content: center; font-weight: 700; transition: all .15s;
}
.ci-btn:hover { background: color-mix(in srgb,var(--acc) 20%,transparent); border-color: var(--border2); }
.ci-n { font-size: .82rem; font-weight: 800; min-width: 20px; text-align: center; color: <?= $isLight ? '#0f172a' : '#fff' ?>; }
.cart-foot { padding: 1.2rem 1.4rem; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: .75rem; }
.cart-total-row { display: flex; justify-content: space-between; align-items: center; }
.cart-total-lbl { font-size: .82rem; color: var(--txt2); font-weight: 600; }
.cart-total-val { font-size: 1.3rem; font-weight: 900; color: <?= $isLight ? '#0f172a' : '#fff' ?>; }
.btn-checkout {
  width: 100%; padding: .9rem; border-radius: 12px;
  background: linear-gradient(135deg, var(--acc), var(--acc2));
  border: none; color: #fff; font-size: .9rem; font-weight: 800;
  cursor: pointer; transition: all .2s;
  display: flex; align-items: center; justify-content: center; gap: .5rem;
  box-shadow: 0 6px 20px color-mix(in srgb, var(--acc) 35%, transparent);
  font-family: var(--font);
}
.btn-checkout:hover { transform: translateY(-1px); box-shadow: 0 10px 28px color-mix(in srgb, var(--acc) 45%, transparent); }

/* ─────────────────── ORDER BOTTOM SHEET ─────────────────── */
.order-overlay {
  position: fixed; inset: 0; background: rgba(0,0,0,.72);
  backdrop-filter: blur(8px); z-index: 600;
  display: flex; align-items: flex-end; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .25s;
}
.order-overlay.open { opacity: 1; pointer-events: auto; }
.order-sheet {
  width: 100%; max-width: 580px;
  background: <?= $t['card'] ?>;
  border: 1px solid var(--border);
  border-radius: 24px 24px 0 0; padding: 1.5rem;
  transform: translateY(60px); transition: transform .32s cubic-bezier(.22,.68,0,1.2);
  max-height: 92vh; overflow-y: auto;
}
.order-sheet::-webkit-scrollbar { width: 4px; }
.order-sheet::-webkit-scrollbar-thumb { background: rgba(128,128,128,.15); border-radius: 4px; }
.order-overlay.open .order-sheet { transform: translateY(0); }
.sheet-handle { width: 36px; height: 4px; background: rgba(128,128,128,.2); border-radius: 2px; margin: 0 auto 1.25rem; }
.sheet-title { font-size: 1.05rem; font-weight: 800; color: <?= $isLight ? '#0f172a' : '#fff' ?>; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }
.sheet-title i { color: var(--acc); }
.form-field { margin-bottom: .85rem; }
.form-lbl { font-size: .72rem; font-weight: 700; color: var(--txt2); margin-bottom: .35rem; display: block; text-transform: uppercase; letter-spacing: .4px; }
.form-inp {
  width: 100%; padding: .68rem .9rem;
  background: <?= $isLight ? 'rgba(0,0,0,.03)' : 'rgba(255,255,255,.04)' ?>;
  border: 1.5px solid var(--border);
  border-radius: 10px; color: var(--txt); font-size: .875rem;
  outline: none; font-family: var(--font); transition: all .18s;
}
.form-inp::placeholder { color: var(--txt3); }
.form-inp:focus { border-color: var(--border2); background: <?= $isLight ? 'rgba(0,0,0,.05)' : 'rgba(255,255,255,.06)' ?>; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.order-summary-mini {
  background: <?= $isLight ? 'rgba(0,0,0,.03)' : 'rgba(255,255,255,.03)' ?>;
  border: 1px solid var(--border);
  border-radius: 12px; padding: .85rem 1rem; margin-bottom: 1rem;
}
.osm-row { display: flex; justify-content: space-between; font-size: .78rem; color: var(--txt2); padding: .2rem 0; }
.osm-total { font-size: .95rem; font-weight: 800; color: <?= $isLight ? '#0f172a' : '#fff' ?>; border-top: 1px solid var(--border); margin-top: .4rem; padding-top: .5rem; }
.pay-opts { display: flex; gap: .5rem; flex-wrap: wrap; }
.pay-opt {
  flex: 1; min-width: 100px; padding: .6rem .75rem; border-radius: 10px;
  border: 1.5px solid var(--border);
  background: <?= $isLight ? 'rgba(0,0,0,.02)' : 'rgba(255,255,255,.03)' ?>;
  cursor: pointer; transition: all .18s; text-align: center;
}
.pay-opt:hover { border-color: var(--border2); }
.pay-opt.selected { border-color: var(--acc); background: color-mix(in srgb, var(--acc) 10%, transparent); }
.pay-opt i { font-size: 1.2rem; display: block; margin-bottom: .2rem; }
.pay-opt span { font-size: .7rem; font-weight: 700; color: var(--txt2); }
.pay-opt.selected span { color: var(--acc2); }
.btn-wa {
  width: 100%; padding: .88rem; border-radius: 12px;
  background: linear-gradient(135deg,#22c55e,#16a34a);
  border: none; color: #fff; font-size: .9rem; font-weight: 800;
  cursor: pointer; display: flex; align-items: center; justify-content: center; gap: .6rem;
  transition: all .2s; font-family: var(--font);
  box-shadow: 0 6px 20px rgba(34,197,94,.3); margin-bottom: .5rem;
}
.btn-wa:hover { transform: translateY(-1px); box-shadow: 0 10px 28px rgba(34,197,94,.4); }
.btn-db {
  width: 100%; padding: .75rem; border-radius: 12px;
  background: color-mix(in srgb,var(--acc) 15%,<?= $isLight ? 'rgba(0,0,0,.03)' : 'rgba(255,255,255,.04)' ?>);
  border: 1.5px solid var(--border2); color: var(--acc2);
  font-size: .82rem; font-weight: 700; cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: .5rem;
  transition: all .2s; font-family: var(--font);
}
.btn-db:hover { background: color-mix(in srgb,var(--acc) 22%,transparent); }

/* ─────────────────── SUCCESS STATE ─────────────────── */
.success-screen { text-align: center; padding: 2.5rem 1rem; display: none; flex-direction: column; align-items: center; }
.success-screen.show { display: flex; }
.success-icon {
  width: 76px; height: 76px; border-radius: 50%;
  background: linear-gradient(135deg,#22c55e,#4ade80);
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem; margin-bottom: 1rem;
  box-shadow: 0 8px 24px rgba(34,197,94,.35);
  animation: popIn .4s cubic-bezier(.175,.885,.32,1.275) forwards;
}
@keyframes popIn { from{transform:scale(.5);opacity:0} to{transform:scale(1);opacity:1} }
.success-title { font-size: 1.2rem; font-weight: 900; color: <?= $isLight ? '#0f172a' : '#fff' ?>; margin-bottom: .4rem; }
.success-sub { font-size: .85rem; color: var(--txt2); margin-bottom: 1rem; line-height: 1.55; }
.order-badge {
  background: <?= $isLight ? 'rgba(0,0,0,.04)' : 'rgba(255,255,255,.05)' ?>;
  border: 1px solid var(--border);
  border-radius: 10px; padding: .6rem 1.2rem;
  font-size: .9rem; font-weight: 800; color: var(--acc2);
  font-family: monospace; letter-spacing: .5px; margin-bottom: 1.5rem;
}

/* ─────────────────── TOAST ─────────────────── */
.s-toast {
  position: fixed; bottom: 1.5rem; left: 50%;
  transform: translateX(-50%) translateY(80px);
  background: <?= $isLight ? '#fff' : 'var(--card)' ?>;
  border: 1px solid var(--border2);
  border-radius: 14px; padding: .6rem 1.2rem;
  display: flex; align-items: center; gap: .5rem;
  font-size: .82rem; font-weight: 600; color: var(--txt);
  z-index: 9999; transition: transform .3s cubic-bezier(.22,.68,0,1.2), opacity .3s;
  opacity: 0; white-space: nowrap;
  box-shadow: 0 8px 24px rgba(0,0,0,<?= $isLight ? '.12' : '.4' ?>);
}
.s-toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }

/* ─────────────────── FOOTER ─────────────────── */
.s-footer {
  border-top: 1px solid var(--border);
  padding: 2.5rem 1.5rem 2rem;
  margin-top: 2rem;
  background: color-mix(in srgb, var(--bg) 97%, transparent);
}
.s-footer-inner { max-width: 1280px; margin: 0 auto; }
.s-footer-top {
  display: flex; gap: 2rem; flex-wrap: wrap;
  margin-bottom: 1.5rem; align-items: flex-start;
}
.s-footer-brand { flex: 1; min-width: 200px; }
.s-footer-logo {
  width: 42px; height: 42px; border-radius: 12px;
  background: linear-gradient(135deg, var(--acc), var(--acc2));
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem; font-weight: 900; color: #fff;
  margin-bottom: .75rem; overflow: hidden;
}
.s-footer-logo img { width: 100%; height: 100%; object-fit: cover; border-radius: 12px; }
.s-footer-name { font-size: .95rem; font-weight: 800; color: <?= $isLight ? '#0f172a' : '#fff' ?>; margin-bottom: .3rem; }
.s-footer-tagline { font-size: .78rem; color: var(--txt2); line-height: 1.5; max-width: 240px; }
.s-footer-col { min-width: 140px; }
.s-footer-col-title { font-size: .68rem; font-weight: 800; color: var(--acc2); text-transform: uppercase; letter-spacing: .8px; margin-bottom: .65rem; }
.s-footer-link {
  display: flex; align-items: center; gap: .4rem;
  font-size: .8rem; color: var(--txt2); text-decoration: none;
  margin-bottom: .4rem; transition: color .18s;
}
.s-footer-link:hover { color: var(--acc); }
.s-footer-link i { font-size: .85rem; width: 18px; }
.s-footer-social { display: flex; gap: .5rem; margin-top: .5rem; }
.soc-btn {
  width: 34px; height: 34px; border-radius: 9px;
  background: <?= $isLight ? 'rgba(0,0,0,.05)' : 'rgba(255,255,255,.06)' ?>;
  border: 1px solid var(--border);
  display: flex; align-items: center; justify-content: center;
  color: var(--txt2); font-size: .95rem;
  text-decoration: none; transition: all .18s;
}
.soc-btn:hover { background: color-mix(in srgb,var(--acc) 15%,transparent); border-color: var(--border2); color: var(--acc); }
.s-footer-divider { border: none; border-top: 1px solid var(--border); margin: 0 0 1rem; }
.s-footer-bottom {
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: .5rem;
  font-size: .72rem; color: var(--txt3);
}
.s-footer-bottom a { color: var(--acc2); text-decoration: none; }

/* ─────────────────── NOT FOUND ─────────────────── */
.nf-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; text-align: center; padding: 2rem; background: var(--bg); }
.nf-box { max-width: 420px; }
.nf-icon { font-size: 4.5rem; opacity: .12; display: block; margin-bottom: 1.25rem; color: var(--txt); }
.nf-title { font-size: 1.6rem; font-weight: 900; color: <?= $isLight ? '#0f172a' : 'rgba(255,255,255,.85)' ?>; margin-bottom: .5rem; }
.nf-text { font-size: .9rem; color: var(--txt2); margin-bottom: 1.5rem; line-height: 1.6; }
.nf-btn {
  display: inline-flex; align-items: center; gap: .4rem;
  border: 1.5px solid var(--border); border-radius: 12px;
  padding: .65rem 1.5rem; color: var(--txt2); text-decoration: none;
  font-size: .85rem; font-weight: 600; transition: all .2s;
}
.nf-btn:hover { border-color: var(--border2); color: var(--acc); }

/* ─────────────────── RESPONSIVE ─────────────────── */
@media (max-width: 768px) {
  .s-grid { grid-template-columns: repeat(2, 1fr) !important; gap: .65rem; }
  .hero-title { font-size: 1.7rem; }
  .s-main { padding: 1.25rem .85rem 6rem; }
  .s-nav { padding: 0 1rem; }
  .live-chip span { display: none; }
  .form-row { grid-template-columns: 1fr; gap: .65rem; }
  :root { --cart-w: 100vw; }
  .s-footer-top { gap: 1.5rem; }
}
@media (max-width: 400px) {
  .p-card-body { padding: .65rem .65rem .75rem; }
  .p-price { font-size: .95rem; }
  .hero-title { font-size: 1.45rem; }
}

<?php if ($isPreview): ?>
/* Preview mode indicator */
.preview-badge {
  position: fixed; bottom: 1rem; right: 1rem;
  background: rgba(99,102,241,.9); color: #fff;
  border-radius: 20px; padding: .35rem .85rem;
  font-size: .68rem; font-weight: 800;
  z-index: 9998; backdrop-filter: blur(8px);
  pointer-events: none;
  font-family: 'Inter',sans-serif;
}
<?php endif; ?>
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
    <p class="nf-text"><strong style="color:<?= $isLight ? '#0f172a' : '#fff' ?>"><?= htmlspecialchars($storeName) ?></strong> is setting up their store. Please check back soon!</p>
    <a href="/landing.php" class="nf-btn"><i class="bi bi-arrow-left"></i> Back to Stockora</a>
  </div>
</div>

<?php else: ?>

<?php /* ── ANNOUNCEMENT BAR ── */
if ($storeAnnOn && $storeAnn): ?>
<div class="ann-bar">
  <?= htmlspecialchars($storeAnn) ?>
</div>
<?php endif; ?>

<!-- ═══════════ NAVBAR ═══════════ -->
<nav class="s-nav">
  <a class="s-nav-logo" href="#top" aria-label="Store Home">
    <?php if ($shopLogo): ?>
      <img src="<?= htmlspecialchars($shopLogo) ?>" alt="Logo">
    <?php else: ?>
      <?= mb_strtoupper(mb_substr($storeName,0,1)) ?>
    <?php endif; ?>
  </a>
  <div class="s-nav-brand">
    <div class="s-nav-name"><?= htmlspecialchars($storeName) ?></div>
    <div class="s-nav-sub">
      <?= htmlspecialchars($storeCat) ?><?= $storeCity ? ' · '.htmlspecialchars($storeCity) : '' ?>
    </div>
  </div>
  <div class="s-nav-right">
    <div class="live-chip"><div class="live-dot"></div><span>Live</span></div>
    <?php if ($storeWa || $storePhone): ?>
    <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" class="nav-btn wa d-none d-sm-flex">
      <i class="bi bi-whatsapp"></i><span class="d-none d-md-inline" style="font-family:var(--font)">WhatsApp</span>
    </a>
    <?php endif; ?>
    <button class="nav-btn" onclick="openCart()" aria-label="Cart" id="cartNavBtn">
      <i class="bi bi-bag-fill"></i>
      <span class="cart-btn-count" id="cartNavCount" style="display:none">0</span>
    </button>
  </div>
</nav>

<!-- ═══════════ HERO ═══════════ -->
<?php if ($storeHero !== 'none'): ?>

<?php if ($storeHero === 'minimal'): ?>
<div class="s-hero-minimal" id="top">
  <div>
    <div class="hero-eyebrow"><i class="bi bi-shop-window"></i><?= htmlspecialchars($storeCat) ?></div>
    <h1 class="hero-title"><?= htmlspecialchars($storeName) ?></h1>
    <?php if ($storeTagline): ?><p class="hero-tagline"><?= htmlspecialchars($storeTagline) ?></p><?php endif; ?>
    <div class="hero-meta" style="justify-content:flex-start;margin-top:.75rem">
      <?php if ($storeCity): ?><div class="hero-meta-item"><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($storeCity) ?></div><?php endif; ?>
      <?php if ($storePhone): ?><div class="hero-meta-item"><i class="bi bi-telephone-fill"></i><?= htmlspecialchars($storePhone) ?></div><?php endif; ?>
      <div class="hero-meta-item"><i class="bi bi-box-seam-fill"></i><?= count($products) ?> Products</div>
    </div>
  </div>
  <button class="hero-cta-btn" onclick="document.getElementById('prodGrid')?.scrollIntoView({behavior:'smooth'})">
    <i class="bi bi-grid-3x3-gap-fill"></i> Shop Now
  </button>
</div>

<?php elseif ($storeHero === 'bold'): ?>
<section class="s-hero-bold" id="top">
  <div style="position:relative;z-index:1;text-align:center;">
    <div class="hero-eyebrow"><i class="bi bi-stars"></i><?= htmlspecialchars($storeCat) ?></div>
    <h1 class="hero-title" style="font-size:clamp(2.2rem,6vw,3.8rem)">
      <?php
        $parts = explode(' ', $storeName, 2);
        echo htmlspecialchars($parts[0]);
        if (!empty($parts[1])) echo ' <span>'.htmlspecialchars($parts[1]).'</span>';
      ?>
    </h1>
    <?php if ($storeTagline): ?><p class="hero-tagline" style="font-size:1.1rem"><?= htmlspecialchars($storeTagline) ?></p><?php endif; ?>
    <?php if ($storeDesc): ?><p class="hero-desc"><?= htmlspecialchars($storeDesc) ?></p><?php endif; ?>
    <div class="hero-cta-btns">
      <button class="hero-cta-btn" onclick="document.getElementById('prodGrid')?.scrollIntoView({behavior:'smooth'})">
        <i class="bi bi-bag-fill"></i> Shop Collection
      </button>
      <?php if ($storeWa || $storePhone): ?>
      <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" class="hero-cta-btn" style="background:rgba(34,197,94,.85)">
        <i class="bi bi-whatsapp"></i> WhatsApp
      </a>
      <?php endif; ?>
    </div>
    <div class="hero-meta">
      <?php if ($storeCity): ?><div class="hero-meta-item"><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($storeCity) ?></div><?php endif; ?>
      <div class="hero-meta-item"><i class="bi bi-box-seam-fill"></i><?= count($products) ?> Products</div>
      <div class="hero-meta-item"><i class="bi bi-truck"></i>Cash on Delivery</div>
      <?php if ($storeFreeMin > 0): ?>
      <div class="hero-meta-item" style="color:#34d399;border-color:rgba(16,185,129,.3)"><i class="bi bi-gift-fill"></i>Free delivery above <?= $storeCurrency ?> <?= number_format($storeFreeMin) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php else: /* gradient (default) */ ?>
<section class="s-hero-gradient" id="top">
  <div style="position:relative;z-index:1">
    <div class="hero-eyebrow"><i class="bi bi-shop-window"></i><?= htmlspecialchars($storeCat) ?></div>
    <h1 class="hero-title">
      <?php
        $parts = explode(' ', $storeName, 2);
        echo htmlspecialchars($parts[0]);
        if (!empty($parts[1])) echo ' <span>'.htmlspecialchars($parts[1]).'</span>';
      ?>
    </h1>
    <?php if ($storeTagline): ?><p class="hero-tagline"><?= htmlspecialchars($storeTagline) ?></p><?php endif; ?>
    <?php if ($storeDesc): ?>
    <p class="hero-desc"><?= htmlspecialchars($storeDesc) ?></p>
    <?php else: ?>
    <p class="hero-desc">Discover our full range of products at the best prices. Fast delivery &amp; easy ordering.</p>
    <?php endif; ?>
    <?php if ($storeFreeMin > 0): ?>
    <div class="free-del-badge"><i class="bi bi-gift-fill"></i>Free delivery on orders above <?= htmlspecialchars($storeCurrency) ?> <?= number_format($storeFreeMin) ?></div>
    <?php endif; ?>
    <div class="hero-meta">
      <?php if ($storeCity): ?><div class="hero-meta-item"><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($storeCity) ?></div><?php endif; ?>
      <?php if ($storePhone): ?><div class="hero-meta-item"><i class="bi bi-telephone-fill"></i><?= htmlspecialchars($storePhone) ?></div><?php endif; ?>
      <div class="hero-meta-item"><i class="bi bi-box-seam-fill"></i><?= count($products) ?> Products</div>
      <div class="hero-meta-item"><i class="bi bi-truck"></i>Cash on Delivery</div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php endif; /* end hero */ ?>

<!-- ═══════════ FEATURED PRODUCTS ═══════════ -->
<?php if ($storeShowFeatured && count($products) >= 4): ?>
<div class="s-featured">
  <div class="s-featured-title"><i class="bi bi-fire"></i> Featured Products</div>
  <div class="s-featured-scroll">
    <?php foreach (array_slice($products, 0, 12) as $fp):
      $fpImg = !empty($fp['image']) ? '/assets/uploads/'.htmlspecialchars($fp['image']) : null;
      $fpSafe = addslashes(htmlspecialchars($fp['name']));
    ?>
    <div class="feat-card" onclick="addToCart(<?= (int)$fp['id'] ?>, '<?= $fpSafe ?>', <?= (float)$fp['retail_price'] ?>)">
      <div class="feat-img">
        <?php if ($fpImg): ?>
          <img src="<?= $fpImg ?>" alt="<?= htmlspecialchars($fp['name']) ?>" loading="lazy">
        <?php else: ?>
          <span class="feat-img-placeholder">🛍️</span>
        <?php endif; ?>
      </div>
      <div class="feat-info">
        <div class="feat-name"><?= htmlspecialchars($fp['name']) ?></div>
        <div class="feat-price"><?= htmlspecialchars($storeCurrency) ?> <?= number_format((float)$fp['retail_price']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- ═══════════ SEARCH + CATEGORIES ═══════════ -->
<?php if ($storeShowSearch || ($storeShowCats && !empty($categories))): ?>
<div class="s-toolbar">
  <div class="s-toolbar-inner">
    <?php if ($storeShowSearch): ?>
    <div class="s-search-wrap">
      <i class="bi bi-search s-search-ico"></i>
      <input type="search" class="s-search" id="sSearch" placeholder="Search products…"
             oninput="doSearch(this.value)" onsearch="doSearch(this.value)"
             aria-label="Search products">
      <button class="s-search-clear" id="searchClear" onclick="clearSearch()" aria-label="Clear search">
        <i class="bi bi-x-circle-fill"></i>
      </button>
    </div>
    <?php endif; ?>
    <?php if ($storeShowCats && !empty($categories)): ?>
    <div class="cat-scroll" id="catScroll">
      <div class="cat-pill active" onclick="filterCat('all',this)">All</div>
      <?php foreach ($categories as $cid => $cname): ?>
      <div class="cat-pill" onclick="filterCat('<?= (int)$cid ?>',this)"><?= htmlspecialchars($cname) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- ═══════════ PRODUCT GRID ═══════════ -->
<main class="s-main" id="prodGrid">
  <?php if (empty($products)): ?>
  <div style="text-align:center;padding:4rem 1rem;color:var(--txt2);">
    <i class="bi bi-box-seam" style="font-size:3rem;display:block;margin-bottom:.75rem;opacity:.12;"></i>
    <p style="font-size:.9rem;">No products available yet. Check back soon!</p>
  </div>
  <?php else: ?>
  <div class="s-grid-header">
    <span class="s-grid-count" id="gridCount"><?= count($products) ?> products</span>
    <select class="s-grid-sort" onchange="sortGrid(this.value)" aria-label="Sort products">
      <option value="default">Default</option>
      <option value="price_asc">Price: Low → High</option>
      <option value="price_desc">Price: High → Low</option>
      <option value="name_asc">Name A → Z</option>
    </select>
  </div>
  <div class="s-grid" id="productGrid">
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
        <?php if ($pStock <= 5 && $pStock > 0): ?>
          <div class="p-card-badge">Low Stock</div>
        <?php endif; ?>
      </div>

      <div class="p-card-body">
        <?php if ($pCat): ?><div class="p-card-cat"><?= $pCat ?></div><?php endif; ?>
        <div class="p-card-name"><?= $pName ?></div>
        <?php if ($pDesc): ?><div class="p-card-desc"><?= $pDesc ?></div><?php endif; ?>
        <div class="p-card-footer">
          <div>
            <div class="p-price"><?= htmlspecialchars($storeCurrency) ?> <?= $pPriceFmt ?><sub>/<?= $pUnit ?></sub></div>
          </div>
          <div class="p-qty-ctrl" id="qctrl-<?= $pid ?>">
            <button class="p-qty-btn" onclick="event.stopPropagation();chQty(<?= $pid ?>,-1)" aria-label="Decrease">−</button>
            <span class="p-qty-num" id="qnum-<?= $pid ?>">1</span>
            <button class="p-qty-btn" onclick="event.stopPropagation();chQty(<?= $pid ?>,1)" aria-label="Increase">+</button>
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

<!-- ═══════════ FOOTER ═══════════ -->
<footer class="s-footer">
  <div class="s-footer-inner">
    <div class="s-footer-top">

      <!-- Brand -->
      <div class="s-footer-brand">
        <div class="s-footer-logo">
          <?php if ($shopLogo): ?>
            <img src="<?= htmlspecialchars($shopLogo) ?>" alt="Logo">
          <?php else: ?>
            <?= mb_strtoupper(mb_substr($storeName,0,1)) ?>
          <?php endif; ?>
        </div>
        <div class="s-footer-name"><?= htmlspecialchars($storeName) ?></div>
        <?php if ($storeTagline): ?>
        <div class="s-footer-tagline"><?= htmlspecialchars($storeTagline) ?></div>
        <?php elseif ($storeDesc): ?>
        <div class="s-footer-tagline"><?= htmlspecialchars(mb_strimwidth($storeDesc, 0, 120, '…')) ?></div>
        <?php endif; ?>
        <!-- Social links -->
        <?php if ($storeFacebook || $storeInstagram || $storeTiktok || $storeWa): ?>
        <div class="s-footer-social" style="margin-top:.75rem">
          <?php if ($storeFacebook): ?>
          <a href="<?= htmlspecialchars($storeFacebook) ?>" target="_blank" rel="noopener" class="soc-btn" style="color:#1877f2" title="Facebook"><i class="bi bi-facebook"></i></a>
          <?php endif; ?>
          <?php if ($storeInstagram): ?>
          <a href="<?= htmlspecialchars($storeInstagram) ?>" target="_blank" rel="noopener" class="soc-btn" style="color:#e1306c" title="Instagram"><i class="bi bi-instagram"></i></a>
          <?php endif; ?>
          <?php if ($storeTiktok): ?>
          <a href="<?= htmlspecialchars($storeTiktok) ?>" target="_blank" rel="noopener" class="soc-btn" style="color:#fe2c55" title="TikTok"><i class="bi bi-tiktok"></i></a>
          <?php endif; ?>
          <?php if ($waNumRaw): ?>
          <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" rel="noopener" class="soc-btn" style="color:#25d366" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Contact -->
      <?php if ($storePhone || $storeAddress || $storeCity): ?>
      <div class="s-footer-col">
        <div class="s-footer-col-title">Contact</div>
        <?php if ($storePhone): ?>
        <a href="tel:<?= htmlspecialchars($storePhone) ?>" class="s-footer-link"><i class="bi bi-telephone-fill"></i><?= htmlspecialchars($storePhone) ?></a>
        <?php endif; ?>
        <?php if ($waNumRaw): ?>
        <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" class="s-footer-link"><i class="bi bi-whatsapp"></i><?= htmlspecialchars($storeWa ?: $storePhone) ?></a>
        <?php endif; ?>
        <?php if ($storeCity): ?>
        <a href="#" class="s-footer-link"><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($storeCity) ?></a>
        <?php endif; ?>
        <?php if ($storeAddress): ?>
        <a href="#" class="s-footer-link" style="font-size:.72rem"><i class="bi bi-pin-map-fill"></i><?= htmlspecialchars($storeAddress) ?></a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Quick actions -->
      <div class="s-footer-col">
        <div class="s-footer-col-title">Quick</div>
        <a href="#top" class="s-footer-link"><i class="bi bi-arrow-up-circle"></i>Back to Top</a>
        <a href="#" onclick="openCart();return false;" class="s-footer-link"><i class="bi bi-bag-fill"></i>View Cart</a>
        <?php if ($waNumRaw): ?>
        <a href="https://wa.me/<?= $waNumRaw ?>" target="_blank" class="s-footer-link"><i class="bi bi-chat-dots-fill"></i>Chat with Us</a>
        <?php endif; ?>
        <div class="s-footer-link" style="cursor:default"><i class="bi bi-truck"></i>Cash on Delivery</div>
        <?php if ($storeFreeMin > 0): ?>
        <div class="s-footer-link" style="cursor:default;color:#34d399"><i class="bi bi-gift-fill"></i>Free delivery above <?= htmlspecialchars($storeCurrency) ?> <?= number_format($storeFreeMin) ?></div>
        <?php endif; ?>
      </div>

    </div>
    <hr class="s-footer-divider">
    <div class="s-footer-bottom">
      <span>
        <?php if ($storeFooterTxt): ?>
          <?= htmlspecialchars($storeFooterTxt) ?>
        <?php else: ?>
          © <?= date('Y') ?> <?= htmlspecialchars($storeName) ?>. All rights reserved.
        <?php endif; ?>
      </span>
      <span>Powered by <a href="/landing.php" target="_blank">Stockora AI</a></span>
    </div>
  </div>
</footer>

<!-- ═══════════ CART DRAWER ═══════════ -->
<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>
<aside class="cart-drawer" id="cartDrawer">
  <div class="cart-head">
    <i class="bi bi-bag-fill" style="color:var(--acc);font-size:1.1rem;"></i>
    <div class="cart-head-title">Your Cart</div>
    <span class="cart-head-count" id="cartHeadCount">0</span>
    <button class="cart-close" onclick="closeCart()" aria-label="Close cart"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="cart-items" id="cartItemsEl">
    <div class="cart-empty" id="cartEmptyMsg">
      <i class="bi bi-bag"></i>
      <p style="font-size:.85rem">Your cart is empty.<br>Tap any product to add it!</p>
    </div>
  </div>
  <div class="cart-foot" id="cartFoot" style="display:none;">
    <div class="cart-total-row">
      <span class="cart-total-lbl">Total Amount</span>
      <div class="cart-total-val"><span id="cartTotalVal"><?= htmlspecialchars($storeCurrency) ?> 0</span></div>
    </div>
    <?php if ($storeFreeMin > 0): ?>
    <div id="freeDelInfo" style="font-size:.72rem;color:#34d399;text-align:center;display:none;padding:.2rem 0">
      <i class="bi bi-gift-fill"></i> <span id="freeDelMsg"></span>
    </div>
    <?php endif; ?>
    <button class="btn-checkout" onclick="openOrder()">
      <i class="bi bi-credit-card-fill"></i> Proceed to Order
    </button>
  </div>
</aside>

<!-- ═══════════ ORDER BOTTOM SHEET ═══════════ -->
<div class="order-overlay" id="orderOverlay">
  <div class="order-sheet" onclick="event.stopPropagation()">
    <div class="sheet-handle"></div>

    <div id="orderFormWrap">
      <div class="sheet-title"><i class="bi bi-clipboard-check-fill"></i> Complete Your Order</div>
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
      <button onclick="closeOrder()" style="width:100%;margin-top:.5rem;background:none;border:none;color:var(--txt2);font-size:.8rem;cursor:pointer;padding:.4rem;font-family:var(--font);">← Back to Cart</button>
    </div>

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

<?php if ($isPreview): ?>
<div class="preview-badge">⚡ Preview Mode</div>
<?php endif; ?>

<script>
/* ═══════════════════════════════════════════════
   STOCKORA STORE v3 — Cart · Orders · Filters
   ═══════════════════════════════════════════════ */
var CART     = {};
var PAY      = 'cod';
var SLUG     = '<?= addslashes($slug) ?>';
var WA       = '<?= $waNumRaw ?>';
var SHOP_NM  = '<?= addslashes(htmlspecialchars($storeName)) ?>';
var CURRENCY = '<?= addslashes(htmlspecialchars($storeCurrency)) ?>';
var FREE_MIN = <?= $storeFreeMin ?>;

/* ─── Add / Change ─── */
function addToCart(id, name, price) {
  id = parseInt(id);
  if (!CART[id]) {
    CART[id] = {id:id, name:name, price:parseFloat(price), qty:1};
    var card = document.getElementById('pcard-'+id);
    if (card) { card.classList.add('in-cart'); }
    var qn = document.getElementById('qnum-'+id);
    if (qn) qn.textContent = 1;
  } else {
    CART[id].qty++;
    var qn = document.getElementById('qnum-'+id);
    if (qn) qn.textContent = CART[id].qty;
  }
  updateCartUI();
  toast('✓ Added: '+name);
}

function chQty(id, delta) {
  id = parseInt(id);
  if (!CART[id]) return;
  CART[id].qty = Math.max(0, CART[id].qty + delta);
  if (CART[id].qty === 0) {
    delete CART[id];
    var card = document.getElementById('pcard-'+id);
    if (card) card.classList.remove('in-cart');
    var qn = document.getElementById('qnum-'+id);
    if (qn) qn.textContent = 1;
  } else {
    var qn = document.getElementById('qnum-'+id);
    if (qn) qn.textContent = CART[id].qty;
  }
  updateCartUI();
}

function cartInc(id) {
  id = parseInt(id);
  if (CART[id]) { CART[id].qty++; renderCartItems(); updateCartUI(); }
}
function cartDec(id) {
  id = parseInt(id);
  if (!CART[id]) return;
  CART[id].qty--;
  if (CART[id].qty <= 0) {
    delete CART[id];
    var card = document.getElementById('pcard-'+id);
    if (card) card.classList.remove('in-cart');
    var qn = document.getElementById('qnum-'+id);
    if (qn) qn.textContent = 1;
  }
  renderCartItems(); updateCartUI();
}

function cardClick(id, name, price) {
  if (CART[parseInt(id)]) openCart();
  else addToCart(id, name, price);
}

/* ─── Cart UI ─── */
function updateCartUI() {
  var total=0, count=0;
  Object.values(CART).forEach(function(i){ total+=i.price*i.qty; count+=i.qty; });

  var nc = document.getElementById('cartNavCount');
  if (nc) { nc.textContent=count; nc.style.display=count>0?'flex':'none'; }
  var hc = document.getElementById('cartHeadCount');
  if (hc) hc.textContent = count;
  var tv = document.getElementById('cartTotalVal');
  if (tv) tv.textContent = CURRENCY+' '+Math.round(total).toLocaleString();

  // Free delivery info
  if (FREE_MIN > 0) {
    var fd = document.getElementById('freeDelInfo');
    var fm = document.getElementById('freeDelMsg');
    if (fd && fm && count > 0) {
      fd.style.display = 'block';
      if (total >= FREE_MIN) {
        fm.textContent = 'You qualify for FREE delivery! 🎉';
      } else {
        var rem = Math.round(FREE_MIN - total);
        fm.textContent = 'Add '+CURRENCY+' '+rem.toLocaleString()+' more for FREE delivery!';
      }
    } else if (fd) {
      fd.style.display = 'none';
    }
  }

  var foot = document.getElementById('cartFoot');
  var empt = document.getElementById('cartEmptyMsg');
  if (count > 0) {
    if (foot) foot.style.display = 'flex';
    if (empt) empt.style.display = 'none';
    renderCartItems();
  } else {
    if (foot) foot.style.display = 'none';
    var ci = document.getElementById('cartItemsEl');
    if (ci) ci.innerHTML = '<div class="cart-empty" id="cartEmptyMsg"><i class="bi bi-bag"></i><p style="font-size:.85rem">Your cart is empty.<br>Tap any product to add it!</p></div>';
  }
}

function renderCartItems() {
  var el = document.getElementById('cartItemsEl');
  if (!el) return;
  var items = Object.values(CART);
  if (!items.length) return;
  el.innerHTML = items.map(function(i) {
    return '<div class="ci">'+
      '<div class="ci-img"><span>🛒</span></div>'+
      '<div class="ci-info">'+
        '<div class="ci-name">'+escHtml(i.name)+'</div>'+
        '<div class="ci-price">'+CURRENCY+' '+(Math.round(i.price*i.qty)).toLocaleString()+' ('+i.qty+' × '+CURRENCY+' '+Math.round(i.price).toLocaleString()+')</div>'+
      '</div>'+
      '<div class="ci-qty">'+
        '<button class="ci-btn" onclick="cartDec('+i.id+')">−</button>'+
        '<span class="ci-n">'+i.qty+'</span>'+
        '<button class="ci-btn" onclick="cartInc('+i.id+')">+</button>'+
      '</div>'+
    '</div>';
  }).join('');
}

/* ─── Open / Close ─── */
function openCart() {
  document.getElementById('cartOverlay').classList.add('open');
  document.getElementById('cartDrawer').classList.add('open');
  document.body.style.overflow = 'hidden';
  renderCartItems();
}
function closeCart() {
  document.getElementById('cartOverlay').classList.remove('open');
  document.getElementById('cartDrawer').classList.remove('open');
  document.body.style.overflow = '';
}

function openOrder() {
  closeCart();
  buildOrderSummary();
  document.getElementById('orderFormWrap').style.display = 'block';
  document.getElementById('orderSuccess').classList.remove('show');
  document.getElementById('orderOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeOrder() {
  document.getElementById('orderOverlay').classList.remove('open');
  document.body.style.overflow = '';
}
function closeAllModals() {
  closeOrder(); closeCart();
  CART = {};
  document.querySelectorAll('.p-card').forEach(function(c){ c.classList.remove('in-cart'); });
  document.querySelectorAll('.p-qty-num').forEach(function(q){ q.textContent='1'; });
  updateCartUI();
}

function buildOrderSummary() {
  var items = Object.values(CART);
  var total = items.reduce(function(s,i){ return s+i.price*i.qty; }, 0);
  var html = '';
  items.slice(0,4).forEach(function(i){
    html += '<div class="osm-row"><span>'+escHtml(i.name)+' ×'+i.qty+'</span><span>'+CURRENCY+' '+Math.round(i.price*i.qty).toLocaleString()+'</span></div>';
  });
  if (items.length > 4) html += '<div class="osm-row"><span>+ '+(items.length-4)+' more items</span><span></span></div>';
  html += '<div class="osm-row osm-total"><span>Total</span><span style="color:var(--acc2)">'+CURRENCY+' '+Math.round(total).toLocaleString()+'</span></div>';
  document.getElementById('orderSummaryMini').innerHTML = html;
}

function selectPay(val, el) {
  PAY = val;
  document.querySelectorAll('.pay-opt').forEach(function(e){ e.classList.remove('selected'); });
  el.classList.add('selected');
}

/* ─── WhatsApp Order ─── */
function placeOrderWA() {
  var name  = document.getElementById('custName').value.trim();
  var phone = document.getElementById('custPhone').value.trim();
  if (!name || !phone) { toast('⚠ Please enter name & phone','warn'); return; }
  var items = Object.values(CART);
  if (!items.length) { toast('Cart is empty'); return; }
  var total = items.reduce(function(s,i){ return s+i.price*i.qty; },0);
  var addr  = document.getElementById('custAddr').value.trim();
  var note  = document.getElementById('custNote').value.trim();

  var msg = '🛍 *New Order — '+SHOP_NM+'*\n';
  msg += '━━━━━━━━━━━━━━━━\n';
  items.forEach(function(i){ msg += '• '+i.name+' × '+i.qty+' — *'+CURRENCY+' '+Math.round(i.price*i.qty).toLocaleString()+'*\n'; });
  msg += '━━━━━━━━━━━━━━━━\n';
  msg += '💰 *Total: '+CURRENCY+' '+Math.round(total).toLocaleString()+'*\n';
  msg += '💳 Payment: '+PAY.toUpperCase()+'\n';
  msg += '👤 Name: '+name+'\n';
  msg += '📞 Phone: '+phone+'\n';
  if (addr) msg += '📍 Address: '+addr+'\n';
  if (note) msg += '📝 Note: '+note+'\n';

  window.open('https://wa.me/'+WA+'?text='+encodeURIComponent(msg),'_blank');
  placeOrderDB(true);
}

/* ─── DB Order ─── */
function placeOrderDB(silent) {
  var name  = document.getElementById('custName').value.trim();
  var phone = document.getElementById('custPhone').value.trim();
  if (!silent && (!name || !phone)) { toast('⚠ Name & phone required','warn'); return; }
  var items = Object.values(CART);
  if (!items.length) { toast('Cart is empty'); return; }

  var btn = document.getElementById('btnDB');
  if (!silent && btn) { btn.innerHTML='<i class="bi bi-hourglass-split"></i> Sending...'; btn.disabled=true; }

  fetch(window.location.pathname+'?s='+encodeURIComponent(SLUG)+'&action=place_order', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({
      slug:             SLUG,
      customer_name:    name,
      customer_phone:   phone,
      customer_address: document.getElementById('custAddr').value.trim(),
      customer_note:    document.getElementById('custNote').value.trim(),
      payment_method:   PAY,
      items: items.map(function(i){ return{id:i.id,name:i.name,price:i.price,qty:i.qty}; })
    })
  })
  .then(function(r){ return r.json(); })
  .then(function(d){
    if (!silent && btn){ btn.innerHTML='<i class="bi bi-send-fill"></i> Send Order to Store'; btn.disabled=false; }
    if (!silent) {
      if (d.success) {
        document.getElementById('successOrderNum').textContent = d.order_number;
        <?php if ($waNumRaw): ?>
        var swa = document.getElementById('successWaBtn');
        if (swa) swa.href = 'https://wa.me/<?= $waNumRaw ?>?text='+encodeURIComponent('Hi! I just placed order '+d.order_number+' for '+CURRENCY+' '+parseFloat(d.total).toLocaleString());
        <?php endif; ?>
        document.getElementById('orderFormWrap').style.display = 'none';
        document.getElementById('orderSuccess').classList.add('show');
        CART = {};
        document.querySelectorAll('.p-card').forEach(function(c){ c.classList.remove('in-cart'); });
        document.querySelectorAll('.p-qty-num').forEach(function(q){ q.textContent='1'; });
        updateCartUI();
      } else {
        toast('⚠ '+(d.message||'Error'),'warn');
      }
    }
  })
  .catch(function(){
    if (!silent && btn){ btn.innerHTML='<i class="bi bi-send-fill"></i> Send Order to Store'; btn.disabled=false; }
    if (!silent) toast('⚠ Connection error','warn');
  });
}

/* ─── Search ─── */
function doSearch(q) {
  q = q.toLowerCase().trim();
  var cl = document.getElementById('searchClear');
  if (cl) cl.style.display = q ? 'block' : 'none';
  var vis = 0;
  document.querySelectorAll('.p-card').forEach(function(c) {
    var nm  = (c.dataset.name  || '').toLowerCase();
    var cat = (c.dataset.catName || '').toLowerCase();
    var show = !q || nm.includes(q) || cat.includes(q);
    c.style.display = show ? '' : 'none';
    if (show) vis++;
  });
  var gc = document.getElementById('gridCount');
  if (gc) gc.textContent = vis + ' product' + (vis!==1?'s':'');
}
function clearSearch() {
  var inp = document.getElementById('sSearch');
  if (inp) inp.value = '';
  var cl = document.getElementById('searchClear');
  if (cl) cl.style.display = 'none';
  doSearch('');
}

/* ─── Category filter ─── */
var _curCat = 'all';
function filterCat(cat, el) {
  _curCat = cat;
  document.querySelectorAll('.cat-pill').forEach(function(p){ p.classList.remove('active'); });
  el.classList.add('active');
  var vis = 0;
  document.querySelectorAll('.p-card').forEach(function(c) {
    var show = cat==='all' || c.dataset.cat==cat;
    c.style.display = show ? '' : 'none';
    if (show) vis++;
  });
  var gc = document.getElementById('gridCount');
  if (gc) gc.textContent = vis + ' product' + (vis!==1?'s':'');
}

/* ─── Sort ─── */
function sortGrid(val) {
  var grid = document.getElementById('productGrid');
  if (!grid) return;
  var cards = Array.from(grid.querySelectorAll('.p-card'));
  cards.sort(function(a,b) {
    if (val==='price_asc')  return parseFloat(a.dataset.price)-parseFloat(b.dataset.price);
    if (val==='price_desc') return parseFloat(b.dataset.price)-parseFloat(a.dataset.price);
    if (val==='name_asc')   return (a.dataset.name||'').localeCompare(b.dataset.name||'');
    return 0;
  });
  cards.forEach(function(c){ grid.appendChild(c); });
}

/* ─── Toast ─── */
var _toastT;
function toast(msg, type) {
  var el = document.getElementById('sToast');
  var ic = el.querySelector('i');
  if (type==='warn') { ic.className='bi bi-exclamation-triangle-fill'; ic.style.color='#fbbf24'; }
  else               { ic.className='bi bi-check-circle-fill';         ic.style.color='#34d399'; }
  document.getElementById('sToastMsg').textContent = msg;
  el.classList.add('show');
  clearTimeout(_toastT);
  _toastT = setTimeout(function(){ el.classList.remove('show'); }, 2400);
}

/* ─── Util ─── */
function escHtml(s) { var d=document.createElement('div'); d.appendChild(document.createTextNode(s)); return d.innerHTML; }

/* Close order clicking backdrop */
document.getElementById('orderOverlay').addEventListener('click', function(e){ if(e.target===this) closeOrder(); });
</script>

<?php endif; ?>
</body>
</html>
