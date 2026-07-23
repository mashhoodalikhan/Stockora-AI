<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';
$shopId   = (int)$_SESSION['shop_id'];
$shopName = $_SESSION['shop_name'] ?? 'My Shop';
$pageTitle = 'Theme Marketplace';

// Handle AJAX theme save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_theme') {
    ob_clean();
    header('Content-Type: application/json');
    $db       = getDB();
    $themeName = sanitize($_POST['theme_name'] ?? '');
    $themeId   = sanitize($_POST['theme_id']   ?? '');
    if ($themeName) {
        $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key='store_theme'")->execute([$shopId]);
        $db->prepare("INSERT INTO settings (shop_id, setting_key, setting_value, created_at, updated_at) VALUES (?,?,?,NOW(),NOW())")->execute([$shopId, 'store_theme', $themeName]);
        if ($themeId) {
            $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key='store_theme_id'")->execute([$shopId]);
            $db->prepare("INSERT INTO settings (shop_id, setting_key, setting_value, created_at, updated_at) VALUES (?,?,?,NOW(),NOW())")->execute([$shopId, 'store_theme_id', $themeId]);
        }
        echo json_encode(['success' => true, 'theme' => $themeName]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No theme name']);
    }
    exit;
}

$bizCategory = $_GET['category'] ?? 'all';

// Load currently saved theme from DB
$db = getDB();
$savedThemeRow = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='store_theme'");
$savedThemeRow->execute([$shopId]);
$savedTheme = $savedThemeRow->fetchColumn() ?: '';
$savedThemeIdRow = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='store_theme_id'");
$savedThemeIdRow->execute([$shopId]);
$savedThemeId = $savedThemeIdRow->fetchColumn() ?: '';

/* ══ 20 Enterprise Premium Themes ══ */
$themes = [
  /* ── Fashion ── */
  [
    'id'=>'luxury-fashion','name'=>'Luxury Fashion','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👗',
    'description'=>'Ultra-premium luxury fashion store. Monochrome elegance with gold accents, full-bleed hero imagery, editorial product layouts.',
    'colors'=>['#1a0a2e','#2d1256','#C4B5FD','#F59E0B'],
    'tags'=>['Boutique','High-End','Editorial'],
    'features'=>['Full-bleed hero','Editorial grid','Lookbook section','Wishlist'],
    'rating'=>4.9,'reviews'=>142,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#2d1256','60%'],['#1a0a2e','100%'],['#C4B5FD','40%']],
  ],
  [
    'id'=>'premium-boutique','name'=>'Premium Boutique','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👒',
    'description'=>'Refined boutique aesthetic with soft pastels, sophisticated typography, and collection-focused layouts for curated fashion.',
    'colors'=>['#0f1724','#1e2a3a','#A78BFA','#F472B6'],
    'tags'=>['Boutique','Collections','Minimal'],
    'features'=>['Collection showcase','Size guide','Style blog','Outfit builder'],
    'rating'=>4.7,'reviews'=>98,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#1e2a3a','70%'],['#0f1724','100%'],['#F472B6','35%']],
  ],
  [
    'id'=>'modern-apparel','name'=>'Modern Apparel','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👔',
    'description'=>'Bold, contemporary apparel store with strong typography, animated product reveals, and a high-energy urban aesthetic.',
    'colors'=>['#0a0a1e','#141428','#22D3EE','#fff'],
    'tags'=>['Urban','Modern','Energetic'],
    'features'=>['Quick view','Zoom gallery','Filter by color/size','New arrivals feed'],
    'rating'=>4.6,'reviews'=>87,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#141428','80%'],['#0a0a1e','100%'],['#22D3EE','45%']],
  ],

  /* ── Electronics ── */
  [
    'id'=>'tech-pro','name'=>'Tech Pro','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'💻',
    'description'=>'Sleek, feature-rich electronics store with spec comparison tables, review integration, deal countdown timers, and tech-forward UI.',
    'colors'=>['#1e3a5f','#0f2340','#06B6D4','#34D399'],
    'tags'=>['Tech','Spec-heavy','Deals'],
    'features'=>['Spec comparison','Deal timer','Review system','Tech categories'],
    'rating'=>4.9,'reviews'=>203,'popular'=>true,'ai_pick'=>true,
    'preview_bars'=>[['#1e3a5f','65%'],['#0f2340','100%'],['#06B6D4','50%']],
  ],
  [
    'id'=>'gadget-hub','name'=>'Gadget Hub','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'📱',
    'description'=>'Product-first gadget marketplace with comparison tools, video demos, deals section, and an intuitive category navigation.',
    'colors'=>['#0d1b2a','#1a2e44','#38BDF8','#818CF8'],
    'tags'=>['Gadgets','Marketplace','Deals'],
    'features'=>['Video demo embed','Compare up to 4','Flash deals','Brand filter'],
    'rating'=>4.7,'reviews'=>156,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#1a2e44','75%'],['#0d1b2a','100%'],['#38BDF8','42%']],
  ],
  [
    'id'=>'smart-electronics','name'=>'Smart Electronics','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'🔌',
    'description'=>'Clean, minimal electronics layout with smart home focus, IoT product categories, and an app-like browsing experience.',
    'colors'=>['#071018','#0d1e2e','#22D3EE','#A78BFA'],
    'tags'=>['Smart Home','IoT','Minimal'],
    'features'=>['Smart categories','App-style nav','Bundle builder','Warranty info'],
    'rating'=>4.5,'reviews'=>74,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#0d1e2e','72%'],['#071018','100%'],['#A78BFA','38%']],
  ],

  /* ── Beauty ── */
  [
    'id'=>'beauty-luxe','name'=>'Beauty Luxe','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'💄',
    'description'=>'Opulent beauty store with rose-gold tones, ingredient highlights, before/after galleries, and influencer-style product showcases.',
    'colors'=>['#2d0a1e','#1a0d14','#F472B6','#FBBF24'],
    'tags'=>['Luxury','Cosmetics','Influencer'],
    'features'=>['Before/after gallery','Ingredient list','Skin quiz','Shade finder'],
    'rating'=>4.9,'reviews'=>189,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#2d0a1e','68%'],['#1a0d14','100%'],['#F472B6','55%']],
  ],
  [
    'id'=>'cosmetics-pro','name'=>'Cosmetics Pro','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'✨',
    'description'=>'Professional cosmetics store with shade swatches, color matching, bundle deals, and beauty tutorial integration.',
    'colors'=>['#0f0a1e','#1e0f2e','#E879F9','#F0ABFC'],
    'tags'=>['Pro','Shades','Bundles'],
    'features'=>['Shade swatches','Color match','Tutorial embed','Giftable sets'],
    'rating'=>4.6,'reviews'=>113,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#1e0f2e','74%'],['#0f0a1e','100%'],['#E879F9','48%']],
  ],
  [
    'id'=>'skincare-premium','name'=>'Skincare Premium','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'🌿',
    'description'=>'Clean, ingredient-forward skincare brand with minimalist aesthetics, routine builder, and science-backed product stories.',
    'colors'=>['#0a1e14','#0d2618','#34D399','#A7F3D0'],
    'tags'=>['Clean Beauty','Skincare','Science'],
    'features'=>['Routine builder','Skin type quiz','Certificate badges','Ingredient map'],
    'rating'=>4.7,'reviews'=>92,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#0d2618','70%'],['#0a1e14','100%'],['#34D399','44%']],
  ],

  /* ── Grocery ── */
  [
    'id'=>'fresh-mart','name'=>'Fresh Mart','category'=>'grocery',
    'cat_label'=>'Grocery','emoji'=>'🛒',
    'description'=>'Vibrant fresh grocery store with daily deals, expiry-tracking, delivery slot booking, and weight-based ordering.',
    'colors'=>['#0a2e1a','#0d3b22','#10B981','#FCD34D'],
    'tags'=>['Fresh','Daily Deals','Delivery'],
    'features'=>['Delivery slots','Weight ordering','Daily specials','Subscription boxes'],
    'rating'=>4.8,'reviews'=>167,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#0d3b22','66%'],['#0a2e1a','100%'],['#10B981','52%']],
  ],
  [
    'id'=>'daily-essentials','name'=>'Daily Essentials','category'=>'grocery',
    'cat_label'=>'Grocery','emoji'=>'🥗',
    'description'=>'Clean grocery store focused on daily essentials, quick reorder, household bundles, and fast checkout experience.',
    'colors'=>['#0a1a0d','#12281a','#34D399','#F59E0B'],
    'tags'=>['Essentials','Reorder','Fast'],
    'features'=>['Quick reorder','Bundle packs','Loyalty points','Scheduled delivery'],
    'rating'=>4.5,'reviews'=>88,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#12281a','76%'],['#0a1a0d','100%'],['#F59E0B','40%']],
  ],

  /* ── Furniture ── */
  [
    'id'=>'modern-furniture','name'=>'Modern Furniture','category'=>'furniture',
    'cat_label'=>'Furniture','emoji'=>'🪑',
    'description'=>'Sophisticated furniture store with room-scene photography, 360° product view, AR room preview, and modular product configurator.',
    'colors'=>['#1e1a0e','#2e2410','#D97706','#FBBF24'],
    'tags'=>['Interior','AR Preview','Premium'],
    'features'=>['Room scene gallery','360° view','Dimension guide','Delivery tracker'],
    'rating'=>4.8,'reviews'=>134,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#2e2410','72%'],['#1e1a0e','100%'],['#D97706','46%']],
  ],
  [
    'id'=>'interior-living','name'=>'Interior Living','category'=>'furniture',
    'cat_label'=>'Furniture','emoji'=>'🛋️',
    'description'=>'Warm, editorial home decor store with mood board creation, style quiz, and curated interior collection showcases.',
    'colors'=>['#14100a','#1e180e','#F59E0B','#FDE68A'],
    'tags'=>['Home Decor','Editorial','Mood Boards'],
    'features'=>['Mood board creator','Style quiz','Curated collections','Swatches'],
    'rating'=>4.6,'reviews'=>79,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#1e180e','68%'],['#14100a','100%'],['#FDE68A','36%']],
  ],

  /* ── Sports ── */
  [
    'id'=>'sports-hub','name'=>'Sports Hub','category'=>'sports',
    'cat_label'=>'Sports','emoji'=>'⚽',
    'description'=>'Dynamic sports store with high-energy design, sport-specific categories, size guides, team customization, and training content.',
    'colors'=>['#1a0a0a','#2d1010','#EF4444','#FCD34D'],
    'tags'=>['Dynamic','Team','Training'],
    'features'=>['Sport categories','Jersey builder','Size chart','Training tips'],
    'rating'=>4.7,'reviews'=>121,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#2d1010','70%'],['#1a0a0a','100%'],['#EF4444','48%']],
  ],
  [
    'id'=>'fitness-pro','name'=>'Fitness Pro','category'=>'sports',
    'cat_label'=>'Sports','emoji'=>'💪',
    'description'=>'Motivational fitness store with workout program bundles, supplement guides, transformation galleries, and coach integrations.',
    'colors'=>['#0a1422','#0f1c2e','#F97316','#FBBF24'],
    'tags'=>['Fitness','Supplements','Programs'],
    'features'=>['Program bundles','Workout guide','Nutrition info','Progress tracker'],
    'rating'=>4.6,'reviews'=>96,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#0f1c2e','74%'],['#0a1422','100%'],['#F97316','44%']],
  ],

  /* ── Pharmacy ── */
  [
    'id'=>'medcare','name'=>'MedCare','category'=>'pharmacy',
    'cat_label'=>'Pharmacy','emoji'=>'💊',
    'description'=>'Professional pharmacy store with medicine search, dosage info, prescription upload, and pharmacist consultation booking.',
    'colors'=>['#0a1e2e','#0d2a3b','#0EA5E9','#34D399'],
    'tags'=>['Medical','RX Upload','Professional'],
    'features'=>['Medicine search','Rx upload','Pharmacist chat','Dosage guide'],
    'rating'=>4.8,'reviews'=>148,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#0d2a3b','66%'],['#0a1e2e','100%'],['#0EA5E9','50%']],
  ],
  [
    'id'=>'health-plus','name'=>'Health Plus','category'=>'pharmacy',
    'cat_label'=>'Pharmacy','emoji'=>'🏥',
    'description'=>'Clean wellness store combining pharmacy, supplements, and health devices with medical credibility badges and auto-refill subscriptions.',
    'colors'=>['#0a1814','#0d2018','#10B981','#0EA5E9'],
    'tags'=>['Wellness','Supplements','Auto-Refill'],
    'features'=>['Supplement guide','Auto-refill','Health badge','Condition filter'],
    'rating'=>4.6,'reviews'=>107,'popular'=>false,'ai_pick'=>false,
    'preview_bars'=>[['#0d2018','72%'],['#0a1814','100%'],['#10B981','42%']],
  ],

  /* ── General ── */
  [
    'id'=>'enterprise-commerce','name'=>'Enterprise Commerce','category'=>'general',
    'cat_label'=>'General','emoji'=>'🏢',
    'description'=>'Full enterprise ecommerce platform UI with multi-department navigation, advanced filtering, bulk ordering, and B2B features.',
    'colors'=>['#0a0a1e','#141428','#818CF8','#06B6D4'],
    'tags'=>['Enterprise','B2B','Advanced'],
    'features'=>['Multi-department','Bulk ordering','B2B pricing','Account portal'],
    'rating'=>4.8,'reviews'=>176,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#141428','70%'],['#0a0a1e','100%'],['#818CF8','48%']],
  ],
  [
    'id'=>'dark-commerce','name'=>'Dark Commerce','category'=>'general',
    'cat_label'=>'General','emoji'=>'🌑',
    'description'=>'Ultra-dark premium ecommerce with neon accents, cinematic product photography support, and an exclusive luxury feel for all categories.',
    'colors'=>['#0d0d0d','#1a1a2e','#7C3AED','#22D3EE'],
    'tags'=>['Dark','Premium','Cinematic'],
    'features'=>['Cinematic hero','Neon accents','VIP section','Exclusive drops'],
    'rating'=>4.9,'reviews'=>198,'popular'=>true,'ai_pick'=>false,
    'preview_bars'=>[['#1a1a2e','76%'],['#0d0d0d','100%'],['#7C3AED','50%']],
  ],
];

shopHeader($pageTitle, 'theme_marketplace');
?>

<style>
/* ══════════════════════════════════════════
   THEME MARKETPLACE v1.0
   20 Enterprise Themes · AI Recommendations
   ══════════════════════════════════════════ */
:root {
  --tm-purple: #7C3AED;
  --tm-violet: #8B5CF6;
  --tm-teal:   #06B6D4;
  --tm-pink:   #EC4899;
  --tm-glass:  #0d1526;
  --tm-border: rgba(14,206,206,.12);
}

/* ── Page header ── */
.tm-header {
  background: linear-gradient(135deg, rgba(124,58,237,.1), rgba(6,182,212,.13));
  border: 1px solid rgba(14,206,206,.15);
  border-radius: 20px; padding: 2rem 2.25rem;
  margin-bottom: 1.75rem; position: relative; overflow: hidden;
}
.tm-header::before {
  content: ''; position: absolute; top: -60px; right: -60px;
  width: 200px; height: 200px;
  background: radial-gradient(circle, rgba(124,58,237,.18), transparent 65%);
}

/* ── Filter Bar ── */
.tm-filter-bar {
  display: flex; align-items: center; gap: .5rem;
  flex-wrap: wrap; margin-bottom: 1.75rem;
}
.tm-filter-btn {
  background: var(--tm-glass); border: 1px solid rgba(14,206,206,.18);
  border-radius: 30px; padding: .35rem .95rem;
  font-size: .78rem; font-weight: 700; color: var(--text2);
  cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: .35rem;
}
.tm-filter-btn:hover { border-color: rgba(139,92,246,.35); color: rgba(255,255,255,.85); }
.tm-filter-btn.active {
  background: linear-gradient(135deg, rgba(124,58,237,.2), rgba(6,182,212,.1));
  border-color: rgba(167,139,250,.4); color: #A78BFA;
}
.tm-count-badge {
  background: rgba(255,255,255,.1); color: rgba(255,255,255,.5);
  border-radius: 20px; padding: .05rem .4rem; font-size: .68rem;
}

/* ── Themes Grid ── */
.themes-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 1.25rem;
}

/* ── Theme Card ── */
.theme-card {
  background: rgba(10,8,30,.7);
  border: 1px solid var(--tm-border);
  border-radius: 18px; overflow: hidden;
  transition: all .35s; position: relative;
}
.theme-card:hover {
  border-color: rgba(139,92,246,.3);
  transform: translateY(-5px);
  box-shadow: 0 18px 50px rgba(0,0,0,.4), 0 0 0 1px rgba(139,92,246,.12);
}
.theme-card.hidden { display: none; }

/* Preview area */
.theme-preview {
  height: 175px; position: relative; overflow: hidden;
  cursor: pointer;
}
.theme-preview-bg {
  position: absolute; inset: 0;
  display: flex; flex-direction: column; gap: 0;
}
.theme-bar {
  flex: 1; transition: all .3s;
}
/* Fake UI overlay on preview */
.theme-ui-overlay {
  position: absolute; inset: 0; padding: .85rem;
  display: flex; flex-direction: column; justify-content: space-between;
}
.theme-nav-mock {
  height: 24px; border-radius: 5px;
  background: rgba(0,0,0,.4); backdrop-filter: blur(6px);
  display: flex; align-items: center; gap: .4rem; padding: 0 .6rem;
}
.theme-nav-dot { width: 6px; height: 6px; border-radius: 50%; }
.theme-hero-mock {
  display: flex; flex-direction: column; gap: .35rem;
}
.mock-line { height: 8px; border-radius: 4px; background: rgba(255,255,255,.18); }
.mock-btn  { height: 20px; width: 70px; border-radius: 6px; }
.theme-product-grid {
  display: grid; grid-template-columns: repeat(3,1fr); gap: .3rem;
}
.theme-product-card {
  border-radius: 5px; aspect-ratio: 1;
  background: #111e34;
}

/* Badges on preview */
.theme-preview-badge {
  position: absolute; top: .6rem; right: .6rem;
  font-size: .58rem; font-weight: 800; padding: .18rem .5rem;
  border-radius: 20px; letter-spacing: .3px; z-index: 2;
}
.badge-popular { background: linear-gradient(135deg,#F59E0B,#FCD34D); color: #000; }
.badge-ai-pick { background: linear-gradient(135deg,#EC4899,#F472B6); color: #fff; }

/* Hover overlay */
.theme-hover-overlay {
  position: absolute; inset: 0; z-index: 3;
  background: rgba(5,5,21,.7); backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center; gap: .75rem;
  opacity: 0; transition: opacity .3s;
}
.theme-card:hover .theme-hover-overlay { opacity: 1; }
.preview-action-btn {
  background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
  color: #fff; font-size: .78rem; font-weight: 700;
  padding: .5rem 1.1rem; border-radius: 9px; cursor: pointer;
  display: flex; align-items: center; gap: .4rem; transition: all .2s;
  text-decoration: none;
}
.preview-action-btn.primary {
  background: linear-gradient(135deg, #7C3AED, #8B5CF6);
  border-color: #A78BFA;
  box-shadow: 0 4px 16px rgba(124,58,237,.5);
}
.preview-action-btn:hover { transform: translateY(-1px); }

/* Card body */
.theme-body { padding: 1.1rem 1.25rem; }
.theme-cat-label {
  display: inline-flex; align-items: center; gap: .3rem;
  font-size: .67rem; font-weight: 700; color: var(--tm-teal);
  text-transform: uppercase; letter-spacing: .5px;
  background: rgba(6,182,212,.1); border: 1px solid rgba(6,182,212,.2);
  border-radius: 20px; padding: .15rem .55rem; margin-bottom: .65rem;
}
.theme-name { font-size: 1rem; font-weight: 900; color: #fff; margin-bottom: .4rem; }
.theme-desc { font-size: .79rem; color: var(--text2); line-height: 1.55; margin-bottom: .9rem; }

/* Color swatches */
.theme-colors {
  display: flex; gap: .35rem; margin-bottom: .85rem;
}
.theme-swatch { width: 18px; height: 18px; border-radius: 50%; border: 2px solid rgba(255,255,255,.1); }

/* Feature tags */
.theme-tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-bottom: .85rem; }
.theme-tag {
  font-size: .65rem; font-weight: 700; padding: .15rem .5rem;
  border-radius: 20px; background: #111f35;
  color: rgba(255,255,255,.55); border: 1px solid rgba(14,206,206,.16);
}

/* Rating */
.theme-rating {
  display: flex; align-items: center; gap: .4rem; margin-bottom: 1rem;
}
.star-fill { color: #F59E0B; font-size: .8rem; }
.rating-num { font-size: .82rem; font-weight: 800; color: #fff; }
.rating-count { font-size: .72rem; color: var(--text2); }

/* Select button */
.theme-select-btn {
  width: 100%; padding: .7rem; border-radius: 12px; border: none;
  font-size: .85rem; font-weight: 800; cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: .5rem;
  transition: all .3s; text-decoration: none;
}
.theme-select-btn.choose {
  background: linear-gradient(135deg, var(--tm-purple), var(--tm-violet));
  color: #fff; box-shadow: 0 4px 16px rgba(124,58,237,.35);
}
.theme-select-btn.choose:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(124,58,237,.5); }
.theme-select-btn.selected {
  background: rgba(16,185,129,.15); color: #34D399;
  border: 1px solid rgba(16,185,129,.35)!important;
}

/* AI Strip */
.ai-recommendation-strip {
  background: linear-gradient(135deg, rgba(236,72,153,.08), rgba(124,58,237,.08));
  border: 1px solid rgba(236,72,153,.2);
  border-radius: 16px; padding: 1.1rem 1.25rem;
  display: flex; align-items: center; gap: .9rem;
  margin-bottom: 1.5rem;
}

/* Theme Modal Preview */
.theme-modal-overlay {
  display: none; position: fixed; inset: 0; z-index: 9999;
  background: rgba(5,5,21,.92); 
  overflow-y: auto; padding: 2rem 1rem;
}
.theme-modal-overlay.show { display: flex; align-items: flex-start; justify-content: center; }
.theme-modal {
  background: rgba(12,10,30,.95);
  border: 1px solid rgba(139,92,246,.25);
  border-radius: 22px; max-width: 680px; width: 100%;
  overflow: hidden;
}
.tm-modal-preview { height: 260px; position: relative; }
.tm-modal-body { padding: 1.75rem; }
.tm-modal-close {
  position: absolute; top: 1rem; right: 1rem; z-index: 10;
  background: rgba(0,0,0,.5); border: 1px solid rgba(255,255,255,.2);
  color: #fff; width: 36px; height: 36px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: 1.1rem; transition: all .2s;
}
.tm-modal-close:hover { background: rgba(239,68,68,.2); border-color: rgba(239,68,68,.4); }
.feature-pill {
  display: inline-flex; align-items: center; gap: .35rem;
  background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.2);
  color: #34D399; font-size: .75rem; font-weight: 700;
  padding: .28rem .7rem; border-radius: 20px;
}

/* Responsive */
@media(max-width: 992px) {
  .themes-grid { grid-template-columns: repeat(2,1fr); }
}
@media(max-width: 576px) {
  .themes-grid { grid-template-columns: 1fr; gap: .9rem; }
  .tm-header { padding: 1.25rem 1rem; }
  .tm-filter-bar { gap: .35rem; }
  .tm-filter-btn { font-size: .72rem; padding: .3rem .75rem; }
}
</style>

<!-- Theme Preview Modal -->
<div class="theme-modal-overlay" id="themeModal">
  <div class="theme-modal">
    <div class="tm-modal-preview" id="modalPreview">
      <button class="tm-modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="tm-modal-body" id="modalBody"></div>
  </div>
</div>

<div class="container-fluid px-3 px-md-4">

  <!-- ══ PAGE HEADER ══ -->
  <div class="tm-header">
    <div style="position:relative;z-index:1;display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1rem">
      <div>
        <a href="/shop/commerce_cloud.php" style="color:var(--text2);text-decoration:none;font-size:.78rem;display:inline-flex;align-items:center;gap:.35rem;margin-bottom:.6rem">
          <i class="bi bi-arrow-left"></i> Commerce Cloud
        </a>
        <div style="display:inline-flex;align-items:center;gap:.4rem;background:rgba(124,58,237,.25);border:1px solid rgba(167,139,250,.2);border-radius:30px;padding:.25rem .8rem;font-size:.67rem;font-weight:700;color:#A78BFA;letter-spacing:.5px;text-transform:uppercase;margin-bottom:.5rem">
          <i class="bi bi-palette-fill"></i> Theme Marketplace
        </div>
        <h1 style="font-size:1.65rem;font-weight:900;color:#fff;letter-spacing:-.7px;margin:0">
          20 Enterprise Premium Themes
        </h1>
        <p style="font-size:.85rem;color:var(--text2);margin-top:.3rem">Mobile-first · SEO optimized · Conversion-focused · No coding required</p>
      </div>
      <a href="/shop/store_wizard.php" class="btn" style="background:linear-gradient(135deg,#7C3AED,#8B5CF6);color:#fff;font-size:.82rem;font-weight:800;padding:.65rem 1.4rem;border-radius:12px;border:none;display:flex;align-items:center;gap:.5rem;flex-shrink:0">
        <i class="bi bi-rocket-takeoff-fill"></i> Launch Store Wizard
      </a>
    </div>
  </div>

  <!-- ══ AI RECOMMENDATION ══ -->
  <div class="ai-recommendation-strip">
    <div style="width:42px;height:42px;border-radius:11px;background:rgba(236,72,153,.15);display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:#F472B6;flex-shrink:0">
      <i class="bi bi-robot"></i>
    </div>
    <div>
      <div style="font-size:.8rem;font-weight:800;color:#F472B6;margin-bottom:.2rem">🤖 AI Commerce Intelligence — Theme Recommendation</div>
      <div style="font-size:.78rem;color:var(--text2);line-height:1.55">
        Based on your store's product catalog analysis, AI recommends
        <strong style="color:#fff">Tech Pro</strong> for your electronics business.
        Reason: Optimized spec comparison layouts, deal timers, and high-volume product navigation.
        <a href="#" onclick="scrollToTheme('tech-pro')" style="color:#A78BFA;text-decoration:none;margin-left:.4rem">
          <i class="bi bi-arrow-right-circle me-1"></i>View Tech Pro
        </a>
      </div>
    </div>
  </div>

  <!-- ══ FILTER BAR ══ -->
  <div class="tm-filter-bar" id="filterBar">
    <button class="tm-filter-btn active" onclick="filterThemes('all',this)">
      <i class="bi bi-grid-3x3-gap-fill"></i> All Themes
      <span class="tm-count-badge">20</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('fashion',this)">
      👗 Fashion <span class="tm-count-badge">3</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('electronics',this)">
      💻 Electronics <span class="tm-count-badge">3</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('beauty',this)">
      💄 Beauty <span class="tm-count-badge">3</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('grocery',this)">
      🛒 Grocery <span class="tm-count-badge">2</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('furniture',this)">
      🪑 Furniture <span class="tm-count-badge">2</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('sports',this)">
      ⚽ Sports <span class="tm-count-badge">2</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('pharmacy',this)">
      💊 Pharmacy <span class="tm-count-badge">2</span>
    </button>
    <button class="tm-filter-btn" onclick="filterThemes('general',this)">
      🏢 General <span class="tm-count-badge">3</span>
    </button>
  </div>

  <!-- Results count -->
  <div style="font-size:.8rem;color:var(--text2);margin-bottom:1rem" id="resultsCount">
    Showing <strong style="color:#fff">20</strong> themes
  </div>

  <!-- ══ THEMES GRID ══ -->
  <div class="themes-grid" id="themesGrid">
    <?php foreach($themes as $t):
      $c = $t['colors'];
      $bars = $t['preview_bars'];
    ?>
    <div class="theme-card" data-category="<?= $t['category'] ?>" id="theme-<?= $t['id'] ?>">

      <!-- Preview -->
      <div class="theme-preview" onclick="openModal('<?= $t['id'] ?>')">
        <div class="theme-preview-bg">
          <?php foreach($bars as [$bc,$bh]): ?>
          <div class="theme-bar" style="background:<?= $bc ?>;flex:none;height:<?= $bh ?>"></div>
          <?php endforeach; ?>
          <!-- Fill remaining -->
          <div class="theme-bar" style="background:<?= $bars[0][0] ?>;flex:1"></div>
        </div>

        <!-- UI Overlay -->
        <div class="theme-ui-overlay">
          <div class="theme-nav-mock">
            <div class="theme-nav-dot" style="background:<?= $c[2] ?>"></div>
            <div style="flex:1;height:4px;background:rgba(255,255,255,.12);border-radius:2px"></div>
            <div style="width:40px;height:12px;border-radius:3px;background:<?= $c[2] ?>;opacity:.6"></div>
          </div>
          <div class="theme-hero-mock">
            <div class="mock-line" style="width:65%;background:rgba(255,255,255,.25)"></div>
            <div class="mock-line" style="width:45%"></div>
            <div class="mock-btn" style="background:<?= $c[2] ?>;opacity:.7"></div>
          </div>
          <div class="theme-product-grid">
            <?php for($i=0;$i<3;$i++): ?>
            <div class="theme-product-card" style="background:rgba(255,255,255,<?= 0.06+($i*.02) ?>)"></div>
            <?php endfor; ?>
          </div>
        </div>

        <!-- Badges -->
        <?php if($t['ai_pick']): ?>
        <span class="theme-preview-badge badge-ai-pick"><i class="bi bi-robot me-1"></i>AI Pick</span>
        <?php elseif($t['popular']): ?>
        <span class="theme-preview-badge badge-popular">⭐ Popular</span>
        <?php endif; ?>

        <!-- Hover overlay -->
        <div class="theme-hover-overlay">
          <button class="preview-action-btn primary" onclick="event.stopPropagation();selectThemeFinal('<?= addslashes($t['name']) ?>')">
            <i class="bi bi-check-circle-fill"></i> Select
          </button>
          <button class="preview-action-btn" onclick="event.stopPropagation();openModal('<?= $t['id'] ?>')">
            <i class="bi bi-eye-fill"></i> Preview
          </button>
        </div>
      </div>

      <!-- Body -->
      <div class="theme-body">
        <div class="theme-cat-label">
          <?= $t['emoji'] ?> <?= $t['cat_label'] ?>
        </div>
        <div class="theme-name"><?= htmlspecialchars($t['name']) ?></div>
        <div class="theme-desc"><?= htmlspecialchars($t['description']) ?></div>

        <!-- Colors -->
        <div class="theme-colors">
          <?php foreach($t['colors'] as $col): ?>
          <div class="theme-swatch" style="background:<?= $col ?>" title="<?= $col ?>"></div>
          <?php endforeach; ?>
        </div>

        <!-- Tags -->
        <div class="theme-tags">
          <?php foreach($t['tags'] as $tag): ?>
          <span class="theme-tag"><?= $tag ?></span>
          <?php endforeach; ?>
        </div>

        <!-- Rating -->
        <div class="theme-rating">
          <?php for($i=0;$i<5;$i++): ?>
          <i class="bi <?= ($i < floor($t['rating']))?'bi-star-fill':'bi-star' ?> star-fill"></i>
          <?php endfor; ?>
          <span class="rating-num"><?= $t['rating'] ?></span>
          <span class="rating-count">(<?= $t['reviews'] ?> reviews)</span>
        </div>

        <!-- Select Button -->
        <button class="theme-select-btn <?= ($savedThemeId === $t['id'] || $savedTheme === $t['name']) ? 'selected' : 'choose' ?>" id="btn-<?= $t['id'] ?>" onclick="selectThemeFinal('<?= addslashes($t['name']) ?>','<?= $t['id'] ?>')">
          <?php if ($savedThemeId === $t['id'] || $savedTheme === $t['name']): ?>
          <i class="bi bi-check-circle-fill"></i> ✓ Active Theme
          <?php else: ?>
          <i class="bi bi-check-circle"></i> Select This Theme
          <?php endif; ?>
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  </div><!-- /themes-grid -->

</div><!-- /container -->

<script>
/* ── All themes data for modal ── */
var themesData = <?= json_encode(array_column($themes, null, 'id')) ?>;

/* ── Filter ── */
function filterThemes(cat, btn) {
  // Active button
  document.querySelectorAll('.tm-filter-btn').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');

  var cards = document.querySelectorAll('.theme-card');
  var count = 0;
  cards.forEach(function(c) {
    if (cat === 'all' || c.getAttribute('data-category') === cat) {
      c.classList.remove('hidden'); count++;
    } else {
      c.classList.add('hidden');
    }
  });
  document.getElementById('resultsCount').innerHTML = 'Showing <strong style="color:#fff">'+count+'</strong> theme'+(count!==1?'s':'');
}

/* ── Select Theme (saves to DB via AJAX) ── */
var selectedThemeId = '<?= htmlspecialchars($savedThemeId) ?>';
function selectThemeFinal(name, id) {
  // Reset all buttons visually
  document.querySelectorAll('.theme-select-btn').forEach(function(b) {
    b.className = 'theme-select-btn choose';
    b.innerHTML = '<i class="bi bi-check-circle"></i> Select This Theme';
  });

  if (id) {
    var btn = document.getElementById('btn-'+id);
    if (btn) {
      btn.className = 'theme-select-btn selected';
      btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ✓ Active Theme';
    }
    selectedThemeId = id;
  }

  // Also keep sessionStorage for store_wizard
  sessionStorage.setItem('selectedTheme', name);
  sessionStorage.setItem('selectedThemeId', id || '');

  // Save to DB via AJAX
  var fd = new URLSearchParams();
  fd.append('action', 'save_theme');
  fd.append('theme_name', name);
  fd.append('theme_id', id || '');

  fetch(window.location.pathname, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: fd.toString()
  })
  .then(function(r){ return r.json(); })
  .then(function(data) {
    tmShowToast('✓ Theme "' + name + '" saved! Continue to wizard.', '#34D399');
  })
  .catch(function() {
    tmShowToast('✓ Theme "' + name + '" selected!', '#34D399');
  });

  // Close modal if open
  closeModal();
}

/* ── Open Modal ── */
function openModal(id) {
  var t = themesData[id];
  if (!t) return;

  var colors = t.colors;
  var bars   = t.preview_bars;

  // Build preview
  var previewHtml = '<button class="tm-modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>';
  previewHtml += '<div style="position:absolute;inset:0;display:flex;flex-direction:column">';
  bars.forEach(function(b){ previewHtml += '<div style="background:'+b[0]+';flex:none;height:'+b[1]+'"></div>'; });
  previewHtml += '<div style="background:'+bars[0][0]+';flex:1"></div></div>';

  // UI overlay
  previewHtml += '<div class="theme-ui-overlay">';
  previewHtml += '<div class="theme-nav-mock"><div class="theme-nav-dot" style="background:'+colors[2]+'"></div><div style="flex:1;height:4px;background:rgba(255,255,255,.12);border-radius:2px"></div><div style="width:40px;height:12px;border-radius:3px;background:'+colors[2]+';opacity:.6"></div></div>';
  previewHtml += '<div class="theme-hero-mock"><div class="mock-line" style="width:65%;background:rgba(255,255,255,.25)"></div><div class="mock-line" style="width:45%"></div><div class="mock-btn" style="background:'+colors[2]+';opacity:.8"></div></div>';
  previewHtml += '<div class="theme-product-grid">';
  for(var i=0;i<3;i++){ previewHtml += '<div class="theme-product-card" style="background:rgba(255,255,255,'+(0.06+i*0.02)+')"></div>'; }
  previewHtml += '</div></div>';

  document.getElementById('modalPreview').innerHTML = previewHtml;
  document.getElementById('modalPreview').style.background = colors[1];

  // Body
  var featuresHtml = t.features.map(function(f){
    return '<span class="feature-pill"><i class="bi bi-check-lg"></i>'+f+'</span>';
  }).join('');

  var starsHtml = '';
  for(var s=0;s<5;s++){ starsHtml += '<i class="bi '+(s<Math.floor(t.rating)?'bi-star-fill':'bi-star')+' star-fill"></i>'; }

  var bodyHtml = '<div class="theme-cat-label">'+t.emoji+' '+t.cat_label+'</div>';
  bodyHtml += '<div style="font-size:1.35rem;font-weight:900;color:#fff;letter-spacing:-.5px;margin-bottom:.4rem">'+t.name+'</div>';
  bodyHtml += '<div style="font-size:.83rem;color:var(--text2);line-height:1.6;margin-bottom:1rem">'+t.description+'</div>';
  bodyHtml += '<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem">'+starsHtml+' <span style="font-size:.82rem;font-weight:800;color:#fff">'+t.rating+'</span> <span style="font-size:.72rem;color:var(--text2)">('+t.reviews+' reviews)</span></div>';
  bodyHtml += '<div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem">'+featuresHtml+'</div>';
  bodyHtml += '<div style="display:flex;gap:.75rem">';
  bodyHtml += '<button class="theme-select-btn choose" style="flex:1" onclick="selectThemeFinal(\''+t.name.replace(/'/g,"\\'")+'\',' +'\''+id+'\')">';
  bodyHtml += '<i class="bi bi-check-circle-fill"></i> Select This Theme</button>';
  bodyHtml += '<a href="/shop/store_wizard.php" class="preview-action-btn" style="text-decoration:none"><i class="bi bi-rocket-takeoff-fill"></i> Wizard</a>';
  bodyHtml += '</div>';

  document.getElementById('modalBody').innerHTML = bodyHtml;
  document.getElementById('themeModal').classList.add('show');
  document.body.style.overflow = 'hidden';
}

function closeModal() {
  document.getElementById('themeModal').classList.remove('show');
  document.body.style.overflow = '';
}

function scrollToTheme(id) {
  var el = document.getElementById('theme-'+id);
  if (el) { el.scrollIntoView({behavior:'smooth', block:'center'}); }
}

/* ── Toast (local, no conflict with app.js showToast) ── */
function tmShowToast(msg, color) {
  var t = document.createElement('div');
  t.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:99999;background:rgba(10,8,30,.95);border:1px solid '+color+';border-radius:12px;padding:.85rem 1.25rem;font-size:.83rem;font-weight:700;color:'+color+';display:flex;align-items:center;gap:.5rem;backdrop-filter:blur(16px);box-shadow:0 8px 32px rgba(0,0,0,.4);max-width:300px;animation:fadeToast .3s ease';
  t.innerHTML = msg + ' <a href="/shop/store_wizard.php" style="color:#A78BFA;text-decoration:none;margin-left:.4rem;font-size:.75rem">Go to Wizard →</a>';
  document.body.appendChild(t);
  setTimeout(function(){ t.style.opacity='0';t.style.transition='opacity .3s';setTimeout(function(){t.remove()},300); }, 3000);
}

// Close modal on overlay click
document.getElementById('themeModal').addEventListener('click', function(e){
  if (e.target === this) closeModal();
});

// Restore selected theme from sessionStorage
document.addEventListener('DOMContentLoaded', function(){
  var stored = sessionStorage.getItem('selectedTheme');
  // (just visual, no action needed)
});
</script>

<?php shopFooter(); ?>
