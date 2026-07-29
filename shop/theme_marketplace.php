<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';
$shopId    = (int)$_SESSION['shop_id'];
$shopName  = $_SESSION['shop_name'] ?? 'My Shop';
$pageTitle = 'Theme Marketplace';

/* ══════════════════════════════════════════════════════
   AJAX HANDLERS
   ══════════════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    ob_clean();
    header('Content-Type: application/json');
    $db = getDB();
    $action = $_POST['action'];

    /* ── Save / Install Theme ── */
    if ($action === 'save_theme') {
        $themeName = sanitize($_POST['theme_name'] ?? '');
        $themeId   = sanitize($_POST['theme_id']   ?? '');
        if ($themeName) {
            $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key IN ('store_theme','store_theme_id')")->execute([$shopId]);
            $db->prepare("INSERT INTO settings (shop_id,setting_key,setting_value,created_at,updated_at) VALUES (?,?,?,NOW(),NOW())")->execute([$shopId,'store_theme',$themeName]);
            if ($themeId) {
                $db->prepare("INSERT INTO settings (shop_id,setting_key,setting_value,created_at,updated_at) VALUES (?,?,?,NOW(),NOW())")->execute([$shopId,'store_theme_id',$themeId]);
            }
            echo json_encode(['success'=>true,'theme'=>$themeName]);
        } else {
            echo json_encode(['success'=>false,'message'=>'No theme name']);
        }
        exit;
    }

    /* ── Toggle Favourite ── */
    if ($action === 'toggle_favourite') {
        $themeId = sanitize($_POST['theme_id'] ?? '');
        if ($themeId) {
            $row = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='theme_favourites'");
            $row->execute([$shopId]);
            $existing = $row->fetchColumn() ?: '[]';
            $favs = json_decode($existing, true) ?: [];
            $isFav = in_array($themeId, $favs);
            if ($isFav) { $favs = array_values(array_filter($favs, fn($f) => $f !== $themeId)); }
            else        { $favs[] = $themeId; }
            $db->prepare("DELETE FROM settings WHERE shop_id=? AND setting_key='theme_favourites'")->execute([$shopId]);
            $db->prepare("INSERT INTO settings (shop_id,setting_key,setting_value,created_at,updated_at) VALUES (?,?,?,NOW(),NOW())")->execute([$shopId,'theme_favourites',json_encode($favs)]);
            echo json_encode(['success'=>true,'favourited'=>!$isFav,'count'=>count($favs)]);
        } else {
            echo json_encode(['success'=>false]);
        }
        exit;
    }
    echo json_encode(['success'=>false,'message'=>'Unknown action']);
    exit;
}

/* ══════════════════════════════════════════════════════
   LOAD SAVED STATE
   ══════════════════════════════════════════════════════ */
$db = getDB();
$savedTheme   = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='store_theme'");
$savedTheme->execute([$shopId]);
$savedTheme   = $savedTheme->fetchColumn() ?: '';
$savedThemeId = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='store_theme_id'");
$savedThemeId->execute([$shopId]);
$savedThemeId = $savedThemeId->fetchColumn() ?: '';
$favsRow      = $db->prepare("SELECT setting_value FROM settings WHERE shop_id=? AND setting_key='theme_favourites'");
$favsRow->execute([$shopId]);
$favourites   = json_decode($favsRow->fetchColumn() ?: '[]', true) ?: [];

/* ══════════════════════════════════════════════════════
   THEME DATA — 20 Enterprise Themes
   ══════════════════════════════════════════════════════ */
$themes = [

  /* ═══════════ FASHION ═══════════ */
  [
    'id'=>'luxury-fashion','name'=>'Luxury Fashion','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👗','industry'=>'High-End Boutique',
    'developer'=>'Stockora Studio','version'=>'3.2.0',
    'downloads'=>'18.4K','last_updated'=>'Jul 2025',
    'description'=>'Ultra-premium luxury fashion store. Monochrome elegance with gold accents, full-bleed hero imagery and editorial product layouts. Perfect for designer brands.',
    'colors'=>['#1a0a2e','#2d1256','#C4B5FD','#F59E0B'],
    'badges'=>['responsive','seo','performance','dark_mode'],
    'tags'=>['Boutique','High-End','Editorial','Lookbook'],
    'features'=>['Full-bleed hero','Editorial grid','Lookbook section','Wishlist','Video banner'],
    'rating'=>4.9,'reviews'=>142,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#1a0a2e','100%'],['#2d1256','60%'],['#C4B5FD','20%']],
    'accent'=>'#C4B5FD','bg'=>'linear-gradient(160deg,#0d0520 0%,#1a0a2e 100%)',
  ],
  [
    'id'=>'premium-boutique','name'=>'Premium Boutique','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👒','industry'=>'Women\'s Fashion',
    'developer'=>'Stockora Studio','version'=>'2.8.1',
    'downloads'=>'9.7K','last_updated'=>'Jun 2025',
    'description'=>'Refined boutique aesthetic with soft pastels, sophisticated typography, and collection-focused layouts. Ideal for curated women\'s fashion brands.',
    'colors'=>['#0f1724','#1e2a3a','#A78BFA','#F472B6'],
    'badges'=>['responsive','seo','accessibility'],
    'tags'=>['Boutique','Collections','Minimal','Pastel'],
    'features'=>['Collection showcase','Size guide','Style blog','Outfit builder','Wishlist'],
    'rating'=>4.7,'reviews'=>98,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0f1724','100%'],['#1e2a3a','65%'],['#F472B6','22%']],
    'accent'=>'#F472B6','bg'=>'linear-gradient(160deg,#0a0f1e 0%,#1e1535 100%)',
  ],
  [
    'id'=>'modern-apparel','name'=>'Modern Apparel','category'=>'fashion',
    'cat_label'=>'Fashion','emoji'=>'👔','industry'=>'Streetwear / Urban',
    'developer'=>'Stockora Studio','version'=>'2.5.0',
    'downloads'=>'7.2K','last_updated'=>'May 2025',
    'description'=>'Bold, contemporary apparel store with strong typography, animated product reveals, and a high-energy urban aesthetic. Built for streetwear and modern brands.',
    'colors'=>['#0a0a1e','#141428','#22D3EE','#ffffff'],
    'badges'=>['responsive','performance','dark_mode'],
    'tags'=>['Urban','Modern','Bold','Streetwear'],
    'features'=>['Quick view','Zoom gallery','Color/size filter','New arrivals feed'],
    'rating'=>4.6,'reviews'=>87,'popular'=>false,'ai_pick'=>false,'new'=>true,
    'preview_bars'=>[['#0a0a1e','100%'],['#141428','70%'],['#22D3EE','18%']],
    'accent'=>'#22D3EE','bg'=>'linear-gradient(160deg,#050518 0%,#0a0a1e 100%)',
  ],

  /* ═══════════ ELECTRONICS ═══════════ */
  [
    'id'=>'tech-pro','name'=>'Tech Pro','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'💻','industry'=>'Tech & Gadgets',
    'developer'=>'Stockora Studio','version'=>'4.1.0',
    'downloads'=>'24.1K','last_updated'=>'Jul 2025',
    'description'=>'Sleek, feature-rich electronics store with spec comparison tables, review integration, deal countdown timers, and a tech-forward UI. Optimized for high-volume product catalogs.',
    'colors'=>['#1e3a5f','#0f2340','#06B6D4','#34D399'],
    'badges'=>['responsive','seo','performance','accessibility','dark_mode'],
    'tags'=>['Tech','Spec-heavy','Deals','Reviews'],
    'features'=>['Spec comparison','Deal timer','Review system','Tech categories','Advanced search'],
    'rating'=>4.9,'reviews'=>203,'popular'=>true,'ai_pick'=>true,'new'=>false,
    'preview_bars'=>[['#0f2340','100%'],['#1e3a5f','60%'],['#06B6D4','22%']],
    'accent'=>'#06B6D4','bg'=>'linear-gradient(160deg,#071628 0%,#0f2340 100%)',
  ],
  [
    'id'=>'gadget-hub','name'=>'Gadget Hub','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'📱','industry'=>'Gadgets Marketplace',
    'developer'=>'Stockora Studio','version'=>'3.0.2',
    'downloads'=>'15.6K','last_updated'=>'Jun 2025',
    'description'=>'Product-first gadget marketplace with comparison tools, video demos, deal sections and intuitive category navigation. Ideal for multi-brand electronics stores.',
    'colors'=>['#0d1b2a','#1a2e44','#38BDF8','#818CF8'],
    'badges'=>['responsive','seo','performance'],
    'tags'=>['Gadgets','Marketplace','Compare','Deals'],
    'features'=>['Video demo embed','Compare up to 4','Flash deals','Brand filter','Mega menu'],
    'rating'=>4.7,'reviews'=>156,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0d1b2a','100%'],['#1a2e44','70%'],['#38BDF8','20%']],
    'accent'=>'#38BDF8','bg'=>'linear-gradient(160deg,#06101c 0%,#0d1b2a 100%)',
  ],
  [
    'id'=>'smart-electronics','name'=>'Smart Electronics','category'=>'electronics',
    'cat_label'=>'Electronics','emoji'=>'🔌','industry'=>'Smart Home / IoT',
    'developer'=>'Stockora Studio','version'=>'2.7.0',
    'downloads'=>'8.9K','last_updated'=>'May 2025',
    'description'=>'Clean, minimal electronics layout with smart home focus, IoT product categories, and an app-like browsing experience. Perfect for connected-device stores.',
    'colors'=>['#071018','#0d1e2e','#22D3EE','#A78BFA'],
    'badges'=>['responsive','seo','accessibility','dark_mode'],
    'tags'=>['Smart Home','IoT','Minimal','App-like'],
    'features'=>['Smart categories','Bundle builder','App download section','Tutorial videos'],
    'rating'=>4.5,'reviews'=>74,'popular'=>false,'ai_pick'=>false,'new'=>true,
    'preview_bars'=>[['#071018','100%'],['#0d1e2e','65%'],['#22D3EE','18%']],
    'accent'=>'#22D3EE','bg'=>'linear-gradient(160deg,#040c14 0%,#071018 100%)',
  ],

  /* ═══════════ BEAUTY ═══════════ */
  [
    'id'=>'glow-beauty','name'=>'Glow Beauty','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'💄','industry'=>'Cosmetics & Skincare',
    'developer'=>'Stockora Studio','version'=>'3.5.0',
    'downloads'=>'19.8K','last_updated'=>'Jul 2025',
    'description'=>'Luxurious cosmetics and skincare store with rose gold accents, ingredient transparency, before/after galleries, and an aspirational beauty aesthetic.',
    'colors'=>['#1a0820','#2d1035','#F9A8D4','#FB923C'],
    'badges'=>['responsive','seo','performance','dark_mode'],
    'tags'=>['Cosmetics','Skincare','Luxury','Rose'],
    'features'=>['Ingredient lists','Before/after gallery','Skin quiz','Shade finder','Subscriptions'],
    'rating'=>4.8,'reviews'=>189,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#1a0820','100%'],['#2d1035','60%'],['#F9A8D4','22%']],
    'accent'=>'#F9A8D4','bg'=>'linear-gradient(160deg,#120615 0%,#1e0a25 100%)',
  ],
  [
    'id'=>'natural-wellness','name'=>'Natural Wellness','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'🌿','industry'=>'Organic & Wellness',
    'developer'=>'Stockora Studio','version'=>'2.9.0',
    'downloads'=>'11.2K','last_updated'=>'Jun 2025',
    'description'=>'Earthy, organic wellness brand with botanical imagery, clean ingredient labels, and a calming green palette that builds trust and encourages healthy living.',
    'colors'=>['#0c1c12','#142a1c','#6EE7B7','#FDE68A'],
    'badges'=>['responsive','seo','accessibility'],
    'tags'=>['Organic','Natural','Wellness','Clean'],
    'features'=>['Ingredient transparency','Subscription box','Blog integration','Bundle deals'],
    'rating'=>4.6,'reviews'=>103,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0c1c12','100%'],['#142a1c','65%'],['#6EE7B7','20%']],
    'accent'=>'#6EE7B7','bg'=>'linear-gradient(160deg,#081208 0%,#0c1c12 100%)',
  ],
  [
    'id'=>'salon-pro','name'=>'Salon Pro','category'=>'beauty',
    'cat_label'=>'Beauty','emoji'=>'✂️','industry'=>'Hair & Nail Care',
    'developer'=>'Stockora Studio','version'=>'2.3.1',
    'downloads'=>'6.4K','last_updated'=>'Apr 2025',
    'description'=>'Professional salon brand store with service booking integration, product education sections, stylist profiles, and a sophisticated dark palette with copper accents.',
    'colors'=>['#1c1208','#2e1f0c','#FBBF24','#FB923C'],
    'badges'=>['responsive','performance'],
    'tags'=>['Salon','Hair','Professional','Booking'],
    'features'=>['Booking integration','Stylist profiles','Tutorial videos','Loyalty program'],
    'rating'=>4.4,'reviews'=>58,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#1c1208','100%'],['#2e1f0c','65%'],['#FBBF24','18%']],
    'accent'=>'#FBBF24','bg'=>'linear-gradient(160deg,#130d05 0%,#1c1208 100%)',
  ],

  /* ═══════════ GROCERY ═══════════ */
  [
    'id'=>'fresh-market','name'=>'Fresh Market','category'=>'grocery',
    'cat_label'=>'Grocery','emoji'=>'🛒','industry'=>'Online Grocery',
    'developer'=>'Stockora Studio','version'=>'3.8.0',
    'downloads'=>'21.5K','last_updated'=>'Jul 2025',
    'description'=>'High-conversion online grocery store with cart-first UX, quick reorder, delivery slot booking, and vibrant product photography optimized for fast decision-making.',
    'colors'=>['#062310','#0d3b1e','#22C55E','#FCD34D'],
    'badges'=>['responsive','seo','performance','accessibility'],
    'tags'=>['Grocery','Fresh','Delivery','Fast'],
    'features'=>['Quick reorder','Delivery slots','Weight pricing','Daily deals','Recipe links'],
    'rating'=>4.8,'reviews'=>234,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#062310','100%'],['#0d3b1e','60%'],['#22C55E','22%']],
    'accent'=>'#22C55E','bg'=>'linear-gradient(160deg,#041808 0%,#062310 100%)',
  ],
  [
    'id'=>'supermart','name'=>'Supermart','category'=>'grocery',
    'cat_label'=>'Grocery','emoji'=>'🏪','industry'=>'Supermarket',
    'developer'=>'Stockora Studio','version'=>'3.1.0',
    'downloads'=>'13.8K','last_updated'=>'May 2025',
    'description'=>'Comprehensive supermarket store with aisle-style category navigation, bulk pricing, loyalty points display, and a clean, trust-building layout for large catalogs.',
    'colors'=>['#0a1628','#142236','#3B82F6','#F59E0B'],
    'badges'=>['responsive','seo','performance'],
    'tags'=>['Supermarket','Large Catalog','Loyalty','Bulk'],
    'features'=>['Aisle navigation','Bulk pricing','Loyalty points','Weekly deals banner'],
    'rating'=>4.6,'reviews'=>148,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0a1628','100%'],['#142236','65%'],['#3B82F6','20%']],
    'accent'=>'#3B82F6','bg'=>'linear-gradient(160deg,#060e1c 0%,#0a1628 100%)',
  ],

  /* ═══════════ FURNITURE ═══════════ */
  [
    'id'=>'nordic-home','name'=>'Nordic Home','category'=>'furniture',
    'cat_label'=>'Furniture','emoji'=>'🪑','industry'=>'Home Décor & Furniture',
    'developer'=>'Stockora Studio','version'=>'3.3.0',
    'downloads'=>'10.1K','last_updated'=>'Jun 2025',
    'description'=>'Minimalist Scandinavian furniture store with room scene visualization, material selectors, dimension overlays, and an aspirational lifestyle-driven aesthetic.',
    'colors'=>['#1a1510','#2a2018','#D4B896','#A3A99C'],
    'badges'=>['responsive','seo','performance','dark_mode'],
    'tags'=>['Nordic','Minimal','Lifestyle','Décor'],
    'features'=>['Room scene visualizer','Material picker','3D dimensions','Delivery estimate'],
    'rating'=>4.7,'reviews'=>92,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#1a1510','100%'],['#2a2018','65%'],['#D4B896','20%']],
    'accent'=>'#D4B896','bg'=>'linear-gradient(160deg,#100e08 0%,#1a1510 100%)',
  ],
  [
    'id'=>'interior-studio','name'=>'Interior Studio','category'=>'furniture',
    'cat_label'=>'Furniture','emoji'=>'🛋️','industry'=>'Interior Design',
    'developer'=>'Stockora Studio','version'=>'2.6.0',
    'downloads'=>'7.3K','last_updated'=>'Apr 2025',
    'description'=>'Premium interior design studio store with portfolio showcase, custom order forms, consultation booking, and a dark luxurious palette suited for high-end furnishings.',
    'colors'=>['#0e0a18','#1c1428','#C084FC','#E879F9'],
    'badges'=>['responsive','seo','dark_mode'],
    'tags'=>['Interior','Premium','Studio','Portfolio'],
    'features'=>['Portfolio gallery','Custom orders','Consultation booking','3D room planner'],
    'rating'=>4.5,'reviews'=>65,'popular'=>false,'ai_pick'=>false,'new'=>true,
    'preview_bars'=>[['#0e0a18','100%'],['#1c1428','65%'],['#C084FC','20%']],
    'accent'=>'#C084FC','bg'=>'linear-gradient(160deg,#080612 0%,#0e0a18 100%)',
  ],

  /* ═══════════ SPORTS ═══════════ */
  [
    'id'=>'sport-zone','name'=>'Sport Zone','category'=>'sports',
    'cat_label'=>'Sports','emoji'=>'⚽','industry'=>'Sports & Fitness',
    'developer'=>'Stockora Studio','version'=>'3.4.0',
    'downloads'=>'16.2K','last_updated'=>'Jul 2025',
    'description'=>'High-energy sports store with action photography, performance-focused product specs, team/club shopping, and a bold, dynamic color palette that motivates buyers.',
    'colors'=>['#0a0a0a','#111111','#22D3EE','#F59E0B'],
    'badges'=>['responsive','seo','performance','dark_mode'],
    'tags'=>['Sports','Fitness','Performance','Bold'],
    'features'=>['Performance specs','Team shopping','Flash sales','Training guides','Size charts'],
    'rating'=>4.8,'reviews'=>177,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0a0a0a','100%'],['#111111','65%'],['#22D3EE','20%']],
    'accent'=>'#22D3EE','bg'=>'linear-gradient(160deg,#050505 0%,#0a0a0a 100%)',
  ],
  [
    'id'=>'outdoor-gear','name'=>'Outdoor Gear','category'=>'sports',
    'cat_label'=>'Sports','emoji'=>'🏕️','industry'=>'Outdoor & Adventure',
    'developer'=>'Stockora Studio','version'=>'2.7.1',
    'downloads'=>'8.6K','last_updated'=>'May 2025',
    'description'=>'Rugged outdoor adventure store with terrain-inspired backgrounds, activity-based navigation, gear comparison tables, and an earthy color palette built for outdoor enthusiasts.',
    'colors'=>['#0d1a0a','#182e14','#65A30D','#F97316'],
    'badges'=>['responsive','performance','accessibility'],
    'tags'=>['Outdoor','Adventure','Rugged','Nature'],
    'features'=>['Activity filter','Gear comparison','Trip guides','Weather ratings'],
    'rating'=>4.5,'reviews'=>79,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0d1a0a','100%'],['#182e14','65%'],['#65A30D','20%']],
    'accent'=>'#65A30D','bg'=>'linear-gradient(160deg,#081206 0%,#0d1a0a 100%)',
  ],

  /* ═══════════ PHARMACY ═══════════ */
  [
    'id'=>'pharma-care','name'=>'Pharma Care','category'=>'pharmacy',
    'cat_label'=>'Pharmacy','emoji'=>'💊','industry'=>'Pharmacy & Health',
    'developer'=>'Stockora Studio','version'=>'3.6.0',
    'downloads'=>'12.4K','last_updated'=>'Jun 2025',
    'description'=>'Trusted pharmaceutical store with prescription upload, medicine search, dosage information, health blog integration, and a clean clinical aesthetic that builds patient trust.',
    'colors'=>['#051520','#0a2535','#38BDF8','#34D399'],
    'badges'=>['responsive','seo','performance','accessibility'],
    'tags'=>['Pharmacy','Medical','Trusted','Clean'],
    'features'=>['Rx upload','Medicine search','Dosage info','Health blog','Refill reminders'],
    'rating'=>4.8,'reviews'=>134,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#051520','100%'],['#0a2535','60%'],['#38BDF8','22%']],
    'accent'=>'#38BDF8','bg'=>'linear-gradient(160deg,#030e18 0%,#051520 100%)',
  ],
  [
    'id'=>'herbal-rx','name'=>'Herbal Rx','category'=>'pharmacy',
    'cat_label'=>'Pharmacy','emoji'=>'🌱','industry'=>'Herbal Medicine',
    'developer'=>'Stockora Studio','version'=>'2.4.0',
    'downloads'=>'5.8K','last_updated'=>'Mar 2025',
    'description'=>'Natural herbal medicine store with plant-origin transparency, traditional remedy categories, wellness education sections, and a calming botanical aesthetic.',
    'colors'=>['#0a1c0d','#13301a','#4ADE80','#FDE68A'],
    'badges'=>['responsive','seo'],
    'tags'=>['Herbal','Natural','Remedies','Botanical'],
    'features'=>['Plant sourcing info','Traditional remedies','Wellness blog','Consultation'],
    'rating'=>4.3,'reviews'=>46,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0a1c0d','100%'],['#13301a','65%'],['#4ADE80','20%']],
    'accent'=>'#4ADE80','bg'=>'linear-gradient(160deg,#061409 0%,#0a1c0d 100%)',
  ],

  /* ═══════════ GENERAL ═══════════ */
  [
    'id'=>'metro-store','name'=>'Metro Store','category'=>'general',
    'cat_label'=>'General','emoji'=>'🏢','industry'=>'General eCommerce',
    'developer'=>'Stockora Studio','version'=>'4.0.1',
    'downloads'=>'31.7K','last_updated'=>'Jul 2025',
    'description'=>'The most versatile general purpose ecommerce theme. Adaptable to any product category with dynamic category navigation, clean grid layouts, and proven conversion optimization.',
    'colors'=>['#0c1828','#152338','#6366F1','#A78BFA'],
    'badges'=>['responsive','seo','performance','accessibility','dark_mode'],
    'tags'=>['Universal','Versatile','Proven','Best Seller'],
    'features'=>['Mega menu','Smart search','Flash sale','Infinite scroll','Reviews'],
    'rating'=>4.9,'reviews'=>412,'popular'=>true,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0c1828','100%'],['#152338','60%'],['#6366F1','22%']],
    'accent'=>'#6366F1','bg'=>'linear-gradient(160deg,#060e1c 0%,#0c1828 100%)',
  ],
  [
    'id'=>'neon-city','name'=>'Neon City','category'=>'general',
    'cat_label'=>'General','emoji'=>'🌃','industry'=>'Lifestyle & Pop Culture',
    'developer'=>'Stockora Studio','version'=>'2.9.2',
    'downloads'=>'9.3K','last_updated'=>'May 2025',
    'description'=>'Cyberpunk-inspired neon aesthetic with vibrant gradient effects, animated backgrounds, bold typography, and a night-market energy perfect for lifestyle and pop culture brands.',
    'colors'=>['#0d0d1a','#1a0533','#F0ABFC','#818CF8'],
    'badges'=>['responsive','performance','dark_mode'],
    'tags'=>['Neon','Cyberpunk','Lifestyle','Animated'],
    'features'=>['Animated hero','Neon product cards','Trending section','Countdown deals'],
    'rating'=>4.6,'reviews'=>88,'popular'=>false,'ai_pick'=>false,'new'=>true,
    'preview_bars'=>[['#0d0d1a','100%'],['#1a0533','60%'],['#F0ABFC','20%']],
    'accent'=>'#F0ABFC','bg'=>'linear-gradient(160deg,#080818 0%,#0d0d1a 100%)',
  ],
  [
    'id'=>'minimal-zen','name'=>'Minimal Zen','category'=>'general',
    'cat_label'=>'General','emoji'=>'☯️','industry'=>'Minimalist Lifestyle',
    'developer'=>'Stockora Studio','version'=>'3.1.1',
    'downloads'=>'14.6K','last_updated'=>'Jun 2025',
    'description'=>'Breathtaking minimalism inspired by Japanese Zen aesthetics. Generous whitespace, impeccable typography, and intentional layouts that let products speak for themselves.',
    'colors'=>['#0a0c0f','#12161c','#A0AEC0','#FFFFFF'],
    'badges'=>['responsive','seo','performance','accessibility'],
    'tags'=>['Minimal','Clean','Zen','Premium'],
    'features'=>['Full-width images','Minimal navigation','Focus mode','Clean typography'],
    'rating'=>4.8,'reviews'=>167,'popular'=>false,'ai_pick'=>false,'new'=>false,
    'preview_bars'=>[['#0a0c0f','100%'],['#12161c','65%'],['#A0AEC0','20%']],
    'accent'=>'#A0AEC0','bg'=>'linear-gradient(160deg,#050608 0%,#0a0c0f 100%)',
  ],
];

/* ── Badge config ── */
$badgeDefs = [
  'responsive'   => ['label'=>'Responsive',   'icon'=>'bi-phone',           'color'=>'#38BDF8','bg'=>'rgba(56,189,248,.12)'],
  'seo'          => ['label'=>'SEO Ready',     'icon'=>'bi-graph-up-arrow',  'color'=>'#34D399','bg'=>'rgba(52,211,153,.12)'],
  'performance'  => ['label'=>'Performance',   'icon'=>'bi-lightning-charge','color'=>'#FBBF24','bg'=>'rgba(251,191,36,.12)'],
  'accessibility'=> ['label'=>'Accessible',    'icon'=>'bi-universal-access','color'=>'#A78BFA','bg'=>'rgba(167,139,250,.12)'],
  'dark_mode'    => ['label'=>'Dark Mode',     'icon'=>'bi-moon-stars-fill', 'color'=>'#818CF8','bg'=>'rgba(129,140,248,.12)'],
];

shopHeader($pageTitle, 'theme_marketplace');
?>

<!-- ══════════════════════════════════════════════════════════════════
     ENTERPRISE THEME MARKETPLACE STYLES
     ══════════════════════════════════════════════════════════════════ -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
/* ── Reset / Font ── */
.tm-wrap { font-family:'Inter',sans-serif; }

/* ── CSS Variables ── */
:root {
  --tm-bg:     #070c18;
  --tm-bg2:    #0c1322;
  --tm-card:   #0f1a2e;
  --tm-border: rgba(255,255,255,.07);
  --tm-text:   #e2e8f0;
  --tm-text2:  #94a3b8;
  --tm-purple: #7C3AED;
  --tm-violet: #8B5CF6;
  --tm-indigo: #6366F1;
  --tm-cyan:   #06B6D4;
  --tm-green:  #10B981;
  --tm-gold:   #F59E0B;
  --tm-pink:   #EC4899;
}

/* ── Page header ── */
.tm-hero {
  position: relative; overflow: hidden;
  background: linear-gradient(135deg,#070c18 0%,#0d1225 50%,#070c18 100%);
  border-bottom: 1px solid rgba(99,102,241,.15);
  padding: 2.5rem 2rem 2rem;
}
.tm-hero::before {
  content:''; position:absolute; inset:0; pointer-events:none;
  background:
    radial-gradient(ellipse 60% 50% at 80% 20%,rgba(99,102,241,.12),transparent),
    radial-gradient(ellipse 40% 60% at 10% 80%,rgba(236,72,153,.08),transparent);
}
.tm-hero-badge {
  display:inline-flex;align-items:center;gap:.4rem;
  background:rgba(124,58,237,.2);border:1px solid rgba(167,139,250,.25);
  border-radius:30px;padding:.3rem .9rem;
  font-size:.68rem;font-weight:800;color:#c4b5fd;letter-spacing:.8px;text-transform:uppercase;
  margin-bottom:.9rem;
}
.tm-hero h1 {
  font-size:2rem;font-weight:900;color:#fff;letter-spacing:-1px;margin:0 0 .5rem;
  line-height:1.1;
}
.tm-hero-sub { font-size:.88rem;color:var(--tm-text2);margin:0 0 1.5rem; }
.tm-hero-stats {
  display:flex;flex-wrap:wrap;gap:1.5rem;
}
.tm-stat { display:flex;flex-direction:column;gap:.1rem; }
.tm-stat-num { font-size:1.1rem;font-weight:900;color:#fff; }
.tm-stat-lbl { font-size:.68rem;color:var(--tm-text2);font-weight:600;text-transform:uppercase;letter-spacing:.5px; }

/* ── Filter bar ── */
.tm-filters {
  position:sticky;top:0;z-index:100;
  background:rgba(7,12,24,.97);backdrop-filter:blur(16px);
  border-bottom:1px solid var(--tm-border);
  padding:.75rem 2rem;
  display:flex;align-items:center;gap:1rem;flex-wrap:wrap;
}
.tm-filter-pills { display:flex;flex-wrap:wrap;gap:.4rem;flex:1; }
.tm-pill {
  display:inline-flex;align-items:center;gap:.35rem;
  padding:.32rem .85rem;border-radius:30px;
  font-size:.74rem;font-weight:700;cursor:pointer;
  background:rgba(255,255,255,.05);
  border:1px solid rgba(255,255,255,.08);
  color:rgba(255,255,255,.55);
  transition:all .2s;white-space:nowrap;
}
.tm-pill:hover { background:rgba(99,102,241,.12);border-color:rgba(99,102,241,.3);color:#a5b4fc; }
.tm-pill.active { background:rgba(99,102,241,.2);border-color:rgba(99,102,241,.45);color:#a5b4fc; }
.tm-pill-count {
  font-size:.6rem;font-weight:900;
  background:rgba(255,255,255,.1);border-radius:10px;
  padding:.05rem .35rem;color:rgba(255,255,255,.55);
}
.tm-pill.active .tm-pill-count { background:rgba(99,102,241,.3);color:#c4b5fd; }
.tm-filter-sort {
  display:flex;align-items:center;gap:.5rem;flex-shrink:0;
}
.tm-sort-sel {
  padding:.32rem .75rem;border-radius:8px;
  background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.09);
  color:rgba(255,255,255,.65);font-size:.76rem;font-weight:600;
  cursor:pointer;outline:none;font-family:'Inter',sans-serif;
}
.tm-sort-sel option { background:#0c1322; }
.tm-search-box {
  display:flex;align-items:center;gap:.4rem;
  background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.09);
  border-radius:8px;padding:.32rem .75rem;
}
.tm-search-box input {
  background:none;border:none;outline:none;
  color:#fff;font-size:.76rem;width:160px;
  font-family:'Inter',sans-serif;
}
.tm-search-box input::placeholder { color:rgba(255,255,255,.25); }
.tm-search-box i { color:rgba(255,255,255,.3);font-size:.8rem; }

/* ── AI Banner ── */
.tm-ai-banner {
  background:linear-gradient(135deg,rgba(236,72,153,.07),rgba(124,58,237,.07));
  border:1px solid rgba(236,72,153,.18);border-radius:16px;
  padding:1.1rem 1.35rem;margin:1.5rem 2rem 0;
  display:flex;align-items:center;gap:1rem;
}
.tm-ai-icon {
  width:44px;height:44px;border-radius:12px;flex-shrink:0;
  background:rgba(236,72,153,.15);
  display:flex;align-items:center;justify-content:center;
  font-size:1.2rem;color:#F472B6;
}
.tm-ai-text { font-size:.8rem;color:var(--tm-text2);line-height:1.6; }
.tm-ai-text strong { color:#fff; }

/* ── Results meta ── */
.tm-results-bar {
  display:flex;align-items:center;justify-content:space-between;
  padding:.75rem 2rem;
  font-size:.78rem;color:var(--tm-text2);
}
.tm-results-bar strong { color:#fff; }
.tm-view-btns { display:flex;gap:.3rem; }
.tm-view-btn {
  width:28px;height:28px;border-radius:6px;
  background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);
  color:rgba(255,255,255,.35);cursor:pointer;font-size:.82rem;
  display:flex;align-items:center;justify-content:center;transition:all .18s;
}
.tm-view-btn.active { background:rgba(99,102,241,.2);border-color:rgba(99,102,241,.35);color:#a5b4fc; }

/* ── Themes grid ── */
.tm-grid {
  display:grid;grid-template-columns:repeat(4,1fr);
  gap:1.25rem;padding:0 2rem 2rem;
}
.tm-grid.list-view { grid-template-columns:1fr; }

/* ── Theme card ── */
.tm-card {
  background:var(--tm-card);border:1px solid var(--tm-border);
  border-radius:18px;overflow:hidden;position:relative;
  transition:all .3s cubic-bezier(.4,0,.2,1);
  display:flex;flex-direction:column;
}
.tm-card:hover {
  border-color:rgba(99,102,241,.35);
  transform:translateY(-6px);
  box-shadow:0 20px 60px rgba(0,0,0,.5),0 0 0 1px rgba(99,102,241,.15);
}
.tm-card.active-theme {
  border-color:rgba(16,185,129,.4)!important;
  box-shadow:0 0 0 2px rgba(16,185,129,.15),0 12px 40px rgba(0,0,0,.4)!important;
}
.tm-card.hidden { display:none; }

/* ── Preview area ── */
.tm-preview {
  height:200px;position:relative;overflow:hidden;cursor:pointer;
  transition:height .3s;
}
.tm-preview-bg {
  position:absolute;inset:0;
  display:flex;flex-direction:column;
}
.tm-prev-bar { flex:none; }

/* Browser chrome mock */
.tm-browser-chrome {
  position:absolute;top:0;left:0;right:0;z-index:5;
  background:rgba(0,0,0,.55);backdrop-filter:blur(4px);
  height:22px;display:flex;align-items:center;gap:5px;padding:0 8px;
  border-bottom:1px solid rgba(255,255,255,.06);
}
.tm-chrome-dot { width:6px;height:6px;border-radius:50%; }
.tm-chrome-bar {
  flex:1;height:10px;border-radius:20px;
  background:rgba(255,255,255,.08);margin:0 6px;
}

/* UI mockup layers */
.tm-ui-layer {
  position:absolute;inset:0;z-index:4;
  padding:26px 8px 6px;
  display:flex;flex-direction:column;gap:5px;
}
.tm-mock-nav {
  display:flex;align-items:center;gap:4px;height:10px;
}
.tm-mock-logo { height:8px;width:40px;border-radius:3px; }
.tm-mock-links { display:flex;gap:3px;margin-left:auto; }
.tm-mock-link  { width:16px;height:5px;border-radius:2px;opacity:.35; }
.tm-mock-cart  { width:8px;height:8px;border-radius:50%;margin-left:4px; }
.tm-mock-hero {
  display:flex;flex-direction:column;gap:3px;
  padding:6px 4px;
}
.tm-mock-h1   { height:8px;border-radius:3px; }
.tm-mock-h2   { height:5px;border-radius:2px;opacity:.55; }
.tm-mock-btn  { height:7px;width:30%;border-radius:4px;margin-top:3px; }
.tm-mock-products {
  display:flex;gap:4px;margin-top:auto;
}
.tm-mock-pcard {
  flex:1;border-radius:5px;overflow:hidden;
  display:flex;flex-direction:column;
}
.tm-mock-pimg  { height:24px; }
.tm-mock-pname { height:3px;margin:2px 3px;border-radius:2px;opacity:.5; }
.tm-mock-pprice{ height:4px;margin:1px 3px 3px;border-radius:2px; }

/* Hover overlay */
.tm-hover-overlay {
  position:absolute;inset:0;z-index:10;
  background:rgba(4,4,20,.82);backdrop-filter:blur(4px);
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.7rem;
  opacity:0;transition:opacity .25s;
}
.tm-card:hover .tm-hover-overlay { opacity:1; }
.tm-hover-btn {
  display:flex;align-items:center;gap:.5rem;
  padding:.6rem 1.4rem;border-radius:10px;
  font-size:.8rem;font-weight:800;cursor:pointer;
  border:none;font-family:'Inter',sans-serif;
  transition:all .2s;width:160px;justify-content:center;
}
.tm-hover-btn.primary {
  background:linear-gradient(135deg,#7C3AED,#8B5CF6);color:#fff;
  box-shadow:0 6px 20px rgba(124,58,237,.4);
}
.tm-hover-btn.primary:hover { transform:scale(1.03);box-shadow:0 8px 28px rgba(124,58,237,.55); }
.tm-hover-btn.secondary {
  background:rgba(255,255,255,.08);color:rgba(255,255,255,.8);
  border:1px solid rgba(255,255,255,.15);
}
.tm-hover-btn.secondary:hover { background:rgba(255,255,255,.13);color:#fff; }
.tm-hover-btn.fav-btn {
  background:rgba(236,72,153,.1);color:#F9A8D4;
  border:1px solid rgba(236,72,153,.25);
}
.tm-hover-btn.fav-btn.active-fav {
  background:rgba(236,72,153,.2);color:#ec4899;
  border-color:rgba(236,72,153,.5);
}

/* Preview badge (Popular / AI Pick / New) */
.tm-preview-badge {
  position:absolute;top:.55rem;left:.55rem;z-index:8;
  display:inline-flex;align-items:center;gap:.3rem;
  font-size:.62rem;font-weight:800;letter-spacing:.3px;
  padding:.22rem .55rem;border-radius:20px;
}
.badge-popular {
  background:rgba(245,158,11,.2);color:#FCD34D;
  border:1px solid rgba(245,158,11,.3);
}
.badge-ai { background:rgba(236,72,153,.2);color:#F472B6;border:1px solid rgba(236,72,153,.3); }
.badge-new { background:rgba(16,185,129,.2);color:#34D399;border:1px solid rgba(16,185,129,.3); }
.badge-active { background:rgba(16,185,129,.2);color:#34D399;border:1px solid rgba(16,185,129,.35); }

/* Fav toggle top right */
.tm-fav-toggle {
  position:absolute;top:.55rem;right:.55rem;z-index:8;
  width:28px;height:28px;border-radius:50%;
  background:rgba(0,0,0,.45);backdrop-filter:blur(4px);
  border:1px solid rgba(255,255,255,.12);
  display:flex;align-items:center;justify-content:center;
  cursor:pointer;font-size:.85rem;color:rgba(255,255,255,.4);
  transition:all .2s;
}
.tm-fav-toggle:hover { background:rgba(236,72,153,.2);color:#F9A8D4;border-color:rgba(236,72,153,.3); }
.tm-fav-toggle.faved { color:#ec4899;background:rgba(236,72,153,.15);border-color:rgba(236,72,153,.3); }

/* ── Card body ── */
.tm-card-body { padding:1rem;flex:1;display:flex;flex-direction:column; }
.tm-card-header {
  display:flex;align-items:flex-start;justify-content:space-between;
  margin-bottom:.55rem;
}
.tm-card-title {
  font-size:.95rem;font-weight:900;color:#fff;letter-spacing:-.3px;
  line-height:1.2;
}
.tm-card-cat {
  font-size:.65rem;font-weight:700;color:var(--tm-text2);
  text-transform:uppercase;letter-spacing:.5px;margin-top:.1rem;
}
.tm-version-pill {
  font-size:.6rem;font-weight:800;
  background:rgba(99,102,241,.15);color:#818CF8;
  border:1px solid rgba(99,102,241,.2);
  border-radius:6px;padding:.1rem .4rem;flex-shrink:0;
}
.tm-card-desc {
  font-size:.74rem;color:var(--tm-text2);line-height:1.6;
  margin-bottom:.75rem;flex:1;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}

/* Color swatches */
.tm-swatches { display:flex;gap:.3rem;margin-bottom:.75rem; }
.tm-swatch {
  width:16px;height:16px;border-radius:50%;
  border:2px solid rgba(255,255,255,.1);flex-shrink:0;
  transition:transform .15s;cursor:default;
}
.tm-swatch:hover { transform:scale(1.2); }

/* Quality badges */
.tm-badges { display:flex;flex-wrap:wrap;gap:.3rem;margin-bottom:.75rem; }
.tm-badge {
  display:inline-flex;align-items:center;gap:.25rem;
  font-size:.6rem;font-weight:700;padding:.18rem .45rem;border-radius:6px;
  white-space:nowrap;
}

/* Metadata row */
.tm-meta {
  display:grid;grid-template-columns:1fr 1fr;gap:.35rem;
  margin-bottom:.8rem;
}
.tm-meta-item {
  display:flex;flex-direction:column;gap:.1rem;
}
.tm-meta-lbl { font-size:.58rem;font-weight:700;color:rgba(255,255,255,.3);text-transform:uppercase;letter-spacing:.5px; }
.tm-meta-val { font-size:.7rem;font-weight:700;color:rgba(255,255,255,.7); }

/* Rating */
.tm-rating {
  display:flex;align-items:center;gap:.4rem;margin-bottom:.85rem;
}
.tm-stars { display:flex;gap:.1rem; }
.tm-stars i { font-size:.7rem;color:#F59E0B; }
.tm-stars i.bi-star { color:rgba(255,255,255,.2); }
.tm-rating-num { font-size:.8rem;font-weight:800;color:#fff; }
.tm-rating-cnt { font-size:.68rem;color:var(--tm-text2); }

/* CTA row */
.tm-cta { display:flex;gap:.5rem;margin-top:auto; }
.tm-btn-install {
  flex:1;padding:.6rem;border-radius:10px;border:none;
  font-size:.78rem;font-weight:800;cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:.4rem;
  font-family:'Inter',sans-serif;transition:all .25s;
}
.tm-btn-install.not-installed {
  background:linear-gradient(135deg,#7C3AED,#6366F1);color:#fff;
  box-shadow:0 4px 16px rgba(99,102,241,.3);
}
.tm-btn-install.not-installed:hover { transform:translateY(-1px);box-shadow:0 8px 24px rgba(99,102,241,.45); }
.tm-btn-install.installed {
  background:rgba(16,185,129,.12);color:#34D399;
  border:1px solid rgba(16,185,129,.3);
}
.tm-btn-detail {
  width:36px;height:36px;border-radius:10px;border:none;cursor:pointer;
  background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.09);
  color:rgba(255,255,255,.5);font-size:.85rem;
  display:flex;align-items:center;justify-content:center;
  transition:all .2s;flex-shrink:0;
}
.tm-btn-detail:hover { background:rgba(255,255,255,.1);color:#fff; }

/* ── List view card overrides ── */
.tm-grid.list-view .tm-card { flex-direction:row;height:140px; }
.tm-grid.list-view .tm-preview { width:200px;height:140px;flex-shrink:0; }
.tm-grid.list-view .tm-card-body { display:flex;flex-direction:row;align-items:center;gap:1rem;padding:.8rem 1rem; }
.tm-grid.list-view .tm-card-desc { display:block; }
.tm-grid.list-view .tm-badges { margin-bottom:0; }
.tm-grid.list-view .tm-meta { display:none; }

/* ── Detail Modal ── */
.tm-modal-wrap {
  display:none;position:fixed;inset:0;z-index:99999;
  background:rgba(3,5,18,.92);backdrop-filter:blur(12px);
  overflow-y:auto;padding:2rem 1rem;
  align-items:flex-start;justify-content:center;
}
.tm-modal-wrap.open { display:flex; }
.tm-modal {
  background:#0b1225;border:1px solid rgba(99,102,241,.2);
  border-radius:24px;width:100%;max-width:820px;
  overflow:hidden;position:relative;
  box-shadow:0 40px 120px rgba(0,0,0,.7);
  animation:modalSlideIn .35s cubic-bezier(.4,0,.2,1);
}
@keyframes modalSlideIn {
  from { opacity:0;transform:translateY(32px) scale(.97); }
  to   { opacity:1;transform:none; }
}
.tm-modal-preview {
  height:340px;position:relative;overflow:hidden;
}
.tm-modal-chrome {
  position:absolute;top:0;left:0;right:0;z-index:6;
  background:rgba(5,5,20,.7);backdrop-filter:blur(8px);
  border-bottom:1px solid rgba(255,255,255,.07);
  height:28px;display:flex;align-items:center;gap:6px;padding:0 12px;
}
.tm-modal-chrome-dot { width:9px;height:9px;border-radius:50%; }
.tm-modal-chrome-bar {
  flex:1;height:12px;border-radius:20px;
  background:rgba(255,255,255,.07);margin:0 10px;font-size:.65rem;color:rgba(255,255,255,.3);
  display:flex;align-items:center;justify-content:center;
}
.tm-modal-close {
  position:absolute;top:.75rem;right:.75rem;z-index:20;
  width:36px;height:36px;border-radius:50%;
  background:rgba(0,0,0,.5);border:1px solid rgba(255,255,255,.15);
  color:#fff;cursor:pointer;font-size:1rem;
  display:flex;align-items:center;justify-content:center;
  transition:all .2s;
}
.tm-modal-close:hover { background:rgba(239,68,68,.2);border-color:rgba(239,68,68,.4); }
.tm-modal-body { padding:1.75rem 2rem; }
.tm-modal-title {
  font-size:1.6rem;font-weight:900;color:#fff;letter-spacing:-.6px;margin-bottom:.3rem;
}
.tm-modal-subtitle { font-size:.84rem;color:var(--tm-text2);margin-bottom:1.25rem;line-height:1.6; }
.tm-modal-grid { display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem; }
.tm-info-block {
  background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);
  border-radius:12px;padding:.9rem;
}
.tm-info-block-title {
  font-size:.65rem;font-weight:800;color:rgba(255,255,255,.3);
  text-transform:uppercase;letter-spacing:1px;margin-bottom:.7rem;
}
.tm-info-row { display:flex;justify-content:space-between;align-items:center;margin-bottom:.35rem; }
.tm-info-key { font-size:.75rem;color:var(--tm-text2); }
.tm-info-val { font-size:.75rem;font-weight:700;color:#fff; }
.tm-feature-grid { display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.75rem; }
.tm-feature-pill {
  display:inline-flex;align-items:center;gap:.3rem;
  background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);
  color:#34D399;font-size:.72rem;font-weight:700;
  padding:.25rem .65rem;border-radius:20px;
}
.tm-modal-cta { display:flex;gap:.75rem;margin-top:1.5rem; }
.tm-modal-btn {
  flex:1;padding:.75rem;border-radius:12px;border:none;
  font-size:.85rem;font-weight:800;cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:.5rem;
  font-family:'Inter',sans-serif;transition:all .25s;
}
.tm-modal-btn.primary {
  background:linear-gradient(135deg,#7C3AED,#6366F1);color:#fff;
  box-shadow:0 6px 24px rgba(99,102,241,.4);
}
.tm-modal-btn.primary:hover { box-shadow:0 10px 32px rgba(99,102,241,.55);transform:translateY(-1px); }
.tm-modal-btn.outline {
  background:rgba(255,255,255,.05);color:rgba(255,255,255,.7);
  border:1px solid rgba(255,255,255,.12);
}
.tm-modal-btn.outline:hover { background:rgba(255,255,255,.1);color:#fff; }

/* ── Toast ── */
.tm-toast {
  position:fixed;bottom:1.5rem;right:1.5rem;z-index:999999;
  background:#0d1525;border-radius:14px;
  padding:.9rem 1.25rem;font-size:.83rem;font-weight:700;
  display:flex;align-items:center;gap:.6rem;
  box-shadow:0 8px 40px rgba(0,0,0,.5);
  max-width:320px;
  animation:toastIn .3s cubic-bezier(.4,0,.2,1);
  pointer-events:none;
}
@keyframes toastIn {
  from { opacity:0;transform:translateY(20px) scale(.95); }
  to   { opacity:1;transform:none; }
}

/* ── Skeleton ── */
.tm-skeleton {
  background:linear-gradient(90deg,rgba(255,255,255,.04) 25%,rgba(255,255,255,.08) 50%,rgba(255,255,255,.04) 75%);
  background-size:200% 100%;
  animation:shimmer 1.5s infinite;
  border-radius:6px;
}
@keyframes shimmer { to { background-position:-200% 0; } }

/* ── Empty state ── */
.tm-empty {
  grid-column:1/-1;text-align:center;
  padding:4rem 2rem;
}
.tm-empty-icon { font-size:3rem;margin-bottom:1rem;opacity:.3; }
.tm-empty-title { font-size:1rem;font-weight:800;color:rgba(255,255,255,.5);margin-bottom:.4rem; }
.tm-empty-sub { font-size:.82rem;color:rgba(255,255,255,.25); }

/* ── Responsive ── */
@media(max-width:1200px) { .tm-grid { grid-template-columns:repeat(3,1fr); } }
@media(max-width:900px)  { .tm-grid { grid-template-columns:repeat(2,1fr);padding:0 1rem 1.5rem; } .tm-hero,.tm-filters,.tm-ai-banner,.tm-results-bar { padding-left:1rem;padding-right:1rem; } }
@media(max-width:600px)  { .tm-grid { grid-template-columns:1fr;gap:.9rem; } .tm-hero h1 { font-size:1.4rem; } .tm-hero-stats { gap:1rem; } .tm-grid.list-view .tm-card { flex-direction:column;height:auto; } .tm-grid.list-view .tm-preview { width:100%;height:160px; } }
</style>

<!-- ════════════════════════════════════════════════════
     DETAIL MODAL
     ════════════════════════════════════════════════════ -->
<div class="tm-modal-wrap" id="tmModal" onclick="if(event.target===this)closeTmModal()">
  <div class="tm-modal">
    <div class="tm-modal-preview" id="tmModalPreview">
      <div class="tm-modal-chrome">
        <div class="tm-modal-chrome-dot" style="background:#ff5f57"></div>
        <div class="tm-modal-chrome-dot" style="background:#ffbd2e"></div>
        <div class="tm-modal-chrome-dot" style="background:#28c840"></div>
        <div class="tm-modal-chrome-bar" id="tmModalUrl">Loading preview...</div>
      </div>
      <button class="tm-modal-close" onclick="closeTmModal()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="tm-modal-body" id="tmModalBody">
      <div style="text-align:center;padding:2rem;color:rgba(255,255,255,.3)">
        <i class="bi bi-hourglass-split" style="font-size:2rem"></i>
      </div>
    </div>
  </div>
</div>

<!-- ════════════════════════════════════════════════════
     PAGE CONTENT
     ════════════════════════════════════════════════════ -->
<div class="tm-wrap">

  <!-- ── HERO ── -->
  <div class="tm-hero">
    <div style="position:relative;z-index:1">
      <a href="/shop/commerce_cloud.php" style="color:var(--tm-text2);text-decoration:none;font-size:.78rem;display:inline-flex;align-items:center;gap:.35rem;margin-bottom:.9rem">
        <i class="bi bi-arrow-left"></i> Back to Commerce Cloud
      </a>
      <div class="tm-hero-badge">
        <i class="bi bi-palette-fill"></i> Enterprise Theme Marketplace
      </div>
      <h1>20 Premium Store Themes</h1>
      <p class="tm-hero-sub">Mobile-first · SEO optimized · Conversion-focused · No coding required · Live preview</p>

      <div class="tm-hero-stats">
        <div class="tm-stat">
          <span class="tm-stat-num">20</span>
          <span class="tm-stat-lbl">Premium Themes</span>
        </div>
        <div class="tm-stat">
          <span class="tm-stat-num">8</span>
          <span class="tm-stat-lbl">Industries</span>
        </div>
        <div class="tm-stat">
          <span class="tm-stat-num">100%</span>
          <span class="tm-stat-lbl">Responsive</span>
        </div>
        <div class="tm-stat">
          <span class="tm-stat-num">Free</span>
          <span class="tm-stat-lbl">All Themes</span>
        </div>
      </div>
    </div>
    <div style="position:absolute;top:1rem;right:1.5rem;z-index:1;display:flex;gap:.75rem">
      <a href="/shop/store_customize.php" class="tm-btn-install not-installed" style="text-decoration:none;padding:.6rem 1.2rem;border-radius:10px;font-size:.8rem;font-weight:800;display:flex;align-items:center;gap:.4rem;white-space:nowrap">
        <i class="bi bi-sliders"></i> Customizer
      </a>
      <a href="/shop/store_wizard.php" style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);text-decoration:none;padding:.6rem 1.2rem;border-radius:10px;font-size:.8rem;font-weight:800;display:flex;align-items:center;gap:.4rem;white-space:nowrap">
        <i class="bi bi-rocket-takeoff-fill"></i> Wizard
      </a>
    </div>
  </div>

  <!-- ── AI BANNER ── -->
  <div class="tm-ai-banner">
    <div class="tm-ai-icon"><i class="bi bi-robot"></i></div>
    <div class="tm-ai-text">
      <div style="font-size:.78rem;font-weight:800;color:#F472B6;margin-bottom:.2rem">🤖 AI Commerce Intelligence — Personalized Recommendation</div>
      Based on your store catalog and customer behavior, AI recommends
      <strong>Metro Store</strong> for maximum conversion.
      Proven across 31K+ installs with mega-menu, smart search, and flash sale sections.
      <a href="#" onclick="scrollAndHighlight('metro-store')" style="color:#a5b4fc;margin-left:.4rem;text-decoration:none;font-weight:700">
        <i class="bi bi-arrow-right-circle me-1"></i>View Metro Store
      </a>
    </div>
  </div>

  <!-- ── STICKY FILTER BAR ── -->
  <div class="tm-filters">
    <div class="tm-filter-pills">
      <button class="tm-pill active" onclick="filterBy('all',this)">
        <i class="bi bi-grid-3x3-gap-fill"></i> All
        <span class="tm-pill-count">20</span>
      </button>
      <button class="tm-pill" onclick="filterBy('fashion',this)">👗 Fashion <span class="tm-pill-count">3</span></button>
      <button class="tm-pill" onclick="filterBy('electronics',this)">💻 Electronics <span class="tm-pill-count">3</span></button>
      <button class="tm-pill" onclick="filterBy('beauty',this)">💄 Beauty <span class="tm-pill-count">3</span></button>
      <button class="tm-pill" onclick="filterBy('grocery',this)">🛒 Grocery <span class="tm-pill-count">2</span></button>
      <button class="tm-pill" onclick="filterBy('furniture',this)">🪑 Furniture <span class="tm-pill-count">2</span></button>
      <button class="tm-pill" onclick="filterBy('sports',this)">⚽ Sports <span class="tm-pill-count">2</span></button>
      <button class="tm-pill" onclick="filterBy('pharmacy',this)">💊 Pharmacy <span class="tm-pill-count">2</span></button>
      <button class="tm-pill" onclick="filterBy('general',this)">🏢 General <span class="tm-pill-count">3</span></button>
    </div>
    <div class="tm-filter-sort">
      <div class="tm-search-box">
        <i class="bi bi-search"></i>
        <input type="text" id="tmSearch" placeholder="Search themes..." oninput="liveSearch(this.value)">
      </div>
      <select class="tm-sort-sel" onchange="sortThemes(this.value)">
        <option value="popular">Most Popular</option>
        <option value="rating">Highest Rated</option>
        <option value="downloads">Most Downloaded</option>
        <option value="newest">Newest First</option>
      </select>
    </div>
  </div>

  <!-- ── RESULTS BAR ── -->
  <div class="tm-results-bar">
    <div>Showing <strong id="tmCount">20</strong> themes</div>
    <div class="tm-view-btns">
      <button class="tm-view-btn active" onclick="setView('grid',this)" title="Grid view"><i class="bi bi-grid-3x3-gap-fill"></i></button>
      <button class="tm-view-btn" onclick="setView('list',this)" title="List view"><i class="bi bi-list-ul"></i></button>
    </div>
  </div>

  <!-- ── THEMES GRID ── -->
  <div class="tm-grid" id="tmGrid">

    <?php foreach($themes as $t):
      $isSaved = ($savedThemeId === $t['id'] || $savedTheme === $t['name']);
      $isFaved = in_array($t['id'], $favourites);
    ?>
    <div class="tm-card <?= $isSaved ? 'active-theme' : '' ?>"
         data-id="<?= $t['id'] ?>"
         data-category="<?= $t['category'] ?>"
         data-rating="<?= $t['rating'] ?>"
         data-downloads="<?= str_replace(['K','.'],['000',''],$t['downloads']) ?>"
         data-new="<?= $t['new'] ? '1' : '0' ?>"
         id="tmcard-<?= $t['id'] ?>">

      <!-- ── PREVIEW ── -->
      <div class="tm-preview" onclick="openTmModal('<?= $t['id'] ?>')">
        <!-- Background bars -->
        <div class="tm-preview-bg">
          <?php foreach($t['preview_bars'] as [$bc, $bh]): ?>
          <div class="tm-prev-bar" style="background:<?= $bc ?>;height:<?= $bh ?>"></div>
          <?php endforeach; ?>
          <div style="background:<?= $t['preview_bars'][0][0] ?>;flex:1"></div>
        </div>

        <!-- Browser chrome -->
        <div class="tm-browser-chrome">
          <div class="tm-chrome-dot" style="background:#ff5f57"></div>
          <div class="tm-chrome-dot" style="background:#ffbd2e"></div>
          <div class="tm-chrome-dot" style="background:#28c840"></div>
          <div class="tm-chrome-bar"></div>
        </div>

        <!-- UI Layer -->
        <div class="tm-ui-layer">
          <div class="tm-mock-nav">
            <div class="tm-mock-logo" style="background:<?= $t['accent'] ?>;opacity:.85"></div>
            <div class="tm-mock-links">
              <div class="tm-mock-link" style="background:<?= $t['accent'] ?>"></div>
              <div class="tm-mock-link" style="background:rgba(255,255,255,.25)"></div>
              <div class="tm-mock-link" style="background:rgba(255,255,255,.25)"></div>
            </div>
            <div class="tm-mock-cart" style="background:<?= $t['accent'] ?>"></div>
          </div>
          <div class="tm-mock-hero">
            <div class="tm-mock-h1" style="background:rgba(255,255,255,.85);width:62%"></div>
            <div class="tm-mock-h2" style="background:rgba(255,255,255,.35);width:44%"></div>
            <div class="tm-mock-btn" style="background:<?= $t['accent'] ?>"></div>
          </div>
          <div class="tm-mock-products">
            <?php for($pi=0;$pi<3;$pi++): ?>
            <div class="tm-mock-pcard" style="background:rgba(255,255,255,<?= 0.05 + $pi*0.02 ?>)">
              <div class="tm-mock-pimg" style="background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.04))"></div>
              <div class="tm-mock-pname" style="background:rgba(255,255,255,.2)"></div>
              <div class="tm-mock-pprice" style="background:<?= $t['accent'] ?>"></div>
            </div>
            <?php endfor; ?>
          </div>
        </div>

        <!-- Badges -->
        <?php if($isSaved): ?>
        <span class="tm-preview-badge badge-active"><i class="bi bi-check-circle-fill"></i> Active</span>
        <?php elseif($t['ai_pick']): ?>
        <span class="tm-preview-badge badge-ai"><i class="bi bi-robot"></i> AI Pick</span>
        <?php elseif($t['popular']): ?>
        <span class="tm-preview-badge badge-popular">⭐ Popular</span>
        <?php elseif($t['new']): ?>
        <span class="tm-preview-badge badge-new">✨ New</span>
        <?php endif; ?>

        <!-- Favourite toggle -->
        <div class="tm-fav-toggle <?= $isFaved ? 'faved' : '' ?>" id="fav-<?= $t['id'] ?>"
             onclick="event.stopPropagation();toggleFav('<?= $t['id'] ?>')"
             title="<?= $isFaved ? 'Remove from favourites' : 'Add to favourites' ?>">
          <i class="bi <?= $isFaved ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
        </div>

        <!-- Hover overlay -->
        <div class="tm-hover-overlay">
          <button class="tm-hover-btn primary" onclick="event.stopPropagation();installTheme('<?= addslashes($t['name']) ?>','<?= $t['id'] ?>')">
            <i class="bi <?= $isSaved ? 'bi-check-circle-fill' : 'bi-cloud-download-fill' ?>"></i>
            <?= $isSaved ? 'Active Theme' : 'Install Theme' ?>
          </button>
          <button class="tm-hover-btn secondary" onclick="event.stopPropagation();openTmModal('<?= $t['id'] ?>')">
            <i class="bi bi-eye-fill"></i> Preview Details
          </button>
          <button class="tm-hover-btn fav-btn <?= $isFaved ? 'active-fav' : '' ?>" onclick="event.stopPropagation();toggleFav('<?= $t['id'] ?>')">
            <i class="bi <?= $isFaved ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
            <?= $isFaved ? 'Unfavourite' : 'Add to Favourites' ?>
          </button>
        </div>
      </div>

      <!-- ── CARD BODY ── -->
      <div class="tm-card-body">
        <div class="tm-card-header">
          <div>
            <div class="tm-card-title"><?= htmlspecialchars($t['name']) ?></div>
            <div class="tm-card-cat"><?= $t['emoji'] ?> <?= $t['cat_label'] ?> · <?= $t['industry'] ?></div>
          </div>
          <span class="tm-version-pill">v<?= $t['version'] ?></span>
        </div>
        <div class="tm-card-desc"><?= htmlspecialchars($t['description']) ?></div>

        <!-- Color swatches -->
        <div class="tm-swatches">
          <?php foreach($t['colors'] as $col): ?>
          <div class="tm-swatch" style="background:<?= $col ?>" title="<?= $col ?>"></div>
          <?php endforeach; ?>
        </div>

        <!-- Quality badges -->
        <div class="tm-badges">
          <?php foreach($t['badges'] as $b):
            $bd = $badgeDefs[$b] ?? null; if(!$bd) continue; ?>
          <span class="tm-badge" style="background:<?= $bd['bg'] ?>;color:<?= $bd['color'] ?>;border:1px solid <?= $bd['color'] ?>33">
            <i class="bi <?= $bd['icon'] ?>"></i><?= $bd['label'] ?>
          </span>
          <?php endforeach; ?>
        </div>

        <!-- Metadata grid -->
        <div class="tm-meta">
          <div class="tm-meta-item">
            <span class="tm-meta-lbl">Developer</span>
            <span class="tm-meta-val"><?= $t['developer'] ?></span>
          </div>
          <div class="tm-meta-item">
            <span class="tm-meta-lbl">Downloads</span>
            <span class="tm-meta-val"><i class="bi bi-cloud-download" style="opacity:.5;font-size:.6rem"></i> <?= $t['downloads'] ?></span>
          </div>
          <div class="tm-meta-item">
            <span class="tm-meta-lbl">Updated</span>
            <span class="tm-meta-val"><?= $t['last_updated'] ?></span>
          </div>
          <div class="tm-meta-item">
            <span class="tm-meta-lbl">Version</span>
            <span class="tm-meta-val">v<?= $t['version'] ?></span>
          </div>
        </div>

        <!-- Rating -->
        <div class="tm-rating">
          <div class="tm-stars">
            <?php for($s=0;$s<5;$s++): ?>
            <i class="bi <?= ($s < floor($t['rating'])) ? 'bi-star-fill' : 'bi-star' ?>"></i>
            <?php endfor; ?>
          </div>
          <span class="tm-rating-num"><?= $t['rating'] ?></span>
          <span class="tm-rating-cnt">(<?= $t['reviews'] ?> reviews)</span>
        </div>

        <!-- CTA -->
        <div class="tm-cta">
          <button class="tm-btn-install <?= $isSaved ? 'installed' : 'not-installed' ?>"
                  id="installbtn-<?= $t['id'] ?>"
                  onclick="installTheme('<?= addslashes($t['name']) ?>','<?= $t['id'] ?>')">
            <?php if($isSaved): ?>
            <i class="bi bi-check-circle-fill"></i> Active Theme
            <?php else: ?>
            <i class="bi bi-cloud-download-fill"></i> Install Theme
            <?php endif; ?>
          </button>
          <button class="tm-btn-detail" onclick="openTmModal('<?= $t['id'] ?>')" title="View details">
            <i class="bi bi-info-circle"></i>
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Empty state (hidden by default) -->
    <div class="tm-empty" id="tmEmpty" style="display:none">
      <div class="tm-empty-icon">🔍</div>
      <div class="tm-empty-title">No themes found</div>
      <div class="tm-empty-sub">Try a different filter or search term</div>
    </div>

  </div><!-- /tm-grid -->

</div><!-- /tm-wrap -->

<script>
/* ══════════════════════════════════════════════════════════
   THEME MARKETPLACE — Enterprise JS
   ══════════════════════════════════════════════════════════ */

/* ── All themes data for modal ── */
var TM_DATA = <?= json_encode(array_column($themes, null, 'id')) ?>;
var TM_BADGES = <?= json_encode($badgeDefs) ?>;
var TM_FAVS = <?= json_encode($favourites) ?>;
var ACTIVE_THEME_ID = '<?= htmlspecialchars($savedThemeId) ?>';
var _currentFilter = 'all';
var _currentSearch = '';
var _currentSort   = 'popular';

/* ── Filter ── */
function filterBy(cat, btn) {
  _currentFilter = cat;
  document.querySelectorAll('.tm-pill').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');
  applyFilters();
}

/* ── Live search ── */
function liveSearch(q) {
  _currentSearch = q.toLowerCase().trim();
  applyFilters();
}

/* ── Sort ── */
function sortThemes(val) {
  _currentSort = val;
  applyFilters();
}

/* ── Apply all filters + sort ── */
function applyFilters() {
  var grid  = document.getElementById('tmGrid');
  var cards = Array.from(grid.querySelectorAll('.tm-card:not(#tmEmpty)'));

  /* filter */
  var visible = [];
  cards.forEach(function(c) {
    var cat  = c.getAttribute('data-category');
    var name = c.querySelector('.tm-card-title') ? c.querySelector('.tm-card-title').textContent.toLowerCase() : '';
    var desc = c.querySelector('.tm-card-desc')  ? c.querySelector('.tm-card-desc').textContent.toLowerCase()  : '';
    var catMatch = (_currentFilter === 'all' || cat === _currentFilter);
    var srch = _currentSearch;
    var srchMatch = !srch || name.includes(srch) || desc.includes(srch) || cat.includes(srch);
    if (catMatch && srchMatch) { c.classList.remove('hidden'); visible.push(c); }
    else                       { c.classList.add('hidden'); }
  });

  /* sort */
  visible.sort(function(a, b) {
    if (_currentSort === 'rating')    return parseFloat(b.dataset.rating) - parseFloat(a.dataset.rating);
    if (_currentSort === 'downloads') return parseInt(b.dataset.downloads||0) - parseInt(a.dataset.downloads||0);
    if (_currentSort === 'newest')    return (b.dataset.new === '1' ? 1 : 0) - (a.dataset.new === '1' ? 1 : 0);
    /* default: popular → ai_pick first, then popular badge, then downloads */
    var bScore = (b.querySelector('.badge-ai') ? 10 : 0) + (b.querySelector('.badge-popular') ? 5 : 0) + parseInt(b.dataset.downloads||0)/1000;
    var aScore = (a.querySelector('.badge-ai') ? 10 : 0) + (a.querySelector('.badge-popular') ? 5 : 0) + parseInt(a.dataset.downloads||0)/1000;
    return bScore - aScore;
  });

  /* re-append in sorted order */
  visible.forEach(function(c){ grid.appendChild(c); });

  /* count */
  document.getElementById('tmCount').textContent = visible.length;

  /* empty state */
  var emptyEl = document.getElementById('tmEmpty');
  emptyEl.style.display = visible.length === 0 ? 'block' : 'none';
}

/* ── View toggle ── */
function setView(v, btn) {
  document.querySelectorAll('.tm-view-btn').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');
  var grid = document.getElementById('tmGrid');
  if (v === 'list') { grid.classList.add('list-view'); }
  else              { grid.classList.remove('list-view'); }
}

/* ── Scroll & highlight ── */
function scrollAndHighlight(id) {
  var el = document.getElementById('tmcard-'+id);
  if (!el) return;
  el.scrollIntoView({behavior:'smooth',block:'center'});
  el.style.boxShadow='0 0 0 3px rgba(99,102,241,.6),0 20px 60px rgba(0,0,0,.5)';
  setTimeout(function(){ el.style.boxShadow=''; }, 2500);
}

/* ── Toggle Favourite ── */
function toggleFav(id) {
  var fd = new URLSearchParams();
  fd.append('action','toggle_favourite');
  fd.append('theme_id', id);
  fetch(window.location.pathname, {
    method:'POST',body:fd.toString(),
    headers:{'Content-Type':'application/x-www-form-urlencoded'}
  })
  .then(function(r){ return r.json(); })
  .then(function(d) {
    if (!d.success) return;
    var btn = document.getElementById('fav-'+id);
    var icon = btn ? btn.querySelector('i') : null;
    if (d.favourited) {
      if (btn)  { btn.classList.add('faved'); }
      if (icon) { icon.className = 'bi bi-heart-fill'; }
      TM_FAVS.push(id);
      tmToast('❤️ Added to favourites', '#ec4899');
    } else {
      if (btn)  { btn.classList.remove('faved'); }
      if (icon) { icon.className = 'bi bi-heart'; }
      TM_FAVS = TM_FAVS.filter(function(f){ return f !== id; });
      tmToast('💔 Removed from favourites', '#94a3b8');
    }
    /* update hover fav btn text */
    var card = document.getElementById('tmcard-'+id);
    if (card) {
      var favHoverBtn = card.querySelector('.tm-hover-btn.fav-btn');
      if (favHoverBtn) {
        favHoverBtn.classList.toggle('active-fav', d.favourited);
        favHoverBtn.innerHTML = '<i class="bi '+(d.favourited?'bi-heart-fill':'bi-heart')+'"></i> '+(d.favourited?'Unfavourite':'Add to Favourites');
      }
    }
  })
  .catch(function(){ tmToast('Could not update favourite', '#ef4444'); });
}

/* ── Install / Activate Theme ── */
function installTheme(name, id) {
  /* optimistic UI */
  document.querySelectorAll('.tm-btn-install').forEach(function(b){
    b.className = 'tm-btn-install not-installed';
    b.innerHTML = '<i class="bi bi-cloud-download-fill"></i> Install Theme';
  });
  document.querySelectorAll('.tm-card').forEach(function(c){ c.classList.remove('active-theme'); });

  /* update this card */
  var card    = document.getElementById('tmcard-'+id);
  var instBtn = document.getElementById('installbtn-'+id);
  if (card)    card.classList.add('active-theme');
  if (instBtn) { instBtn.className='tm-btn-install installed'; instBtn.innerHTML='<i class="bi bi-check-circle-fill"></i> Active Theme'; }

  /* update badge */
  if (card) {
    var oldBadge = card.querySelector('.tm-preview-badge');
    if (oldBadge) oldBadge.remove();
    var nb = document.createElement('span');
    nb.className = 'tm-preview-badge badge-active';
    nb.innerHTML = '<i class="bi bi-check-circle-fill"></i> Active';
    card.querySelector('.tm-preview').appendChild(nb);
  }

  ACTIVE_THEME_ID = id;
  sessionStorage.setItem('selectedTheme', name);
  sessionStorage.setItem('selectedThemeId', id || '');

  /* save to DB */
  var fd = new URLSearchParams();
  fd.append('action','save_theme');
  fd.append('theme_name', name);
  fd.append('theme_id', id || '');
  fetch(window.location.pathname, {
    method:'POST',body:fd.toString(),
    headers:{'Content-Type':'application/x-www-form-urlencoded'}
  })
  .then(function(r){ return r.json(); })
  .then(function(d) {
    if (d.success) {
      tmToast('✓ Theme "'+name+'" installed! Customizer →', '#34D399', '/shop/store_customize.php');
    } else {
      tmToast('✓ Theme "'+name+'" selected locally', '#FBBF24');
    }
  })
  .catch(function(){ tmToast('✓ Theme "'+name+'" selected!', '#34D399'); });

  closeTmModal();
}

/* ── Open Detail Modal ── */
function openTmModal(id) {
  var t = TM_DATA[id];
  if (!t) return;
  document.getElementById('tmModal').classList.add('open');
  document.body.style.overflow = 'hidden';

  /* Preview */
  var prev  = document.getElementById('tmModalPreview');
  var bars  = t.preview_bars;
  var urlEl = document.getElementById('tmModalUrl');
  if (urlEl) urlEl.textContent = 'store.php?preview=1&theme='+encodeURIComponent(t.name);

  /* rebuild preview bg */
  var existBg = prev.querySelector('.tm-modal-bg');
  if (existBg) existBg.remove();
  var bg = document.createElement('div');
  bg.className = 'tm-modal-bg';
  bg.style.cssText = 'position:absolute;inset:0;display:flex;flex-direction:column;z-index:0';
  bars.forEach(function(b){
    var div = document.createElement('div');
    div.style.cssText = 'background:'+b[0]+';height:'+b[1]+';flex-shrink:0';
    bg.appendChild(div);
  });
  var fill = document.createElement('div');
  fill.style.cssText = 'background:'+bars[0][0]+';flex:1';
  bg.appendChild(fill);
  prev.appendChild(bg);

  /* rebuild UI layer */
  var existUI = prev.querySelector('.tm-modal-ui');
  if (existUI) existUI.remove();
  var ui = document.createElement('div');
  ui.className='tm-modal-ui';
  ui.style.cssText='position:absolute;inset:0;z-index:3;padding:32px 20px 12px;display:flex;flex-direction:column;gap:6px';

  var nav = '<div style="display:flex;align-items:center;gap:6px;height:14px">';
  nav += '<div style="height:10px;width:60px;border-radius:4px;background:'+t.accent+';opacity:.9"></div>';
  nav += '<div style="flex:1;height:4px;border-radius:2px;background:rgba(255,255,255,.1)"></div>';
  nav += '<div style="width:50px;height:8px;border-radius:4px;background:'+t.accent+';opacity:.6"></div>';
  nav += '</div>';

  var hero = '<div style="display:flex;flex-direction:column;gap:5px;padding:10px 4px">';
  hero += '<div style="height:12px;width:50%;border-radius:5px;background:rgba(255,255,255,.85)"></div>';
  hero += '<div style="height:7px;width:35%;border-radius:3px;background:rgba(255,255,255,.4)"></div>';
  hero += '<div style="height:10px;width:22%;border-radius:5px;background:'+t.accent+';margin-top:4px"></div>';
  hero += '</div>';

  var prods = '<div style="display:flex;gap:6px;margin-top:auto">';
  for (var i=0;i<4;i++) {
    prods += '<div style="flex:1;border-radius:7px;background:rgba(255,255,255,'+(0.05+i*0.01)+');overflow:hidden">';
    prods += '<div style="height:36px;background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.04))"></div>';
    prods += '<div style="height:4px;margin:4px 4px 2px;border-radius:2px;background:rgba(255,255,255,.2)"></div>';
    prods += '<div style="height:5px;margin:0 4px 4px;border-radius:2px;background:'+t.accent+';opacity:.85"></div>';
    prods += '</div>';
  }
  prods += '</div>';

  ui.innerHTML = nav + hero + prods;
  prev.appendChild(ui);

  /* Body */
  buildModalBody(t);
}

function buildModalBody(t) {
  var isSaved = (ACTIVE_THEME_ID === t.id);

  var badgesHtml = t.badges.map(function(b) {
    var bd = TM_BADGES[b];
    if (!bd) return '';
    return '<span class="tm-badge" style="background:'+bd.bg+';color:'+bd.color+';border:1px solid '+bd.color+'33"><i class="bi '+bd.icon+'"></i>'+bd.label+'</span>';
  }).join('');

  var featuresHtml = t.features.map(function(f){
    return '<span class="tm-feature-pill"><i class="bi bi-check-lg"></i>'+f+'</span>';
  }).join('');

  var starsHtml = '';
  for (var s=0;s<5;s++) {
    starsHtml += '<i class="bi '+(s<Math.floor(t.rating)?'bi-star-fill':'bi-star')+'" style="color:'+(s<Math.floor(t.rating)?'#F59E0B':'rgba(255,255,255,.2)')+'"></i>';
  }

  var swatchesHtml = t.colors.map(function(c){
    return '<div class="tm-swatch" style="background:'+c+';width:20px;height:20px" title="'+c+'"></div>';
  }).join('');

  var tagsHtml = t.tags.map(function(tag){
    return '<span style="font-size:.68rem;font-weight:700;padding:.18rem .55rem;border-radius:20px;background:rgba(99,102,241,.12);color:#a5b4fc;border:1px solid rgba(99,102,241,.18)">'+tag+'</span>';
  }).join('');

  var html = '';
  html += '<div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:.35rem">';
  html += '<div class="tm-modal-title">'+t.name+'</div>';
  html += '<span class="tm-version-pill" style="font-size:.7rem;padding:.2rem .6rem">v'+t.version+'</span>';
  html += '</div>';
  html += '<div class="tm-modal-subtitle">'+t.description+'</div>';

  html += '<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.75rem">';
  html += '<div style="display:flex;gap:.1rem">'+starsHtml+'</div>';
  html += '<span style="font-size:.88rem;font-weight:800;color:#fff">'+t.rating+'</span>';
  html += '<span style="font-size:.76rem;color:var(--tm-text2)">('+t.reviews+' reviews)</span>';
  html += '</div>';

  html += '<div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:.85rem">'+badgesHtml+'</div>';
  html += '<div style="display:flex;gap:.3rem;margin-bottom:.75rem">'+swatchesHtml+'</div>';
  html += '<div style="display:flex;flex-wrap:wrap;gap:.35rem;margin-bottom:1rem">'+tagsHtml+'</div>';

  html += '<div class="tm-modal-grid">';

  /* Info block 1 */
  html += '<div class="tm-info-block">';
  html += '<div class="tm-info-block-title">Theme Info</div>';
  html += '<div class="tm-info-row"><span class="tm-info-key">Developer</span><span class="tm-info-val">'+t.developer+'</span></div>';
  html += '<div class="tm-info-row"><span class="tm-info-key">Version</span><span class="tm-info-val">v'+t.version+'</span></div>';
  html += '<div class="tm-info-row"><span class="tm-info-key">Downloads</span><span class="tm-info-val">'+t.downloads+'</span></div>';
  html += '<div class="tm-info-row"><span class="tm-info-key">Last Updated</span><span class="tm-info-val">'+t.last_updated+'</span></div>';
  html += '<div class="tm-info-row"><span class="tm-info-key">Industry</span><span class="tm-info-val">'+t.industry+'</span></div>';
  html += '</div>';

  /* Info block 2 */
  html += '<div class="tm-info-block">';
  html += '<div class="tm-info-block-title">Built-in Features</div>';
  html += '<div class="tm-feature-grid">'+featuresHtml+'</div>';
  html += '</div>';

  html += '</div>'; /* end modal-grid */

  /* CTA */
  var installLabel = isSaved ? '<i class="bi bi-check-circle-fill"></i> Active Theme' : '<i class="bi bi-cloud-download-fill"></i> Install Theme';
  var installClass = isSaved ? 'tm-modal-btn outline' : 'tm-modal-btn primary';

  html += '<div class="tm-modal-cta">';
  html += '<button class="'+installClass+'" onclick="installTheme(\''+t.name.replace(/'/g,"\\'")+'\',\''+t.id+'\')">'+installLabel+'</button>';
  html += '<a href="/shop/store_customize.php" class="tm-modal-btn outline" style="text-decoration:none"><i class="bi bi-sliders"></i> Open Customizer</a>';
  html += '</div>';

  document.getElementById('tmModalBody').innerHTML = html;
}

function closeTmModal() {
  document.getElementById('tmModal').classList.remove('open');
  document.body.style.overflow = '';
}

/* ── Toast ── */
function tmToast(msg, color, link) {
  var t = document.createElement('div');
  t.className = 'tm-toast';
  t.style.borderLeft = '3px solid '+color;
  var content = '<i class="bi bi-check-circle" style="color:'+color+';font-size:1rem;flex-shrink:0"></i> <span style="color:'+color+'">'+msg+'</span>';
  if (link) content += ' <a href="'+link+'" style="color:rgba(255,255,255,.5);text-decoration:none;font-size:.72rem;margin-left:.35rem">Go →</a>';
  t.innerHTML = content;
  document.body.appendChild(t);
  setTimeout(function(){
    t.style.opacity='0';t.style.transform='translateY(10px)';t.style.transition='all .3s';
    setTimeout(function(){ t.remove(); }, 300);
  }, 3500);
}

/* ── Keyboard close ── */
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape') closeTmModal();
});
</script>

<?php shopFooter(); ?>
