<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$db     = getDB();
$today  = date('Y-m-d');

// ── Quick stats for header cards ─────────────────────────────
$s30 = $db->prepare("SELECT COALESCE(SUM(grand_total),0) rev30, COALESCE(COUNT(*),0) txn30 FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)");
$s30->execute([$shopId,$today]);
$stats = $s30->fetch();

$p30 = $db->prepare("SELECT COALESCE(SUM(si.profit),0) prof30 FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)");
$p30->execute([$shopId,$today]);
$stats['prof30'] = (float)$p30->fetch()['prof30'];
$stats['margin30'] = $stats['rev30']>0 ? round($stats['prof30']/$stats['rev30']*100,1) : 0;

$totProd = $db->prepare("SELECT COUNT(*) cnt FROM products WHERE shop_id=? AND status='active'");
$totProd->execute([$shopId]);
$totalProducts = (int)$totProd->fetch()['cnt'];

$lowStock = count(getLowStockProducts($shopId));

// ── Preset questions ─────────────────────────────────────────
$presets = [
    ['icon'=>'trophy-fill',         'color'=>'#f59e0b', 'label'=>'Best performing products?',       'q'=>'Which products are performing best right now and why? Give me specific data and analysis.'],
    ['icon'=>'graph-down-arrow',    'color'=>'#ea5455', 'label'=>'Products causing losses?',         'q'=>'Which products are generating losses or have very low margins? What should I do about them?'],
    ['icon'=>'box-seam',            'color'=>'#ff9f43', 'label'=>'What should I restock?',           'q'=>'Based on sales velocity and current stock levels, which products should I restock urgently next week?'],
    ['icon'=>'graph-up-arrow',      'color'=>'#28c76f', 'label'=>'Which category is growing?',       'q'=>'Which product category is showing the strongest growth trend? Back it up with the sales numbers.'],
    ['icon'=>'wallet2',             'color'=>'#6C63FF', 'label'=>'Why are profits decreasing?',      'q'=>'Analyze my profit margins and tell me why profits might be lower than expected. What is eating into my profits?'],
    ['icon'=>'rocket-takeoff-fill', 'color'=>'#3ECFCF', 'label'=>'How to increase revenue?',        'q'=>'Based on my current sales data, what are the top 3 specific actions I can take to increase revenue this month?'],
    ['icon'=>'archive-fill',        'color'=>'#ff9f43', 'label'=>'Dead stock analysis',              'q'=>'Which products have zero or near-zero sales in the last 30 days? How much capital is locked and what should I do?'],
    ['icon'=>'shield-exclamation',  'color'=>'#ea5455', 'label'=>'Business risk assessment',         'q'=>'What are the biggest financial and inventory risks in my business right now? Give me a risk report with severity levels.'],
    ['icon'=>'calendar-week',       'color'=>'#a55eea', 'label'=>'Next week strategy',               'q'=>'Based on my sales trends and inventory situation, give me a specific action plan for next week to maximize profit.'],
    ['icon'=>'bar-chart-fill',      'color'=>'#3ECFCF', 'label'=>'Overall business health report',  'q'=>'Give me a complete business health report covering sales, profits, inventory, growth trends, and top recommendations.'],
];

shopHeader('AI Business Intelligence', 'ai_intelligence');
?>

<style>
/* ══════════════════════════════════════════════════
   AI INTELLIGENCE — Premium Dark Design System
══════════════════════════════════════════════════ */

/* ── Layout ── */
.ai-int-wrap { max-width: 1100px; }

/* ── Hero Banner ── */
.ai-hero {
  background: linear-gradient(135deg, #0e0c1e 0%, #0a1020 60%, #080e1c 100%);
  border: 1px solid rgba(108,99,255,.22);
  border-radius: 20px;
  padding: 1.6rem 1.8rem;
  margin-bottom: 1.5rem;
  position: relative;
  overflow: hidden;
  box-shadow: 0 4px 40px rgba(108,99,255,.1);
}
.ai-hero::before {
  content: '';
  position: absolute; top: -60px; right: -60px;
  width: 240px; height: 240px; border-radius: 50%;
  background: radial-gradient(circle, rgba(108,99,255,.12), transparent 65%);
  pointer-events: none;
}
.ai-hero::after {
  content: '';
  position: absolute; bottom: -40px; left: -40px;
  width: 180px; height: 180px; border-radius: 50%;
  background: radial-gradient(circle, rgba(62,207,207,.08), transparent 65%);
  pointer-events: none;
}
.ai-hero-icon {
  width: 52px; height: 52px; border-radius: 15px;
  background: linear-gradient(135deg, #6C63FF, #3ECFCF);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.4rem; flex-shrink: 0;
  box-shadow: 0 6px 24px rgba(108,99,255,.4);
}
.ai-status-dot {
  display: inline-block; width: 8px; height: 8px;
  border-radius: 50%; background: #28c76f;
  animation: pulse-live 1.5s ease-in-out infinite;
  margin-right: 6px;
}
@keyframes pulse-live {
  0%,100% { box-shadow: 0 0 0 0 rgba(40,199,111,.5); }
  50%      { box-shadow: 0 0 0 6px rgba(40,199,111,0); }
}

/* ── KPI Cards ── */
.ai-kpi-card {
  background: #0f1117;
  border: 1px solid #1e2130;
  border-radius: 16px;
  padding: 1rem 1.1rem;
  transition: all .2s;
}
.ai-kpi-card:hover { background: #141824; transform: translateY(-2px); }
.ai-kpi-val  { font-size: 1.5rem; font-weight: 900; line-height: 1.1; }
.ai-kpi-lbl  { font-size: .68rem; color: rgba(255,255,255,.38); margin-top: .2rem; }

/* ── Main chat container ── */
.ai-main-card {
  background: #0c0e1e;
  border: 1px solid rgba(108,99,255,.18);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 4px 32px rgba(0,0,0,.4);
}

/* ── Preset chips ── */
.preset-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
  gap: .5rem;
  padding: 1.2rem 1.4rem;
  background: #080a12;
  border-bottom: 1px solid #1a1e2e;
}
.preset-chip {
  display: flex; align-items: center; gap: .5rem;
  background: #0f1117; border: 1px solid #1e2130;
  border-radius: 12px; padding: .55rem .8rem;
  font-size: .78rem; font-weight: 600;
  color: rgba(255,255,255,.6);
  cursor: pointer; transition: all .2s;
  text-align: left;
}
.preset-chip:hover {
  background: #161b2e;
  border-color: rgba(108,99,255,.35);
  color: #fff;
  transform: translateY(-1px);
}
.preset-chip i { font-size: .85rem; flex-shrink: 0; }

/* ── Chat messages area ── */
.chat-messages {
  min-height: 380px;
  max-height: 560px;
  overflow-y: auto;
  padding: 1.4rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.chat-messages::-webkit-scrollbar { width: 4px; }
.chat-messages::-webkit-scrollbar-track { background: transparent; }
.chat-messages::-webkit-scrollbar-thumb { background: rgba(108,99,255,.25); border-radius: 4px; }

/* ── Welcome state ── */
.chat-welcome {
  display: flex; flex-direction: column; align-items: center;
  justify-content: center; padding: 2.5rem 1rem; text-align: center;
  flex: 1;
}
.chat-welcome .big-icon {
  width: 70px; height: 70px; border-radius: 20px;
  background: linear-gradient(135deg, #6C63FF, #3ECFCF);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.8rem; margin-bottom: 1rem;
  box-shadow: 0 8px 30px rgba(108,99,255,.35);
}

/* ── User message bubble ── */
.msg-user {
  display: flex; justify-content: flex-end;
}
.msg-user-bubble {
  background: linear-gradient(135deg, rgba(108,99,255,.22), rgba(62,207,207,.12));
  border: 1px solid rgba(108,99,255,.28);
  border-radius: 16px 16px 4px 16px;
  padding: .7rem 1rem;
  max-width: 75%;
  font-size: .85rem;
  color: rgba(255,255,255,.85);
  line-height: 1.5;
}

/* ── AI response card ── */
.msg-ai {
  display: flex; gap: .8rem; align-items: flex-start;
}
.msg-ai-avatar {
  width: 36px; height: 36px; border-radius: 11px; flex-shrink: 0;
  background: linear-gradient(135deg, #6C63FF, #3ECFCF);
  display: flex; align-items: center; justify-content: center;
  font-size: .9rem;
  box-shadow: 0 4px 14px rgba(108,99,255,.3);
  margin-top: 2px;
}
.msg-ai-body {
  flex: 1; min-width: 0;
}
.ai-insight-card {
  background: #0a0d14;
  border: 1px solid #1a1e2e;
  border-radius: 4px 16px 16px 16px;
  padding: 1.1rem 1.2rem;
  position: relative;
  overflow: hidden;
}
.ai-insight-card::before {
  content: '';
  position: absolute; left: 0; top: 0; bottom: 0;
  width: 3px;
  background: linear-gradient(180deg, #6C63FF, #3ECFCF);
  border-radius: 3px 0 0 3px;
}
.ai-insight-text {
  font-size: .84rem;
  color: rgba(255,255,255,.82);
  line-height: 1.7;
  white-space: pre-wrap;
  word-break: break-word;
}
.ai-insight-text strong, .ai-insight-text b {
  color: #fff; font-weight: 700;
}

/* ── Indicator badges ── */
.ai-badges {
  display: flex; gap: .4rem; flex-wrap: wrap;
  margin-top: .75rem;
}
.ai-badge {
  display: inline-flex; align-items: center; gap: .28rem;
  padding: .22rem .65rem; border-radius: 30px;
  font-size: .65rem; font-weight: 700; letter-spacing: .2px;
}

/* ── Typing animation ── */
.typing-indicator {
  display: flex; align-items: center; gap: 5px; padding: .5rem 0;
}
.typing-dot {
  width: 7px; height: 7px; border-radius: 50%;
  background: #6C63FF;
  animation: typingBounce .9s ease-in-out infinite;
}
.typing-dot:nth-child(2) { animation-delay: .15s; }
.typing-dot:nth-child(3) { animation-delay: .3s; }
@keyframes typingBounce {
  0%,60%,100% { transform: translateY(0); opacity: .5; }
  30%          { transform: translateY(-8px); opacity: 1; }
}

/* ── Input bar ── */
.ai-input-bar {
  padding: 1rem 1.2rem;
  background: #080a12;
  border-top: 1px solid #1a1e2e;
  display: flex; gap: .6rem; align-items: flex-end;
}
.ai-text-input {
  flex: 1;
  background: #0f1117;
  border: 1.5px solid #1e2130;
  border-radius: 14px;
  color: #fff;
  padding: .75rem 1.1rem;
  font-size: .85rem;
  outline: none;
  resize: none;
  min-height: 44px;
  max-height: 120px;
  transition: border-color .2s;
  font-family: inherit;
}
.ai-text-input::placeholder { color: rgba(255,255,255,.25); }
.ai-text-input:focus { border-color: #6C63FF; box-shadow: 0 0 0 3px rgba(108,99,255,.12); }

.ai-send-btn {
  width: 44px; height: 44px;
  background: linear-gradient(135deg, #6C63FF, #3ECFCF);
  border: none; border-radius: 13px;
  color: #fff; font-size: 1rem;
  cursor: pointer; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  transition: all .22s;
  box-shadow: 0 4px 18px rgba(108,99,255,.35);
}
.ai-send-btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 6px 24px rgba(108,99,255,.5); }
.ai-send-btn:disabled { opacity: .4; cursor: not-allowed; transform: none; box-shadow: none; }

/* ── Summary button ── */
.ai-summary-btn {
  background: linear-gradient(135deg, rgba(108,99,255,.15), rgba(62,207,207,.1));
  border: 1px solid rgba(108,99,255,.28);
  border-radius: 13px;
  color: #fff; font-size: .82rem; font-weight: 700;
  padding: .62rem 1.2rem;
  cursor: pointer; transition: all .22s;
  display: flex; align-items: center; gap: .45rem;
  white-space: nowrap;
}
.ai-summary-btn:hover { background: linear-gradient(135deg, rgba(108,99,255,.25), rgba(62,207,207,.18)); border-color: rgba(108,99,255,.45); transform: translateY(-1px); }

/* ── Clear button ── */
.ai-clear-btn {
  background: transparent;
  border: 1px solid #1e2130;
  border-radius: 13px;
  color: rgba(255,255,255,.35);
  font-size: .78rem; font-weight: 600;
  padding: .62rem 1rem;
  cursor: pointer; transition: all .2s;
  display: flex; align-items: center; gap: .4rem;
  white-space: nowrap;
}
.ai-clear-btn:hover { border-color: rgba(234,84,85,.3); color: #ea5455; }

/* ── Bottom action row ── */
.ai-action-row {
  padding: .7rem 1.2rem;
  background: #060810;
  border-top: 1px solid #12151f;
  display: flex; align-items: center; gap: .6rem; flex-wrap: wrap;
}

/* ── Copy toast ── */
#aiCopyToast {
  position: fixed; bottom: 24px; right: 24px;
  background: #28c76f; color: #fff;
  padding: .5rem 1.2rem; border-radius: 30px;
  font-size: .82rem; font-weight: 700;
  z-index: 9999; box-shadow: 0 4px 18px rgba(40,199,111,.4);
  display: none; animation: fadeSlideUp .3s ease;
}
@keyframes fadeSlideUp { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }

/* ── Markdown-like rendering ── */
.ai-insight-text .ai-bullet { display: block; padding-left: 1rem; position: relative; }
.ai-insight-text .ai-bullet::before { content: '•'; position: absolute; left: 0; color: #6C63FF; font-weight: 900; }

/* ── Responsive ── */
@media(max-width:575px) {
  .preset-grid { grid-template-columns: 1fr 1fr; gap: .4rem; padding: .9rem; }
  .preset-chip { font-size: .72rem; padding: .48rem .6rem; }
  .chat-messages { padding: .9rem; }
  .msg-user-bubble { max-width: 90%; }
  .ai-hero { padding: 1.1rem 1rem; }
  .ai-action-row { gap: .4rem; }
  .ai-summary-btn, .ai-clear-btn { font-size: .72rem; padding: .5rem .8rem; }
}
</style>

<!-- PAGE HEADER -->
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 ai-int-wrap mx-auto">
  <div>
    <h1 class="page-title">
      <i class="bi bi-stars me-2" style="background:linear-gradient(135deg,#6C63FF,#3ECFCF);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;"></i>
      AI Business Intelligence
    </h1>
    <p class="page-subtitle mb-0">
      <span class="ai-status-dot"></span>
      Real-time AI analysis powered by live business data
    </p>
  </div>
  <a href="/shop/ai_lab.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-cpu-fill me-1"></i>AI Smart Lab
  </a>
</div>

<div class="ai-int-wrap mx-auto">

<!-- ── HERO BANNER ── -->
<div class="ai-hero mb-4">
  <div class="d-flex align-items-center gap-3 mb-3 flex-wrap" style="position:relative;z-index:1;">
    <div class="ai-hero-icon">
      <i class="bi bi-stars text-white"></i>
    </div>
    <div style="flex:1;">
      <div style="color:#fff;font-weight:800;font-size:1.05rem;">Real-Time AI Business Intelligence</div>
      <div style="color:rgba(255,255,255,.4);font-size:.76rem;margin-top:.15rem;">
        Ask anything about your business — AI analyzes your live data and responds with intelligent, data-driven insights
      </div>
    </div>
    <div style="font-size:.7rem;color:rgba(255,255,255,.28);flex-shrink:0;">
      <i class="bi bi-clock me-1"></i><?= date('d M Y, h:i A') ?>
    </div>
  </div>

  <!-- KPI Row -->
  <div class="row g-2" style="position:relative;z-index:1;">
    <div class="col-6 col-md-3">
      <div class="ai-kpi-card" style="border-color:rgba(40,199,111,.2);">
        <div class="ai-kpi-val" style="color:#28c76f;">Rs.<?= number_format((float)$stats['rev30']) ?></div>
        <div class="ai-kpi-lbl"><i class="bi bi-graph-up me-1"></i>30d Revenue</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="ai-kpi-card" style="border-color:rgba(108,99,255,.2);">
        <div class="ai-kpi-val" style="color:#6C63FF;">Rs.<?= number_format((float)$stats['prof30']) ?></div>
        <div class="ai-kpi-lbl"><i class="bi bi-wallet2 me-1"></i>30d Profit</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="ai-kpi-card" style="border-color:rgba(62,207,207,.2);">
        <div class="ai-kpi-val" style="color:<?= $stats['margin30']>=25?'#28c76f':($stats['margin30']>=15?'#3ECFCF':'#ff9f43') ?>;">
          <?= $stats['margin30'] ?>%
        </div>
        <div class="ai-kpi-lbl"><i class="bi bi-percent me-1"></i>Avg Margin</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="ai-kpi-card" style="border-color:rgba(255,159,67,.2);">
        <div class="ai-kpi-val" style="color:#ff9f43;"><?= $totalProducts ?></div>
        <div class="ai-kpi-lbl">
          <i class="bi bi-box-seam me-1"></i>Products
          <?php if($lowStock>0):?>
          <span style="color:#ea5455;font-weight:800;"> · <?= $lowStock ?> low</span>
          <?php endif;?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ── MAIN AI CHAT CARD ── -->
<div class="ai-main-card mb-4">

  <!-- Preset Question Grid -->
  <div class="preset-grid">
    <?php foreach($presets as $p): ?>
    <button class="preset-chip" onclick="sendPreset(<?= htmlspecialchars(json_encode($p['q'])) ?>)">
      <i class="bi bi-<?= $p['icon'] ?>" style="color:<?= $p['color'] ?>;"></i>
      <?= htmlspecialchars($p['label']) ?>
    </button>
    <?php endforeach; ?>
  </div>

  <!-- Messages Area -->
  <div class="chat-messages" id="chatMessages">
    <!-- Welcome state -->
    <div class="chat-welcome" id="chatWelcome">
      <div class="big-icon">
        <i class="bi bi-stars text-white"></i>
      </div>
      <div style="color:#fff;font-weight:800;font-size:1rem;margin-bottom:.4rem;">Your AI Business Analyst is Ready</div>
      <div style="color:rgba(255,255,255,.35);font-size:.82rem;max-width:380px;line-height:1.6;">
        Click any question above or type your own. The AI has access to your live sales, inventory, profit, and product data.
      </div>
      <div class="d-flex gap-2 flex-wrap justify-content-center mt-3">
        <span style="background:#111420;border:1px solid #1e2130;border-radius:30px;padding:.25rem .75rem;font-size:.68rem;color:rgba(255,255,255,.4);">
          <i class="bi bi-database me-1" style="color:#6C63FF;"></i>Live Data Connected
        </span>
        <span style="background:#111420;border:1px solid #1e2130;border-radius:30px;padding:.25rem .75rem;font-size:.68rem;color:rgba(255,255,255,.4);">
          <i class="bi bi-cpu me-1" style="color:#3ECFCF;"></i>GPT-5 Powered
        </span>
        <span style="background:#111420;border:1px solid #1e2130;border-radius:30px;padding:.25rem .75rem;font-size:.68rem;color:rgba(255,255,255,.4);">
          <i class="bi bi-shield-check me-1" style="color:#28c76f;"></i>Private & Secure
        </span>
      </div>
    </div>
  </div>

  <!-- Input Bar -->
  <div class="ai-input-bar">
    <textarea
      id="aiInput"
      class="ai-text-input"
      placeholder="Ask anything… e.g. Which product should I promote this week?"
      rows="1"
      onkeydown="handleKey(event)"
      oninput="autoResize(this)"
    ></textarea>
    <button class="ai-send-btn" id="aiSendBtn" onclick="sendMessage()" title="Send">
      <i class="bi bi-send-fill"></i>
    </button>
  </div>

  <!-- Action Row -->
  <div class="ai-action-row">
    <button class="ai-summary-btn" onclick="getFullSummary()" id="summaryBtn">
      <i class="bi bi-lightning-charge-fill" style="color:#f59e0b;"></i>
      Full Business Summary
    </button>
    <button class="ai-clear-btn" onclick="clearChat()">
      <i class="bi bi-trash3"></i> Clear
    </button>
    <div style="margin-left:auto;font-size:.68rem;color:rgba(255,255,255,.22);">
      <i class="bi bi-info-circle me-1"></i>AI reads your live shop data on every message
    </div>
  </div>

</div><!-- /ai-main-card -->

<!-- ── HOW IT WORKS ── -->
<div class="row g-3 mb-4">
  <?php
  $howCards = [
    ['icon'=>'database-fill-gear', 'color'=>'#6C63FF', 'title'=>'Live Data Collection',
     'desc'=>'Every query pulls fresh data: sales history, inventory, product performance, profits, expenses, and category trends.'],
    ['icon'=>'cpu-fill', 'color'=>'#3ECFCF', 'title'=>'AI Analysis Engine',
     'desc'=>'GPT-5 analyzes your structured business data and generates human-like intelligence specific to your shop numbers.'],
    ['icon'=>'lightbulb-fill', 'color'=>'#f59e0b', 'title'=>'Actionable Insights',
     'desc'=>'Every AI response includes specific recommendations, risk warnings, and priority actions based on real metrics.'],
    ['icon'=>'shield-check', 'color'=>'#28c76f', 'title'=>'Private & Secure',
     'desc'=>'Your data never leaves the system insecurely. AI analysis is scoped strictly to your shop session and data only.'],
  ];
  foreach($howCards as $c): ?>
  <div class="col-6 col-md-3">
    <div style="background:#0c0f1a;border:1px solid #1a1e2e;border-radius:16px;padding:1.1rem 1rem;height:100%;transition:all .2s;"
         onmouseover="this.style.borderColor='<?= $c['color'] ?>33';this.style.background='#111520'"
         onmouseout="this.style.borderColor='#1a1e2e';this.style.background='#0c0f1a'">
      <div style="width:38px;height:38px;border-radius:11px;background:<?= $c['color'] ?>1a;display:flex;align-items:center;justify-content:center;margin-bottom:.7rem;">
        <i class="bi bi-<?= $c['icon'] ?>" style="color:<?= $c['color'] ?>;font-size:1rem;"></i>
      </div>
      <div style="color:#fff;font-weight:700;font-size:.85rem;margin-bottom:.3rem;"><?= $c['title'] ?></div>
      <div style="color:rgba(255,255,255,.32);font-size:.73rem;line-height:1.5;"><?= $c['desc'] ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

</div><!-- /ai-int-wrap -->

<!-- Copy Toast -->
<div id="aiCopyToast"><i class="bi bi-check-circle me-1"></i> Copied!</div>

<script>
/* ═══════════════════════════════════════════════════════════
   AI BUSINESS INTELLIGENCE — Complete JavaScript
═══════════════════════════════════════════════════════════ */

var isStreaming  = false;
var chatHasMsg   = false;
var currentMsgEl = null;
var fullText     = '';

// ── Auto-resize textarea ──────────────────────────────────
function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

// ── Enter key to send (Shift+Enter = newline) ─────────────
function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    sendMessage();
  }
}

// ── Send preset question ──────────────────────────────────
function sendPreset(q) {
  document.getElementById('aiInput').value = q;
  autoResize(document.getElementById('aiInput'));
  sendMessage();
}

// ── Get full business summary ─────────────────────────────
function getFullSummary() {
  sendToAI('Full Business Intelligence Summary', 'summary');
}

// ── Clear chat ────────────────────────────────────────────
function clearChat() {
  if (isStreaming) return;
  var msgs = document.getElementById('chatMessages');
  msgs.innerHTML = '';
  // Restore welcome state
  var welcome = document.createElement('div');
  welcome.className = 'chat-welcome';
  welcome.id = 'chatWelcome';
  welcome.innerHTML = [
    '<div class="big-icon"><i class="bi bi-stars text-white"></i></div>',
    '<div style="color:#fff;font-weight:800;font-size:1rem;margin-bottom:.4rem;">Your AI Business Analyst is Ready</div>',
    '<div style="color:rgba(255,255,255,.35);font-size:.82rem;max-width:380px;line-height:1.6;">Click any question above or type your own. The AI has access to your live sales, inventory, profit, and product data.</div>',
    '<div class="d-flex gap-2 flex-wrap justify-content-center mt-3">',
    '<span style="background:#111420;border:1px solid #1e2130;border-radius:30px;padding:.25rem .75rem;font-size:.68rem;color:rgba(255,255,255,.4);"><i class="bi bi-database me-1" style="color:#6C63FF;"></i>Live Data Connected</span>',
    '<span style="background:#111420;border:1px solid #1e2130;border-radius:30px;padding:.25rem .75rem;font-size:.68rem;color:rgba(255,255,255,.4);"><i class="bi bi-cpu me-1" style="color:#3ECFCF;"></i>GPT-5 Powered</span>',
    '</div>'
  ].join('');
  msgs.appendChild(welcome);
  chatHasMsg = false;
}

// ── Main send function ────────────────────────────────────
function sendMessage() {
  var input = document.getElementById('aiInput');
  var q = input.value.trim();
  if (!q || isStreaming) return;
  input.value = '';
  input.style.height = 'auto';
  sendToAI(q, 'chat');
}

// ── Core AI request + streaming renderer ─────────────────
// Step 1: fetch business data + prompt from PHP
// Step 2: call OpenAI directly from browser (SSE stream)
function sendToAI(question, mode) {
  if (isStreaming) return;

  isStreaming = true;
  setUI(true);

  var msgs = document.getElementById('chatMessages');

  // Remove welcome state
  var welcome = document.getElementById('chatWelcome');
  if (welcome) welcome.remove();

  // ── User bubble ──────────────────────────────────────
  if (mode === 'chat') {
    var userDiv = document.createElement('div');
    userDiv.className = 'msg-user';
    userDiv.innerHTML = '<div class="msg-user-bubble">' + escHtml(question) + '</div>';
    msgs.appendChild(userDiv);
  }

  // ── AI typing indicator ──────────────────────────────
  var aiRow = document.createElement('div');
  aiRow.className = 'msg-ai';
  aiRow.id = 'aiTypingRow';
  aiRow.innerHTML = [
    '<div class="msg-ai-avatar"><i class="bi bi-stars"></i></div>',
    '<div class="msg-ai-body">',
      '<div class="ai-insight-card" id="aiInsightCard">',
        '<div class="typing-indicator">',
          '<div class="typing-dot"></div>',
          '<div class="typing-dot"></div>',
          '<div class="typing-dot"></div>',
          '<span style="font-size:.72rem;color:rgba(255,255,255,.3);margin-left:4px;">Collecting live business data...</span>',
        '</div>',
      '</div>',
    '</div>'
  ].join('');
  msgs.appendChild(aiRow);
  scrollToBottom();

  fullText = '';
  var textEl = null;

  // ── STEP 1: Get business data + system prompt from PHP ──
  fetch('/shop/ai_chat.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ question: question, mode: mode })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (!data.ok) {
      showError(data.error || 'Could not load business data.');
      return;
    }

    // Update typing indicator text
    var card = document.getElementById('aiInsightCard');
    if (card) {
      card.querySelector('span') && (card.querySelector('span').textContent = 'Analyzing with AI...');
    }

    // ── STEP 2: Call OpenAI directly from browser ────────
    return fetch(data.baseUrl + '/chat/completions', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': 'Bearer ' + data.apiKey
      },
      body: JSON.stringify({
        model:       data.model,
        messages:    [
          { role: 'system', content: data.systemPrompt },
          { role: 'user',   content: data.question }
        ],
        stream:      true,
        max_tokens:  1200,
        temperature: 0.7
      })
    });
  })
  .then(function(resp) {
    if (!resp) return; // error already shown
    if (!resp.ok) {
      resp.text().then(function(t) {
        showError('AI service error (' + resp.status + '). Please try again.');
        console.error('OpenAI error:', t);
      });
      return;
    }

    var reader  = resp.body.getReader();
    var decoder = new TextDecoder();
    var buffer  = '';

    function readChunk() {
      return reader.read().then(function(result) {
        if (result.done) {
          finishStreaming();
          return;
        }

        buffer += decoder.decode(result.value, { stream: true });
        var lines = buffer.split('\n');
        buffer = lines.pop(); // keep incomplete line

        lines.forEach(function(line) {
          line = line.trim();
          if (!line.startsWith('data: ')) return;
          var payload = line.slice(6);
          if (payload === '[DONE]') { finishStreaming(); return; }

          try {
            var obj     = JSON.parse(payload);
            var content = obj.choices && obj.choices[0] && obj.choices[0].delta
                          ? (obj.choices[0].delta.content || null) : null;
            if (content !== null) {
              fullText += content;

              // Replace typing indicator with streamed text on first chunk
              var card = document.getElementById('aiInsightCard');
              if (card) {
                if (!textEl) {
                  card.innerHTML = '<div class="ai-insight-text" id="aiStreamText"></div>';
                  textEl = document.getElementById('aiStreamText');
                }
                textEl.innerHTML = renderMarkdown(fullText) + '<span class="cursor-blink">▌</span>';
                scrollToBottom();
              }
            }
            // Surface API-level errors
            if (obj.error) { showError(obj.error.message || 'AI error'); }
          } catch(e) {}
        });

        return readChunk();
      });
    }

    return readChunk();
  })
  .catch(function(err) {
    showError('Connection error. Please check your internet and try again.');
    console.error('sendToAI error:', err);
  });
}

// ── Finish streaming — add badges + copy button ───────────
function finishStreaming() {
  isStreaming = false;
  setUI(false);

  var card = document.getElementById('aiInsightCard');
  if (!card) return;

  // Remove cursor
  var cursor = card.querySelector('.cursor-blink');
  if (cursor) cursor.remove();

  // Update text without cursor
  var textEl = document.getElementById('aiStreamText');
  if (textEl) textEl.innerHTML = renderMarkdown(fullText);

  // Determine badges from content
  var badges = buildBadges(fullText);

  // Add badges + copy button
  var badgeRow = document.createElement('div');
  badgeRow.className = 'ai-badges';
  badgeRow.innerHTML = badges + [
    '<button onclick="copyAIResponse()" style="margin-left:auto;background:transparent;border:1px solid #1e2130;',
    'border-radius:8px;padding:.2rem .65rem;font-size:.65rem;color:rgba(255,255,255,.35);',
    'cursor:pointer;transition:all .2s;" ',
    'onmouseover="this.style.borderColor=\'rgba(108,99,255,.3)\';this.style.color=\'#fff\'" ',
    'onmouseout="this.style.borderColor=\'#1e2130\';this.style.color=\'rgba(255,255,255,.35)\'">',
    '<i class="bi bi-clipboard me-1"></i>Copy</button>'
  ].join('');
  card.appendChild(badgeRow);

  // Remove typing row ID so it doesn't conflict
  var row = document.getElementById('aiTypingRow');
  if (row) row.removeAttribute('id');

  scrollToBottom();
  chatHasMsg = true;
}

// ── Build smart badges based on response content ──────────
function buildBadges(text) {
  var lower = text.toLowerCase();
  var badges = '';

  // Confidence badge
  if (lower.includes('strong') || lower.includes('excellent') || lower.includes('high demand')) {
    badges += '<span class="ai-badge" style="background:rgba(40,199,111,.12);color:#28c76f;border:1px solid rgba(40,199,111,.25);"><i class="bi bi-shield-check me-1"></i>High Confidence</span>';
  } else if (lower.includes('moderate') || lower.includes('average') || lower.includes('some risk')) {
    badges += '<span class="ai-badge" style="background:rgba(255,159,67,.1);color:#ff9f43;border:1px solid rgba(255,159,67,.22);"><i class="bi bi-shield-half me-1"></i>Moderate Confidence</span>';
  } else {
    badges += '<span class="ai-badge" style="background:rgba(62,207,207,.1);color:#3ECFCF;border:1px solid rgba(62,207,207,.22);"><i class="bi bi-cpu me-1"></i>AI Analyzed</span>';
  }

  // Risk badge
  if (lower.includes('critical') || lower.includes('loss') || lower.includes('risk') || lower.includes('urgent')) {
    badges += '<span class="ai-badge" style="background:rgba(234,84,85,.1);color:#ea5455;border:1px solid rgba(234,84,85,.22);"><i class="bi bi-exclamation-triangle me-1"></i>Risk Detected</span>';
  } else if (lower.includes('caution') || lower.includes('monitor') || lower.includes('watch')) {
    badges += '<span class="ai-badge" style="background:rgba(255,159,67,.1);color:#ff9f43;border:1px solid rgba(255,159,67,.22);"><i class="bi bi-eye me-1"></i>Monitor Closely</span>';
  }

  // Opportunity badge
  if (lower.includes('opportunity') || lower.includes('growth') || lower.includes('increase') || lower.includes('potential')) {
    badges += '<span class="ai-badge" style="background:rgba(108,99,255,.1);color:#6C63FF;border:1px solid rgba(108,99,255,.22);"><i class="bi bi-graph-up-arrow me-1"></i>Growth Opportunity</span>';
  }

  // Action badge
  if (lower.includes('recommend') || lower.includes('should') || lower.includes('action') || lower.includes('suggest')) {
    badges += '<span class="ai-badge" style="background:rgba(245,158,11,.1);color:#f59e0b;border:1px solid rgba(245,158,11,.22);"><i class="bi bi-lightbulb me-1"></i>Action Required</span>';
  }

  return badges;
}

// ── Markdown-like renderer ────────────────────────────────
function renderMarkdown(text) {
  // Bold **text**
  text = text.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
  // Bold *text*
  text = text.replace(/\*([^*\n]+?)\*/g, '<strong>$1</strong>');
  // Headers ### ##
  text = text.replace(/^### (.+)$/gm, '<div style="color:#3ECFCF;font-weight:800;font-size:.88rem;margin:.7rem 0 .3rem;">$1</div>');
  text = text.replace(/^## (.+)$/gm,  '<div style="color:#6C63FF;font-weight:800;font-size:.92rem;margin:.7rem 0 .3rem;">$1</div>');
  text = text.replace(/^# (.+)$/gm,   '<div style="color:#fff;font-weight:900;font-size:.95rem;margin:.7rem 0 .3rem;">$1</div>');
  // Bullet lines starting with • or - or numbers
  text = text.replace(/^[•\-]\s+(.+)$/gm, '<div class="ai-bullet">$1</div>');
  text = text.replace(/^\d+\.\s+(.+)$/gm, '<div class="ai-bullet" style="--bullet-c:#3ECFCF;">$1</div>');
  // Line breaks
  text = text.replace(/\n\n/g, '<br><br>');
  text = text.replace(/\n/g, '<br>');
  // Rs. highlighting
  text = text.replace(/(Rs\.\d[\d,\.]*)/g, '<span style="color:#28c76f;font-weight:700;">$1</span>');
  // Percentage highlighting
  text = text.replace(/(\d+\.?\d*%)/g, '<span style="color:#3ECFCF;font-weight:700;">$1</span>');

  return text;
}

// ── Show error ────────────────────────────────────────────
function showError(msg) {
  isStreaming = false;
  setUI(false);
  var card = document.getElementById('aiInsightCard');
  if (card) {
    card.innerHTML = '<div style="color:#ea5455;font-size:.83rem;"><i class="bi bi-exclamation-circle me-1"></i>' + escHtml(msg) + '</div>';
  }
}

// ── Copy AI response ──────────────────────────────────────
function copyAIResponse() {
  if (!fullText) return;
  navigator.clipboard.writeText(fullText).then(function() {
    var t = document.getElementById('aiCopyToast');
    t.style.display = 'block';
    setTimeout(function() { t.style.display = 'none'; }, 2000);
  });
}

// ── Toggle UI state ───────────────────────────────────────
function setUI(loading) {
  var btn     = document.getElementById('aiSendBtn');
  var sumBtn  = document.getElementById('summaryBtn');
  var input   = document.getElementById('aiInput');
  if (btn)    btn.disabled    = loading;
  if (sumBtn) sumBtn.disabled = loading;
  if (input)  input.disabled  = loading;
}

// ── Scroll chat to bottom ─────────────────────────────────
function scrollToBottom() {
  var msgs = document.getElementById('chatMessages');
  if (msgs) msgs.scrollTop = msgs.scrollHeight;
}

// ── HTML escape ───────────────────────────────────────────
function escHtml(s) {
  return String(s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Cursor blink style ────────────────────────────────────
var styleEl = document.createElement('style');
styleEl.textContent = '.cursor-blink{animation:cursorBlink .7s step-end infinite;color:#6C63FF;font-weight:900;}@keyframes cursorBlink{0%,100%{opacity:1}50%{opacity:0}}';
document.head.appendChild(styleEl);
</script>

<?php shopFooter(); ?>
