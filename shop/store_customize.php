<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';
$shopId   = (int)$_SESSION['shop_id'];
$shopName = $_SESSION['shop_name'] ?? 'My Shop';
$pageTitle = 'Store Customizer';
$db = getDB();

/* ── AJAX save customization ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    ob_clean();
    header('Content-Type: application/json');
    if ($_POST['action'] === 'save_customization') {
        $fields = [
            'store_theme','store_name','store_tagline','store_description',
            'store_phone','store_whatsapp','store_city','store_address',
            'store_facebook','store_instagram','store_tiktok',
            'store_announcement','store_announcement_on',
            'store_hero_style','store_show_search','store_show_categories',
            'store_grid_columns','store_show_featured','store_currency',
            'store_free_delivery_min','store_footer_text',
            'store_accent_color','store_font',
        ];
        $upsert = function($key,$val) use ($db,$shopId) {
            $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key=?")->execute([$shopId,$key]);
            $db->prepare("INSERT INTO settings (shop_id,setting_key,setting_value,created_at,updated_at) VALUES(?,?,?,NOW(),NOW())")->execute([$shopId,$key,$val]);
        };
        foreach ($fields as $f) {
            if (isset($_POST[$f])) $upsert($f, sanitize($_POST[$f]));
        }
        echo json_encode(['success'=>true,'message'=>'Saved!']);
    }
    exit;
}

/* ── Load current settings ── */
$rows = $db->prepare("SELECT setting_key,setting_value FROM settings WHERE shop_id=? AND setting_key LIKE 'store_%'");
$rows->execute([$shopId]);
$cfg = [];
foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) $cfg[$r['setting_key']] = $r['setting_value'];

$slug      = $cfg['store_slug'] ?? strtolower(str_replace(' ',' ',$shopName));
$protocol  = (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
$host      = $_SERVER['HTTP_HOST']??'localhost';
$previewUrl= $protocol.'://'.$host.'/store.php?s='.urlencode($slug).'&preview=1';

shopHeader($pageTitle,'commerce_cloud');
?>
<style>
/* ══════════════════════════════════════════════════
   STOCKORA STORE CUSTOMIZER — Shopify Style v1.0
   ══════════════════════════════════════════════════ */
* { box-sizing:border-box; }

/* Override page-content padding for full-height layout */
.page-content { padding:0 !important; overflow:hidden; }

.cz-wrap {
  display:flex; height:calc(100vh - 60px);
  overflow:hidden;
}

/* ── SIDEBAR ── */
.cz-sidebar {
  width:320px; flex-shrink:0;
  background:#0c1220;
  border-right:1px solid rgba(255,255,255,.07);
  display:flex; flex-direction:column;
  overflow:hidden;
}
.cz-top-bar {
  padding:.85rem 1rem;
  border-bottom:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; gap:.6rem;
  background:#0a0e1a;
}
.cz-top-bar a { color:rgba(255,255,255,.4); text-decoration:none; font-size:.82rem; display:flex; align-items:center; gap:.3rem; transition:color .18s; }
.cz-top-bar a:hover { color:#fff; }
.cz-top-bar .sep { color:rgba(255,255,255,.15); }
.cz-title { font-size:.88rem; font-weight:800; color:#fff; }

.cz-nav {
  display:flex; gap:0; padding:.5rem .75rem;
  border-bottom:1px solid rgba(255,255,255,.06);
  overflow-x:auto; scrollbar-width:none;
}
.cz-nav::-webkit-scrollbar { display:none; }
.cz-tab {
  flex-shrink:0; padding:.38rem .7rem; border-radius:8px;
  font-size:.72rem; font-weight:700; color:rgba(255,255,255,.4);
  cursor:pointer; transition:all .18s; white-space:nowrap;
  background:none; border:none;
}
.cz-tab.active { background:rgba(99,102,241,.2); color:#a5b4fc; }
.cz-tab:hover:not(.active) { color:rgba(255,255,255,.75); background:rgba(255,255,255,.05); }

.cz-panels { flex:1; overflow-y:auto; padding:.85rem; scrollbar-width:thin; scrollbar-color:rgba(255,255,255,.1) transparent; }
.cz-panels::-webkit-scrollbar { width:4px; }
.cz-panels::-webkit-scrollbar-thumb { background:rgba(255,255,255,.1); border-radius:4px; }

/* ── SECTION GROUPS ── */
.cz-section { margin-bottom:1.25rem; }
.cz-section-label {
  font-size:.62rem; font-weight:800; color:rgba(255,255,255,.25);
  text-transform:uppercase; letter-spacing:1.2px; margin-bottom:.6rem;
  padding-bottom:.35rem; border-bottom:1px solid rgba(255,255,255,.05);
}
.cz-row { margin-bottom:.7rem; }
.cz-lbl { font-size:.72rem; font-weight:600; color:rgba(255,255,255,.55); margin-bottom:.3rem; display:block; }
.cz-inp, .cz-sel, .cz-ta {
  width:100%; padding:.52rem .75rem;
  background:rgba(255,255,255,.05); border:1.5px solid rgba(255,255,255,.09);
  border-radius:9px; color:#fff; font-size:.8rem;
  outline:none; font-family:'Inter',sans-serif; transition:all .18s;
}
.cz-inp::placeholder, .cz-ta::placeholder { color:rgba(255,255,255,.2); }
.cz-inp:focus, .cz-sel:focus, .cz-ta:focus { border-color:rgba(99,102,241,.5); background:rgba(255,255,255,.08); }
.cz-sel option { background:#1a1a2e; }
.cz-ta { resize:vertical; min-height:60px; }

/* ── COLOR PICKER ROW ── */
.color-row { display:flex; gap:.5rem; flex-wrap:wrap; }
.color-swatch {
  width:32px; height:32px; border-radius:8px; cursor:pointer;
  border:2px solid transparent; transition:all .18s; flex-shrink:0;
}
.color-swatch.active { border-color:#fff; transform:scale(1.15); }
.color-custom { display:flex; align-items:center; gap:.4rem; margin-top:.4rem; }
.color-custom input[type=color] { width:36px; height:28px; border:none; background:none; cursor:pointer; border-radius:6px; overflow:hidden; }

/* ── THEME CARDS — Shopify-style full mockup ── */
.theme-grid { display:grid; grid-template-columns:1fr 1fr; gap:.7rem; }
.theme-card {
  border-radius:12px; overflow:hidden; cursor:pointer;
  border:2px solid rgba(255,255,255,.07); transition:all .25s;
  position:relative; background:#0a0e1a;
  box-shadow:0 4px 16px rgba(0,0,0,.35);
}
.theme-card.active {
  border-color:#6366f1;
  box-shadow:0 0 0 3px rgba(99,102,241,.25), 0 4px 20px rgba(99,102,241,.2);
}
.theme-card:hover:not(.active) { border-color:rgba(99,102,241,.4); transform:translateY(-3px); box-shadow:0 8px 28px rgba(0,0,0,.5); }
.theme-preview {
  height:130px; position:relative; overflow:hidden;
}
/* Mock navbar bar in every preview */
.tp-nav {
  height:16px; display:flex; align-items:center; gap:4px; padding:0 6px;
  position:absolute; top:0; left:0; right:0; z-index:2;
}
.tp-nav-dot { width:28px; height:7px; border-radius:4px; opacity:.9; }
.tp-nav-links { display:flex; gap:3px; margin-left:auto; }
.tp-nav-link  { width:18px; height:5px; border-radius:3px; opacity:.4; }
/* Mock hero */
.tp-hero {
  position:absolute; top:16px; left:0; right:0;
  padding:8px 8px 6px;
  display:flex; flex-direction:column; gap:3px;
}
.tp-hero-title { height:9px; border-radius:4px; width:65%; }
.tp-hero-sub   { height:5px; border-radius:3px; width:45%; opacity:.5; }
.tp-hero-btn   { height:8px; border-radius:4px; width:32%; margin-top:2px; }
/* Mock product cards row */
.tp-grid {
  position:absolute; bottom:6px; left:6px; right:6px;
  display:flex; gap:4px;
}
.tp-card {
  flex:1; border-radius:5px; overflow:hidden;
  display:flex; flex-direction:column;
}
.tp-card-img { height:28px; }
.tp-card-info { padding:3px 3px; display:flex; flex-direction:column; gap:2px; }
.tp-card-name { height:4px; border-radius:2px; width:80%; }
.tp-card-price { height:5px; border-radius:2px; width:50%; }
/* Glow effects */
.tp-glow {
  position:absolute; border-radius:50%; pointer-events:none; z-index:1;
}
/* Active badge */
.theme-check {
  position:absolute; top:.4rem; right:.4rem; z-index:10;
  width:20px; height:20px; border-radius:50%;
  background:linear-gradient(135deg,#6366f1,#8b5cf6);
  display:none; align-items:center; justify-content:center;
  font-size:.65rem; color:#fff;
  box-shadow:0 2px 8px rgba(99,102,241,.5);
}
.theme-card.active .theme-check { display:flex; }
/* Theme footer info */
.theme-foot {
  padding:.5rem .65rem .55rem;
  display:flex; align-items:center; justify-content:space-between;
}
.theme-name { font-size:.72rem; font-weight:800; color:rgba(255,255,255,.85); }
.theme-tag  { font-size:.6rem; font-weight:600; border-radius:20px; padding:.1rem .45rem; }

/* ── TOGGLE ── */
.cz-toggle-row { display:flex; align-items:center; justify-content:space-between; padding:.45rem 0; }
.cz-toggle-lbl { font-size:.78rem; font-weight:600; color:rgba(255,255,255,.65); }
.cz-toggle { position:relative; width:38px; height:20px; flex-shrink:0; }
.cz-toggle input { opacity:0; width:0; height:0; }
.cz-toggle-slider {
  position:absolute; inset:0; background:rgba(255,255,255,.12);
  border-radius:20px; cursor:pointer; transition:.25s;
}
.cz-toggle-slider::before {
  content:''; position:absolute; height:14px; width:14px;
  left:3px; bottom:3px; background:rgba(255,255,255,.5);
  border-radius:50%; transition:.25s;
}
.cz-toggle input:checked + .cz-toggle-slider { background:#6366f1; }
.cz-toggle input:checked + .cz-toggle-slider::before { transform:translateX(18px); background:#fff; }

/* ── SAVE BUTTON BAR ── */
.cz-save-bar {
  padding:.75rem 1rem;
  border-top:1px solid rgba(255,255,255,.07);
  background:#0a0e1a;
  display:flex; gap:.5rem;
}
.btn-save {
  flex:1; padding:.62rem; border-radius:10px;
  background:linear-gradient(135deg,#6366f1,#8b5cf6);
  border:none; color:#fff; font-size:.82rem; font-weight:800;
  cursor:pointer; display:flex; align-items:center; justify-content:center; gap:.4rem;
  transition:all .2s; font-family:'Inter',sans-serif;
}
.btn-save:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(99,102,241,.4); }
.btn-preview-link {
  padding:.62rem .9rem; border-radius:10px;
  background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1);
  color:rgba(255,255,255,.6); font-size:.82rem; font-weight:700;
  cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:.4rem;
  transition:all .18s;
}
.btn-preview-link:hover { background:rgba(255,255,255,.09); color:#fff; }

/* ── PREVIEW AREA ── */
.cz-preview {
  flex:1; display:flex; flex-direction:column;
  background:#070b14; overflow:hidden;
}
.cz-preview-bar {
  height:44px; background:#0a0e1a;
  border-bottom:1px solid rgba(255,255,255,.06);
  display:flex; align-items:center; gap:.75rem; padding:0 1rem;
}
.cz-device-btns { display:flex; gap:.3rem; }
.cz-dev-btn {
  width:30px; height:28px; border-radius:7px;
  background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08);
  color:rgba(255,255,255,.4); cursor:pointer; font-size:.82rem;
  display:flex; align-items:center; justify-content:center; transition:all .18s;
}
.cz-dev-btn.active, .cz-dev-btn:hover { background:rgba(99,102,241,.2); border-color:rgba(99,102,241,.35); color:#a5b4fc; }
.cz-url-bar {
  flex:1; height:26px; border-radius:20px;
  background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; padding:0 .75rem; gap:.4rem;
  font-size:.7rem; color:rgba(255,255,255,.3);
  white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.cz-url-bar i { flex-shrink:0; }
.cz-preview-frame {
  flex:1; border:none; transition:all .35s; display:block; background:#070b14;
}
.cz-preview-frame.mobile { max-width:390px; margin:0 auto; border-left:1px solid rgba(255,255,255,.07); border-right:1px solid rgba(255,255,255,.07); }
.cz-preview-frame.tablet { max-width:768px; margin:0 auto; border-left:1px solid rgba(255,255,255,.07); border-right:1px solid rgba(255,255,255,.07); }

/* ── PANEL visibility ── */
.cz-panel { display:none; }
.cz-panel.active { display:block; }

/* ── Font options ── */
.font-grid { display:grid; grid-template-columns:1fr 1fr; gap:.45rem; }
.font-opt {
  padding:.65rem .65rem .6rem; border-radius:10px; cursor:pointer;
  border:1.5px solid rgba(255,255,255,.08); background:rgba(255,255,255,.03);
  font-size:.88rem; font-weight:700; color:rgba(255,255,255,.65); transition:all .2s;
  text-align:center; line-height:1.2;
}
.font-opt .font-sample { font-size:1rem; font-weight:700; color:rgba(255,255,255,.85); display:block; margin-bottom:.18rem; }
.font-opt .font-meta   { font-size:.6rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px; opacity:.4; }
.font-opt.active { border-color:#6366f1; background:rgba(99,102,241,.14); color:#a5b4fc; }
.font-opt.active .font-sample { color:#c4b5fd; }
.font-opt:hover:not(.active) { border-color:rgba(255,255,255,.22); color:rgba(255,255,255,.9); background:rgba(255,255,255,.05); }

@media(max-width:900px) {
  .cz-sidebar { width:280px; }
}
@media(max-width:700px) {
  .cz-wrap { flex-direction:column; height:auto; }
  .cz-sidebar { width:100%; height:auto; max-height:55vh; }
  .cz-preview { height:50vh; min-height:300px; }
}
</style>

<div class="cz-wrap">

  <!-- ══════════════ SIDEBAR ══════════════ -->
  <div class="cz-sidebar">

    <!-- Top bar -->
    <div class="cz-top-bar">
      <a href="/shop/commerce_cloud.php"><i class="bi bi-arrow-left"></i> Cloud</a>
      <span class="sep">/</span>
      <span class="cz-title">Store Customizer</span>
    </div>

    <!-- Tab nav -->
    <div class="cz-nav">
      <button class="cz-tab active" onclick="showPanel('theme',this)">🎨 Theme</button>
      <button class="cz-tab" onclick="showPanel('store',this)">🏪 Store</button>
      <button class="cz-tab" onclick="showPanel('layout',this)">⚙️ Layout</button>
      <button class="cz-tab" onclick="showPanel('contact',this)">📞 Contact</button>
      <button class="cz-tab" onclick="showPanel('social',this)">📱 Social</button>
    </div>

    <!-- Scrollable panels -->
    <div class="cz-panels">

      <!-- ── THEME PANEL ── -->
      <div class="cz-panel active" id="panel-theme">

        <div class="cz-section">
          <div class="cz-section-label">Theme Style</div>
          <div class="theme-grid" id="themeGrid">

            <!-- ══ Luxe Dark ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'Luxe Dark')==='Luxe Dark'?'active':'' ?>" onclick="selectTheme('Luxe Dark',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#060d1a 0%,#0d1626 100%)">
                <!-- glow -->
                <div class="tp-glow" style="width:80px;height:80px;background:radial-gradient(circle,rgba(99,102,241,.3),transparent 70%);top:-20px;left:20px"></div>
                <!-- navbar -->
                <div class="tp-nav" style="background:rgba(6,13,26,.95)">
                  <div class="tp-nav-dot" style="background:linear-gradient(90deg,#6366f1,#8b5cf6)"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#6366f1"></div>
                    <div class="tp-nav-link" style="background:rgba(255,255,255,.2)"></div>
                    <div class="tp-nav-link" style="background:rgba(255,255,255,.2)"></div>
                  </div>
                </div>
                <!-- hero -->
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:linear-gradient(90deg,#fff,rgba(255,255,255,.7))"></div>
                  <div class="tp-hero-sub" style="background:rgba(255,255,255,.3)"></div>
                  <div class="tp-hero-btn" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)"></div>
                </div>
                <!-- cards -->
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:#0d1626;border:1px solid rgba(99,102,241,.18)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,rgba(99,102,241,.2),rgba(139,92,246,.1))"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(255,255,255,.2)"></div>
                      <div class="tp-card-price" style="background:#8b5cf6"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#07101f">
                <span class="theme-name">Luxe Dark</span>
                <span class="theme-tag" style="background:rgba(99,102,241,.2);color:#a5b4fc">Premium</span>
              </div>
            </div>

            <!-- ══ Pure White ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'')==='Pure White'?'active':'' ?>" onclick="selectTheme('Pure White',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#f8fafc 0%,#eef2ff 100%)">
                <div class="tp-glow" style="width:80px;height:80px;background:radial-gradient(circle,rgba(99,102,241,.12),transparent 70%);top:-15px;right:10px"></div>
                <div class="tp-nav" style="background:rgba(255,255,255,.97);border-bottom:1px solid rgba(0,0,0,.06)">
                  <div class="tp-nav-dot" style="background:#6366f1"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#6366f1"></div>
                    <div class="tp-nav-link" style="background:rgba(0,0,0,.15)"></div>
                    <div class="tp-nav-link" style="background:rgba(0,0,0,.15)"></div>
                  </div>
                </div>
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:#1e293b;width:60%"></div>
                  <div class="tp-hero-sub" style="background:rgba(15,23,42,.3)"></div>
                  <div class="tp-hero-btn" style="background:#6366f1"></div>
                </div>
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);box-shadow:0 2px 6px rgba(0,0,0,.3)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff)"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(0,0,0,.15)"></div>
                      <div class="tp-card-price" style="background:#6366f1"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#f1f5f9;border-top:1px solid rgba(0,0,0,.06)">
                <span class="theme-name" style="color:#1e293b">Pure White</span>
                <span class="theme-tag" style="background:rgba(99,102,241,.12);color:#6366f1">Clean</span>
              </div>
            </div>

            <!-- ══ Neon City ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'')==='Neon City'?'active':'' ?>" onclick="selectTheme('Neon City',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#0d0d1a 0%,#1a0533 100%)">
                <div class="tp-glow" style="width:100px;height:60px;background:radial-gradient(ellipse,rgba(240,171,252,.35),transparent 70%);top:-10px;left:15px"></div>
                <div class="tp-glow" style="width:60px;height:60px;background:radial-gradient(circle,rgba(129,140,248,.25),transparent 70%);bottom:0;right:20px"></div>
                <div class="tp-nav" style="background:rgba(10,10,24,.95)">
                  <div class="tp-nav-dot" style="background:linear-gradient(90deg,#f0abfc,#818cf8);box-shadow:0 0 6px #f0abfc88"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#f0abfc;box-shadow:0 0 4px #f0abfc88"></div>
                    <div class="tp-nav-link" style="background:rgba(240,171,252,.25)"></div>
                    <div class="tp-nav-link" style="background:rgba(240,171,252,.25)"></div>
                  </div>
                </div>
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:linear-gradient(90deg,#f0abfc,#818cf8);box-shadow:0 0 8px rgba(240,171,252,.4)"></div>
                  <div class="tp-hero-sub" style="background:rgba(240,171,252,.3)"></div>
                  <div class="tp-hero-btn" style="background:linear-gradient(135deg,#f0abfc,#c084fc);box-shadow:0 0 8px rgba(240,171,252,.4)"></div>
                </div>
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:#13132a;border:1px solid rgba(240,171,252,.2)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,rgba(240,171,252,.15),rgba(129,140,248,.1))"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(240,171,252,.2)"></div>
                      <div class="tp-card-price" style="background:#f0abfc;box-shadow:0 0 4px rgba(240,171,252,.4)"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#0a0a18">
                <span class="theme-name">Neon City</span>
                <span class="theme-tag" style="background:rgba(240,171,252,.15);color:#f0abfc">Cyber</span>
              </div>
            </div>

            <!-- ══ Forest ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'')==='Forest'?'active':'' ?>" onclick="selectTheme('Forest',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#052e16 0%,#064e3b 100%)">
                <div class="tp-glow" style="width:90px;height:70px;background:radial-gradient(ellipse,rgba(74,222,128,.2),transparent 70%);top:-10px;left:20px"></div>
                <div class="tp-nav" style="background:rgba(4,15,8,.95)">
                  <div class="tp-nav-dot" style="background:linear-gradient(90deg,#4ade80,#22d3ee)"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#4ade80"></div>
                    <div class="tp-nav-link" style="background:rgba(74,222,128,.25)"></div>
                    <div class="tp-nav-link" style="background:rgba(74,222,128,.25)"></div>
                  </div>
                </div>
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:linear-gradient(90deg,#fff,rgba(255,255,255,.7))"></div>
                  <div class="tp-hero-sub" style="background:rgba(240,253,244,.3)"></div>
                  <div class="tp-hero-btn" style="background:linear-gradient(135deg,#4ade80,#22d3ee)"></div>
                </div>
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:#063a1d;border:1px solid rgba(74,222,128,.18)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,rgba(74,222,128,.15),rgba(34,211,238,.08))"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(240,253,244,.2)"></div>
                      <div class="tp-card-price" style="background:#4ade80"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#041f10">
                <span class="theme-name">Forest</span>
                <span class="theme-tag" style="background:rgba(74,222,128,.15);color:#4ade80">Nature</span>
              </div>
            </div>

            <!-- ══ Sunset ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'')==='Sunset'?'active':'' ?>" onclick="selectTheme('Sunset',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#1c0a00 0%,#431407 100%)">
                <div class="tp-glow" style="width:100px;height:70px;background:radial-gradient(ellipse,rgba(251,146,60,.28),transparent 70%);top:-15px;left:10px"></div>
                <div class="tp-nav" style="background:rgba(14,7,0,.95)">
                  <div class="tp-nav-dot" style="background:linear-gradient(90deg,#fb923c,#f43f5e)"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#fb923c"></div>
                    <div class="tp-nav-link" style="background:rgba(251,146,60,.25)"></div>
                    <div class="tp-nav-link" style="background:rgba(251,146,60,.25)"></div>
                  </div>
                </div>
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:linear-gradient(90deg,#fff7ed,rgba(255,247,237,.7))"></div>
                  <div class="tp-hero-sub" style="background:rgba(255,247,237,.3)"></div>
                  <div class="tp-hero-btn" style="background:linear-gradient(135deg,#fb923c,#f43f5e)"></div>
                </div>
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:#261100;border:1px solid rgba(251,146,60,.18)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,rgba(251,146,60,.18),rgba(244,63,94,.08))"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(255,247,237,.2)"></div>
                      <div class="tp-card-price" style="background:linear-gradient(90deg,#fb923c,#fbbf24)"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#140700">
                <span class="theme-name">Sunset</span>
                <span class="theme-tag" style="background:rgba(251,146,60,.18);color:#fb923c">Warm</span>
              </div>
            </div>

            <!-- ══ Ocean Blue ══ -->
            <div class="theme-card <?= ($cfg['store_theme']??'')==='Ocean Blue'?'active':'' ?>" onclick="selectTheme('Ocean Blue',this)">
              <div class="theme-preview" style="background:linear-gradient(160deg,#030d1f 0%,#0c2461 100%)">
                <div class="tp-glow" style="width:90px;height:70px;background:radial-gradient(ellipse,rgba(56,189,248,.25),transparent 70%);top:-10px;right:15px"></div>
                <div class="tp-nav" style="background:rgba(2,8,20,.97)">
                  <div class="tp-nav-dot" style="background:linear-gradient(90deg,#38bdf8,#818cf8)"></div>
                  <div class="tp-nav-links">
                    <div class="tp-nav-link" style="background:#38bdf8"></div>
                    <div class="tp-nav-link" style="background:rgba(56,189,248,.25)"></div>
                    <div class="tp-nav-link" style="background:rgba(56,189,248,.25)"></div>
                  </div>
                </div>
                <div class="tp-hero" style="top:20px">
                  <div class="tp-hero-title" style="background:linear-gradient(90deg,#e0f2fe,rgba(224,242,254,.7))"></div>
                  <div class="tp-hero-sub" style="background:rgba(224,242,254,.3)"></div>
                  <div class="tp-hero-btn" style="background:linear-gradient(135deg,#38bdf8,#818cf8)"></div>
                </div>
                <div class="tp-grid">
                  <?php for($i=0;$i<4;$i++): ?>
                  <div class="tp-card" style="background:#061525;border:1px solid rgba(56,189,248,.18)">
                    <div class="tp-card-img" style="background:linear-gradient(135deg,rgba(56,189,248,.15),rgba(129,140,248,.08))"></div>
                    <div class="tp-card-info">
                      <div class="tp-card-name" style="background:rgba(224,242,254,.2)"></div>
                      <div class="tp-card-price" style="background:#38bdf8"></div>
                    </div>
                  </div>
                  <?php endfor; ?>
                </div>
                <div class="theme-check"><i class="bi bi-check-lg"></i></div>
              </div>
              <div class="theme-foot" style="background:#020b18">
                <span class="theme-name">Ocean Blue</span>
                <span class="theme-tag" style="background:rgba(56,189,248,.15);color:#38bdf8">Deep</span>
              </div>
            </div>

          </div>
        </div>

        <div class="cz-section">
          <div class="cz-section-label">Accent Color</div>
          <div class="color-row" id="colorSwatches">
            <?php
            $accentColors = ['#6366f1'=>'Indigo','#8b5cf6'=>'Violet','#ec4899'=>'Pink','#f43f5e'=>'Rose','#f59e0b'=>'Amber','#10b981'=>'Emerald','#06b6d4'=>'Cyan','#3b82f6'=>'Blue','#ef4444'=>'Red','#ffffff'=>'White'];
            $curAccent = $cfg['store_accent_color'] ?? '#6366f1';
            foreach($accentColors as $hex=>$name): ?>
            <div class="color-swatch <?= $curAccent===$hex?'active':'' ?>"
                 style="background:<?= $hex ?>"
                 title="<?= $name ?>"
                 onclick="selectAccent('<?= $hex ?>',this)"></div>
            <?php endforeach; ?>
          </div>
          <div class="color-custom" style="margin-top:.5rem">
            <input type="color" id="customColor" value="<?= htmlspecialchars($curAccent) ?>" onchange="selectAccent(this.value,null,this)">
            <span style="font-size:.72rem;color:rgba(255,255,255,.4)">Custom color</span>
          </div>
          <input type="hidden" id="accentColorVal" name="store_accent_color" value="<?= htmlspecialchars($curAccent) ?>">
        </div>

        <div class="cz-section">
          <div class="cz-section-label">Font Style</div>
          <div class="font-grid">
            <?php
            $fonts = ['Inter'=>'Modern','Poppins'=>'Rounded','Playfair Display'=>'Elegant','Space Grotesk'=>'Techy','Nunito'=>'Friendly','Roboto'=>'Classic'];
            $curFont = $cfg['store_font'] ?? 'Inter';
            foreach($fonts as $f=>$label): ?>
            <div class="font-opt <?= $curFont===$f?'active':'' ?>"
                 style="font-family:'<?= $f ?>',sans-serif"
                 onclick="selectFont('<?= $f ?>',this)">
              <span class="font-sample"><?= $label ?></span>
              <span class="font-meta"><?= $f ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <input type="hidden" id="fontVal" value="<?= htmlspecialchars($curFont) ?>">
        </div>

      </div><!-- /panel-theme -->

      <!-- ── STORE INFO PANEL ── -->
      <div class="cz-panel" id="panel-store">
        <div class="cz-section">
          <div class="cz-section-label">Store Identity</div>
          <div class="cz-row">
            <label class="cz-lbl">Store Name</label>
            <input class="cz-inp" id="f_store_name" value="<?= htmlspecialchars($cfg['store_name']??$shopName) ?>" placeholder="Ahmed General Store">
          </div>
          <div class="cz-row">
            <label class="cz-lbl">Tagline</label>
            <input class="cz-inp" id="f_store_tagline" value="<?= htmlspecialchars($cfg['store_tagline']??'') ?>" placeholder="Quality products, best prices">
          </div>
          <div class="cz-row">
            <label class="cz-lbl">Description</label>
            <textarea class="cz-ta" id="f_store_description" placeholder="Tell customers about your store..."><?= htmlspecialchars($cfg['store_description']??'') ?></textarea>
          </div>
          <div class="cz-row">
            <label class="cz-lbl">City / Location</label>
            <input class="cz-inp" id="f_store_city" value="<?= htmlspecialchars($cfg['store_city']??'') ?>" placeholder="Karachi, Pakistan">
          </div>
          <div class="cz-row">
            <label class="cz-lbl">Full Address</label>
            <input class="cz-inp" id="f_store_address" value="<?= htmlspecialchars($cfg['store_address']??'') ?>" placeholder="Shop #5, Main Market...">
          </div>
        </div>
        <div class="cz-section">
          <div class="cz-section-label">Announcement Bar</div>
          <div class="cz-toggle-row">
            <span class="cz-toggle-lbl">Show Announcement</span>
            <label class="cz-toggle"><input type="checkbox" id="f_announcement_on" <?= !empty($cfg['store_announcement_on'])?'checked':'' ?>><span class="cz-toggle-slider"></span></label>
          </div>
          <div class="cz-row" style="margin-top:.4rem">
            <input class="cz-inp" id="f_announcement" value="<?= htmlspecialchars($cfg['store_announcement']??'🎉 Free delivery on orders above Rs 1500!') ?>" placeholder="Announcement text...">
          </div>
        </div>
        <div class="cz-section">
          <div class="cz-section-label">Commerce</div>
          <div class="cz-row">
            <label class="cz-lbl">Currency Symbol</label>
            <select class="cz-sel" id="f_currency">
              <?php foreach(['Rs'=>'Rs (PKR)','$'=>'$ (USD)','€'=>'€ (EUR)','£'=>'£ (GBP)','AED'=>'AED (UAE)'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($cfg['store_currency']??'Rs')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cz-row">
            <label class="cz-lbl">Free Delivery Above (amount)</label>
            <input class="cz-inp" id="f_free_delivery" type="number" value="<?= htmlspecialchars($cfg['store_free_delivery_min']??'1500') ?>" placeholder="1500">
          </div>
          <div class="cz-row">
            <label class="cz-lbl">Footer Text</label>
            <input class="cz-inp" id="f_footer_text" value="<?= htmlspecialchars($cfg['store_footer_text']??'') ?>" placeholder="© 2025 My Store. All rights reserved.">
          </div>
        </div>
      </div>

      <!-- ── LAYOUT PANEL ── -->
      <div class="cz-panel" id="panel-layout">
        <div class="cz-section">
          <div class="cz-section-label">Hero Section</div>
          <div class="cz-row">
            <label class="cz-lbl">Hero Style</label>
            <select class="cz-sel" id="f_hero_style">
              <option value="gradient" <?= ($cfg['store_hero_style']??'gradient')==='gradient'?'selected':'' ?>>Gradient Banner</option>
              <option value="minimal"  <?= ($cfg['store_hero_style']??'')==='minimal'?'selected':'' ?>>Minimal Clean</option>
              <option value="bold"     <?= ($cfg['store_hero_style']??'')==='bold'?'selected':'' ?>>Bold Full-Width</option>
              <option value="none"     <?= ($cfg['store_hero_style']??'')==='none'?'selected':'' ?>>No Hero</option>
            </select>
          </div>
          <div class="cz-toggle-row">
            <span class="cz-toggle-lbl">Show Featured Section</span>
            <label class="cz-toggle"><input type="checkbox" id="f_show_featured" <?= ($cfg['store_show_featured']??'1')==='1'?'checked':'' ?>><span class="cz-toggle-slider"></span></label>
          </div>
        </div>
        <div class="cz-section">
          <div class="cz-section-label">Products</div>
          <div class="cz-row">
            <label class="cz-lbl">Grid Columns (desktop)</label>
            <select class="cz-sel" id="f_grid_cols">
              <option value="3" <?= ($cfg['store_grid_columns']??'4')==='3'?'selected':'' ?>>3 Columns</option>
              <option value="4" <?= ($cfg['store_grid_columns']??'4')==='4'?'selected':'' ?>>4 Columns</option>
              <option value="5" <?= ($cfg['store_grid_columns']??'')==='5'?'selected':'' ?>>5 Columns</option>
            </select>
          </div>
          <div class="cz-toggle-row">
            <span class="cz-toggle-lbl">Search Bar</span>
            <label class="cz-toggle"><input type="checkbox" id="f_show_search" <?= ($cfg['store_show_search']??'1')!=='0'?'checked':'' ?>><span class="cz-toggle-slider"></span></label>
          </div>
          <div class="cz-toggle-row">
            <span class="cz-toggle-lbl">Category Filter</span>
            <label class="cz-toggle"><input type="checkbox" id="f_show_categories" <?= ($cfg['store_show_categories']??'1')!=='0'?'checked':'' ?>><span class="cz-toggle-slider"></span></label>
          </div>
        </div>
      </div>

      <!-- ── CONTACT PANEL ── -->
      <div class="cz-panel" id="panel-contact">
        <div class="cz-section">
          <div class="cz-section-label">Contact Info</div>
          <div class="cz-row">
            <label class="cz-lbl"><i class="bi bi-telephone-fill" style="color:#34d399"></i> Phone Number</label>
            <input class="cz-inp" id="f_phone" type="tel" value="<?= htmlspecialchars($cfg['store_phone']??'') ?>" placeholder="03XX-XXXXXXX">
          </div>
          <div class="cz-row">
            <label class="cz-lbl"><i class="bi bi-whatsapp" style="color:#25d366"></i> WhatsApp Number</label>
            <input class="cz-inp" id="f_whatsapp" type="tel" value="<?= htmlspecialchars($cfg['store_whatsapp']??'') ?>" placeholder="923XXXXXXXXX (with country code)">
          </div>
        </div>
      </div>

      <!-- ── SOCIAL PANEL ── -->
      <div class="cz-panel" id="panel-social">
        <div class="cz-section">
          <div class="cz-section-label">Social Media Links</div>
          <div class="cz-row">
            <label class="cz-lbl"><i class="bi bi-facebook" style="color:#1877f2"></i> Facebook</label>
            <input class="cz-inp" id="f_facebook" value="<?= htmlspecialchars($cfg['store_facebook']??'') ?>" placeholder="https://facebook.com/yourpage">
          </div>
          <div class="cz-row">
            <label class="cz-lbl"><i class="bi bi-instagram" style="color:#e1306c"></i> Instagram</label>
            <input class="cz-inp" id="f_instagram" value="<?= htmlspecialchars($cfg['store_instagram']??'') ?>" placeholder="https://instagram.com/yourstore">
          </div>
          <div class="cz-row">
            <label class="cz-lbl"><i class="bi bi-tiktok" style="color:#fe2c55"></i> TikTok</label>
            <input class="cz-inp" id="f_tiktok" value="<?= htmlspecialchars($cfg['store_tiktok']??'') ?>" placeholder="https://tiktok.com/@yourstore">
          </div>
        </div>
      </div>

    </div><!-- /cz-panels -->

    <!-- Save bar -->
    <div class="cz-save-bar">
      <button class="btn-save" onclick="saveCustomization()" id="saveBtn">
        <i class="bi bi-cloud-check-fill"></i> Save Changes
      </button>
      <a class="btn-preview-link" href="<?= htmlspecialchars($previewUrl) ?>" target="_blank" title="Open in new tab">
        <i class="bi bi-box-arrow-up-right"></i>
      </a>
    </div>

  </div><!-- /cz-sidebar -->

  <!-- ══════════════ PREVIEW ══════════════ -->
  <div class="cz-preview">
    <div class="cz-preview-bar">
      <div class="cz-device-btns">
        <button class="cz-dev-btn active" onclick="setDevice('desktop',this)" title="Desktop"><i class="bi bi-display"></i></button>
        <button class="cz-dev-btn" onclick="setDevice('tablet',this)" title="Tablet"><i class="bi bi-tablet-landscape"></i></button>
        <button class="cz-dev-btn" onclick="setDevice('mobile',this)" title="Mobile"><i class="bi bi-phone"></i></button>
      </div>
      <div class="cz-url-bar">
        <i class="bi bi-lock-fill" style="color:#34d399;font-size:.7rem;"></i>
        <?= htmlspecialchars($host.'/store.php?s='.urlencode($slug)) ?>
      </div>
      <button onclick="reloadPreview()" style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:7px;color:rgba(255,255,255,.4);padding:.3rem .5rem;cursor:pointer;font-size:.8rem;" title="Refresh">
        <i class="bi bi-arrow-clockwise"></i>
      </button>
    </div>
    <iframe class="cz-preview-frame" id="previewFrame" src="<?= htmlspecialchars($previewUrl) ?>"></iframe>
  </div>

</div><!-- /cz-wrap -->

<script>
/* ══════════════════════════════════════════════
   CUSTOMIZER JS
   ══════════════════════════════════════════════ */

var _theme  = '<?= addslashes($cfg['store_theme'] ?? 'Luxe Dark') ?>';
var _accent = '<?= addslashes($cfg['store_accent_color'] ?? '#6366f1') ?>';
var _font   = '<?= addslashes($cfg['store_font'] ?? 'Inter') ?>';
var _dirty  = false;
var _reloadTimeout;

// ── Tab switching ──────────────────────────────
function showPanel(id, btn) {
  document.querySelectorAll('.cz-panel').forEach(function(p){ p.classList.remove('active'); });
  document.querySelectorAll('.cz-tab').forEach(function(t){ t.classList.remove('active'); });
  document.getElementById('panel-'+id).classList.add('active');
  btn.classList.add('active');
}

// ── Theme selection ────────────────────────────
function selectTheme(name, card) {
  _theme = name;
  document.querySelectorAll('.theme-card').forEach(function(c){ c.classList.remove('active'); });
  card.classList.add('active');
  triggerPreviewReload();
}

// ── Accent color ───────────────────────────────
function selectAccent(hex, swatch, picker) {
  _accent = hex;
  document.querySelectorAll('.color-swatch').forEach(function(s){ s.classList.remove('active'); });
  if (swatch) swatch.classList.add('active');
  document.getElementById('accentColorVal').value = hex;
  document.getElementById('customColor').value = hex;
  triggerPreviewReload();
}

// ── Font selection ─────────────────────────────
function selectFont(font, el) {
  _font = font;
  document.querySelectorAll('.font-opt').forEach(function(f){ f.classList.remove('active'); });
  el.classList.add('active');
  document.getElementById('fontVal').value = font;
  triggerPreviewReload();
}

// ── Device preview ─────────────────────────────
function setDevice(dev, btn) {
  var frame = document.getElementById('previewFrame');
  document.querySelectorAll('.cz-dev-btn').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');
  frame.className = 'cz-preview-frame ' + (dev !== 'desktop' ? dev : '');
}

// ── Reload iframe with latest values ──────────
function reloadPreview() {
  var frame = document.getElementById('previewFrame');
  var url = '<?= htmlspecialchars($previewUrl) ?>';
  url += '&theme=' + encodeURIComponent(_theme);
  url += '&accent=' + encodeURIComponent(_accent);
  url += '&font=' + encodeURIComponent(_font);
  url += '&name=' + encodeURIComponent(document.getElementById('f_store_name').value||'');
  url += '&tagline=' + encodeURIComponent(document.getElementById('f_store_tagline').value||'');
  url += '&hero=' + encodeURIComponent(document.getElementById('f_hero_style').value||'gradient');
  url += '&ann=' + encodeURIComponent(document.getElementById('f_announcement').value||'');
  url += '&ann_on=' + (document.getElementById('f_announcement_on').checked?'1':'0');
  url += '&t=' + Date.now();
  frame.src = url;
}

function triggerPreviewReload() {
  clearTimeout(_reloadTimeout);
  _reloadTimeout = setTimeout(reloadPreview, 600);
  _dirty = true;
}

// Live-reload on any input change
document.querySelectorAll('.cz-inp, .cz-sel, .cz-ta').forEach(function(el){
  el.addEventListener('input', function(){ triggerPreviewReload(); _dirty=true; });
});
document.querySelectorAll('input[type=checkbox]').forEach(function(el){
  el.addEventListener('change', function(){ triggerPreviewReload(); _dirty=true; });
});

// ── Save ───────────────────────────────────────
function saveCustomization() {
  var btn = document.getElementById('saveBtn');
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';
  btn.disabled = true;

  var fd = new URLSearchParams();
  fd.append('action','save_customization');
  fd.append('store_theme',          _theme);
  fd.append('store_accent_color',   _accent);
  fd.append('store_font',           _font);
  fd.append('store_name',           document.getElementById('f_store_name').value);
  fd.append('store_tagline',        document.getElementById('f_store_tagline').value);
  fd.append('store_description',    document.getElementById('f_store_description').value);
  fd.append('store_city',           document.getElementById('f_store_city').value);
  fd.append('store_address',        document.getElementById('f_store_address').value);
  fd.append('store_announcement',   document.getElementById('f_announcement').value);
  fd.append('store_announcement_on',document.getElementById('f_announcement_on').checked?'1':'0');
  fd.append('store_hero_style',     document.getElementById('f_hero_style').value);
  fd.append('store_grid_columns',   document.getElementById('f_grid_cols').value);
  fd.append('store_show_search',    document.getElementById('f_show_search').checked?'1':'0');
  fd.append('store_show_categories',document.getElementById('f_show_categories').checked?'1':'0');
  fd.append('store_show_featured',  document.getElementById('f_show_featured').checked?'1':'0');
  fd.append('store_currency',       document.getElementById('f_currency').value);
  fd.append('store_free_delivery_min', document.getElementById('f_free_delivery').value);
  fd.append('store_footer_text',    document.getElementById('f_footer_text').value);
  fd.append('store_phone',          document.getElementById('f_phone').value);
  fd.append('store_whatsapp',       document.getElementById('f_whatsapp').value);
  fd.append('store_facebook',       document.getElementById('f_facebook').value);
  fd.append('store_instagram',      document.getElementById('f_instagram').value);
  fd.append('store_tiktok',         document.getElementById('f_tiktok').value);

  fetch(window.location.pathname, {
    method:'POST', body:fd.toString(),
    headers:{'Content-Type':'application/x-www-form-urlencoded'}
  })
  .then(function(r){return r.json();})
  .then(function(d){
    btn.innerHTML = d.success ? '<i class="bi bi-check-circle-fill"></i> Saved!' : '<i class="bi bi-x-circle-fill"></i> Failed';
    btn.disabled = false;
    _dirty = false;
    if (d.success) {
      reloadPreview();
      setTimeout(function(){ btn.innerHTML='<i class="bi bi-cloud-check-fill"></i> Save Changes'; }, 2500);
    }
  })
  .catch(function(){
    btn.innerHTML='<i class="bi bi-x-circle-fill"></i> Error';
    btn.disabled = false;
    setTimeout(function(){ btn.innerHTML='<i class="bi bi-cloud-check-fill"></i> Save Changes'; }, 2000);
  });
}

// Warn on leave if unsaved
window.addEventListener('beforeunload', function(e){
  if (_dirty) { e.preventDefault(); e.returnValue=''; }
});
</script>

<?php shopFooter(); ?>
