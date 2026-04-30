<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId   = (int)$_SESSION['shop_id'];
$stats    = getShopDashboardStats($shopId);
$chartData= getSalesChartData($shopId);
$lowStockProducts = getLowStockProducts($shopId);
$db       = getDB();

// Autopilot mode preference (persisted per shop via setting)
$autopilotOn = getShopSetting($shopId, 'autopilot_mode', '1') === '1';
if (isset($_GET['autopilot'])) {
    $newVal = $_GET['autopilot'] === '1' ? '1' : '0';
    setShopSetting($shopId, 'autopilot_mode', $newVal);
    header('Location: /shop/index.php');
    exit;
}

// ── Data: autopilot insights ────────────────────────────────
$insights     = $autopilotOn ? getAutopilotInsights($shopId) : [];
$productEngine= getProductEngineData($shopId);

// ── Data: standard dashboard ────────────────────────────────
$recentSales = $db->prepare(
    "SELECT s.*, COUNT(si.id) as item_count
     FROM sales s LEFT JOIN sale_items si ON si.sale_id=s.id
     WHERE s.shop_id=? GROUP BY s.id ORDER BY s.sale_date DESC LIMIT 8"
);
$recentSales->execute([$shopId]);
$recentSales = $recentSales->fetchAll();

$topProducts = $db->prepare(
    "SELECT p.name, SUM(si.quantity) as total_qty, SUM(si.total_price) as total_rev
     FROM sale_items si
     JOIN sales s ON s.id=si.sale_id
     JOIN products p ON p.id=si.product_id
     WHERE s.shop_id=? AND DATE(s.sale_date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY si.product_id ORDER BY total_qty DESC LIMIT 5"
);
$topProducts->execute([$shopId]);
$topProducts = $topProducts->fetchAll();

$lastMonthQ = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) as t FROM sales
     WHERE shop_id=?
       AND DATE(sale_date) >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
       AND DATE(sale_date) <  DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
);
$lastMonthQ->execute([$shopId]);
$lastMonthTotal = $lastMonthQ->fetch()['t'];
$growthPct = $lastMonthTotal > 0
    ? (($stats['monthly_sales'] - $lastMonthTotal) / $lastMonthTotal * 100)
    : ($stats['monthly_sales'] > 0 ? 100 : 0);

// ── 7-day profit chart data ─────────────────────────────────
$profitChart = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $r = $db->prepare(
        "SELECT COALESCE(SUM(si.profit),0) p FROM sale_items si
         JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)=?"
    );
    $r->execute([$shopId, $d]);
    $profitChart[] = (float)$r->fetch()['p'];
}

shopHeader('Dashboard', 'dashboard');
?>

<!-- ═══════════════════════════════════════════════════════════
     INLINE STYLES — Autopilot + Product Engine
══════════════════════════════════════════════════════════════ -->
<style>
/* ── Autopilot toggle button ── */
.autopilot-toggle {
  display:inline-flex; align-items:center; gap:.5rem;
  padding:.45rem 1rem; border-radius:50px; font-size:.82rem; font-weight:700;
  cursor:pointer; border:none; transition:all .3s;
  text-decoration:none;
}
.autopilot-toggle.on {
  background:linear-gradient(135deg,#6C63FF,#3ECFCF);
  color:#fff; box-shadow:0 4px 18px rgba(108,99,255,.45);
}
.autopilot-toggle.off {
  background:#f0f2f8; color:#6c757d;
  border:1.5px solid #dee2e6;
}
.autopilot-toggle .ap-dot {
  width:8px; height:8px; border-radius:50%;
  background:rgba(255,255,255,.7);
  animation: apPulse 1.4s ease-in-out infinite;
}
.autopilot-toggle.off .ap-dot { background:#adb5bd; animation:none; }
@keyframes apPulse {
  0%,100%{ transform:scale(1); opacity:.7; }
  50%    { transform:scale(1.4); opacity:1; }
}

/* ── Autopilot banner ── */
.autopilot-banner {
  background:linear-gradient(135deg,#070f1e 0%,#0d1b35 50%,#0a1628 100%);
  border-radius:16px; padding:1.2rem 1.4rem 1rem;
  margin-bottom:1.2rem; position:relative; overflow:hidden;
  border:1px solid rgba(108,99,255,.25);
}
.autopilot-banner::before {
  content:''; position:absolute; top:-40px; right:-40px;
  width:180px; height:180px; border-radius:50%;
  background:radial-gradient(circle,rgba(108,99,255,.18),transparent 70%);
  pointer-events:none;
}
.autopilot-banner::after {
  content:''; position:absolute; bottom:-30px; left:30%;
  width:120px; height:120px; border-radius:50%;
  background:radial-gradient(circle,rgba(62,207,207,.12),transparent 70%);
  pointer-events:none;
}

/* ── Insight card ── */
.insight-card {
  border-radius:14px; padding:1rem 1.1rem;
  border:1px solid rgba(0,0,0,.07);
  background:#fff; transition:transform .2s, box-shadow .2s;
  position:relative; overflow:hidden;
}
.insight-card:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(0,0,0,.1); }
.insight-card .insight-stripe {
  position:absolute; left:0; top:0; bottom:0; width:4px; border-radius:4px 0 0 4px;
}
.insight-icon-wrap {
  width:40px; height:40px; border-radius:12px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:1.15rem;
}
.insight-type-badge {
  font-size:.62rem; font-weight:800; text-transform:uppercase;
  letter-spacing:.8px; padding:.2rem .55rem; border-radius:20px;
}

/* ── Scanning animation ── */
.ap-scanning {
  display:flex; align-items:center; gap:.6rem;
  color:rgba(255,255,255,.6); font-size:.8rem;
}
.ap-scan-bar {
  flex:1; height:3px; border-radius:3px;
  background:rgba(255,255,255,.1); overflow:hidden; max-width:120px;
}
.ap-scan-fill {
  height:100%; border-radius:3px;
  background:linear-gradient(90deg,#6C63FF,#3ECFCF);
  animation:scanFill 2s ease-in-out infinite;
  width:0%;
}
@keyframes scanFill {
  0%  { width:0%;   opacity:1; }
  60% { width:100%; opacity:1; }
  100%{ width:100%; opacity:0; }
}

/* ── Product Engine ── */
.pe-section-label {
  font-size:.72rem; font-weight:800; text-transform:uppercase;
  letter-spacing:1.2px; margin-bottom:.75rem;
}
.pe-card {
  border-radius:14px; padding:.85rem 1rem;
  border:1px solid rgba(0,0,0,.07); background:#fff;
  transition:transform .18s, box-shadow .18s;
}
.pe-card:hover { transform:translateY(-2px); box-shadow:0 6px 22px rgba(0,0,0,.09); }
.pe-rank {
  width:30px; height:30px; border-radius:9px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:.78rem; font-weight:800; color:#fff;
}
.pe-score-bar { height:5px; border-radius:5px; background:#f0f2f8; margin-top:4px; overflow:hidden; }
.pe-score-fill { height:100%; border-radius:5px; }
.pe-tag {
  font-size:.6rem; font-weight:700; padding:.15rem .45rem;
  border-radius:10px; white-space:nowrap;
}
.pe-summary-pill {
  border-radius:30px; padding:.35rem .9rem;
  font-size:.78rem; font-weight:700;
  display:inline-flex; align-items:center; gap:.4rem;
}
.winner-glow { box-shadow:0 0 0 2px rgba(40,199,111,.15); }
.loser-glow  { box-shadow:0 0 0 2px rgba(234,84,85,.1); }

/* ── Mode tabs ── */
.view-tabs { display:flex; gap:.5rem; }
.view-tab {
  padding:.35rem .9rem; border-radius:8px; font-size:.8rem;
  font-weight:600; cursor:pointer; border:1.5px solid #dee2e6;
  color:#6c757d; background:#fff; transition:all .18s;
}
.view-tab.active { background:#6C63FF; color:#fff; border-color:#6C63FF; }

/* ── Ribbon on winning card ── */
.pe-winner-ribbon {
  position:absolute; top:8px; right:-6px;
  background:linear-gradient(135deg,#28c76f,#20a85e);
  color:#fff; font-size:.58rem; font-weight:800;
  padding:.18rem .6rem .18rem .5rem; border-radius:3px 0 0 3px;
  letter-spacing:.6px; text-transform:uppercase;
  box-shadow:-2px 2px 6px rgba(40,199,111,.3);
}
.pe-winner-ribbon::after {
  content:''; position:absolute; bottom:-4px; right:0;
  border-top:4px solid #15703f;
  border-right:6px solid transparent;
}
</style>

<!-- ═══════════════════════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════════════════════════ -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title">Welcome back, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Owner') ?>! 👋</h1>
        <p class="page-subtitle mb-0"><?= date('l, d F Y') ?> · <?= htmlspecialchars($_SESSION['shop_name'] ?? '') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Autopilot toggle -->
        <a href="/shop/index.php?autopilot=<?= $autopilotOn ? '0' : '1' ?>"
           class="autopilot-toggle <?= $autopilotOn ? 'on' : 'off' ?>">
            <?php if ($autopilotOn): ?>
            <span class="ap-dot"></span>
            <i class="bi bi-cpu-fill"></i> Autopilot ON
            <?php else: ?>
            <i class="bi bi-cpu"></i> Autopilot OFF
            <?php endif; ?>
        </a>
        <a href="/shop/pos.php" class="btn btn-primary">
            <i class="bi bi-cart3 me-1"></i>Open POS
        </a>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     AUTOPILOT INSIGHT MODE
══════════════════════════════════════════════════════════════ -->
<?php if ($autopilotOn): ?>
<div class="autopilot-banner mb-4">
    <!-- Header row -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div style="width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);display:flex;align-items:center;justify-content:center;font-size:1.4rem;box-shadow:0 6px 18px rgba(108,99,255,.5);">
                <i class="bi bi-cpu-fill text-white"></i>
            </div>
            <div>
                <div style="color:#fff;font-weight:800;font-size:1rem;letter-spacing:.3px;">Autopilot Insight Mode</div>
                <div class="ap-scanning">
                    <span>Analyzing your business</span>
                    <div class="ap-scan-bar"><div class="ap-scan-fill"></div></div>
                    <span><?= count($insights) ?> insights found</span>
                </div>
            </div>
        </div>
        <!-- Summary chips -->
        <div class="d-flex gap-2 flex-wrap">
            <?php
            $riskCount  = count(array_filter($insights, fn($i) => $i['type']==='risk'));
            $warnCount  = count(array_filter($insights, fn($i) => $i['type']==='warning'));
            $oppCount   = count(array_filter($insights, fn($i) => $i['type']==='opportunity'));
            ?>
            <?php if ($riskCount > 0): ?>
            <span class="pe-summary-pill" style="background:rgba(234,84,85,.2);color:#ea5455;">
                <i class="bi bi-shield-exclamation"></i><?= $riskCount ?> Risk<?= $riskCount>1?'s':'' ?>
            </span>
            <?php endif; ?>
            <?php if ($warnCount > 0): ?>
            <span class="pe-summary-pill" style="background:rgba(255,159,67,.2);color:#ff9f43;">
                <i class="bi bi-exclamation-triangle"></i><?= $warnCount ?> Warning<?= $warnCount>1?'s':'' ?>
            </span>
            <?php endif; ?>
            <?php if ($oppCount > 0): ?>
            <span class="pe-summary-pill" style="background:rgba(40,199,111,.2);color:#28c76f;">
                <i class="bi bi-lightning-charge"></i><?= $oppCount ?> Opportunit<?= $oppCount>1?'ies':'y' ?>
            </span>
            <?php endif; ?>
            <?php if (empty($insights)): ?>
            <span class="pe-summary-pill" style="background:rgba(62,207,207,.15);color:#3ECFCF;">
                <i class="bi bi-check2-circle"></i>Business looks healthy
            </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Insight cards grid -->
    <?php if ($insights): ?>
    <div class="row g-2">
        <?php foreach ($insights as $ins): ?>
        <?php
        $typeMap = [
            'risk'        => ['bg'=>'rgba(234,84,85,.08)',  'badge-bg'=>'rgba(234,84,85,.15)',  'badge-color'=>'#ea5455', 'label'=>'Risk'],
            'warning'     => ['bg'=>'rgba(255,159,67,.08)', 'badge-bg'=>'rgba(255,159,67,.15)', 'badge-color'=>'#ff9f43', 'label'=>'Warning'],
            'opportunity' => ['bg'=>'rgba(40,199,111,.07)', 'badge-bg'=>'rgba(40,199,111,.15)', 'badge-color'=>'#28c76f', 'label'=>'Opportunity'],
            'info'        => ['bg'=>'rgba(108,99,255,.07)', 'badge-bg'=>'rgba(108,99,255,.15)', 'badge-color'=>'#6C63FF', 'label'=>'Info'],
            'action'      => ['bg'=>'rgba(0,207,232,.07)',  'badge-bg'=>'rgba(0,207,232,.15)',  'badge-color'=>'#00cfe8', 'label'=>'Action'],
        ];
        $tm = $typeMap[$ins['type']] ?? $typeMap['info'];
        ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="insight-card" style="background:<?= $tm['bg'] ?>;border-color:<?= $ins['color'] ?>22;">
                <div class="insight-stripe" style="background:<?= $ins['color'] ?>;"></div>
                <div class="d-flex gap-2 align-items-start ps-1">
                    <div class="insight-icon-wrap" style="background:<?= $ins['color'] ?>22;color:<?= $ins['color'] ?>;">
                        <i class="bi bi-<?= htmlspecialchars($ins['icon']) ?>"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="d-flex align-items-center gap-1 mb-1 flex-wrap">
                            <span class="fw-700" style="font-size:.84rem;font-weight:700;color:#1e1e2d;">
                                <?= htmlspecialchars($ins['title']) ?>
                            </span>
                            <span class="insight-type-badge" style="background:<?= $tm['badge-bg'] ?>;color:<?= $tm['badge-color'] ?>;">
                                <?= $tm['label'] ?>
                            </span>
                        </div>
                        <p class="mb-0" style="font-size:.79rem;color:#5a5a72;line-height:1.5;">
                            <?= htmlspecialchars($ins['text']) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:1.5rem 0;color:rgba(255,255,255,.4);">
        <i class="bi bi-check2-all" style="font-size:2rem;display:block;margin-bottom:.5rem;color:#3ECFCF;"></i>
        <span style="font-size:.85rem;">No critical issues detected. Your business looks healthy!</span>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════════
     STATS ROW
══════════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-primary">
            <div class="stat-card-icon"><i class="bi bi-calendar-day"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['today_sales']) ?></div>
            <div class="stat-card-label">Today's Sales</div>
            <div class="stat-card-change"><i class="bi bi-receipt me-1"></i><?= $stats['today_count'] ?> transactions</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-success">
            <div class="stat-card-icon"><i class="bi bi-graph-up"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['today_profit']) ?></div>
            <div class="stat-card-label">Today's Profit</div>
            <div class="stat-card-change"><i class="bi bi-currency-rupee me-1"></i><?= formatCurrency($stats['monthly_profit']) ?> monthly</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-warning">
            <div class="stat-card-icon"><i class="bi bi-calendar-month"></i></div>
            <div class="stat-card-value"><?= formatCurrency($stats['monthly_sales']) ?></div>
            <div class="stat-card-label">Monthly Sales</div>
            <div class="stat-card-change">
                <i class="bi bi-arrow-<?= $growthPct >= 0 ? 'up' : 'down' ?> me-1"></i><?= abs(round($growthPct)) ?>% vs last month
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card stat-<?= $stats['low_stock'] > 0 ? 'danger' : 'info' ?>">
            <div class="stat-card-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-card-value"><?= $stats['total_products'] ?></div>
            <div class="stat-card-label">Total Products</div>
            <div class="stat-card-change">
                <?php if ($stats['low_stock'] > 0): ?>
                <i class="bi bi-exclamation-triangle me-1"></i><?= $stats['low_stock'] ?> low stock!
                <?php else: ?>
                <i class="bi bi-check-circle me-1"></i>All stock OK
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     CHARTS ROW
══════════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <!-- Sales + Profit Chart -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Sales &amp; Profit — Last 7 Days</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body p-3">
                <canvas id="salesChart" height="120"></canvas>
            </div>
        </div>
    </div>
    <!-- Top Products -->
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2 text-warning"></i>Top Products (30d)</span>
                <a href="/shop/products.php" class="btn btn-sm btn-outline-primary">All</a>
            </div>
            <div class="card-body p-3">
                <?php if ($topProducts): ?>
                <?php
                $maxQty = max(array_column($topProducts,'total_qty')) ?: 1;
                $colors = ['#6C63FF,#8B83FF','#28c76f,#48DA89','#ff9f43,#FFBC67','#00cfe8,#1CE7FF','#ea5455,#F08182'];
                ?>
                <?php foreach ($topProducts as $i => $tp): ?>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:28px;height:28px;background:linear-gradient(135deg,<?= $colors[$i] ?>);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:.75rem;font-weight:700;"><?= $i+1 ?></div>
                    <div style="flex:1;min-width:0;">
                        <div class="fw-semibold small" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($tp['name']) ?></div>
                        <div class="progress mt-1" style="height:5px;border-radius:10px;">
                            <div class="progress-bar" style="width:<?= ($tp['total_qty']/$maxQty*100) ?>%;background:linear-gradient(90deg,#6C63FF,#3ECFCF);border-radius:10px;"></div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold small text-success"><?= formatCurrency($tp['total_rev']) ?></div>
                        <div class="text-muted" style="font-size:.72rem;"><?= $tp['total_qty'] ?> sold</div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-bar-chart" style="font-size:2.5rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                    No sales yet<br>
                    <a href="/shop/pos.php" class="btn btn-sm btn-primary mt-2">Start Selling</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     WINNING & LOSING PRODUCTS ENGINE
══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" id="productEngine">
    <!-- Card Header -->
    <div class="card-header" style="background:linear-gradient(135deg,#070f1e,#0d1b35);border-radius:12px 12px 0 0;padding:1rem 1.2rem;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">
                    <i class="bi bi-lightning-charge-fill text-white"></i>
                </div>
                <div>
                    <div style="color:#fff;font-weight:800;font-size:.95rem;">Winning &amp; Losing Products Engine</div>
                    <div style="color:rgba(255,255,255,.4);font-size:.75rem;">AI-scored product performance · last 30 days</div>
                </div>
            </div>
            <!-- Summary pills -->
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="pe-summary-pill" style="background:rgba(40,199,111,.2);color:#28c76f;">
                    <i class="bi bi-trophy-fill"></i><?= $productEngine['summary']['winners'] ?> Winners
                </span>
                <span class="pe-summary-pill" style="background:rgba(234,84,85,.2);color:#ea5455;">
                    <i class="bi bi-arrow-down-circle-fill"></i><?= $productEngine['summary']['losers'] ?> Losing
                </span>
                <span class="pe-summary-pill" style="background:rgba(255,255,255,.1);color:rgba(255,255,255,.5);">
                    <i class="bi bi-dash-circle"></i><?= $productEngine['summary']['neutral'] ?> Neutral
                </span>
                <!-- View tabs -->
                <div class="view-tabs ms-2" id="peTabs">
                    <button class="view-tab active" onclick="peShowTab('winners',this)">🏆 Winners</button>
                    <button class="view-tab" onclick="peShowTab('losers',this)">📉 Losers</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card-body p-3">

        <!-- WINNERS TAB -->
        <div id="pe-winners">
            <?php if ($productEngine['winners']): ?>
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="pe-section-label mb-0" style="color:#28c76f;">
                    <i class="bi bi-trophy-fill me-1"></i>WINNING PRODUCTS
                </div>
                <div style="flex:1;height:1px;background:linear-gradient(90deg,rgba(40,199,111,.3),transparent);"></div>
                <small class="text-muted">Top <?= count($productEngine['winners']) ?> by performance score</small>
            </div>
            <div class="row g-2">
                <?php foreach ($productEngine['winners'] as $i => $p): ?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="pe-card winner-glow" style="position:relative;">
                        <?php if ($i < 3): ?>
                        <div class="pe-winner-ribbon"><?= ['🥇 Best','🥈 2nd','🥉 3rd'][$i] ?></div>
                        <?php endif; ?>
                        <div class="d-flex align-items-start gap-2">
                            <!-- Rank badge -->
                            <div class="pe-rank" style="background:linear-gradient(135deg,<?= ['#28c76f,#20a85e','#6C63FF,#4f47d4','#ff9f43,#e08c37','#00cfe8,#00b4cc','#3ECFCF,#2eb8b8','#ea5455,#c44b4b','#a55eea,#8e44d9','#fd7e14,#e6710f'][$i % 8] ?>);">
                                <?= $i+1 ?>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-700 small mb-1" style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($p['name']) ?>">
                                    <?= htmlspecialchars($p['name']) ?>
                                </div>
                                <!-- Score bar -->
                                <div class="d-flex align-items-center gap-1 mb-1">
                                    <div class="pe-score-bar" style="flex:1;">
                                        <div class="pe-score-fill" style="width:<?= min(100,$p['score']) ?>%;background:linear-gradient(90deg,#28c76f,#3ECFCF);"></div>
                                    </div>
                                    <span style="font-size:.68rem;font-weight:800;color:#28c76f;white-space:nowrap;"><?= $p['score'] ?>/100</span>
                                </div>
                                <!-- Stats row -->
                                <div class="d-flex gap-2 flex-wrap mb-2">
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-bag-check text-success me-1"></i><?= number_format($p['qty_30d']) ?> sold</span>
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-currency-rupee text-primary me-1"></i><?= formatCurrency($p['rev_30d']) ?></span>
                                    <span style="font-size:.7rem;color:<?= $p['margin_pct'] >= 20 ? '#28c76f' : ($p['margin_pct'] >= 10 ? '#ff9f43' : '#ea5455') ?>;">
                                        <i class="bi bi-percent me-1"></i><?= $p['margin_pct'] ?>% margin
                                    </span>
                                </div>
                                <!-- Tags -->
                                <?php if ($p['tags']): ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php foreach (array_slice($p['tags'],0,3) as $tag): ?>
                                    <span class="pe-tag" style="background:<?= $tag['color'] ?>22;color:<?= $tag['color'] ?>;"><?= htmlspecialchars($tag['label']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <!-- Stock pill -->
                            <div class="text-end flex-shrink-0">
                                <span class="badge rounded-pill <?= $p['stock_quantity'] <= 0 ? 'bg-danger' : ($p['stock_quantity'] <= $p['min_stock_alert'] ? 'bg-warning text-dark' : 'bg-success bg-opacity-10 text-success') ?>" style="font-size:.65rem;">
                                    <?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit'] ?: 'pcs') ?>
                                </span>
                                <?php if ($p['category_name']): ?>
                                <div style="font-size:.62rem;color:#adb5bd;margin-top:3px;"><?= htmlspecialchars($p['category_name']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <!-- Action suggestion -->
            <div class="mt-3 p-3 rounded-3 d-flex gap-2 align-items-start" style="background:rgba(40,199,111,.07);border:1px dashed rgba(40,199,111,.3);">
                <i class="bi bi-lightbulb-fill text-success mt-1 flex-shrink-0"></i>
                <div style="font-size:.81rem;color:#2a6944;">
                    <strong>Action:</strong> Keep your winning products always in stock. Consider increasing their retail space, creating bundle deals, or expanding their variants. These drive the most revenue and profit.
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-trophy" style="font-size:3rem;opacity:.2;display:block;margin-bottom:.75rem;"></i>
                <strong>No winning products detected yet</strong><br>
                <small>Make more sales and data will appear here automatically.</small>
            </div>
            <?php endif; ?>
        </div>

        <!-- LOSERS TAB (hidden by default) -->
        <div id="pe-losers" style="display:none;">
            <?php if ($productEngine['losers']): ?>
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="pe-section-label mb-0" style="color:#ea5455;">
                    <i class="bi bi-arrow-down-circle-fill me-1"></i>LOSING PRODUCTS
                </div>
                <div style="flex:1;height:1px;background:linear-gradient(90deg,rgba(234,84,85,.3),transparent);"></div>
                <small class="text-muted"><?= count($productEngine['losers']) ?> items need attention</small>
            </div>
            <div class="row g-2">
                <?php foreach ($productEngine['losers'] as $i => $p): ?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="pe-card loser-glow">
                        <div class="d-flex align-items-start gap-2">
                            <!-- Rank badge -->
                            <div class="pe-rank" style="background:linear-gradient(135deg,#ea5455,#c44b4b);">
                                <i class="bi bi-exclamation" style="font-size:.85rem;"></i>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-700 small mb-1" style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($p['name']) ?>">
                                    <?= htmlspecialchars($p['name']) ?>
                                </div>
                                <!-- Score bar -->
                                <div class="d-flex align-items-center gap-1 mb-1">
                                    <div class="pe-score-bar" style="flex:1;">
                                        <div class="pe-score-fill" style="width:<?= min(100,max(2,$p['score'])) ?>%;background:linear-gradient(90deg,#ea5455,#ff9f43);"></div>
                                    </div>
                                    <span style="font-size:.68rem;font-weight:800;color:#ea5455;white-space:nowrap;"><?= $p['score'] ?>/100</span>
                                </div>
                                <!-- Stats row -->
                                <div class="d-flex gap-2 flex-wrap mb-2">
                                    <span style="font-size:.7rem;color:#5a5a72;">
                                        <i class="bi bi-bag-x text-danger me-1"></i>
                                        <?= $p['qty_30d'] > 0 ? number_format($p['qty_30d']).' sold' : 'No sales (30d)' ?>
                                    </span>
                                    <span style="font-size:.7rem;color:#5a5a72;">
                                        <i class="bi bi-boxes text-muted me-1"></i><?= $p['stock_quantity'] ?> in stock
                                    </span>
                                    <?php if ($p['rev_30d'] > 0): ?>
                                    <span style="font-size:.7rem;color:<?= $p['margin_pct'] < 10 ? '#ea5455' : '#adb5bd' ?>;">
                                        <i class="bi bi-percent me-1"></i><?= $p['margin_pct'] ?>% margin
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <!-- Tags -->
                                <?php if ($p['tags']): ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php foreach (array_slice($p['tags'],0,3) as $tag): ?>
                                    <span class="pe-tag" style="background:<?= $tag['color'] ?>22;color:<?= $tag['color'] ?>;"><?= htmlspecialchars($tag['label']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <!-- Category pill -->
                            <div class="text-end flex-shrink-0">
                                <?php if ($p['category_name']): ?>
                                <span style="font-size:.62rem;color:#adb5bd;"><?= htmlspecialchars($p['category_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <!-- Action suggestion -->
            <div class="mt-3 p-3 rounded-3 d-flex gap-2 align-items-start" style="background:rgba(234,84,85,.05);border:1px dashed rgba(234,84,85,.25);">
                <i class="bi bi-lightbulb-fill text-warning mt-1 flex-shrink-0"></i>
                <div style="font-size:.81rem;color:#7a3535;">
                    <strong>Action:</strong> Consider discount promotions to clear slow-moving stock. Evaluate whether to reduce reorder quantities, raise prices to improve margin, or replace these products with better-performing alternatives.
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-check2-circle" style="font-size:3rem;color:#28c76f;opacity:.4;display:block;margin-bottom:.75rem;"></i>
                <strong>No under-performing products found</strong><br>
                <small>All products with sales data are performing acceptably.</small>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /card-body -->
</div><!-- /product engine card -->

<!-- ═══════════════════════════════════════════════════════════
     BOTTOM ROW — Recent Sales + Low Stock
══════════════════════════════════════════════════════════════ -->
<div class="row g-3">
    <!-- Recent Sales -->
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-2 text-primary"></i>Recent Sales</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Invoice</th><th>Type</th><th>Customer</th><th>Items</th><th>Total</th><th>Time</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($sale['invoice_no']) ?></td>
                            <td>
                                <span class="badge <?= $sale['sale_type']==='retail'?'bg-info':'bg-warning' ?> text-white">
                                    <?= ucfirst($sale['sale_type']) ?>
                                </span>
                            </td>
                            <td><small><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in') ?></small></td>
                            <td><span class="badge bg-light text-dark"><?= $sale['item_count'] ?></span></td>
                            <td class="fw-bold"><?= formatCurrency($sale['grand_total']) ?></td>
                            <td><small class="text-muted"><?= date('h:i A', strtotime($sale['sale_date'])) ?></small></td>
                            <td>
                                <a href="/shop/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-xs btn-outline-primary" style="padding:.2rem .5rem;font-size:.75rem;">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentSales)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No sales yet. <a href="/shop/pos.php">Open POS →</a></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Alert</span>
                <a href="/shop/reorder_alerts.php" class="btn btn-sm btn-outline-warning">Manage</a>
            </div>
            <div class="card-body p-0">
                <?php if ($lowStockProducts): ?>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($lowStockProducts, 0, 6) as $p): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div style="min-width:0;">
                            <div class="fw-semibold small" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($p['name']) ?></div>
                            <small class="text-muted">Min: <?= $p['min_stock_alert'] ?></small>
                        </div>
                        <span class="badge <?= $p['stock_quantity'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill flex-shrink-0 ms-2">
                            <?= $p['stock_quantity'] ?> left
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($lowStockProducts) > 6): ?>
                <div class="text-center py-2">
                    <a href="/shop/reorder_alerts.php" class="btn btn-sm btn-outline-danger">+<?= count($lowStockProducts)-6 ?> more critical</a>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle text-success" style="font-size:2.5rem;display:block;margin-bottom:.5rem;opacity:.6;"></i>
                    <span class="text-success fw-semibold">All products well stocked!</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════════════════════════ -->
<script>
// ── Sales + Profit dual chart ───────────────────────────────
(function(){
    const ctx = document.getElementById('salesChart').getContext('2d');
    const labels = <?= json_encode(array_column($chartData,'date')) ?>;
    const salesData  = <?= json_encode(array_column($chartData,'total')) ?>;
    const profitData = <?= json_encode($profitChart) ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Sales',
                    data: salesData,
                    backgroundColor: 'rgba(108,99,255,0.15)',
                    borderColor: '#6C63FF',
                    borderWidth: 2,
                    borderRadius: 8,
                    order: 2
                },
                {
                    label: 'Profit',
                    data: profitData,
                    type: 'line',
                    borderColor: '#28c76f',
                    backgroundColor: 'rgba(40,199,111,0.12)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#28c76f',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.4,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        label: ctx => ' Rs. ' + ctx.parsed.y.toLocaleString()
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => 'Rs.'+(v>=1000?(v/1000).toFixed(0)+'K':v) },
                    grid: { color: '#f0f0f0' }
                },
                x: { grid: { display: false } }
            }
        }
    });
})();

// ── Product Engine tabs ─────────────────────────────────────
function peShowTab(tab, btn) {
    document.getElementById('pe-winners').style.display = tab === 'winners' ? '' : 'none';
    document.getElementById('pe-losers').style.display  = tab === 'losers'  ? '' : 'none';
    document.querySelectorAll('#peTabs .view-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>

<?php shopFooter(); ?>
