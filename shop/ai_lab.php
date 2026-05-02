<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$db     = getDB();
$today  = date('Y-m-d');

// ── Load all active products with full stats ─────────────────
$prodQ = $db->prepare(
    "SELECT p.id, p.name, p.retail_price, p.company_price, p.stock_quantity,
            p.unit, p.min_stock_alert, c.name AS category_name,
            COALESCE(s30.qty_30d,    0) AS qty_30d,
            COALESCE(s30.profit_30d, 0) AS profit_30d,
            COALESCE(s30.txn_30d,    0) AS txn_30d,
            COALESCE(s30.rev_30d,    0) AS rev_30d,
            COALESCE(s7.qty_7d,      0) AS qty_7d,
            COALESCE(s7.profit_7d,   0) AS profit_7d,
            COALESCE(sall.total_sold, 0) AS total_sold,
            COALESCE(sall.total_profit,0) AS total_profit,
            COALESCE(sall.days_active, 0) AS days_active
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN (
         SELECT si.product_id,
                SUM(si.quantity)     AS qty_30d,
                SUM(si.profit)       AS profit_30d,
                SUM(si.total_price)  AS rev_30d,
                COUNT(DISTINCT s.id) AS txn_30d
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)
         GROUP BY si.product_id
     ) s30 ON s30.product_id=p.id
     LEFT JOIN (
         SELECT si.product_id,
                SUM(si.quantity) AS qty_7d,
                SUM(si.profit)   AS profit_7d
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 7 DAY)
         GROUP BY si.product_id
     ) s7 ON s7.product_id=p.id
     LEFT JOIN (
         SELECT si.product_id,
                SUM(si.quantity) AS total_sold,
                SUM(si.profit)   AS total_profit,
                COUNT(DISTINCT DATE(s.sale_date)) AS days_active
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=?
         GROUP BY si.product_id
     ) sall ON sall.product_id=p.id
     WHERE p.shop_id=? AND p.status='active'
     ORDER BY qty_30d DESC, p.name ASC"
);
$prodQ->execute([$shopId,$today,$shopId,$today,$shopId,$shopId]);
$allProducts = $prodQ->fetchAll();

// ── Pre-compute auto-tags for every product ───────────────────
function computeTags(array $p): array {
    $tags = [];
    $margin = $p['retail_price']>0 ? (($p['retail_price']-$p['company_price'])/$p['retail_price']*100) : 0;
    if ($p['total_sold'] >= 100)    $tags[] = ['label'=>'Best Seller',  'color'=>'#f59e0b','icon'=>'trophy-fill'];
    elseif ($margin >= 30)          $tags[] = ['label'=>'High Profit',   'color'=>'#28c76f','icon'=>'graph-up-arrow'];
    elseif ($margin < 10 && $p['company_price']>0) $tags[] = ['label'=>'Low Margin','color'=>'#ea5455','icon'=>'exclamation-triangle-fill'];
    if ($p['qty_30d'] >= 20)        $tags[] = ['label'=>'Fast Moving',   'color'=>'#6C63FF','icon'=>'lightning-charge-fill'];
    elseif ($p['qty_30d'] === 0 && $p['stock_quantity']>0)
                                    $tags[] = ['label'=>'Dead Stock',    'color'=>'#ff9f43','icon'=>'archive-fill'];
    if ($p['stock_quantity'] <= 0)  $tags[] = ['label'=>'Out of Stock',  'color'=>'#ea5455','icon'=>'x-circle-fill'];
    elseif ($p['stock_quantity'] <= $p['min_stock_alert'] && $p['min_stock_alert']>0)
                                    $tags[] = ['label'=>'Low Stock',     'color'=>'#ff9f43','icon'=>'exclamation-circle-fill'];
    if ($p['qty_7d'] > ($p['qty_30d']/4) && $p['qty_30d']>0)
                                    $tags[] = ['label'=>'Trending Up',   'color'=>'#3ECFCF','icon'=>'rocket-takeoff-fill'];
    if (empty($tags))               $tags[] = ['label'=>'Normal',        'color'=>'#adb5bd','icon'=>'circle'];
    return $tags;
}

// ── Shop-level stats for Business Advisor ────────────────────
$statsRow = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev30, COALESCE(COUNT(*),0) txn30
     FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$statsRow->execute([$shopId,$today]);
$shopStats = $statsRow->fetch();

$profitRow = $db->prepare(
    "SELECT COALESCE(SUM(si.profit),0) prof30
     FROM sale_items si JOIN sales s ON s.id=si.sale_id
     WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$profitRow->execute([$shopId,$today]);
$shopStats['prof30'] = (float)$profitRow->fetch()['prof30'];

$expRow = $db->prepare(
    "SELECT COALESCE(SUM(amount),0) exp30 FROM expenses
     WHERE shop_id=? AND DATE(expense_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$expRow->execute([$shopId,$today]);
$shopStats['exp30']    = (float)$expRow->fetch()['exp30'];
$shopStats['margin30'] = $shopStats['rev30']>0 ? round($shopStats['prof30']/$shopStats['rev30']*100,1) : 0;

// ── 7-day daily sales for trend chart ────────────────────────
$dailySales = [];
for ($i=6;$i>=0;$i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $r = $db->prepare("SELECT COALESCE(SUM(grand_total),0) s, COALESCE(SUM(si2.profit),0) p
         FROM sales s2 LEFT JOIN sale_items si2 ON si2.sale_id=s2.id
         WHERE s2.shop_id=? AND DATE(s2.sale_date)=?");
    $r->execute([$shopId,$d]);
    $row = $r->fetch();
    $dailySales[] = ['date'=>date('D',strtotime($d)),'s'=>(float)$row['s'],'p'=>(float)$row['p']];
}

// ── Pre-compute price recommendations ────────────────────────
$priceRecs = [];
foreach ($allProducts as $p) {
    $retail = (float)$p['retail_price'];
    $cost   = (float)$p['company_price'];
    $qty30  = (int)$p['qty_30d'];
    $margin = $retail>0 ? (($retail-$cost)/$retail*100) : 0;

    $targetMargin = 25;
    if ($qty30 >= 20) $targetMargin = 20;
    if ($qty30 === 0) $targetMargin = 30;
    $recPrice = $cost > 0 ? round($cost / (1 - $targetMargin/100)) : $retail;
    $recPrice = round($recPrice/5)*5;

    $diff    = $recPrice - $retail;
    $diffPct = $retail>0 ? round($diff/$retail*100,1) : 0;
    $action  = abs($diffPct) < 2 ? 'keep' : ($diff > 0 ? 'raise' : 'lower');

    $priceRecs[] = [
        'name'       => $p['name'],
        'cost'       => $cost,
        'current'    => $retail,
        'rec'        => $recPrice,
        'margin'     => round($margin,1),
        'rec_margin' => $targetMargin,
        'diff'       => $diff,
        'diffPct'    => $diffPct,
        'action'     => $action,
        'extra30'    => $qty30>0 ? round($diff * $qty30) : 0,
        'qty30'      => $qty30,
        'unit'       => $p['unit']?:'pcs',
    ];
}
usort($priceRecs, fn($a,$b) => $b['diff'] <=> $a['diff']);
$raiseCount = count(array_filter($priceRecs, fn($r)=>$r['action']==='raise'));
$lowerCount = count(array_filter($priceRecs, fn($r)=>$r['action']==='lower'));
$keepCount  = count(array_filter($priceRecs, fn($r)=>$r['action']==='keep'));
$totalExtra = array_sum(array_column(array_filter($priceRecs,fn($r)=>$r['extra30']>0&&$r['action']==='raise'),'extra30'));

// ── Pre-compute demand predictions ───────────────────────────
$demandData = [];
foreach ($allProducts as $p) {
    $qty30 = (int)$p['qty_30d'];
    $qty7  = (int)$p['qty_7d'];
    $stock = (int)$p['stock_quantity'];
    $avg30Daily = $qty30 / 30;
    $avg7Daily  = $qty7  / 7;
    $trendRatio = $avg30Daily > 0 ? ($avg7Daily / $avg30Daily) : ($qty7>0 ? 3 : 0);

    if ($trendRatio >= 1.5) {
        $forecast='high'; $forecastQty=round($avg7Daily*7*1.2);
        $forecastLabel='High Demand Expected'; $color='#28c76f'; $icon='rocket-takeoff-fill';
    } elseif ($trendRatio >= 0.8 && $qty30 > 0) {
        $forecast='stable'; $forecastQty=round($avg30Daily*7);
        $forecastLabel='Stable Demand'; $color='#6C63FF'; $icon='dash-circle-fill';
    } elseif ($qty30 > 0 && $trendRatio < 0.5) {
        $forecast='decreasing'; $forecastQty=round($avg30Daily*7*0.6);
        $forecastLabel='Demand Decreasing'; $color='#ff9f43'; $icon='arrow-down-circle-fill';
    } elseif ($qty30 === 0 && $stock > 0) {
        $forecast='dead'; $forecastQty=0;
        $forecastLabel='No Demand Detected'; $color='#ea5455'; $icon='x-octagon-fill';
    } else {
        continue;
    }
    $stockDays = $avg7Daily > 0 ? round($stock / $avg7Daily) : 999;
    $demandData[] = [
        'name'=>$p['name'], 'forecast'=>$forecast, 'forecastQty'=>$forecastQty,
        'forecastLabel'=>$forecastLabel, 'color'=>$color, 'icon'=>$icon,
        'qty7'=>$qty7, 'qty30'=>$qty30, 'stock'=>$stock,
        'stockDays'=>$stockDays, 'stockAlert'=>($stockDays<7?'danger':($stockDays<14?'warning':'ok')),
        'unit'=>$p['unit']?:'pcs', 'trendRatio'=>round($trendRatio,1),
        'profit30'=>round((float)$p['profit_30d']),
    ];
}
$dOrder = ['high'=>0,'stable'=>1,'decreasing'=>2,'dead'=>3];
usort($demandData, fn($a,$b)=>($dOrder[$a['forecast']]??4)<=>($dOrder[$b['forecast']]??4));
$highCount = count(array_filter($demandData, fn($d)=>$d['forecast']==='high'));
$decCount  = count(array_filter($demandData, fn($d)=>$d['forecast']==='decreasing'));
$deadCount = count(array_filter($demandData, fn($d)=>$d['forecast']==='dead'));

// ── Pre-compute loss alerts ───────────────────────────────────
$lossAlerts = [];
foreach ($allProducts as $p) {
    $retail  = (float)$p['retail_price'];
    $cost    = (float)$p['company_price'];
    $stock   = (int)$p['stock_quantity'];
    $qty30   = (int)$p['qty_30d'];
    $profit30= (float)$p['profit_30d'];
    $margin  = $retail>0 ? (($retail-$cost)/$retail*100) : 0;
    $alerts  = [];
    if ($cost > $retail && $retail > 0)
        $alerts[] = ['severity'=>'critical','icon'=>'exclamation-octagon-fill','color'=>'#ea5455',
            'msg'=>'Selling below cost! Har sale mein Rs.'.number_format(abs($retail-$cost)).' loss.','action'=>'Price raise karo: Rs.'.number_format($cost*1.2)];
    if ($margin > 0 && $margin < 8 && $cost > 0)
        $alerts[] = ['severity'=>'high','icon'=>'exclamation-triangle-fill','color'=>'#ea5455',
            'msg'=>'Margin sirf '.round($margin,1).'% — barely covering costs.','action'=>'Suggested price: Rs.'.number_format(round($cost/0.85/5)*5)];
    if ($qty30 === 0 && $stock > 10)
        $alerts[] = ['severity'=>'high','icon'=>'archive-fill','color'=>'#ff9f43',
            'msg'=>'Dead stock! Rs.'.number_format($stock*$cost).' capital locked, 30d mein koi sale nahi.','action'=>'10-15% discount lagao ya bundle deal banao'];
    if ($stock <= 0 && $qty30 > 5)
        $alerts[] = ['severity'=>'high','icon'=>'box-seam','color'=>'#ff9f43',
            'msg'=>'Out of stock! Avg Rs.'.number_format(round(($qty30/30)*$retail)).'/day revenue miss.','action'=>'Aaj reorder karo — min '.max(20,(int)$p['min_stock_alert']*4).' units'];
    if ($profit30 < 0)
        $alerts[] = ['severity'=>'critical','icon'=>'graph-down-arrow','color'=>'#ea5455',
            'msg'=>'30 din mein Rs.'.number_format(abs(round($profit30))).' NET LOSS!','action'=>'Immediately pricing fix karo'];
    if (!empty($alerts))
        $lossAlerts[] = ['name'=>$p['name'],'alerts'=>$alerts,'stock'=>$stock,'margin'=>round($margin,1),'unit'=>$p['unit']?:'pcs','profit30'=>$profit30,'cost'=>$cost,'retail'=>$retail];
}
usort($lossAlerts, function($a,$b){
    $sa = in_array('critical', array_column($a['alerts'],'severity')) ? 0 : 1;
    $sb = in_array('critical', array_column($b['alerts'],'severity')) ? 0 : 1;
    return $sa <=> $sb;
});
$critCount = 0;
foreach ($lossAlerts as $la)
    foreach ($la['alerts'] as $al)
        if ($al['severity']==='critical') { $critCount++; break; }

shopHeader('AI Smart Lab', 'ai_lab');
?>

<style>
/* ══════════════════════════════════════════════════════════════
   AI SMART LAB — Global Theme
══════════════════════════════════════════════════════════════ */
.ai-page-bg { background:linear-gradient(135deg,#070f1e 0%,#0a1628 60%,#0d1b35 100%); min-height:100%; }

/* Tab Navigation */
.ai-tab-nav { display:flex; gap:.45rem; flex-wrap:wrap; margin-bottom:1.8rem;
  padding:.55rem; background:rgba(255,255,255,.03); border-radius:16px;
  border:1px solid rgba(255,255,255,.06); }
.ai-tab { padding:.52rem 1.1rem; border-radius:12px; font-size:.8rem; font-weight:700;
  cursor:pointer; border:1.5px solid transparent; color:rgba(255,255,255,.45);
  background:transparent; transition:all .2s; display:flex; align-items:center; gap:.38rem; white-space:nowrap; }
.ai-tab:hover { border-color:rgba(108,99,255,.3); color:rgba(255,255,255,.8); background:rgba(108,99,255,.07); }
.ai-tab.active { background:linear-gradient(135deg,#6C63FF,#3ECFCF); color:#fff;
  border-color:transparent; box-shadow:0 4px 16px rgba(108,99,255,.38); }
.ai-section { display:none; animation:fadeIn .25s ease; }
.ai-section.active { display:block; }
@keyframes fadeIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}

/* Card Base */
.ai-card { background:linear-gradient(145deg,#0c0d20,#111228);
  border:1px solid rgba(108,99,255,.15); border-radius:20px; padding:1.5rem 1.6rem;
  position:relative; overflow:hidden; margin-bottom:1.2rem; }
.ai-card::before { content:''; position:absolute; top:-80px; right:-80px;
  width:260px; height:260px; border-radius:50%;
  background:radial-gradient(circle,rgba(108,99,255,.1),transparent 68%); pointer-events:none; }
.ai-card-header { display:flex; align-items:center; gap:.9rem; margin-bottom:1.4rem; position:relative; z-index:1; }
.ai-icon-box { width:48px; height:48px; border-radius:14px; display:flex;
  align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
.ai-card-title { color:#fff; font-weight:800; font-size:1.05rem; line-height:1.2; }
.ai-card-sub   { color:rgba(255,255,255,.38); font-size:.77rem; margin-top:.15rem; }

/* Product Selector */
.ai-prod-select { background:rgba(255,255,255,.05); border:1.5px solid rgba(255,255,255,.1);
  border-radius:13px; color:#fff; padding:.78rem 2.5rem .78rem 1rem; font-size:.87rem;
  width:100%; outline:none; cursor:pointer; appearance:none;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23adb5bd' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:calc(100% - 14px) center; transition:border-color .2s; }
.ai-prod-select option { background:#12122a; color:#fff; }
.ai-prod-select:focus { border-color:#6C63FF; box-shadow:0 0 0 3px rgba(108,99,255,.15); }

/* Run Button */
.ai-run-btn { background:linear-gradient(135deg,#6C63FF,#3ECFCF); border:none; border-radius:13px;
  color:#fff; padding:.78rem 1.8rem; font-size:.86rem; font-weight:800; cursor:pointer;
  display:flex; align-items:center; gap:.5rem; transition:all .22s; white-space:nowrap;
  box-shadow:0 4px 16px rgba(108,99,255,.3); }
.ai-run-btn:hover:not(:disabled) { transform:translateY(-2px); box-shadow:0 6px 22px rgba(108,99,255,.45); }
.ai-run-btn:disabled { opacity:.45; cursor:not-allowed; transform:none; box-shadow:none; }

/* Metric Tiles */
.ai-metric-tile { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07);
  border-radius:14px; padding:1rem 1.1rem; flex:1; min-width:130px; }
.ai-metric-tile .lbl { font-size:.62rem; color:rgba(255,255,255,.35); text-transform:uppercase; letter-spacing:.7px; }
.ai-metric-tile .val { font-size:1.18rem; font-weight:900; margin:.2rem 0 .04rem; }
.ai-metric-tile .sub { font-size:.64rem; color:rgba(255,255,255,.25); }

/* Gauge & Forecast Section */
.pt-chart-box { background:rgba(255,255,255,.02); border:1px solid rgba(255,255,255,.07);
  border-radius:16px; padding:1.2rem; height:100%; }
.pt-chart-label { color:rgba(255,255,255,.4); font-size:.7rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.9px; margin-bottom:.7rem; }

/* Verdict Box */
.pt-verdict { border-radius:14px; padding:1.1rem 1.2rem; }

/* Suggestions */
.pt-sugg { display:flex; align-items:flex-start; gap:.7rem; margin-bottom:.55rem;
  background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06);
  border-radius:12px; padding:.7rem .95rem; }
.pt-sugg-icon { width:26px; height:26px; border-radius:8px; display:flex;
  align-items:center; justify-content:center; flex-shrink:0; margin-top:1px; }

/* Price Optimizer */
.price-row { display:flex; align-items:center; gap:.9rem; padding:.75rem 0;
  border-bottom:1px solid rgba(255,255,255,.05); flex-wrap:wrap; }
.price-row:last-child { border-bottom:none; }
.price-badge { padding:.3rem .8rem; border-radius:30px; font-size:.76rem; font-weight:800; }
.price-impact-bar { height:6px; border-radius:6px; background:rgba(255,255,255,.06);
  overflow:hidden; margin-top:3px; }
.price-impact-fill { height:100%; border-radius:6px; transition:width .5s ease; }

/* Demand Bars */
.demand-row { background:rgba(255,255,255,.025); border:1px solid rgba(255,255,255,.06);
  border-radius:14px; padding:.95rem 1rem; margin-bottom:.7rem; }
.demand-bar-bg { flex:1; height:9px; border-radius:9px; background:rgba(255,255,255,.06); overflow:hidden; }
.demand-bar-fill { height:100%; border-radius:9px; transition:width .6s ease; }

/* Loss Prevention */
.loss-item { background:rgba(234,84,85,.04); border:1px solid rgba(234,84,85,.15);
  border-radius:14px; padding:1rem 1.1rem; margin-bottom:.75rem; }
.loss-action-btn { background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1);
  border-radius:8px; padding:.28rem .75rem; font-size:.72rem; font-weight:700;
  color:rgba(255,255,255,.6); cursor:pointer; transition:all .18s; white-space:nowrap; }
.loss-action-btn:hover { background:rgba(108,99,255,.15); border-color:rgba(108,99,255,.35); color:#fff; }

/* Advisor Chat */
.advisor-chip { display:inline-flex; align-items:center; gap:.38rem;
  background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09);
  border-radius:30px; padding:.38rem .9rem; font-size:.78rem; color:rgba(255,255,255,.65);
  cursor:pointer; transition:all .2s; }
.advisor-chip:hover { background:rgba(165,94,234,.18); border-color:rgba(165,94,234,.4); color:#fff; }
.advisor-bubble { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08);
  border-radius:16px; padding:1.1rem 1.2rem; margin-top:.5rem; }
.advisor-q-bubble { background:rgba(108,99,255,.1); border:1px solid rgba(108,99,255,.2);
  border-radius:16px 16px 4px 16px; padding:.55rem 1rem; font-size:.82rem;
  color:rgba(255,255,255,.7); display:inline-block; max-width:80%; margin-bottom:.7rem; }
.advisor-typing span { display:inline-block; width:7px; height:7px; border-radius:50%;
  background:#a55eea; animation:aTyping .9s ease-in-out infinite; margin:0 2px; }
.advisor-typing span:nth-child(2){ animation-delay:.15s; }
.advisor-typing span:nth-child(3){ animation-delay:.3s; }
@keyframes aTyping{0%,60%,100%{transform:translateY(0)}30%{transform:translateY(-8px)}}
.advisor-input-row { display:flex; gap:.6rem; }
.advisor-text-input { flex:1; background:rgba(255,255,255,.05); border:1.5px solid rgba(255,255,255,.1);
  border-radius:13px; color:#fff; padding:.72rem 1.1rem; font-size:.84rem; outline:none;
  transition:border-color .2s; }
.advisor-text-input:focus { border-color:#a55eea; }
.advisor-send-btn { background:linear-gradient(135deg,#a55eea,#7950d1); border:none;
  border-radius:13px; color:#fff; padding:.72rem 1.4rem; font-size:.9rem; cursor:pointer;
  transition:all .2s; }
.advisor-send-btn:hover { transform:translateY(-2px); box-shadow:0 4px 14px rgba(165,94,234,.4); }

/* Tag Pills */
.tag-pill { font-size:.63rem; font-weight:800; padding:.22rem .62rem;
  border-radius:30px; white-space:nowrap; display:inline-flex; align-items:center; gap:.25rem; }

/* Summary Stat Cards */
.summary-stat { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07);
  border-radius:14px; padding:.95rem 1rem; text-align:center; }
.summary-stat .s-num { font-size:1.7rem; font-weight:900; line-height:1.1; }
.summary-stat .s-lbl { font-size:.7rem; color:rgba(255,255,255,.4); margin-top:.2rem; }

/* Scrollable product list inside demand / loss */
.scroll-list { max-height:520px; overflow-y:auto; padding-right:2px; }
.scroll-list::-webkit-scrollbar { width:4px; }
.scroll-list::-webkit-scrollbar-track { background:transparent; }
.scroll-list::-webkit-scrollbar-thumb { background:rgba(108,99,255,.3); border-radius:4px; }

/* Empty state */
.ai-empty { text-align:center; padding:3rem 1rem; }
.ai-empty .emoji { font-size:3.2rem; margin-bottom:.5rem; }
.ai-empty p { color:rgba(255,255,255,.3); font-size:.87rem; margin:0; }

/* Responsive */
@media(max-width:575px){
  .ai-card { padding:1.1rem 1rem; }
  .ai-metric-tile .val { font-size:.95rem; }
  .ai-tab { font-size:.73rem; padding:.44rem .75rem; }
  .ai-run-btn { padding:.72rem 1.1rem; font-size:.8rem; }
}

@keyframes spin{to{transform:rotate(360deg)}}
</style>

<!-- PAGE HEADER -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
  <div>
    <h1 class="page-title">
      <i class="bi bi-robot me-2" style="background:linear-gradient(135deg,#6C63FF,#3ECFCF);
         -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;"></i>
      AI Smart Lab
    </h1>
    <p class="page-subtitle mb-0">6 powerful AI tools — all your business intelligence in one place</p>
  </div>
  <a href="/shop/index.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Dashboard
  </a>
</div>

<!-- TAB NAVIGATION -->
<div class="ai-tab-nav">
  <button class="ai-tab active" onclick="aiTab('product_test',this)">
    <i class="bi bi-cpu-fill"></i> AI Product Test
  </button>
  <button class="ai-tab" onclick="aiTab('price_opt',this)">
    <i class="bi bi-tags-fill"></i> Smart Price
  </button>
  <button class="ai-tab" onclick="aiTab('demand',this)">
    <i class="bi bi-graph-up-arrow"></i> Demand Predict
  </button>
  <button class="ai-tab" onclick="aiTab('loss',this)">
    <i class="bi bi-shield-exclamation"></i> Loss Prevention
  </button>
  <button class="ai-tab" onclick="aiTab('advisor',this)">
    <i class="bi bi-chat-dots-fill"></i> AI Advisor
  </button>
  <button class="ai-tab" onclick="aiTab('tags',this)">
    <i class="bi bi-lightning-charge-fill"></i> Auto Tags
  </button>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     TAB 1 — AI PRODUCT TEST
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section active" id="sec-product_test">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#6C63FF,#3ECFCF);box-shadow:0 6px 20px rgba(108,99,255,.4);">
        <i class="bi bi-cpu-fill text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">AI Product Testing</div>
        <div class="ai-card-sub">Product select karo → projected profit/loss, forecast chart aur actionable suggestions milenge</div>
      </div>
    </div>

    <!-- Selector Row -->
    <div class="d-flex gap-2 align-items-stretch flex-wrap mb-4" style="position:relative;z-index:1;">
      <div style="flex:1;min-width:240px;">
        <select class="ai-prod-select" id="ptProductSelect">
          <option value="">— Koi bhi product choose karo —</option>
          <?php foreach ($allProducts as $p):
            $m = $p['retail_price']>0 ? round(($p['retail_price']-$p['company_price'])/$p['retail_price']*100,1) : 0;
          ?>
          <option value="<?= $p['id'] ?>"
            data-name="<?= htmlspecialchars($p['name']) ?>"
            data-retail="<?= $p['retail_price'] ?>"
            data-cost="<?= $p['company_price'] ?>"
            data-stock="<?= $p['stock_quantity'] ?>"
            data-unit="<?= htmlspecialchars($p['unit']?:'pcs') ?>"
            data-min="<?= $p['min_stock_alert'] ?>"
            data-cat="<?= htmlspecialchars($p['category_name']?:'General') ?>"
            data-qty30="<?= (int)$p['qty_30d'] ?>"
            data-profit30="<?= round((float)$p['profit_30d'],2) ?>"
            data-txn30="<?= (int)$p['txn_30d'] ?>"
            data-rev30="<?= round((float)$p['rev_30d'],2) ?>"
            data-qty7="<?= (int)$p['qty_7d'] ?>"
            data-profit7="<?= round((float)$p['profit_7d'],2) ?>"
            data-totalsold="<?= (int)$p['total_sold'] ?>"
            data-totalprofit="<?= round((float)$p['total_profit'],2) ?>"
            data-daysactive="<?= (int)$p['days_active'] ?>"
            data-margin="<?= $m ?>">
            <?= htmlspecialchars($p['name']) ?> — Rs.<?= number_format($p['retail_price'],0) ?>
            <?php if ($p['qty_30d']>0): ?> · <?= (int)$p['qty_30d'] ?> sold 30d<?php endif; ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button id="ptRunBtn" onclick="runProductTest()" class="ai-run-btn" disabled>
        <i class="bi bi-cpu-fill"></i> Run AI Test
      </button>
    </div>

    <!-- Empty State -->
    <div id="ptEmpty" class="ai-empty" style="position:relative;z-index:1;">
      <div class="emoji">🤖</div>
      <p>Upar se product select karo aur "Run AI Test" dabao<br>
         <span style="font-size:.78rem;">Projected profit, loss, margin aur 6-week forecast chart milega</span>
      </p>
    </div>

    <!-- ── RESULT PANEL ── -->
    <div id="ptResult" style="display:none;position:relative;z-index:1;">

      <!-- Product Banner -->
      <div id="ptProdBanner" class="mb-3 p-3 rounded-4 d-flex align-items-center gap-3"
           style="background:rgba(108,99,255,.1);border:1px solid rgba(108,99,255,.22);">
        <div style="width:46px;height:46px;border-radius:13px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);
                    display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0;">📦</div>
        <div style="flex:1;min-width:0;">
          <div id="ptProdName" style="color:#fff;font-weight:800;font-size:1rem;margin-bottom:2px;"></div>
          <div id="ptProdMeta" style="color:rgba(255,255,255,.38);font-size:.74rem;"></div>
        </div>
        <div class="text-end flex-shrink-0">
          <div id="ptScoreBadge" style="font-size:1.55rem;font-weight:900;line-height:1;"></div>
          <div id="ptGrade" style="font-size:.68rem;font-weight:700;letter-spacing:.8px;margin-top:2px;"></div>
          <div id="ptStars" style="font-size:.85rem;color:#ff9f43;margin-top:2px;"></div>
        </div>
      </div>

      <!-- Metric Tiles -->
      <div class="d-flex flex-wrap gap-2 mb-3" id="ptMetrics"></div>

      <!-- Gauge + Forecast Chart -->
      <div class="row g-3 mb-3">
        <div class="col-12 col-md-5">
          <div class="pt-chart-box">
            <div class="pt-chart-label">Win vs Lose Probability</div>
            <canvas id="ptGaugeChart" width="200" height="110" style="max-width:200px;margin:0 auto;display:block;"></canvas>
            <div id="ptGaugeLabel" class="mt-2 text-center" style="font-size:.83rem;font-weight:700;"></div>
            <div id="ptBreakEven" class="mt-2 text-center" style="font-size:.72rem;color:rgba(255,255,255,.35);"></div>
          </div>
        </div>
        <div class="col-12 col-md-7">
          <div class="pt-chart-box">
            <div class="pt-chart-label">6-Week Profit / Loss Forecast</div>
            <canvas id="ptForecastChart" height="130"></canvas>
          </div>
        </div>
      </div>

      <!-- Projected Summary Row -->
      <div class="row g-2 mb-3" id="ptProjectedRow"></div>

      <!-- Verdict -->
      <div id="ptVerdict" class="pt-verdict mb-3"></div>

      <!-- AI Suggestions -->
      <div>
        <div style="color:rgba(255,255,255,.38);font-size:.7rem;font-weight:800;
                    text-transform:uppercase;letter-spacing:.9px;margin-bottom:.7rem;">
          <i class="bi bi-lightbulb-fill me-1" style="color:#ff9f43;"></i>AI Actionable Suggestions
        </div>
        <div id="ptSuggestions"></div>
      </div>

    </div><!-- /ptResult -->
  </div><!-- /ai-card -->
</div><!-- /sec-product_test -->


<!-- ═══════════════════════════════════════════════════════════════
     TAB 2 — SMART PRICE OPTIMIZER
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section" id="sec-price_opt">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#ff9f43,#f59e0b);box-shadow:0 6px 20px rgba(255,159,67,.4);">
        <i class="bi bi-tags-fill text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">Smart Price Optimizer</div>
        <div class="ai-card-sub">AI best selling price recommend karta hai — har product ke liye optimal margin target</div>
      </div>
    </div>

    <div style="position:relative;z-index:1;">
      <!-- Summary Row -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(40,199,111,.2);">
            <div class="s-num" style="color:#28c76f;"><?= $raiseCount ?></div>
            <div class="s-lbl"><i class="bi bi-arrow-up me-1"></i>Price Badhao</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(108,99,255,.2);">
            <div class="s-num" style="color:#6C63FF;"><?= $keepCount ?></div>
            <div class="s-lbl"><i class="bi bi-check-circle me-1"></i>Theek Hai</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(234,84,85,.2);">
            <div class="s-num" style="color:#ea5455;"><?= $lowerCount ?></div>
            <div class="s-lbl"><i class="bi bi-arrow-down me-1"></i>Kam Karo</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(245,158,11,.2);">
            <div class="s-num" style="color:#f59e0b;font-size:1.15rem;">+Rs.<?= number_format($totalExtra) ?></div>
            <div class="s-lbl"><i class="bi bi-wallet2 me-1"></i>Extra/Month*</div>
          </div>
        </div>
      </div>

      <!-- Filter Buttons -->
      <div class="d-flex gap-2 mb-3 flex-wrap">
        <button onclick="filterPriceRecs('all',this)" class="price-filter-btn active"
          style="background:linear-gradient(135deg,#6C63FF,#3ECFCF);color:#fff;border:none;
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">
          All (<?= count($priceRecs) ?>)
        </button>
        <?php if ($raiseCount>0): ?>
        <button onclick="filterPriceRecs('raise',this)" class="price-filter-btn"
          style="background:rgba(40,199,111,.12);color:#28c76f;border:1.5px solid rgba(40,199,111,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">
          ↑ Raise (<?= $raiseCount ?>)
        </button>
        <?php endif; ?>
        <?php if ($lowerCount>0): ?>
        <button onclick="filterPriceRecs('lower',this)" class="price-filter-btn"
          style="background:rgba(234,84,85,.12);color:#ea5455;border:1.5px solid rgba(234,84,85,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">
          ↓ Lower (<?= $lowerCount ?>)
        </button>
        <?php endif; ?>
        <?php if ($keepCount>0): ?>
        <button onclick="filterPriceRecs('keep',this)" class="price-filter-btn"
          style="background:rgba(108,99,255,.12);color:#6C63FF;border:1.5px solid rgba(108,99,255,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">
          ✓ Optimal (<?= $keepCount ?>)
        </button>
        <?php endif; ?>
      </div>

      <!-- Product Rows -->
      <div id="priceRecList">
      <?php foreach ($priceRecs as $r):
        $ac = $r['action']==='raise' ? '#28c76f' : ($r['action']==='lower' ? '#ea5455' : '#6C63FF');
        $ai = $r['action']==='raise' ? 'arrow-up-circle-fill' : ($r['action']==='lower' ? 'arrow-down-circle-fill' : 'check-circle-fill');
        $impactPct = min(100, max(3, abs($r['diffPct'])*3));
      ?>
      <div class="price-row" data-action="<?= $r['action'] ?>">
        <div style="flex:1;min-width:0;">
          <div style="color:#fff;font-weight:700;font-size:.87rem;
                      white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:2px;">
            <?= htmlspecialchars($r['name']) ?>
          </div>
          <div style="font-size:.71rem;color:rgba(255,255,255,.3);">
            Cost: Rs.<?= number_format($r['cost']) ?> · Margin now: <?= $r['margin'] ?>%
            <?php if ($r['qty30']>0): ?> · <?= $r['qty30'] ?> sold/mo<?php endif; ?>
          </div>
          <?php if ($r['action']!=='keep'): ?>
          <div class="price-impact-bar mt-1" style="max-width:180px;">
            <div class="price-impact-fill" style="width:<?= $impactPct ?>%;background:<?= $ac ?>;"></div>
          </div>
          <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
          <div class="text-center" style="min-width:72px;">
            <div style="font-size:.6rem;color:rgba(255,255,255,.28);margin-bottom:2px;">CURRENT</div>
            <div style="font-size:.92rem;font-weight:700;color:rgba(255,255,255,.55);">Rs.<?= number_format($r['current']) ?></div>
          </div>
          <i class="bi bi-arrow-right" style="color:rgba(255,255,255,.18);"></i>
          <div class="text-center" style="min-width:88px;">
            <div style="font-size:.6rem;color:rgba(255,255,255,.28);margin-bottom:2px;">RECOMMENDED</div>
            <div style="font-size:1.05rem;font-weight:900;color:<?= $ac ?>;">Rs.<?= number_format($r['rec']) ?></div>
          </div>
          <div class="text-center" style="min-width:72px;">
            <span class="price-badge" style="background:<?= $ac ?>1a;color:<?= $ac ?>;">
              <i class="bi bi-<?= $ai ?> me-1"></i>
              <?php if ($r['action']==='keep'): ?>Optimal
              <?php else: ?><?= $r['action']==='raise'?'+':'' ?><?= $r['diffPct'] ?>%<?php endif; ?>
            </span>
            <?php if ($r['extra30']>0 && $r['action']==='raise'): ?>
            <div style="font-size:.65rem;color:#28c76f;margin-top:3px;">+Rs.<?= number_format($r['extra30']) ?>/mo</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      </div>

      <div style="margin-top:1rem;padding-top:.8rem;border-top:1px solid rgba(255,255,255,.05);
                  font-size:.7rem;color:rgba(255,255,255,.22);font-style:italic;">
        * Estimated monthly profit increase based on current 30-day sales volume. Prices rounded to nearest Rs.5.
        Target margin: fast-moving products 20%, slow-moving 30%.
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     TAB 3 — DEMAND PREDICTION ENGINE
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section" id="sec-demand">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#3ECFCF,#00cfe8);box-shadow:0 6px 20px rgba(62,207,207,.4);">
        <i class="bi bi-graph-up-arrow text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">Demand Prediction Engine</div>
        <div class="ai-card-sub">AI batayega — next 7 days mein kaunsa product zyada bikega ya slow hoga</div>
      </div>
    </div>

    <div style="position:relative;z-index:1;">
      <!-- Summary Chips -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(40,199,111,.2);">
            <div class="s-num" style="color:#28c76f;"><?= $highCount ?></div>
            <div class="s-lbl"><i class="bi bi-rocket-takeoff me-1"></i>High Demand</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(108,99,255,.2);">
            <div class="s-num" style="color:#6C63FF;"><?= count(array_filter($demandData,fn($d)=>$d['forecast']==='stable')) ?></div>
            <div class="s-lbl"><i class="bi bi-dash-circle me-1"></i>Stable</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(255,159,67,.2);">
            <div class="s-num" style="color:#ff9f43;"><?= $decCount ?></div>
            <div class="s-lbl"><i class="bi bi-arrow-down-circle me-1"></i>Decreasing</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(234,84,85,.2);">
            <div class="s-num" style="color:#ea5455;"><?= $deadCount ?></div>
            <div class="s-lbl"><i class="bi bi-x-octagon me-1"></i>No Demand</div>
          </div>
        </div>
      </div>

      <!-- Filter -->
      <div class="d-flex gap-2 mb-3 flex-wrap">
        <button onclick="filterDemand('all',this)" class="demand-filter-btn active"
          style="background:linear-gradient(135deg,#3ECFCF,#00cfe8);color:#fff;border:none;
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">All</button>
        <button onclick="filterDemand('high',this)" class="demand-filter-btn"
          style="background:rgba(40,199,111,.12);color:#28c76f;border:1.5px solid rgba(40,199,111,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">🚀 High</button>
        <button onclick="filterDemand('stable',this)" class="demand-filter-btn"
          style="background:rgba(108,99,255,.12);color:#6C63FF;border:1.5px solid rgba(108,99,255,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">➖ Stable</button>
        <button onclick="filterDemand('decreasing',this)" class="demand-filter-btn"
          style="background:rgba(255,159,67,.12);color:#ff9f43;border:1.5px solid rgba(255,159,67,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">📉 Decreasing</button>
        <button onclick="filterDemand('dead',this)" class="demand-filter-btn"
          style="background:rgba(234,84,85,.12);color:#ea5455;border:1.5px solid rgba(234,84,85,.25);
                 border-radius:30px;padding:.32rem .85rem;font-size:.76rem;font-weight:700;cursor:pointer;">❌ No Demand</button>
      </div>

      <?php if (empty($demandData)): ?>
      <div class="ai-empty">
        <div class="emoji">📊</div>
        <p>Zyada data chahiye — pehle kuch sales record karo</p>
      </div>
      <?php else: ?>
      <div class="scroll-list" id="demandList">
        <?php foreach ($demandData as $idx => $d): ?>
        <div class="demand-row" data-forecast="<?= $d['forecast'] ?>">
          <div class="d-flex align-items-start gap-3 flex-wrap">
            <!-- Icon -->
            <div style="width:38px;height:38px;border-radius:11px;background:<?= $d['color'] ?>1a;
                        display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="bi bi-<?= $d['icon'] ?>" style="color:<?= $d['color'] ?>;font-size:1rem;"></i>
            </div>
            <!-- Info -->
            <div style="flex:1;min-width:0;">
              <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                <span style="color:#fff;font-weight:700;font-size:.88rem;"><?= htmlspecialchars($d['name']) ?></span>
                <span class="tag-pill" style="background:<?= $d['color'] ?>1a;color:<?= $d['color'] ?>;border:1px solid <?= $d['color'] ?>33;">
                  <?= $d['forecastLabel'] ?>
                </span>
                <?php if ($d['stockAlert']==='danger'): ?>
                <span class="tag-pill" style="background:rgba(234,84,85,.15);color:#ea5455;border:1px solid rgba(234,84,85,.3);">
                  ⚠️ <?= $d['stockDays']===999?'Stock OK':$d['stockDays'].'d stock left' ?>
                </span>
                <?php elseif ($d['stockAlert']==='warning'): ?>
                <span class="tag-pill" style="background:rgba(255,159,67,.15);color:#ff9f43;border:1px solid rgba(255,159,67,.3);">
                  <?= $d['stockDays'] ?>d stock
                </span>
                <?php endif; ?>
              </div>
              <!-- 7d Actual Bar -->
              <div class="d-flex align-items-center gap-2 mb-1">
                <span style="font-size:.67rem;color:rgba(255,255,255,.32);min-width:60px;">7d actual</span>
                <div class="demand-bar-bg">
                  <div class="demand-bar-fill" style="width:<?= min(100,max(3,$d['qty7']*4)) ?>%;background:<?= $d['color'] ?>;"></div>
                </div>
                <span style="font-size:.7rem;color:<?= $d['color'] ?>;font-weight:700;min-width:38px;text-align:right;"><?= $d['qty7'] ?> <?= $d['unit'] ?></span>
              </div>
              <!-- 7d Forecast Bar -->
              <div class="d-flex align-items-center gap-2">
                <span style="font-size:.67rem;color:rgba(255,255,255,.32);min-width:60px;">7d forecast</span>
                <div class="demand-bar-bg">
                  <div class="demand-bar-fill" style="width:<?= min(100,max(3,$d['forecastQty']*4)) ?>%;background:<?= $d['color'] ?>;opacity:.45;"></div>
                </div>
                <span style="font-size:.7rem;color:rgba(255,255,255,.45);font-weight:700;min-width:38px;text-align:right;"><?= $d['forecastQty'] ?> <?= $d['unit'] ?></span>
              </div>
              <!-- Trend ratio indicator -->
              <div style="margin-top:.5rem;font-size:.68rem;color:rgba(255,255,255,.28);">
                Trend ratio: <span style="color:<?= $d['color'] ?>;font-weight:700;"><?= $d['trendRatio'] ?>×</span>
                <?php if ($d['profit30']>0): ?>
                · 30d profit: <span style="color:#28c76f;font-weight:700;">Rs.<?= number_format($d['profit30']) ?></span>
                <?php endif; ?>
              </div>
            </div>
            <!-- Right Stats -->
            <div class="text-end flex-shrink-0">
              <div style="font-size:.63rem;color:rgba(255,255,255,.28);">30d sold</div>
              <div style="font-size:1rem;font-weight:800;color:<?= $d['color'] ?>;"><?= $d['qty30'] ?> <?= $d['unit'] ?></div>
              <div style="font-size:.63rem;color:rgba(255,255,255,.22);margin-top:2px;">stock: <?= $d['stock'] ?></div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     TAB 4 — LOSS PREVENTION AI
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section" id="sec-loss">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#ea5455,#c44b4b);box-shadow:0 6px 20px rgba(234,84,85,.4);">
        <i class="bi bi-shield-exclamation text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">Loss Prevention AI</div>
        <div class="ai-card-sub">AI automatically detect karta hai — kahan se loss ho raha hai ya hone wala hai</div>
      </div>
    </div>

    <div style="position:relative;z-index:1;">
      <?php if (empty($lossAlerts)): ?>
      <div class="ai-empty">
        <div class="emoji">🛡️</div>
        <p style="color:#28c76f;font-weight:800;font-size:1rem;">No Loss Detected!</p>
        <p style="color:rgba(255,255,255,.3);">Tamam products normal range mein hain. Business safe lag raha hai.</p>
      </div>
      <?php else: ?>

      <!-- Alert Summary -->
      <div class="row g-3 mb-4">
        <?php if ($critCount>0): ?>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(234,84,85,.3);background:rgba(234,84,85,.06);">
            <div class="s-num" style="color:#ea5455;"><?= $critCount ?></div>
            <div class="s-lbl">🚨 Critical Risks</div>
          </div>
        </div>
        <?php endif; ?>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(255,159,67,.2);">
            <div class="s-num" style="color:#ff9f43;"><?= count($lossAlerts) ?></div>
            <div class="s-lbl">⚠️ Need Attention</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(255,159,67,.15);">
            <?php
              $lockedProds = array_filter($allProducts, fn($p)=>(int)$p['qty_30d']===0 && (int)$p['stock_quantity']>10);
              $lockedCap   = array_sum(array_map(fn($p)=>(float)$p['stock_quantity']*(float)$p['company_price'], $lockedProds));
            ?>
            <div class="s-num" style="color:#ff9f43;font-size:1rem;">Rs.<?= number_format($lockedCap) ?></div>
            <div class="s-lbl">🔒 Capital Locked</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="summary-stat" style="border-color:rgba(40,199,111,.15);">
            <div class="s-num" style="color:#28c76f;"><?= count($allProducts)-count($lossAlerts) ?></div>
            <div class="s-lbl">✅ Healthy Products</div>
          </div>
        </div>
      </div>

      <div class="scroll-list">
        <?php foreach ($lossAlerts as $la): ?>
        <div class="loss-item">
          <!-- Header -->
          <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
            <span style="color:#fff;font-weight:800;font-size:.9rem;"><?= htmlspecialchars($la['name']) ?></span>
            <span class="tag-pill" style="background:rgba(255,255,255,.07);color:rgba(255,255,255,.38);border:1px solid rgba(255,255,255,.1);">
              Margin: <?= $la['margin'] ?>% · Stock: <?= $la['stock'] ?> <?= $la['unit'] ?>
            </span>
            <?php if ($la['profit30'] < 0): ?>
            <span class="tag-pill" style="background:rgba(234,84,85,.15);color:#ea5455;border:1px solid rgba(234,84,85,.3);">
              -Rs.<?= number_format(abs($la['profit30'])) ?> 30d loss
            </span>
            <?php endif; ?>
          </div>
          <!-- Alert Lines -->
          <?php foreach ($la['alerts'] as $al): ?>
          <div class="d-flex align-items-start gap-2 mb-2">
            <div style="width:22px;height:22px;border-radius:6px;background:<?= $al['color'] ?>1a;
                        display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px;">
              <i class="bi bi-<?= $al['icon'] ?>" style="color:<?= $al['color'] ?>;font-size:.72rem;"></i>
            </div>
            <div style="flex:1;">
              <div style="font-size:.8rem;color:rgba(255,255,255,.65);line-height:1.5;"><?= $al['msg'] ?></div>
              <div style="margin-top:.3rem;">
                <button class="loss-action-btn" onclick="copyToClipboard('<?= addslashes($al['action']) ?>')">
                  <i class="bi bi-lightning-charge-fill me-1" style="color:#ff9f43;"></i><?= htmlspecialchars($al['action']) ?>
                </button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     TAB 5 — AI BUSINESS ADVISOR
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section" id="sec-advisor">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#a55eea,#7950d1);box-shadow:0 6px 20px rgba(165,94,234,.4);">
        <i class="bi bi-chat-dots-fill text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">AI Business Advisor</div>
        <div class="ai-card-sub">Apna sawaal puchho — AI personalized business advice dega based on aapke real data pe</div>
      </div>
    </div>

    <div style="position:relative;z-index:1;">
      <!-- Shop Stats Strip -->
      <div class="d-flex gap-2 flex-wrap mb-4 p-3 rounded-3"
           style="background:rgba(165,94,234,.07);border:1px solid rgba(165,94,234,.15);">
        <div style="font-size:.7rem;color:rgba(255,255,255,.35);">30d snapshot:</div>
        <span style="font-size:.78rem;font-weight:700;color:#a55eea;">Rev: Rs.<?= number_format($shopStats['rev30']) ?></span>
        <span style="color:rgba(255,255,255,.2);">·</span>
        <span style="font-size:.78rem;font-weight:700;color:#28c76f;">Profit: Rs.<?= number_format($shopStats['prof30']) ?></span>
        <span style="color:rgba(255,255,255,.2);">·</span>
        <span style="font-size:.78rem;font-weight:700;color:<?= $shopStats['margin30']>=20?'#3ECFCF':'#ff9f43' ?>;">Margin: <?= $shopStats['margin30'] ?>%</span>
        <span style="color:rgba(255,255,255,.2);">·</span>
        <span style="font-size:.78rem;color:rgba(255,255,255,.45);"><?= count($allProducts) ?> products</span>
      </div>

      <!-- Quick Question Chips -->
      <div style="color:rgba(255,255,255,.35);font-size:.7rem;font-weight:700;text-transform:uppercase;
                  letter-spacing:.8px;margin-bottom:.6rem;">Quick Questions</div>
      <div class="d-flex flex-wrap gap-2 mb-4">
        <span class="advisor-chip" onclick="askAdvisor('Profit kaise badhao?')">💰 Profit kaise badhao?</span>
        <span class="advisor-chip" onclick="askAdvisor('Konsa product stock karna chahiye?')">📦 Stock kya karo?</span>
        <span class="advisor-chip" onclick="askAdvisor('Business slow kyun hai?')">📉 Business slow kyun?</span>
        <span class="advisor-chip" onclick="askAdvisor('Best selling products kaun se hain?')">🏆 Best sellers?</span>
        <span class="advisor-chip" onclick="askAdvisor('Konsa product band kar dena chahiye?')">❌ Kya band karo?</span>
        <span class="advisor-chip" onclick="askAdvisor('Agle hafte ki strategy kya ho?')">🎯 Weekly strategy?</span>
        <span class="advisor-chip" onclick="askAdvisor('Expenses kam kaise karo?')">✂️ Expenses kam karo</span>
        <span class="advisor-chip" onclick="askAdvisor('Kaun sa product sabse zyada profit de raha hai?')">💎 Most profitable?</span>
      </div>

      <!-- Chat Input -->
      <div class="advisor-input-row mb-3">
        <input type="text" id="advisorInput" class="advisor-text-input"
          placeholder="Koi bhi sawaal puchho... jaise 'Main margin kaise improve karun?'"
          onkeypress="if(event.key==='Enter')askAdvisor(this.value)">
        <button class="advisor-send-btn" onclick="askAdvisor(document.getElementById('advisorInput').value)">
          <i class="bi bi-send-fill"></i>
        </button>
      </div>

      <!-- Chat History -->
      <div id="advisorHistory"></div>
      <!-- Single answer area kept for compatibility -->
      <div id="advisorAnswer" style="display:none;"></div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     TAB 6 — AUTO PRODUCT TAGS
══════════════════════════════════════════════════════════════════ -->
<div class="ai-section" id="sec-tags">
  <div class="ai-card">
    <div class="ai-card-header">
      <div class="ai-icon-box" style="background:linear-gradient(135deg,#00cfe8,#00b4cc);box-shadow:0 6px 20px rgba(0,207,232,.4);">
        <i class="bi bi-lightning-charge-fill text-white"></i>
      </div>
      <div>
        <div class="ai-card-title">Auto Product Tagging</div>
        <div class="ai-card-sub">AI ne har product ko automatically tag kiya hai — sorting easy, decision fast</div>
      </div>
    </div>

    <?php
    $tagGroups = ['Best Seller'=>[],'Fast Moving'=>[],'High Profit'=>[],'Trending Up'=>[],
                  'Low Stock'=>[],'Low Margin'=>[],'Dead Stock'=>[],'Out of Stock'=>[],'Normal'=>[]];
    foreach ($allProducts as $p) {
        $tags = computeTags($p);
        $pInfo = [
            'name'=>$p['name'], 'retail'=>$p['retail_price'], 'cost'=>$p['company_price'],
            'stock'=>$p['stock_quantity'], 'unit'=>$p['unit']?:'pcs', 'qty30'=>$p['qty_30d'],
            'tags'=>$tags, 'margin'=>$p['retail_price']>0 ? round(($p['retail_price']-$p['company_price'])/$p['retail_price']*100,1) : 0,
        ];
        $added = false;
        foreach ($tags as $t) {
            if (isset($tagGroups[$t['label']])) { $tagGroups[$t['label']][] = $pInfo; $added=true; break; }
        }
        if (!$added) $tagGroups['Normal'][] = $pInfo;
    }
    $tagColors = ['Best Seller'=>'#f59e0b','Fast Moving'=>'#6C63FF','High Profit'=>'#28c76f',
                  'Trending Up'=>'#3ECFCF','Low Stock'=>'#ff9f43','Low Margin'=>'#ea5455',
                  'Dead Stock'=>'#ff9f43','Out of Stock'=>'#ea5455','Normal'=>'#adb5bd'];
    $tagIcons  = ['Best Seller'=>'trophy-fill','Fast Moving'=>'lightning-charge-fill','High Profit'=>'graph-up-arrow',
                  'Trending Up'=>'rocket-takeoff-fill','Low Stock'=>'exclamation-circle-fill','Low Margin'=>'exclamation-triangle-fill',
                  'Dead Stock'=>'archive-fill','Out of Stock'=>'x-circle-fill','Normal'=>'circle'];
    ?>

    <div style="position:relative;z-index:1;">
      <!-- Tag Overview -->
      <div class="row g-2 mb-4">
        <?php foreach ($tagGroups as $tname => $tprods):
            if (empty($tprods)) continue;
            $tc = $tagColors[$tname]??'#adb5bd';
            $ti = $tagIcons[$tname]??'circle';
        ?>
        <div class="col-6 col-md-3 col-xl-2">
          <div onclick="filterTag('<?= htmlspecialchars(addslashes($tname)) ?>', this)"
            class="tag-filter-card"
            style="background:<?= $tc ?>12;border:1.5px solid <?= $tc ?>2a;border-radius:13px;
                   padding:.75rem .8rem;cursor:pointer;transition:all .2s;text-align:center;"
            onmouseover="this.style.borderColor='<?= $tc ?>55'"
            onmouseout="this.style.borderColor='<?= $tc ?>2a'">
            <i class="bi bi-<?= $ti ?>" style="color:<?= $tc ?>;font-size:1.1rem;display:block;margin-bottom:.35rem;"></i>
            <div style="font-size:.73rem;font-weight:800;color:<?= $tc ?>;"><?= htmlspecialchars($tname) ?></div>
            <div style="font-size:1.25rem;font-weight:900;color:#fff;line-height:1.2;"><?= count($tprods) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <div class="col-6 col-md-3 col-xl-2">
          <div onclick="filterTag('all', this)" class="tag-filter-card" id="tagAllBtn"
            style="background:linear-gradient(135deg,rgba(108,99,255,.2),rgba(62,207,207,.15));
                   border:1.5px solid rgba(108,99,255,.35);border-radius:13px;
                   padding:.75rem .8rem;cursor:pointer;transition:all .2s;text-align:center;">
            <i class="bi bi-grid-fill" style="color:#6C63FF;font-size:1.1rem;display:block;margin-bottom:.35rem;"></i>
            <div style="font-size:.73rem;font-weight:800;color:#6C63FF;">All Products</div>
            <div style="font-size:1.25rem;font-weight:900;color:#fff;line-height:1.2;"><?= count($allProducts) ?></div>
          </div>
        </div>
      </div>

      <!-- Active Filter Label -->
      <div id="tagActiveLabel" class="mb-3" style="font-size:.78rem;color:rgba(255,255,255,.4);display:none;">
        Showing: <span id="tagActiveName" style="color:#3ECFCF;font-weight:700;"></span>
        — <button onclick="filterTag('all',document.getElementById('tagAllBtn'))" style="background:none;border:none;color:rgba(108,99,255,.7);font-size:.78rem;cursor:pointer;padding:0;">Clear filter ×</button>
      </div>

      <!-- Product Grid -->
      <div class="row g-2" id="tagProductGrid">
        <?php foreach ($allProducts as $p):
            $tags     = computeTags($p);
            $margin   = $p['retail_price']>0 ? round(($p['retail_price']-$p['company_price'])/$p['retail_price']*100,1) : 0;
            $tagNames = implode('|', array_column($tags,'label'));
            $primaryTag = $tags[0];
        ?>
        <div class="col-12 col-sm-6 col-xl-4 tag-prod-item" data-tags="<?= htmlspecialchars($tagNames) ?>">
          <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);
                      border-radius:14px;padding:.9rem 1rem;transition:all .2s;height:100%;"
               onmouseover="this.style.borderColor='rgba(108,99,255,.28)';this.style.background='rgba(108,99,255,.05)'"
               onmouseout="this.style.borderColor='rgba(255,255,255,.07)';this.style.background='rgba(255,255,255,.03)'">
            <div class="d-flex align-items-start gap-2">
              <div style="flex:1;min-width:0;">
                <div style="color:#fff;font-weight:700;font-size:.85rem;white-space:nowrap;
                            overflow:hidden;text-overflow:ellipsis;margin-bottom:.4rem;"
                     title="<?= htmlspecialchars($p['name']) ?>">
                  <?= htmlspecialchars($p['name']) ?>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                  <?php foreach ($tags as $t): ?>
                  <span class="tag-pill" style="background:<?= $t['color'] ?>1a;color:<?= $t['color'] ?>;
                        border:1px solid <?= $t['color'] ?>2e;">
                    <i class="bi bi-<?= $t['icon']??'circle' ?>"></i>
                    <?= htmlspecialchars($t['label']) ?>
                  </span>
                  <?php endforeach; ?>
                </div>
                <div class="d-flex gap-3 flex-wrap">
                  <span style="font-size:.69rem;color:rgba(255,255,255,.35);">
                    <i class="bi bi-currency-rupee"></i>Rs.<?= number_format($p['retail_price']) ?>
                  </span>
                  <span style="font-size:.69rem;color:<?= ($margin>=25?'#28c76f':($margin>=12?'#ff9f43':'#ea5455')) ?>;">
                    <?= $margin ?>% margin
                  </span>
                  <span style="font-size:.69rem;color:rgba(255,255,255,.35);">
                    <?= $p['stock_quantity'] ?> in stock
                  </span>
                  <?php if ($p['qty_30d']>0): ?>
                  <span style="font-size:.69rem;color:rgba(255,255,255,.35);">
                    <?= $p['qty_30d'] ?> sold/30d
                  </span>
                  <?php endif; ?>
                </div>
              </div>
              <!-- Primary tag icon -->
              <div style="width:32px;height:32px;border-radius:9px;background:<?= $primaryTag['color'] ?>18;
                          display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi bi-<?= $primaryTag['icon']??'circle' ?>" style="color:<?= $primaryTag['color'] ?>;font-size:.88rem;"></i>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
'use strict';

// ── Utility ───────────────────────────────────────────────────
function fmtRs(v) {
    v = parseFloat(v)||0;
    if (v>=100000) return 'Rs.'+(v/100000).toFixed(1)+'L';
    if (v>=1000)   return 'Rs.'+(v/1000).toFixed(1)+'K';
    return 'Rs.'+v.toFixed(0);
}
function copyToClipboard(txt) {
    if (navigator.clipboard) navigator.clipboard.writeText(txt);
    // Brief visual feedback
    const t = event.currentTarget;
    const orig = t.innerHTML;
    t.innerHTML = '<i class="bi bi-check-lg me-1" style="color:#28c76f;"></i>Copied!';
    setTimeout(()=>t.innerHTML=orig, 1500);
}

// ── Tab Switching ─────────────────────────────────────────────
function aiTab(name, btn) {
    document.querySelectorAll('.ai-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.ai-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('sec-'+name).classList.add('active');
    btn.classList.add('active');
}

// ═══════════════════════════════════════════════════════════════
//  TAB 1 — AI PRODUCT TEST
// ═══════════════════════════════════════════════════════════════
const ptSel = document.getElementById('ptProductSelect');
const ptBtn = document.getElementById('ptRunBtn');
let ptGaugeInst = null, ptForecastInst = null;

ptSel && ptSel.addEventListener('change', function(){
    ptBtn.disabled = !this.value;
    if (!this.value) {
        document.getElementById('ptResult').style.display = 'none';
        document.getElementById('ptEmpty').style.display  = '';
        if (ptGaugeInst)    { ptGaugeInst.destroy();    ptGaugeInst = null; }
        if (ptForecastInst) { ptForecastInst.destroy();  ptForecastInst = null; }
    }
});

function runProductTest() {
    const opt = ptSel.options[ptSel.selectedIndex];
    if (!opt.value) return;

    const d = {
        name:        opt.dataset.name,
        retail:      parseFloat(opt.dataset.retail)     || 0,
        cost:        parseFloat(opt.dataset.cost)        || 0,
        stock:       parseInt(opt.dataset.stock)         || 0,
        unit:        opt.dataset.unit  || 'pcs',
        min:         parseInt(opt.dataset.min)           || 5,
        cat:         opt.dataset.cat   || 'General',
        qty30:       parseInt(opt.dataset.qty30)         || 0,
        profit30:    parseFloat(opt.dataset.profit30)    || 0,
        txn30:       parseInt(opt.dataset.txn30)         || 0,
        rev30:       parseFloat(opt.dataset.rev30)       || 0,
        qty7:        parseInt(opt.dataset.qty7)          || 0,
        profit7:     parseFloat(opt.dataset.profit7)     || 0,
        totalSold:   parseInt(opt.dataset.totalsold)     || 0,
        totalProfit: parseFloat(opt.dataset.totalprofit) || 0,
        daysActive:  parseInt(opt.dataset.daysactive)    || 0,
    };

    // Loading animation
    ptBtn.disabled = true;
    ptBtn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin .7s linear infinite;display:inline-block;"></i> Analyzing...';
    document.getElementById('ptResult').style.display = 'none';
    document.getElementById('ptEmpty').style.display  = 'none';

    setTimeout(() => {
        // ── Core metrics ──────────────────────────────────
        const margin     = d.retail > 0 ? ((d.retail-d.cost)/d.retail*100) : 0;
        const markup     = d.cost   > 0 ? ((d.retail-d.cost)/d.cost*100)   : 0;
        const profitUnit = d.retail - d.cost;
        const ss         = d.stock<=0 ? 'danger' : d.stock<=d.min ? 'warning' : 'good';
        const avg30Daily = d.qty30 / 30;
        const avg7Daily  = d.qty7  / 7;
        const stockDays  = avg7Daily>0 ? Math.round(d.stock/avg7Daily) : (d.stock>0 ? 999 : 0);
        const velRatio   = avg30Daily>0 ? (avg7Daily/avg30Daily) : (d.qty7>0 ? 2 : 0);

        // ── AI Score (0-100) ──────────────────────────────
        let score = 0;
        score += margin>=40?30 : margin>=30?25 : margin>=20?18 : margin>=12?10 : margin>=5?4 : 0;
        score += d.qty30>=40?25 : d.qty30>=20?20 : d.qty30>=8?13 : d.qty30>=2?7 : d.qty30>=1?3 : 0;
        score += ss==='good'?20  : ss==='warning'?10 : 0;
        score += stockDays<=0?0  : stockDays<=7?5 : stockDays<=30?12 : stockDays<=90?15 : 10;
        score += d.profit30>=1000?10 : d.profit30>=300?7 : d.profit30>0?4 : d.profit30<0?-5 : 0;
        // Penalty for selling below cost
        if (d.cost > d.retail && d.retail > 0) score -= 20;
        score = Math.min(100, Math.max(1, Math.round(score)));

        const winPct  = score;
        const losePct = 100 - score;
        const stars   = '★'.repeat(Math.ceil(score/20))+'☆'.repeat(5-Math.ceil(score/20));

        const grade = score>=88?{g:'A+',c:'#28c76f',l:'Star Product'} :
                      score>=72?{g:'A', c:'#3ECFCF',l:'Strong Product'} :
                      score>=52?{g:'B', c:'#6C63FF',l:'Good Product'} :
                      score>=32?{g:'C', c:'#ff9f43',l:'Average Product'} :
                                {g:'D', c:'#ea5455',l:'Weak Product'};

        // ── 6-week Forecast (weeks 1-4 = historical, 5-6 = projected) ──
        const growthFactor = velRatio>=1.5 ? 1.15 : velRatio>=0.8 ? 1.0 : 0.82;
        const weeklyQty    = d.qty30 / 4;
        const weeklyProfit = d.profit30 / 4;
        const weeklyRev    = d.rev30 / 4;

        const fWeeks = ['W1','W2','W3','W4','W5 ↗','W6 ↗'];
        const fRev    = [weeklyRev, weeklyRev, weeklyRev, weeklyRev,
                         weeklyRev*growthFactor, weeklyRev*growthFactor*growthFactor].map(v=>Math.round(v));
        const fProfit = [weeklyProfit, weeklyProfit, weeklyProfit, weeklyProfit,
                         weeklyProfit*growthFactor, weeklyProfit*growthFactor*growthFactor].map(v=>parseFloat(v.toFixed(0)));
        const fLoss   = fProfit.map(v => v<0 ? Math.abs(v) : 0);

        // ── Projected 30d figures ──────────────────────────
        const proj30Rev    = Math.round(weeklyRev*4*growthFactor);
        const proj30Profit = parseFloat((weeklyProfit*4*growthFactor).toFixed(0));
        const proj30Qty    = Math.round(weeklyQty*4*growthFactor);
        const proj30Margin = proj30Rev>0 ? (proj30Profit/proj30Rev*100) : margin;
        // Break-even: how many units needed to cover stock cost
        const breakEvenUnits = profitUnit>0 ? Math.ceil((d.stock*d.cost)/profitUnit) : 0;

        // ── Verdict ───────────────────────────────────────
        let vBg, vBc, vTc, vIc, vTitle, vText;
        if (score >= 75) {
            [vBg,vBc,vTc,vIc] = ['rgba(40,199,111,.09)','rgba(40,199,111,.28)','#28c76f','trophy-fill'];
            vTitle = `Star Product 🏆 — Score ${score}/100`;
            vText  = d.qty30>0
                ? `"${d.name}" ek top performer hai! 30 din mein ${d.qty30} ${d.unit} biki, Rs.${Math.round(d.profit30)} net profit at ${margin.toFixed(1)}% margin. Hamesha stock mein rakhein — ye apna capital wapas karta hai fast!`
                : `"${d.name}" ki pricing excellent hai (${margin.toFixed(1)}% margin, Rs.${profitUnit.toFixed(0)} profit/unit). Abhi sales slow hain — visibility badhao, POS pe feature karo aur promote karo.`;
        } else if (score >= 50) {
            [vBg,vBc,vTc,vIc] = ['rgba(108,99,255,.08)','rgba(108,99,255,.24)','#6C63FF','graph-up-arrow'];
            vTitle = `Good Product ⚡ — Score ${score}/100`;
            vText  = d.qty30>0
                ? `"${d.name}" average perform kar raha hai. 30d mein ${d.qty30} ${d.unit} biki at ${margin.toFixed(1)}% margin. Supplier rate ya selling price review karo — 5% margin improvement se Rs.${Math.round(d.qty30*d.retail*0.05)}/mo extra profit hoga.`
                : `"${d.name}" ka margin ${margin.toFixed(1)}% theek hai lekin sales slow hain. Customer ko recommend karo ya shelf placement change karo.`;
        } else if (score >= 30) {
            [vBg,vBc,vTc,vIc] = ['rgba(255,159,67,.08)','rgba(255,159,67,.24)','#ff9f43','exclamation-circle-fill'];
            vTitle = `Weak Product ⚠️ — Score ${score}/100`;
            vText  = `"${d.name}" average se neeche perform kar raha hai. Margin ${margin.toFixed(1)}%${d.qty30<3?' aur sales negligible hain':''} — pricing review karo ya better alternative dhoondo.`;
        } else {
            [vBg,vBc,vTc,vIc] = ['rgba(234,84,85,.1)','rgba(234,84,85,.35)','#ea5455','radioactive'];
            vTitle = `Critical Risk 🚨 — Score ${score}/100`;
            vText  = d.cost>d.retail
                ? `"${d.name}" SELLING BELOW COST! Har sale pe Rs.${Math.abs(Math.round(profitUnit))} LOSS! Foran price fix karo min: Rs.${Math.round(d.cost/0.85/5)*5}`
                : d.qty30===0&&d.stock>0
                ? `"${d.name}" — ${d.stock} ${d.unit} stock, 30d mein ZERO sales! Dead stock ban raha hai. Discount lagao ya supplier ko wapas karo.`
                : `"${d.name}" critically underperform kar raha hai. Immediate action required.`;
        }

        // ── Actionable Suggestions ────────────────────────
        const suggs = [];

        // Margin suggestion
        if (d.cost > d.retail && d.retail > 0)
            suggs.push({ic:'exclamation-octagon-fill',cl:'#ea5455',
                tx:`SELLING BELOW COST! Minimum price set karo: Rs.${Math.round(d.cost/0.85/5)*5} (15% margin). Current price: Rs.${d.retail}, Cost: Rs.${d.cost}.`});
        else if (margin < 12)
            suggs.push({ic:'arrow-up-circle-fill',cl:'#ea5455',
                tx:`Margin sirf ${margin.toFixed(1)}% — bahut kam. Recommended price: Rs.${Math.round(d.cost/0.80/5)*5} (20% margin target). Ya supplier se better rate negotiate karo.`});
        else if (margin >= 30)
            suggs.push({ic:'star-fill',cl:'#28c76f',
                tx:`Excellent ${margin.toFixed(1)}% margin! Bundle deal banao (2 kharedo, 5% off) — volume badhega while maintaining profit per unit.`});
        else
            suggs.push({ic:'arrow-up-circle',cl:'#ff9f43',
                tx:`${margin.toFixed(1)}% margin ok hai. Target 25%+ achieve karo — price Rs.${Math.round(d.cost/0.75/5)*5} try karo. Customer sensitivity check karo.`});

        // Stock suggestion
        if (d.stock <= 0)
            suggs.push({ic:'box-seam',cl:'#ea5455',
                tx:`Stock ZERO! Immediately reorder karo — min ${Math.max(20,d.min*5)} ${d.unit}. Har din Rs.${Math.round(avg30Daily*profitUnit)} profit loss ho raha hai.`});
        else if (stockDays < 7 && d.qty30 > 0)
            suggs.push({ic:'exclamation-triangle-fill',cl:'#ff9f43',
                tx:`Sirf ${stockDays} din ka stock bacha hai current rate pe. Aaj reorder karo: ${Math.max(d.min*4, d.qty30)} ${d.unit}.`});
        else if (stockDays > 90 && d.qty30 === 0)
            suggs.push({ic:'archive',cl:'#ff9f43',
                tx:`${d.stock} ${d.unit} 90+ din se pada hai, koi sale nahi. 15-20% discount lagao ya bundle deal banao — Rs.${Math.round(d.stock*d.cost)} capital free hoga.`});
        else if (breakEvenUnits > 0 && d.qty30 > 0)
            suggs.push({ic:'calculator',cl:'#3ECFCF',
                tx:`Break-even: ${breakEvenUnits} ${d.unit} sell karke stock cost recover hogi (current rate pe ~${Math.ceil(breakEvenUnits/Math.max(1,avg30Daily))} din).`});

        // Velocity / trend suggestion
        if (d.qty30 === 0 && d.stock > 0)
            suggs.push({ic:'megaphone-fill',cl:'#6C63FF',
                tx:`30d mein koi sale nahi! POS screen pe "Featured" label lagao, regulars ko personally suggest karo, ya WhatsApp status pe promote karo.`});
        else if (velRatio >= 1.5 && d.qty30 > 0)
            suggs.push({ic:'rocket-takeoff-fill',cl:'#28c76f',
                tx:`Sales momentum strong hai (7d rate ${velRatio.toFixed(1)}× of 30d avg)! Stock ensure karo aur quantity discount add karo — momentum ka faida uthao.`});
        else if (d.txn30 >= 5)
            suggs.push({ic:'people-fill',cl:'#3ECFCF',
                tx:`${d.txn30} transactions in 30d — regular buyers hain! Loyalty offer add karo: "3 kharedo 10% off" — per-customer value badhegi.`});

        // Padding suggestion
        if (suggs.length < 3)
            suggs.push({ic:'check-circle-fill',cl:'#28c76f',
                tx:`Score ${score}/100 — continue karo! Future mein bulk purchase consider karo to reduce cost price by 5-10% on volume orders.`});

        // ═══ RENDER ═══════════════════════════════════════

        // Banner
        document.getElementById('ptProdName').textContent = d.name;
        document.getElementById('ptProdMeta').textContent =
            `${d.cat} · Rs.${d.retail.toFixed(0)} retail · Rs.${d.cost.toFixed(0)} cost · ${d.stock} ${d.unit} stock`;
        document.getElementById('ptScoreBadge').innerHTML = `<span style="color:${grade.c};">${score}<span style="font-size:.65rem;">/100</span></span>`;
        document.getElementById('ptGrade').innerHTML = `<span style="color:${grade.c};">${grade.g}</span> <span style="color:rgba(255,255,255,.4);">— ${grade.l}</span>`;
        document.getElementById('ptStars').textContent = stars;

        // Metric Tiles
        document.getElementById('ptMetrics').innerHTML = [
            {l:'Profit Margin',  v:margin.toFixed(1)+'%',            s:'Per sale',          c:margin>=25?'#28c76f':margin>=12?'#ff9f43':'#ea5455'},
            {l:'Profit/Unit',    v:'Rs.'+profitUnit.toFixed(0),       s:'Per '+d.unit,       c:profitUnit>0?'#28c76f':'#ea5455'},
            {l:'Sold (30d)',     v:d.qty30+' '+d.unit,                s:d.txn30+' transactions',c:d.qty30>=10?'#28c76f':d.qty30>=3?'#ff9f43':'#ea5455'},
            {l:'Stock Left',    v:d.stock+' '+d.unit,                 s:stockDays<999?stockDays+'d left':'Sufficient', c:ss==='good'?'#28c76f':ss==='warning'?'#ff9f43':'#ea5455'},
            {l:'30d Revenue',   v:fmtRs(d.rev30),                     s:'Gross',             c:d.rev30>=5000?'#28c76f':d.rev30>=500?'#ff9f43':'#ea5455'},
            {l:'30d Profit',    v:fmtRs(d.profit30),                  s:'Net',               c:d.profit30>0?'#28c76f':'#ea5455'},
        ].map(m=>`<div class="ai-metric-tile"><div class="lbl">${m.l}</div><div class="val" style="color:${m.c};">${m.v}</div><div class="sub">${m.s}</div></div>`).join('');

        // Gauge Chart
        if (ptGaugeInst) ptGaugeInst.destroy();
        const gc = winPct>=65?'#28c76f':winPct>=45?'#ff9f43':'#ea5455';
        ptGaugeInst = new Chart(document.getElementById('ptGaugeChart'), {
            type: 'doughnut',
            data: {
                labels: ['Win Chance','Risk'],
                datasets: [{
                    data: [winPct, losePct],
                    backgroundColor: [gc, 'rgba(255,255,255,.05)'],
                    borderWidth: 0, hoverOffset: 4
                }]
            },
            options: {
                responsive:false, cutout:'74%',
                plugins:{
                    legend:{display:false},
                    tooltip:{callbacks:{label:c=>c.label+': '+c.raw+'%'}}
                },
                animation:{animateRotate:true,duration:800}
            }
        });
        document.getElementById('ptGaugeLabel').innerHTML =
            `<span style="color:${gc};font-weight:800;">${winPct}% Win</span> · <span style="color:rgba(255,255,255,.4);">${losePct}% Risk</span>`;
        document.getElementById('ptBreakEven').textContent =
            breakEvenUnits>0 ? `Break-even: ${breakEvenUnits} ${d.unit}` : '';

        // Forecast Chart
        if (ptForecastInst) ptForecastInst.destroy();
        ptForecastInst = new Chart(document.getElementById('ptForecastChart'), {
            type: 'bar',
            data: {
                labels: fWeeks,
                datasets: [
                    {
                        label: 'Revenue (Rs.)',
                        data: fRev,
                        backgroundColor: ['rgba(108,99,255,.55)','rgba(108,99,255,.55)','rgba(108,99,255,.55)','rgba(108,99,255,.55)',
                                          'rgba(108,99,255,.28)','rgba(108,99,255,.18)'],
                        borderColor: '#6C63FF', borderWidth:1.5, borderRadius:6, order:2
                    },
                    {
                        label: 'Profit (Rs.)',
                        type: 'line',
                        data: fProfit,
                        borderColor: '#28c76f',
                        backgroundColor: 'rgba(40,199,111,.1)',
                        borderWidth:2.5, pointBackgroundColor:'#28c76f', pointRadius:4,
                        fill:true, tension:.4, order:1,
                        segment: {
                            borderDash: ctx => ctx.p0DataIndex >= 3 ? [5,4] : undefined
                        }
                    }
                ]
            },
            options: {
                responsive:true,
                interaction:{mode:'index',intersect:false},
                plugins:{
                    legend:{display:true,position:'top',labels:{color:'rgba(255,255,255,.5)',boxWidth:10,font:{size:10}}},
                    tooltip:{callbacks:{label:c=>' '+fmtRs(c.parsed.y)}}
                },
                scales:{
                    y:{beginAtZero:true,grid:{color:'rgba(255,255,255,.05)'},
                       ticks:{color:'rgba(255,255,255,.4)',callback:v=>fmtRs(v)}},
                    x:{grid:{display:false},ticks:{color:'rgba(255,255,255,.4)',font:{size:9}}}
                },
                animation:{duration:800}
            }
        });

        // Projected Summary Row
        const projMarginColor = proj30Margin>=25?'#28c76f':proj30Margin>=12?'#ff9f43':'#ea5455';
        document.getElementById('ptProjectedRow').innerHTML = `
            <div class="col-6 col-md-3">
              <div class="summary-stat" style="border-color:rgba(108,99,255,.2);">
                <div class="s-num" style="color:#6C63FF;font-size:1.15rem;">${fmtRs(proj30Rev)}</div>
                <div class="s-lbl">📈 Projected Revenue</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-stat" style="border-color:${proj30Profit>=0?'rgba(40,199,111,.2)':'rgba(234,84,85,.2)'};">
                <div class="s-num" style="color:${proj30Profit>=0?'#28c76f':'#ea5455'};font-size:1.15rem;">${fmtRs(proj30Profit)}</div>
                <div class="s-lbl">${proj30Profit>=0?'💰 Projected Profit':'❌ Projected Loss'}</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-stat" style="border-color:rgba(62,207,207,.2);">
                <div class="s-num" style="color:${projMarginColor};font-size:1.15rem;">${proj30Margin.toFixed(1)}%</div>
                <div class="s-lbl">📊 Projected Margin</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-stat" style="border-color:rgba(255,159,67,.2);">
                <div class="s-num" style="color:#ff9f43;font-size:1.15rem;">${proj30Qty} <span style="font-size:.8rem;">${d.unit}</span></div>
                <div class="s-lbl">📦 Projected Units Sold</div>
              </div>
            </div>`;

        // Verdict
        const vEl = document.getElementById('ptVerdict');
        vEl.style.cssText = `background:${vBg};border:1px solid ${vBc};border-radius:14px;padding:1.1rem 1.2rem;`;
        vEl.innerHTML = `
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <i class="bi bi-${vIc}" style="color:${vTc};font-size:1.1rem;"></i>
                <span style="color:${vTc};font-weight:800;font-size:.94rem;">${vTitle}</span>
            </div>
            <p style="color:rgba(255,255,255,.65);font-size:.82rem;margin:0;line-height:1.65;">${vText}</p>`;

        // Suggestions
        document.getElementById('ptSuggestions').innerHTML = suggs.map(s=>`
            <div class="pt-sugg">
                <div class="pt-sugg-icon" style="background:${s.cl}1a;">
                    <i class="bi bi-${s.ic}" style="color:${s.cl};font-size:.75rem;"></i>
                </div>
                <span style="font-size:.8rem;color:rgba(255,255,255,.62);line-height:1.6;">${s.tx}</span>
            </div>`).join('');

        // Show result
        document.getElementById('ptResult').style.display = '';
        document.getElementById('ptEmpty').style.display  = 'none';
        ptBtn.disabled = false;
        ptBtn.innerHTML = '<i class="bi bi-cpu-fill"></i> Test Again';

        // Scroll to result
        document.getElementById('ptResult').scrollIntoView({behavior:'smooth', block:'start'});
    }, 750);
}


// ═══════════════════════════════════════════════════════════════
//  TAB 2 — PRICE OPTIMIZER FILTER
// ═══════════════════════════════════════════════════════════════
function filterPriceRecs(action, btn) {
    document.querySelectorAll('.price-filter-btn').forEach(b => {
        b.style.background = b.dataset.orig || b.style.background;
        b.classList.remove('active');
    });
    btn.classList.add('active');
    document.querySelectorAll('#priceRecList .price-row').forEach(row => {
        row.style.display = (action==='all' || row.dataset.action===action) ? '' : 'none';
    });
}


// ═══════════════════════════════════════════════════════════════
//  TAB 3 — DEMAND FILTER
// ═══════════════════════════════════════════════════════════════
function filterDemand(forecast, btn) {
    document.querySelectorAll('.demand-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#demandList .demand-row').forEach(row => {
        row.style.display = (forecast==='all' || row.dataset.forecast===forecast) ? '' : 'none';
    });
}


// ═══════════════════════════════════════════════════════════════
//  TAB 5 — AI BUSINESS ADVISOR
// ═══════════════════════════════════════════════════════════════
const advisorData = {
    rev30:    <?= (float)$shopStats['rev30'] ?>,
    prof30:   <?= (float)$shopStats['prof30'] ?>,
    exp30:    <?= (float)$shopStats['exp30'] ?>,
    margin30: <?= (float)$shopStats['margin30'] ?>,
    txn30:    <?= (int)$shopStats['txn30'] ?>,
    products: <?= json_encode(array_values(array_map(fn($p) => [
        'name'     => $p['name'],
        'qty30'    => (int)$p['qty_30d'],
        'profit30' => round((float)$p['profit_30d'], 0),
        'margin'   => $p['retail_price']>0 ? round(($p['retail_price']-$p['company_price'])/$p['retail_price']*100,1) : 0,
        'stock'    => (int)$p['stock_quantity'],
        'cost'     => (float)$p['company_price'],
        'retail'   => (float)$p['retail_price'],
        'qty7'     => (int)$p['qty_7d'],
        'rev30'    => round((float)$p['rev_30d'], 0),
    ], $allProducts))) ?>
};

let chatCount = 0;

function askAdvisor(q) {
    q = (q||'').trim();
    if (!q) return;
    document.getElementById('advisorInput').value = '';
    chatCount++;

    const history = document.getElementById('advisorHistory');
    const entryId = 'chat-'+chatCount;

    // User bubble
    const userBubble = document.createElement('div');
    userBubble.className = 'mb-3';
    userBubble.innerHTML = `
        <div style="text-align:right;margin-bottom:.4rem;">
            <span class="advisor-q-bubble">${q}</span>
        </div>
        <div id="${entryId}" class="advisor-bubble">
            <div class="advisor-typing"><span></span><span></span><span></span></div>
        </div>`;
    history.appendChild(userBubble);
    userBubble.scrollIntoView({behavior:'smooth', block:'end'});

    setTimeout(() => {
        const response = generateAdvisorResponse(q.toLowerCase(), advisorData);
        document.getElementById(entryId).innerHTML = `
            <div class="d-flex align-items-center gap-2 mb-2">
                <div style="width:26px;height:26px;border-radius:8px;
                            background:linear-gradient(135deg,#a55eea,#7950d1);
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-robot" style="color:#fff;font-size:.72rem;"></i>
                </div>
                <span style="color:rgba(255,255,255,.4);font-size:.7rem;font-weight:700;">AI Business Advisor</span>
            </div>
            <div style="color:rgba(255,255,255,.75);font-size:.83rem;line-height:1.75;">${response}</div>`;
        userBubble.scrollIntoView({behavior:'smooth', block:'end'});
    }, 900 + Math.random()*400);
}

function generateAdvisorResponse(q, d) {
    const topProds   = [...d.products].sort((a,b)=>b.qty30-a.qty30).slice(0,3).filter(p=>p.qty30>0);
    const lowProds   = d.products.filter(p=>p.qty30===0&&p.stock>0);
    const hiMargin   = [...d.products].filter(p=>p.margin>=25).sort((a,b)=>b.margin-a.margin).slice(0,4);
    const lossProds  = d.products.filter(p=>p.cost>p.retail&&p.retail>0);
    const deadStock  = d.products.filter(p=>p.qty30===0&&p.stock>10);
    const lowMargin  = d.products.filter(p=>p.margin<12&&p.margin>0);
    const highProfit = [...d.products].sort((a,b)=>b.profit30-a.profit30).slice(0,3).filter(p=>p.profit30>0);

    // ── PROFIT IMPROVEMENT ──
    if (q.includes('profit')) {
        const tips = [];
        if (hiMargin.length)
            tips.push(`<b>High-margin products pe focus karo:</b> ${hiMargin.map(p=>`${p.name} (${p.margin}%)`).join(', ')} — in pe zyada energy lagao`);
        if (deadStock.length)
            tips.push(`<b>Dead stock clear karo:</b> ${deadStock.map(p=>p.name).join(', ')} — 30d se nahi bikey. 10-15% discount de ke capital free karo`);
        if (lossProds.length)
            tips.push(`<b>Loss-making products fix karo immediately:</b> ${lossProds.map(p=>p.name).join(', ')} — cost se kam price pe sell ho rahe hain!`);
        if (d.margin30 < 20)
            tips.push(`<b>Overall margin ${d.margin30}% kam hai</b> — target 25%+. Slow-moving products ki prices raise karo`);
        if (d.exp30 > 0)
            tips.push(`<b>Expenses control:</b> Rs.${d.exp30.toLocaleString()} monthly — 10% reduction se Rs.${Math.round(d.exp30*0.1).toLocaleString()} monthly save hoga`);
        if (lowMargin.length)
            tips.push(`<b>${lowMargin.length} products ka margin 12% se kam hai</b> — Smart Price tab mein recommended prices check karo`);
        return tips.length
            ? `💰 <b>Profit badhane ke liye ye karo:</b><br><br>✅ ` + tips.join('<br><br>✅ ')
            : `✅ Aapka business healthy dikh raha hai! Consistent sales maintain karo aur high-margin products pe focus karo.`;
    }

    // ── STOCK RECOMMENDATIONS ──
    if (q.includes('stock') || q.includes('order') || q.includes('purchase') || q.includes('kharidna')) {
        if (!topProds.length) return '📦 Abhi tak koi sales data nahi. Pehle products sell karo toh AI stock recommendations de sakta hai.';
        return `📦 <b>In products ko zaroor stock mein rakhein:</b><br><br>` +
            topProds.map(p=>`• <b>${p.name}</b> — ${p.qty30} sold/30d, ${fmtRs(p.profit30)} profit/month`).join('<br>') +
            (deadStock.length ? `<br><br>❌ <b>In products ka stock mat badhao:</b><br>${deadStock.slice(0,3).map(p=>`• ${p.name} (0 sales/30d)`).join('<br>')}` : '') +
            '<br><br>💡 Rule: Jo products zyada bikte hain unka stock hamesha 30d supply se zyada rakhein.';
    }

    // ── SLOW BUSINESS ──
    if (q.includes('slow') || q.includes('business') || q.includes('sales down')) {
        const reasons = [];
        if (deadStock.length) reasons.push(`${deadStock.length} products mein dead stock hai — capital block ho raha hai (Rs.${d.products.filter(p=>p.qty30===0&&p.stock>10).reduce((acc,p)=>acc+p.stock*p.cost,0).toLocaleString()})`);
        if (d.margin30 < 15)  reasons.push(`Overall profit margin sirf ${d.margin30}% — pricing issue ho sakti hai`);
        if (lossProds.length) reasons.push(`${lossProds.length} products loss pe sell ho rahe hain!`);
        if (!topProds.length) reasons.push('Abhi tak sales data nahi — zyada transactions record karo');
        reasons.push('Top products ki visibility badhao — POS pe featured karo');
        reasons.push('Customer feedback lo — kaunsi cheez nahi mil rahi?');
        return `🔍 <b>Possible reasons:</b><br><br>• ` + reasons.join('<br>• ');
    }

    // ── BEST SELLERS ──
    if (q.includes('best') || q.includes('top') || q.includes('popular')) {
        if (!topProds.length) return '🏆 Abhi kafi sales data nahi. Zyada transactions ke baad detail ayegi.';
        return `🏆 <b>Top performing products (last 30 days):</b><br><br>` +
            topProds.map((p,i)=>`${['🥇','🥈','🥉'][i]} <b>${p.name}</b> — ${p.qty30} units, ${fmtRs(p.profit30)} profit, ${p.margin}% margin`).join('<br>') +
            '<br><br>💡 In products pe focus karo — hamesha in stock rakhein aur display mein prominently rakhein!';
    }

    // ── DISCONTINUE ──
    if (q.includes('band') || q.includes('discontinue') || q.includes('hatao')) {
        const poorPerf = d.products.filter(p=>p.qty30===0&&p.stock>0).slice(0,5);
        if (!poorPerf.length) return '✅ Koi clearly bad product nahi dikh raha. Zyada data ke baad better recommendation milegi.';
        return `❌ <b>Ye products band karne par consider karo:</b><br><br>` +
            poorPerf.map(p=>`• <b>${p.name}</b> — 30d mein zero sales, ${p.margin}% margin, ${p.stock} units in stock`).join('<br>') +
            '<br><br>💡 Strategy: Pehle 15-20% discount de ke clear karo, phir discontinue karo. Capital free hogi.';
    }

    // ── WEEKLY STRATEGY ──
    if (q.includes('strategy') || q.includes('plan') || q.includes('hafte') || q.includes('weekly')) {
        return `🎯 <b>Next Week Ki Strategy:</b><br><br>` +
            (topProds.length ? `1. <b>Top products restock ensure karo:</b> ${topProds.map(p=>p.name).join(', ')}<br>` : '') +
            (deadStock.length ? `2. <b>Dead stock discount sale:</b> ${deadStock.slice(0,2).map(p=>p.name).join(', ')} — 15% off<br>` : '') +
            `3. <b>Daily sales target set karo</b> — Analytics tab mein check karo<br>` +
            `4. <b>Margin improve karo</b> — current: ${d.margin30}%, target: 25%+ (Smart Price tab)<br>` +
            (lossProds.length ? `5. <b>Loss-making price fix karo:</b> ${lossProds.map(p=>p.name).join(', ')}` :
             hiMargin.length  ? `5. <b>High-margin products promote karo:</b> ${hiMargin[0]?.name} (${hiMargin[0]?.margin}% margin)` :
                                `5. <b>New high-margin products explore karo</b>`);
    }

    // ── EXPENSES ──
    if (q.includes('expense') || q.includes('kharcha') || q.includes('cost')) {
        return `✂️ <b>Expenses Reduce Karne Ke Tarike:</b><br><br>` +
            `• Current monthly expenses: Rs.${d.exp30.toLocaleString()}<br>` +
            `• Revenue ka ${d.rev30>0?((d.exp30/d.rev30)*100).toFixed(1):0}% expenses hain (target: <15%)<br><br>` +
            `💡 <b>Tips:</b><br>` +
            `• Suppliers se bulk discount negotiate karo<br>` +
            `• Electricity wastage check karo<br>` +
            `• Dead stock liquidate karo — storage cost save hogi<br>` +
            `• Top products pe focus karo — variety reduce karna sometimes better hota hai`;
    }

    // ── MOST PROFITABLE ──
    if (q.includes('most profitable') || q.includes('zyada profit')) {
        if (!highProfit.length) return '💎 Abhi profit data limited hai. Zyada sales ke baad detail milegi.';
        return `💎 <b>Sabse zyada profit dene wale products:</b><br><br>` +
            highProfit.map((p,i)=>`${['🥇','🥈','🥉'][i]} <b>${p.name}</b> — ${fmtRs(p.profit30)}/month, ${p.margin}% margin`).join('<br>') +
            '<br><br>💡 In products ka stock hamesha maintain karo — ye aapka main income source hain!';
    }

    // ── DEFAULT ──
    return `🤖 <b>Aapke Business Ka Summary:</b><br><br>` +
        `• Monthly Revenue: ${fmtRs(d.rev30)}<br>` +
        `• Monthly Profit: ${fmtRs(d.prof30)} (${d.margin30}% margin)<br>` +
        `• Total Transactions: ${d.txn30}<br>` +
        `• Total Products: ${d.products.length}<br>` +
        (topProds.length ? `• Best Seller: ${topProds[0].name} (${topProds[0].qty30} sold/mo)<br>` : '') +
        (deadStock.length ? `• Dead Stock: ${deadStock.length} products (attention needed)<br>` : '') +
        `<br>Koi specific sawaal puchho — profit, stock, pricing, ya strategy ke baare mein!`;
}

function fmtRs(v) {
    v = parseFloat(v)||0;
    if (v>=100000) return 'Rs.'+(v/100000).toFixed(1)+'L';
    if (v>=1000)   return 'Rs.'+(v/1000).toFixed(1)+'K';
    return 'Rs.'+Math.round(v);
}


// ═══════════════════════════════════════════════════════════════
//  TAB 6 — AUTO TAGS FILTER
// ═══════════════════════════════════════════════════════════════
function filterTag(tag, clickedEl) {
    // Update card highlight
    document.querySelectorAll('.tag-filter-card').forEach(c => {
        c.style.outline = 'none';
        c.style.boxShadow = 'none';
    });
    if (clickedEl) {
        clickedEl.style.outline = '2px solid rgba(108,99,255,.55)';
        clickedEl.style.boxShadow = '0 0 0 4px rgba(108,99,255,.12)';
    }

    // Filter products
    let shown = 0;
    document.querySelectorAll('.tag-prod-item').forEach(el => {
        const tags = el.dataset.tags || '';
        const vis  = tag==='all' || tags.includes(tag);
        el.style.display = vis ? '' : 'none';
        if (vis) shown++;
    });

    // Active label
    const lbl = document.getElementById('tagActiveLabel');
    const nm  = document.getElementById('tagActiveName');
    if (tag === 'all') {
        lbl.style.display = 'none';
    } else {
        lbl.style.display = '';
        nm.textContent = `${tag} (${shown} products)`;
    }
}
</script>

<?php shopFooter(); ?>
