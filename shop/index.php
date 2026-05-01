<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId   = (int)$_SESSION['shop_id'];
$stats    = getShopDashboardStats($shopId);
$chartData= getSalesChartData($shopId);
$lowStockProducts = getLowStockProducts($shopId);
$db       = getDB();

// ── Autopilot toggle ─────────────────────────────────────────
$autopilotOn = getShopSetting($shopId, 'autopilot_mode', '0') === '1';
if (isset($_GET['autopilot'])) {
    $newVal = $_GET['autopilot'] === '1' ? '1' : '0';
    setShopSetting($shopId, 'autopilot_mode', $newVal);
    header('Location: /shop/index.php');
    exit;
}

// ── Data: only load when autopilot ON ────────────────────────
$insights      = $autopilotOn ? getAutopilotInsights($shopId) : [];
$productEngine = $autopilotOn ? getProductEngineData($shopId) : null;
$brandScore    = $autopilotOn ? getBrandScore($shopId)        : null;

// ── Standard dashboard data ──────────────────────────────────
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

// ── 7-day profit chart ───────────────────────────────────────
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

// ── Get all products for AI tester ──────────────────────────
$allProducts = $db->prepare(
    "SELECT p.id, p.name, p.retail_price, p.company_price, p.stock_quantity,
            p.unit, p.description, c.name as category_name,
            COALESCE(SUM(si.quantity),0) as total_sold,
            COALESCE(SUM(si.total_price),0) as total_revenue
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN sale_items si ON si.product_id = p.id
     LEFT JOIN sales s ON s.id = si.sale_id AND s.shop_id = p.shop_id
     WHERE p.shop_id=? AND p.status='active'
     GROUP BY p.id ORDER BY p.name ASC"
);
$allProducts->execute([$shopId]);
$allProducts = $allProducts->fetchAll();

shopHeader('Dashboard', 'dashboard');
?>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- INLINE STYLES                                           -->
<!-- ═══════════════════════════════════════════════════════ -->
<style>
/* ── Autopilot toggle ── */
.autopilot-toggle{display:inline-flex;align-items:center;gap:.5rem;padding:.45rem 1.1rem;border-radius:50px;font-size:.82rem;font-weight:700;cursor:pointer;border:none;transition:all .3s;text-decoration:none;}
.autopilot-toggle.on{background:linear-gradient(135deg,#6C63FF,#3ECFCF);color:#fff;box-shadow:0 4px 18px rgba(108,99,255,.45);}
.autopilot-toggle.off{background:#f0f2f8;color:#6c757d;border:1.5px solid #dee2e6;}
.autopilot-toggle .ap-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.85);animation:apPulse 1.4s ease-in-out infinite;}
.autopilot-toggle.off .ap-dot{background:#adb5bd;animation:none;}
@keyframes apPulse{0%,100%{transform:scale(1);opacity:.7;}50%{transform:scale(1.5);opacity:1;}}

/* ── Autopilot OFF state ── */
.ap-off-hint{background:linear-gradient(135deg,#f8f9ff,#fff);border:2px dashed #dee2e6;border-radius:16px;padding:2.5rem;text-align:center;}

/* ── Autopilot banner ── */
.autopilot-banner{background:linear-gradient(135deg,#070f1e 0%,#0d1b35 50%,#0a1628 100%);border-radius:16px;padding:1.2rem 1.4rem 1rem;margin-bottom:1.2rem;position:relative;overflow:hidden;border:1px solid rgba(108,99,255,.25);}
.autopilot-banner::before{content:'';position:absolute;top:-40px;right:-40px;width:180px;height:180px;border-radius:50%;background:radial-gradient(circle,rgba(108,99,255,.18),transparent 70%);pointer-events:none;}
.autopilot-banner::after{content:'';position:absolute;bottom:-30px;left:30%;width:120px;height:120px;border-radius:50%;background:radial-gradient(circle,rgba(62,207,207,.12),transparent 70%);pointer-events:none;}

/* ── Insight card ── */
.insight-card{border-radius:14px;padding:1rem 1.1rem;border:1px solid rgba(0,0,0,.07);background:#fff;transition:transform .2s,box-shadow .2s;position:relative;overflow:hidden;}
.insight-card:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(0,0,0,.1);}
.insight-card .insight-stripe{position:absolute;left:0;top:0;bottom:0;width:4px;border-radius:4px 0 0 4px;}
.insight-icon-wrap{width:40px;height:40px;border-radius:12px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:1.15rem;}
.insight-type-badge{font-size:.62rem;font-weight:800;text-transform:uppercase;letter-spacing:.8px;padding:.2rem .55rem;border-radius:20px;}
.ap-scanning{display:flex;align-items:center;gap:.6rem;color:rgba(255,255,255,.6);font-size:.8rem;}
.ap-scan-bar{flex:1;height:3px;border-radius:3px;background:rgba(255,255,255,.1);overflow:hidden;max-width:120px;}
.ap-scan-fill{height:100%;border-radius:3px;background:linear-gradient(90deg,#6C63FF,#3ECFCF);animation:scanFill 2s ease-in-out infinite;width:0%;}
@keyframes scanFill{0%{width:0%;opacity:1;}60%{width:100%;opacity:1;}100%{width:100%;opacity:0;}}

/* ── Brand Score ── */
.brand-score-card{background:linear-gradient(135deg,#070f1e,#0d1b35);border-radius:16px;padding:1.3rem 1.5rem;border:1px solid rgba(108,99,255,.2);position:relative;overflow:hidden;}
.brand-score-card::before{content:'';position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;background:radial-gradient(circle,rgba(108,99,255,.12),transparent 70%);pointer-events:none;}
.bs-ring{position:relative;width:100px;height:100px;flex-shrink:0;}
.bs-ring svg{transform:rotate(-90deg);}
.bs-ring-track{fill:none;stroke:rgba(255,255,255,.08);stroke-width:8;}
.bs-ring-fill{fill:none;stroke-width:8;stroke-linecap:round;transition:stroke-dashoffset 1.2s ease;}
.bs-score-num{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1;}
.bs-bar{height:6px;border-radius:6px;background:rgba(255,255,255,.08);overflow:hidden;margin-top:4px;}
.bs-bar-fill{height:100%;border-radius:6px;transition:width 1s ease;}
.bs-metric-row{display:flex;align-items:center;gap:.5rem;padding:.4rem 0;}
.bs-metric-row+.bs-metric-row{border-top:1px solid rgba(255,255,255,.05);}

/* ── Product Engine ── */
.pe-section-label{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:1.2px;margin-bottom:.75rem;}
.pe-card{border-radius:14px;padding:.85rem 1rem;border:1px solid rgba(0,0,0,.07);background:#fff;transition:transform .18s,box-shadow .18s;}
.pe-card:hover{transform:translateY(-2px);box-shadow:0 6px 22px rgba(0,0,0,.09);}
.pe-rank{width:30px;height:30px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:800;color:#fff;}
.pe-score-bar{height:5px;border-radius:5px;background:#f0f2f8;margin-top:4px;overflow:hidden;}
.pe-score-fill{height:100%;border-radius:5px;}
.pe-tag{font-size:.6rem;font-weight:700;padding:.15rem .45rem;border-radius:10px;white-space:nowrap;}
.pe-summary-pill{border-radius:30px;padding:.35rem .9rem;font-size:.78rem;font-weight:700;display:inline-flex;align-items:center;gap:.4rem;}
.winner-glow{box-shadow:0 0 0 2px rgba(40,199,111,.15);}
.loser-glow{box-shadow:0 0 0 2px rgba(234,84,85,.1);}
.view-tabs{display:flex;gap:.5rem;}
.view-tab{padding:.35rem .9rem;border-radius:8px;font-size:.8rem;font-weight:600;cursor:pointer;border:1.5px solid #dee2e6;color:#6c757d;background:#fff;transition:all .18s;}
.view-tab.active{background:#6C63FF;color:#fff;border-color:#6C63FF;}
.pe-winner-ribbon{position:absolute;top:8px;right:-6px;background:linear-gradient(135deg,#28c76f,#20a85e);color:#fff;font-size:.58rem;font-weight:800;padding:.18rem .6rem .18rem .5rem;border-radius:3px 0 0 3px;letter-spacing:.6px;text-transform:uppercase;box-shadow:-2px 2px 6px rgba(40,199,111,.3);}
.pe-winner-ribbon::after{content:'';position:absolute;bottom:-4px;right:0;border-top:4px solid #15703f;border-right:6px solid transparent;}

/* ── AI Product Tester ── */
.ai-tester-card{background:linear-gradient(135deg,#070f1e,#0a1628);border-radius:16px;border:1px solid rgba(62,207,207,.2);overflow:hidden;}
.ai-tester-header{background:linear-gradient(135deg,rgba(62,207,207,.12),rgba(108,99,255,.1));padding:1.1rem 1.3rem;border-bottom:1px solid rgba(255,255,255,.06);}
.ai-product-select{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:10px;color:#fff;padding:.65rem 1rem;width:100%;font-size:.88rem;outline:none;transition:border-color .2s;}
.ai-product-select:focus{border-color:#3ECFCF;}
.ai-product-select option{background:#0d1b35;color:#fff;}
.ai-test-btn{background:linear-gradient(135deg,#3ECFCF,#6C63FF);border:none;border-radius:10px;color:#fff;font-weight:700;padding:.65rem 1.4rem;font-size:.88rem;cursor:pointer;transition:all .3s;display:flex;align-items:center;gap:.5rem;white-space:nowrap;}
.ai-test-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(62,207,207,.4);}
.ai-test-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.ai-result-box{background:rgba(255,255,255,.04);border-radius:12px;padding:1.1rem;border:1px solid rgba(255,255,255,.07);}
.ai-result-section{margin-bottom:1rem;}
.ai-result-section:last-child{margin-bottom:0;}
.ai-result-title{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;margin-bottom:.5rem;}
.ai-chip{display:inline-flex;align-items:center;gap:.3rem;font-size:.75rem;font-weight:600;padding:.22rem .7rem;border-radius:20px;margin:.15rem;}
.ai-meter{height:8px;border-radius:8px;background:rgba(255,255,255,.08);overflow:hidden;}
.ai-meter-fill{height:100%;border-radius:8px;transition:width 1s ease 0.3s;}
.ai-score-circle{width:60px;height:60px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;font-weight:800;flex-shrink:0;border:3px solid;}
.ai-loading-dots span{display:inline-block;width:6px;height:6px;border-radius:50%;background:#3ECFCF;margin:0 2px;animation:aiDot 1.2s ease-in-out infinite;}
.ai-loading-dots span:nth-child(2){animation-delay:.2s;}
.ai-loading-dots span:nth-child(3){animation-delay:.4s;}
@keyframes aiDot{0%,80%,100%{transform:scale(0);opacity:.3;}40%{transform:scale(1);opacity:1;}}
.ai-empty-state{text-align:center;padding:2rem 1rem;color:rgba(255,255,255,.35);}
.ai-tag-good{background:rgba(40,199,111,.15);color:#28c76f;}
.ai-tag-warn{background:rgba(255,159,67,.15);color:#ff9f43;}
.ai-tag-bad{background:rgba(234,84,85,.15);color:#ea5455;}
.ai-tag-info{background:rgba(108,99,255,.15);color:#8B83FF;}
</style>

<!-- ═══════════════════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════════════════════ -->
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

<!-- ═══════════════════════════════════════════════════════
     STAT CARDS (always visible)
══════════════════════════════════════════════════════════ -->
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

<!-- ═══════════════════════════════════════════════════════
     AUTOPILOT OFF STATE
══════════════════════════════════════════════════════════ -->
<?php if (!$autopilotOn): ?>
<div class="ap-off-hint mb-4">
    <div style="width:56px;height:56px;background:#f0f2f8;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.6rem;color:#adb5bd;">
        <i class="bi bi-cpu"></i>
    </div>
    <h5 style="color:#495057;font-weight:800;margin-bottom:.4rem;">Autopilot Mode is OFF</h5>
    <p style="color:#adb5bd;font-size:.88rem;margin-bottom:1.2rem;max-width:400px;margin-left:auto;margin-right:auto;">
        Turn on Autopilot to unlock <strong>Business Insights</strong>, <strong>Brand Score</strong>, <strong>Winning &amp; Losing Products Engine</strong>, and the <strong>AI Product Tester</strong>.
    </p>
    <a href="/shop/index.php?autopilot=1"
       class="autopilot-toggle on" style="text-decoration:none;margin:0 auto;display:inline-flex;">
        <span class="ap-dot"></span>
        <i class="bi bi-cpu-fill"></i> Turn On Autopilot
    </a>
</div>

<?php else: // ══ AUTOPILOT IS ON ══════════════════════════ ?>

<!-- ═══════════════════════════════════════════════════════
     AUTOPILOT INSIGHT BANNER
══════════════════════════════════════════════════════════ -->
<div class="autopilot-banner mb-4">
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
        <div class="d-flex gap-2 flex-wrap">
            <?php
            $riskCount = count(array_filter($insights, fn($i) => $i['type']==='risk'));
            $warnCount = count(array_filter($insights, fn($i) => $i['type']==='warning'));
            $oppCount  = count(array_filter($insights, fn($i) => $i['type']==='opportunity'));
            ?>
            <?php if ($riskCount): ?>
            <span class="pe-summary-pill" style="background:rgba(234,84,85,.2);color:#ea5455;">
                <i class="bi bi-shield-exclamation"></i><?= $riskCount ?> Risk<?= $riskCount>1?'s':'' ?>
            </span>
            <?php endif; ?>
            <?php if ($warnCount): ?>
            <span class="pe-summary-pill" style="background:rgba(255,159,67,.2);color:#ff9f43;">
                <i class="bi bi-exclamation-triangle"></i><?= $warnCount ?> Warning<?= $warnCount>1?'s':'' ?>
            </span>
            <?php endif; ?>
            <?php if ($oppCount): ?>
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

    <?php if ($insights): ?>
    <div class="row g-2">
        <?php foreach ($insights as $ins):
            $typeMap = [
                'risk'        => ['bg'=>'rgba(234,84,85,.08)',  'badge-bg'=>'rgba(234,84,85,.15)',  'badge-color'=>'#ea5455', 'label'=>'Risk'],
                'warning'     => ['bg'=>'rgba(255,159,67,.08)', 'badge-bg'=>'rgba(255,159,67,.15)', 'badge-color'=>'#ff9f43', 'label'=>'Warning'],
                'opportunity' => ['bg'=>'rgba(40,199,111,.07)', 'badge-bg'=>'rgba(40,199,111,.15)', 'badge-color'=>'#28c76f', 'label'=>'Opportunity'],
                'info'        => ['bg'=>'rgba(108,99,255,.07)', 'badge-bg'=>'rgba(108,99,255,.15)', 'badge-color'=>'#6C63FF', 'label'=>'Info'],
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
                            <span style="font-size:.84rem;font-weight:700;color:#1e1e2d;"><?= htmlspecialchars($ins['title']) ?></span>
                            <span class="insight-type-badge" style="background:<?= $tm['badge-bg'] ?>;color:<?= $tm['badge-color'] ?>;"><?= $tm['label'] ?></span>
                        </div>
                        <p class="mb-0" style="font-size:.79rem;color:#5a5a72;line-height:1.5;"><?= htmlspecialchars($ins['text']) ?></p>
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

<!-- ═══════════════════════════════════════════════════════
     BRAND SCORE + CHARTS ROW
══════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">

    <!-- Brand Score Card -->
    <div class="col-12 col-lg-4">
        <?php $bs = $brandScore; $circumference = 2 * M_PI * 44; $offset = $circumference - ($bs['score'] / 100 * $circumference); ?>
        <div class="brand-score-card h-100">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);display:flex;align-items:center;justify-content:center;font-size:.95rem;">
                    <i class="bi bi-stars text-white"></i>
                </div>
                <div>
                    <div style="color:#fff;font-weight:800;font-size:.9rem;">Brand Score</div>
                    <div style="color:rgba(255,255,255,.4);font-size:.72rem;">Overall business health</div>
                </div>
            </div>

            <!-- Score ring + breakdown -->
            <div class="d-flex align-items-center gap-3 mb-3">
                <!-- SVG ring -->
                <div class="bs-ring">
                    <svg width="100" height="100" viewBox="0 0 100 100">
                        <circle class="bs-ring-track" cx="50" cy="50" r="44"/>
                        <circle class="bs-ring-fill" cx="50" cy="50" r="44"
                            stroke="<?= $bs['color'] ?>"
                            stroke-dasharray="<?= round($circumference,2) ?>"
                            stroke-dashoffset="<?= round($offset,2) ?>"
                            id="bsRingFill"/>
                    </svg>
                    <div class="bs-score-num">
                        <span style="font-size:1.6rem;font-weight:900;color:<?= $bs['color'] ?>;line-height:1;" id="bsNum">0</span>
                        <span style="font-size:.65rem;font-weight:700;color:rgba(255,255,255,.4);">/ 100</span>
                    </div>
                </div>
                <!-- Grade + label -->
                <div>
                    <div style="font-size:2.4rem;font-weight:900;color:<?= $bs['color'] ?>;line-height:1;"><?= $bs['grade'] ?></div>
                    <div style="color:rgba(255,255,255,.7);font-size:.82rem;font-weight:700;"><?= $bs['label'] ?></div>
                    <div style="margin-top:.4rem;">
                        <?php
                        $badgeStyle = "font-size:.68rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;";
                        if ($bs['score'] >= 80) echo "<span style='{$badgeStyle}background:rgba(40,199,111,.2);color:#28c76f;'>🚀 Excellent Business</span>";
                        elseif ($bs['score'] >= 65) echo "<span style='{$badgeStyle}background:rgba(62,207,207,.2);color:#3ECFCF;'>💪 Strong Performance</span>";
                        elseif ($bs['score'] >= 50) echo "<span style='{$badgeStyle}background:rgba(108,99,255,.2);color:#8B83FF;'>✅ Good Progress</span>";
                        elseif ($bs['score'] >= 35) echo "<span style='{$badgeStyle}background:rgba(255,159,67,.2);color:#ff9f43;'>⚠️ Needs Attention</span>";
                        else                        echo "<span style='{$badgeStyle}background:rgba(234,84,85,.2);color:#ea5455;'>🔴 Critical Issues</span>";
                        ?>
                    </div>
                </div>
            </div>

            <!-- 5 metrics -->
            <div>
                <?php foreach ($bs['breakdown'] as $m): ?>
                <div class="bs-metric-row">
                    <div style="width:24px;height:24px;border-radius:7px;background:<?= $m['color'] ?>22;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-<?= $m['icon'] ?>" style="font-size:.7rem;color:<?= $m['color'] ?>;"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="color:rgba(255,255,255,.6);font-size:.72rem;font-weight:600;"><?= $m['label'] ?></div>
                        <div class="bs-bar">
                            <div class="bs-bar-fill" style="width:<?= $m['score'] ?>%;background:<?= $m['color'] ?>;"></div>
                        </div>
                    </div>
                    <div style="color:<?= $m['color'] ?>;font-size:.75rem;font-weight:800;flex-shrink:0;width:32px;text-align:right;"><?= $m['score'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Quick meta -->
            <div class="d-flex flex-wrap gap-2 mt-3 pt-2" style="border-top:1px solid rgba(255,255,255,.06);">
                <span style="font-size:.7rem;color:rgba(255,255,255,.35);"><i class="bi bi-percent me-1"></i><?= $bs['meta']['margin_pct'] ?>% margin</span>
                <span style="font-size:.7rem;color:rgba(255,255,255,.35);"><i class="bi bi-calendar-check me-1"></i><?= $bs['meta']['days_with_sales'] ?>/7 active days</span>
                <?php if ($bs['meta']['out_of_stock'] > 0): ?>
                <span style="font-size:.7rem;color:#ea5455;"><i class="bi bi-x-circle me-1"></i><?= $bs['meta']['out_of_stock'] ?> out-of-stock</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sales + Profit Chart -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Sales &amp; Profit — Last 7 Days</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body p-3">
                <canvas id="salesChart" height="140"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     WINNING & LOSING PRODUCTS ENGINE
══════════════════════════════════════════════════════════ -->
<div class="card mb-4" id="productEngine">
    <div class="card-header" style="background:linear-gradient(135deg,#070f1e,#0d1b35);border-radius:12px 12px 0 0;padding:1rem 1.2rem;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">
                    <i class="bi bi-lightning-charge-fill text-white"></i>
                </div>
                <div>
                    <div style="color:#fff;font-weight:800;font-size:.95rem;">Winning &amp; Losing Products Engine</div>
                    <div style="color:rgba(255,255,255,.4);font-size:.75rem;">AI-scored performance · last 30 days</div>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="pe-summary-pill" style="background:rgba(40,199,111,.2);color:#28c76f;">
                    <i class="bi bi-trophy-fill"></i><?= $productEngine['summary']['winners'] ?> Winners
                </span>
                <span class="pe-summary-pill" style="background:rgba(234,84,85,.2);color:#ea5455;">
                    <i class="bi bi-arrow-down-circle-fill"></i><?= $productEngine['summary']['losers'] ?> Losing
                </span>
                <span class="pe-summary-pill" style="background:rgba(255,255,255,.08);color:rgba(255,255,255,.4);">
                    <i class="bi bi-dash-circle"></i><?= $productEngine['summary']['neutral'] ?> Neutral
                </span>
                <div class="view-tabs ms-2" id="peTabs">
                    <button class="view-tab active" onclick="peShowTab('winners',this)">🏆 Winners</button>
                    <button class="view-tab" onclick="peShowTab('losers',this)">📉 Losers</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card-body p-3">
        <!-- WINNERS -->
        <div id="pe-winners">
            <?php if ($productEngine['winners']): ?>
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="pe-section-label mb-0" style="color:#28c76f;"><i class="bi bi-trophy-fill me-1"></i>WINNING PRODUCTS</div>
                <div style="flex:1;height:1px;background:linear-gradient(90deg,rgba(40,199,111,.3),transparent);"></div>
                <small class="text-muted">Top <?= count($productEngine['winners']) ?> by performance score</small>
            </div>
            <div class="row g-2">
                <?php $colors=['#28c76f,#20a85e','#6C63FF,#4f47d4','#ff9f43,#e08c37','#00cfe8,#00b4cc','#3ECFCF,#2eb8b8','#ea5455,#c44b4b','#a55eea,#8e44d9','#fd7e14,#e6710f']; ?>
                <?php foreach ($productEngine['winners'] as $i => $p): ?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="pe-card winner-glow" style="position:relative;">
                        <?php if ($i < 3): ?><div class="pe-winner-ribbon"><?= ['🥇 Best','🥈 2nd','🥉 3rd'][$i] ?></div><?php endif; ?>
                        <div class="d-flex align-items-start gap-2">
                            <div class="pe-rank" style="background:linear-gradient(135deg,<?= $colors[$i%8] ?>);"><?= $i+1 ?></div>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-700 small mb-1" style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="d-flex align-items-center gap-1 mb-1">
                                    <div class="pe-score-bar" style="flex:1;">
                                        <div class="pe-score-fill" style="width:<?= min(100,$p['score']) ?>%;background:linear-gradient(90deg,#28c76f,#3ECFCF);"></div>
                                    </div>
                                    <span style="font-size:.68rem;font-weight:800;color:#28c76f;white-space:nowrap;"><?= $p['score'] ?>/100</span>
                                </div>
                                <div class="d-flex gap-2 flex-wrap mb-2">
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-bag-check text-success me-1"></i><?= number_format($p['qty_30d']) ?> sold</span>
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-currency-rupee text-primary me-1"></i><?= formatCurrency($p['rev_30d']) ?></span>
                                    <span style="font-size:.7rem;color:<?= $p['margin_pct'] >= 20 ? '#28c76f' : ($p['margin_pct'] >= 10 ? '#ff9f43' : '#ea5455') ?>;">
                                        <i class="bi bi-percent me-1"></i><?= $p['margin_pct'] ?>% margin
                                    </span>
                                </div>
                                <?php if ($p['tags']): ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php foreach (array_slice($p['tags'],0,3) as $tag): ?>
                                    <span class="pe-tag" style="background:<?= $tag['color'] ?>22;color:<?= $tag['color'] ?>;"><?= htmlspecialchars($tag['label']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <span class="badge rounded-pill <?= $p['stock_quantity']<=0?'bg-danger':($p['stock_quantity']<=$p['min_stock_alert']?'bg-warning text-dark':'bg-success bg-opacity-10 text-success') ?>" style="font-size:.65rem;">
                                    <?= $p['stock_quantity'] ?> <?= htmlspecialchars($p['unit']?:'pcs') ?>
                                </span>
                                <?php if ($p['category_name']): ?><div style="font-size:.62rem;color:#adb5bd;margin-top:3px;"><?= htmlspecialchars($p['category_name']) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 p-3 rounded-3 d-flex gap-2 align-items-start" style="background:rgba(40,199,111,.07);border:1px dashed rgba(40,199,111,.3);">
                <i class="bi bi-lightbulb-fill text-success mt-1 flex-shrink-0"></i>
                <div style="font-size:.81rem;color:#2a6944;"><strong>Action:</strong> Keep winning products always in stock. Consider bundle deals and expanded variants — these drive the most revenue and profit.</div>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-trophy" style="font-size:3rem;opacity:.2;display:block;margin-bottom:.75rem;"></i>
                <strong>No winning products yet</strong><br><small>Make more sales and data will appear automatically.</small>
            </div>
            <?php endif; ?>
        </div>

        <!-- LOSERS (hidden) -->
        <div id="pe-losers" style="display:none;">
            <?php if ($productEngine['losers']): ?>
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="pe-section-label mb-0" style="color:#ea5455;"><i class="bi bi-arrow-down-circle-fill me-1"></i>LOSING PRODUCTS</div>
                <div style="flex:1;height:1px;background:linear-gradient(90deg,rgba(234,84,85,.3),transparent);"></div>
                <small class="text-muted"><?= count($productEngine['losers']) ?> items need attention</small>
            </div>
            <div class="row g-2">
                <?php foreach ($productEngine['losers'] as $i => $p): ?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="pe-card loser-glow">
                        <div class="d-flex align-items-start gap-2">
                            <div class="pe-rank" style="background:linear-gradient(135deg,#ea5455,#c44b4b);">
                                <i class="bi bi-exclamation" style="font-size:.85rem;"></i>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-700 small mb-1" style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="d-flex align-items-center gap-1 mb-1">
                                    <div class="pe-score-bar" style="flex:1;">
                                        <div class="pe-score-fill" style="width:<?= min(100,max(2,$p['score'])) ?>%;background:linear-gradient(90deg,#ea5455,#ff9f43);"></div>
                                    </div>
                                    <span style="font-size:.68rem;font-weight:800;color:#ea5455;white-space:nowrap;"><?= $p['score'] ?>/100</span>
                                </div>
                                <div class="d-flex gap-2 flex-wrap mb-2">
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-bag-x text-danger me-1"></i><?= $p['qty_30d']>0 ? number_format($p['qty_30d']).' sold' : 'No sales (30d)' ?></span>
                                    <span style="font-size:.7rem;color:#5a5a72;"><i class="bi bi-boxes text-muted me-1"></i><?= $p['stock_quantity'] ?> in stock</span>
                                    <?php if ($p['rev_30d'] > 0): ?>
                                    <span style="font-size:.7rem;color:<?= $p['margin_pct']<10?'#ea5455':'#adb5bd' ?>;"><i class="bi bi-percent me-1"></i><?= $p['margin_pct'] ?>% margin</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($p['tags']): ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php foreach (array_slice($p['tags'],0,3) as $tag): ?>
                                    <span class="pe-tag" style="background:<?= $tag['color'] ?>22;color:<?= $tag['color'] ?>;"><?= htmlspecialchars($tag['label']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <?php if ($p['category_name']): ?><span style="font-size:.62rem;color:#adb5bd;"><?= htmlspecialchars($p['category_name']) ?></span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 p-3 rounded-3 d-flex gap-2 align-items-start" style="background:rgba(234,84,85,.05);border:1px dashed rgba(234,84,85,.25);">
                <i class="bi bi-lightbulb-fill text-warning mt-1 flex-shrink-0"></i>
                <div style="font-size:.81rem;color:#7a3535;"><strong>Action:</strong> Run discount promotions to clear slow stock. Evaluate reducing reorder quantities, raising prices, or replacing with better-performing alternatives.</div>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-check2-circle" style="font-size:3rem;color:#28c76f;opacity:.4;display:block;margin-bottom:.75rem;"></i>
                <strong>No under-performing products</strong><br><small>All products with sales data are performing acceptably.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     AI PRODUCT TESTER
══════════════════════════════════════════════════════════ -->
<div class="ai-tester-card mb-4">
    <!-- Header -->
    <div class="ai-tester-header">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div style="width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#3ECFCF,#6C63FF);display:flex;align-items:center;justify-content:center;font-size:1.2rem;box-shadow:0 5px 16px rgba(62,207,207,.35);">
                    <i class="bi bi-robot text-white"></i>
                </div>
                <div>
                    <div style="color:#fff;font-weight:800;font-size:.95rem;">AI Product Tester</div>
                    <div style="color:rgba(255,255,255,.4);font-size:.75rem;">Select any product · get instant AI analysis &amp; business advice</div>
                </div>
            </div>
            <span style="background:rgba(62,207,207,.15);color:#3ECFCF;font-size:.7rem;font-weight:700;padding:.3rem .8rem;border-radius:20px;border:1px solid rgba(62,207,207,.2);">
                <i class="bi bi-stars me-1"></i>AI Powered
            </span>
        </div>
    </div>

    <!-- Body -->
    <div class="p-3 p-lg-4">
        <!-- Selector row -->
        <div class="d-flex gap-2 flex-wrap mb-3">
            <div style="flex:1;min-width:200px;">
                <select class="ai-product-select" id="aiProductSelect" onchange="resetAiResult()">
                    <option value="">— Select a product to test —</option>
                    <?php foreach ($allProducts as $p): ?>
                    <option value="<?= $p['id'] ?>"
                        data-name="<?= htmlspecialchars($p['name'],ENT_QUOTES) ?>"
                        data-price="<?= $p['retail_price'] ?>"
                        data-cost="<?= $p['company_price'] ?>"
                        data-stock="<?= $p['stock_quantity'] ?>"
                        data-unit="<?= htmlspecialchars($p['unit']?:'pcs',ENT_QUOTES) ?>"
                        data-sold="<?= $p['total_sold'] ?>"
                        data-revenue="<?= $p['total_revenue'] ?>"
                        data-category="<?= htmlspecialchars($p['category_name']?:'Uncategorized',ENT_QUOTES) ?>"
                        data-desc="<?= htmlspecialchars($p['description']?:'',ENT_QUOTES) ?>">
                        <?= htmlspecialchars($p['name']) ?>
                        (Rs.<?= number_format($p['retail_price'],0) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="ai-test-btn" id="aiTestBtn" onclick="runAiTest()" disabled>
                <i class="bi bi-play-fill"></i> Run AI Test
            </button>
        </div>

        <!-- Result area -->
        <div id="aiResultArea">
            <div class="ai-empty-state">
                <i class="bi bi-robot" style="font-size:2.8rem;display:block;margin-bottom:.75rem;"></i>
                <p style="font-size:.85rem;margin:0;">Select a product above and click <strong style="color:#3ECFCF;">Run AI Test</strong> to get instant analysis</p>
            </div>
        </div>
    </div>
</div>

<?php endif; // end autopilot ON ?>

<!-- ═══════════════════════════════════════════════════════
     BOTTOM ROW — Charts + Recent Sales + Low Stock
══════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <?php if (!$autopilotOn): ?>
    <!-- Chart only visible when autopilot off (above chart row is hidden) -->
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Sales &amp; Profit — Last 7 Days</span>
                <a href="/shop/sales.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body p-3">
                <canvas id="salesChart" height="140"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2 text-warning"></i>Top Products (30d)</span>
                <a href="/shop/products.php" class="btn btn-sm btn-outline-primary">All</a>
            </div>
            <div class="card-body p-3">
                <?php if ($topProducts): $maxQty = max(array_column($topProducts,'total_qty')) ?: 1; $clrs=['#6C63FF,#8B83FF','#28c76f,#48DA89','#ff9f43,#FFBC67','#00cfe8,#1CE7FF','#ea5455,#F08182']; ?>
                <?php foreach ($topProducts as $i => $tp): ?>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:28px;height:28px;background:linear-gradient(135deg,<?= $clrs[$i] ?>);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:.75rem;font-weight:700;"><?= $i+1 ?></div>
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
                    No sales yet<br><a href="/shop/pos.php" class="btn btn-sm btn-primary mt-2">Start Selling</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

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
                    <thead><tr><th>Invoice</th><th>Type</th><th>Customer</th><th>Items</th><th>Total</th><th>Time</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($sale['invoice_no']) ?></td>
                            <td><span class="badge <?= $sale['sale_type']==='retail'?'bg-info':'bg-warning' ?> text-white"><?= ucfirst($sale['sale_type']) ?></span></td>
                            <td><small><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in') ?></small></td>
                            <td><span class="badge bg-light text-dark"><?= $sale['item_count'] ?></span></td>
                            <td class="fw-bold"><?= formatCurrency($sale['grand_total']) ?></td>
                            <td><small class="text-muted"><?= date('h:i A', strtotime($sale['sale_date'])) ?></small></td>
                            <td><a href="/shop/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-xs btn-outline-primary" style="padding:.2rem .5rem;font-size:.75rem;"><i class="bi bi-printer"></i></a></td>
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
                    <?php foreach (array_slice($lowStockProducts,0,6) as $p): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <div style="min-width:0;">
                            <div class="fw-semibold small" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($p['name']) ?></div>
                            <small class="text-muted">Min: <?= $p['min_stock_alert'] ?></small>
                        </div>
                        <span class="badge <?= $p['stock_quantity']<=0?'bg-danger':'bg-warning text-dark' ?> rounded-pill flex-shrink-0 ms-2"><?= $p['stock_quantity'] ?> left</span>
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

<!-- ═══════════════════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════════════════════ -->
<script>
// ── Chart.js ─────────────────────────────────────────────
(function(){
    const el = document.getElementById('salesChart');
    if (!el) return;
    const ctx = el.getContext('2d');
    const labels     = <?= json_encode(array_column($chartData,'date')) ?>;
    const salesData  = <?= json_encode(array_column($chartData,'total')) ?>;
    const profitData = <?= json_encode($profitChart) ?>;
    new Chart(ctx, {
        type:'bar',
        data:{
            labels,
            datasets:[
                {label:'Sales',data:salesData,backgroundColor:'rgba(108,99,255,0.15)',borderColor:'#6C63FF',borderWidth:2,borderRadius:8,order:2},
                {label:'Profit',data:profitData,type:'line',borderColor:'#28c76f',backgroundColor:'rgba(40,199,111,0.12)',borderWidth:2.5,pointBackgroundColor:'#28c76f',pointRadius:4,pointHoverRadius:6,fill:true,tension:.4,order:1}
            ]
        },
        options:{
            responsive:true,
            interaction:{mode:'index',intersect:false},
            plugins:{
                legend:{display:true,position:'top',labels:{usePointStyle:true,boxWidth:8,font:{size:11}}},
                tooltip:{callbacks:{label:c=>' Rs. '+c.parsed.y.toLocaleString()}}
            },
            scales:{
                y:{beginAtZero:true,ticks:{callback:v=>'Rs.'+(v>=1000?(v/1000).toFixed(0)+'K':v)},grid:{color:'#f0f0f0'}},
                x:{grid:{display:false}}
            }
        }
    });
})();

// ── Brand Score ring animation ────────────────────────────
(function(){
    const numEl = document.getElementById('bsNum');
    if (!numEl) return;
    const target = <?= $autopilotOn ? $brandScore['score'] : 0 ?>;
    let cur = 0;
    const step = () => { if (cur < target) { cur = Math.min(cur+2, target); numEl.textContent = cur; requestAnimationFrame(step); }};
    setTimeout(step, 400);
})();

// ── Product Engine tabs ───────────────────────────────────
function peShowTab(tab, btn) {
    document.getElementById('pe-winners').style.display = tab==='winners' ? '' : 'none';
    document.getElementById('pe-losers').style.display  = tab==='losers'  ? '' : 'none';
    document.querySelectorAll('#peTabs .view-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// ── AI Product Tester ─────────────────────────────────────
const aiSelect  = document.getElementById('aiProductSelect');
const aiTestBtn = document.getElementById('aiTestBtn');
const aiResult  = document.getElementById('aiResultArea');

if (aiSelect) {
    aiSelect.addEventListener('change', () => {
        aiTestBtn.disabled = !aiSelect.value;
        resetAiResult();
    });
}

function resetAiResult() {
    if (!aiResult) return;
    aiResult.innerHTML = `
        <div class="ai-empty-state">
            <i class="bi bi-robot" style="font-size:2.8rem;display:block;margin-bottom:.75rem;"></i>
            <p style="font-size:.85rem;margin:0;">Select a product above and click <strong style="color:#3ECFCF;">Run AI Test</strong> to get instant analysis</p>
        </div>`;
}

function runAiTest() {
    const opt = aiSelect.options[aiSelect.selectedIndex];
    if (!opt.value) return;

    // Extract data
    const name     = opt.dataset.name;
    const price    = parseFloat(opt.dataset.price) || 0;
    const cost     = parseFloat(opt.dataset.cost)  || 0;
    const stock    = parseInt(opt.dataset.stock)   || 0;
    const unit     = opt.dataset.unit  || 'pcs';
    const sold     = parseInt(opt.dataset.sold)    || 0;
    const revenue  = parseFloat(opt.dataset.revenue) || 0;
    const category = opt.dataset.category || 'General';
    const desc     = opt.dataset.desc || '';

    const margin     = price > 0 ? ((price-cost)/price*100) : 0;
    const avgDailySales = sold / 30;

    // Show loading
    aiTestBtn.disabled = true;
    aiResult.innerHTML = `
        <div style="text-align:center;padding:2rem 1rem;color:rgba(255,255,255,.5);">
            <div class="ai-loading-dots" style="margin-bottom:.75rem;">
                <span></span><span></span><span></span>
            </div>
            <p style="font-size:.85rem;margin:0;">AI is analyzing <strong style="color:#3ECFCF;">${name}</strong>...</p>
        </div>`;

    // Simulate AI processing delay then render result
    setTimeout(() => buildAiReport(name,price,cost,margin,stock,unit,sold,revenue,category,desc,avgDailySales), 1400);
}

function buildAiReport(name,price,cost,margin,stock,unit,sold,revenue,category,desc,avgDaily) {
    // ── Scores ──
    const marginScore  = Math.min(100, Math.round(margin / 40 * 100));
    const demandScore  = sold > 0 ? Math.min(100, Math.round(avgDaily / 2 * 100)) : 5;
    const stockScore   = stock > 20 ? 100 : stock > 5 ? 60 : stock > 0 ? 30 : 0;
    const revenueScore = revenue > 5000 ? 100 : revenue > 1000 ? 70 : revenue > 200 ? 40 : 10;
    const overallScore = Math.round(marginScore*.3 + demandScore*.35 + stockScore*.15 + revenueScore*.2);

    const grade = overallScore >= 80 ? ['A+','#28c76f','Excellent Product'] :
                  overallScore >= 65 ? ['A', '#3ECFCF','Strong Performer']  :
                  overallScore >= 50 ? ['B', '#6C63FF','Good Product']      :
                  overallScore >= 35 ? ['C', '#ff9f43','Average']           :
                                       ['D', '#ea5455','Needs Improvement'];

    // ── Insights ──
    const insights = [];

    // Margin
    if (margin <= 0)       insights.push({icon:'emoji-frown',color:'#ea5455',cat:'bad',  txt:`❌ Selling at LOSS! Cost Rs.${cost.toFixed(0)} > Price Rs.${price.toFixed(0)}. Raise price immediately.`});
    else if (margin < 10)  insights.push({icon:'exclamation-triangle',color:'#ea5455',cat:'bad',  txt:`⚠️ Very low margin (${margin.toFixed(1)}%). Target minimum 20-25% for profitability.`});
    else if (margin < 20)  insights.push({icon:'dash-circle',color:'#ff9f43',cat:'warn', txt:`Margin ${margin.toFixed(1)}% is below ideal. Small price increase of Rs.${Math.round(price*0.1)} could significantly boost profit.`});
    else if (margin >= 35) insights.push({icon:'graph-up-arrow',color:'#28c76f',cat:'good', txt:`💰 Excellent margin of ${margin.toFixed(1)}%! This product generates strong profit per unit.`});
    else                   insights.push({icon:'check-circle',color:'#3ECFCF',cat:'good', txt:`Healthy margin of ${margin.toFixed(1)}%. Maintain current pricing strategy.`});

    // Demand
    if (sold === 0)        insights.push({icon:'bag-x',color:'#ea5455',cat:'bad',  txt:`🚨 Zero sales recorded. Product may not match customer demand. Consider promotion or price reduction.`});
    else if (avgDaily < 0.3) insights.push({icon:'clock-history',color:'#ff9f43',cat:'warn', txt:`Slow movement: ~${sold} units sold in 30 days. Consider a 10-15% discount to boost demand.`});
    else if (avgDaily >= 1) insights.push({icon:'lightning-charge',color:'#28c76f',cat:'good', txt:`🔥 High demand! Selling ~${avgDaily.toFixed(1)} units/day. Keep stock level at least ${Math.ceil(avgDaily*14)} units (2-week buffer).`});
    else                   insights.push({icon:'arrow-right-circle',color:'#3ECFCF',cat:'info', txt:`Moderate demand: ~${avgDaily.toFixed(1)} units/day. Stable product with consistent movement.`});

    // Stock
    if (stock <= 0)        insights.push({icon:'x-circle-fill',color:'#ea5455',cat:'bad',  txt:`🔴 OUT OF STOCK! You are losing potential sales right now. Reorder immediately.`});
    else if (stock <= 5)   insights.push({icon:'exclamation-octagon',color:'#ff9f43',cat:'warn', txt:`⚠️ Critical stock: only ${stock} ${unit} left.${avgDaily > 0 ? ` At current rate, will run out in ~${Math.ceil(stock/avgDaily)} days.` : ''} Reorder soon.`});
    else if (stock > 50 && sold === 0) insights.push({icon:'archive',color:'#ff9f43',cat:'warn', txt:`📦 High dead stock: ${stock} ${unit} with no recent sales. Consider bundle deals or promotions to clear inventory.`});

    // Revenue potential
    const potentialRev = price * 30 * Math.max(avgDaily, 0.5);
    if (sold > 0 && revenue < potentialRev * 0.3) insights.push({icon:'bar-chart-line',color:'#6C63FF',cat:'info', txt:`📊 Revenue potential untapped. With better promotion, this product could generate Rs.${Math.round(potentialRev).toLocaleString()} / month.`});

    // Pricing suggestion
    const suggestedPrice = cost > 0 ? Math.ceil(cost / 0.75 / 10) * 10 : 0;
    if (cost > 0 && margin < 20 && suggestedPrice > price) {
        insights.push({icon:'tag',color:'#3ECFCF',cat:'info', txt:`💡 Suggested price for 25% margin: Rs.${suggestedPrice.toLocaleString()}. Current: Rs.${price.toLocaleString()}.`});
    }

    // ── Build HTML ──
    const scoreColor  = grade[1];
    const scoreLabel  = grade[2];
    const meters = [
        {label:'Margin Score',  val:marginScore,  color:'#28c76f'},
        {label:'Demand Score',  val:demandScore,  color:'#6C63FF'},
        {label:'Stock Health',  val:stockScore,   color:'#3ECFCF'},
        {label:'Revenue Score', val:revenueScore, color:'#ff9f43'},
    ];

    const insightHtml = insights.map(ins => `
        <div class="d-flex align-items-start gap-2 mb-2">
            <i class="bi bi-${ins.icon} flex-shrink-0 mt-1" style="color:${ins.color};"></i>
            <span style="font-size:.8rem;color:rgba(255,255,255,.75);line-height:1.5;">${ins.txt}</span>
        </div>`).join('');

    const metersHtml = meters.map(m => `
        <div class="d-flex align-items-center gap-2 mb-2">
            <span style="font-size:.72rem;color:rgba(255,255,255,.5);min-width:100px;">${m.label}</span>
            <div class="ai-meter" style="flex:1;"><div class="ai-meter-fill" style="width:${m.val}%;background:${m.color};"></div></div>
            <span style="font-size:.72rem;font-weight:800;color:${m.color};min-width:32px;text-align:right;">${m.val}</span>
        </div>`).join('');

    const recommendation =
        overallScore >= 65 ? `<span style="color:#28c76f;">✅ <strong>Keep &amp; Promote</strong> — This is a good product. Maintain stock and consider increasing visibility.</span>` :
        overallScore >= 50 ? `<span style="color:#3ECFCF;">🔄 <strong>Optimize</strong> — Adjust pricing or promotion strategy to improve performance.</span>` :
        overallScore >= 35 ? `<span style="color:#ff9f43;">⚠️ <strong>Watch Closely</strong> — Product needs attention. Set a 30-day improvement target.</span>` :
                             `<span style="color:#ea5455;">🚨 <strong>Review or Drop</strong> — Poor performance detected. Consider discontinuing or major strategy change.</span>`;

    aiResult.innerHTML = `
        <div class="ai-result-box">
            <!-- Header -->
            <div class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid rgba(255,255,255,.07);">
                <div class="ai-score-circle" style="border-color:${scoreColor};background:${scoreColor}18;color:${scoreColor};">
                    <span style="font-size:1.3rem;line-height:1;">${overallScore}</span>
                    <span style="font-size:.6rem;opacity:.7;">/100</span>
                </div>
                <div style="flex:1;">
                    <div style="color:#fff;font-weight:800;font-size:.95rem;margin-bottom:.2rem;">${name}</div>
                    <div style="color:rgba(255,255,255,.45);font-size:.75rem;margin-bottom:.5rem;">${category} · Rs.${price.toLocaleString()} · Stock: ${stock} ${unit}</div>
                    <div style="display:flex;flex-wrap:wrap;gap:.3rem;">
                        <span class="ai-chip" style="background:${scoreColor}20;color:${scoreColor};border:1px solid ${scoreColor}33;">
                            ${grade[0]} — ${scoreLabel}
                        </span>
                        <span class="ai-chip ai-tag-${margin>=20?'good':margin>=10?'warn':'bad'}">
                            ${margin.toFixed(1)}% Margin
                        </span>
                        <span class="ai-chip ai-tag-${sold>5?'good':sold>0?'warn':'bad'}">
                            ${sold} Sold (30d)
                        </span>
                        <span class="ai-chip ai-tag-${stock>10?'good':stock>0?'warn':'bad'}">
                            ${stock} In Stock
                        </span>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Scores -->
                <div class="col-12 col-md-6">
                    <div class="ai-result-section">
                        <div class="ai-result-title" style="color:rgba(255,255,255,.4);">
                            <i class="bi bi-speedometer2 me-1"></i>Performance Scores
                        </div>
                        ${metersHtml}
                    </div>
                </div>
                <!-- Insights -->
                <div class="col-12 col-md-6">
                    <div class="ai-result-section">
                        <div class="ai-result-title" style="color:rgba(255,255,255,.4);">
                            <i class="bi bi-lightbulb me-1"></i>AI Insights
                        </div>
                        ${insightHtml}
                    </div>
                </div>
            </div>

            <!-- Recommendation -->
            <div class="mt-3 p-3 rounded-3 d-flex gap-2 align-items-start" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);">
                <i class="bi bi-robot flex-shrink-0 mt-1" style="color:#3ECFCF;"></i>
                <div style="font-size:.82rem;line-height:1.6;">${recommendation}</div>
            </div>

            <!-- Re-test button -->
            <div class="text-end mt-3">
                <button class="ai-test-btn" onclick="runAiTest()" style="font-size:.78rem;padding:.45rem 1rem;">
                    <i class="bi bi-arrow-clockwise"></i> Re-analyze
                </button>
            </div>
        </div>`;

    aiTestBtn.disabled = false;
}
</script>

<?php shopFooter(); ?>
