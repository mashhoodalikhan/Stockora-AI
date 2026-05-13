<?php
/**
 * Stockora AI — Real-Time AI Business Intelligence API
 * Endpoint: POST /shop/ai_chat.php
 * Collects live business data → sends to OpenAI → streams response back
 */
require_once '../includes/functions.php';
requireShop();

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

$shopId = (int)$_SESSION['shop_id'];
$db     = getDB();
$today  = date('Y-m-d');

$input   = json_decode(file_get_contents('php://input'), true);
$question = trim($input['question'] ?? '');
$mode     = $input['mode'] ?? 'chat'; // chat | summary | product | forecast

if (empty($question) && $mode === 'chat') {
    echo "data: " . json_encode(['error' => 'No question provided']) . "\n\n";
    exit;
}

// ══════════════════════════════════════════════════════════════
// STEP 1 — Collect Real Business Data
// ══════════════════════════════════════════════════════════════

// ── Shop info ─────────────────────────────────────────────────
$shopRow = $db->prepare("SELECT name FROM shops WHERE id=?");
$shopRow->execute([$shopId]);
$shopName = $shopRow->fetch()['name'] ?? 'My Shop';

// ── 30-day sales stats ────────────────────────────────────────
$s30 = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev30,
            COALESCE(COUNT(*),0) txn30
     FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$s30->execute([$shopId, $today]);
$stats30 = $s30->fetch();

$p30 = $db->prepare(
    "SELECT COALESCE(SUM(si.profit),0) prof30
     FROM sale_items si JOIN sales s ON s.id=si.sale_id
     WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$p30->execute([$shopId, $today]);
$stats30['prof30'] = (float)$p30->fetch()['prof30'];
$stats30['margin30'] = $stats30['rev30'] > 0
    ? round($stats30['prof30'] / $stats30['rev30'] * 100, 1) : 0;

// ── 7-day stats ───────────────────────────────────────────────
$s7 = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev7,
            COALESCE(COUNT(*),0) txn7
     FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 7 DAY)"
);
$s7->execute([$shopId, $today]);
$stats7 = $s7->fetch();

// ── Today stats ───────────────────────────────────────────────
$st = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev_today,
            COALESCE(COUNT(*),0) txn_today
     FROM sales WHERE shop_id=? AND DATE(sale_date)=?"
);
$st->execute([$shopId, $today]);
$statsToday = $st->fetch();

// ── Last month for growth ─────────────────────────────────────
$slm = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev_lm
     FROM sales WHERE shop_id=?
     AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 60 DAY)
     AND DATE(sale_date)<DATE_SUB(?,INTERVAL 30 DAY)"
);
$slm->execute([$shopId, $today, $today]);
$revLM   = (float)$slm->fetch()['rev_lm'];
$growthPct = $revLM > 0
    ? round(((float)$stats30['rev30'] - $revLM) / $revLM * 100, 1) : 0;

// ── Expenses 30d ──────────────────────────────────────────────
$exp = $db->prepare(
    "SELECT COALESCE(SUM(amount),0) exp30
     FROM expenses WHERE shop_id=? AND DATE(expense_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$exp->execute([$shopId, $today]);
$exp30 = (float)$exp->fetch()['exp30'];
$netProfit30 = (float)$stats30['prof30'] - $exp30;

// ── Total products ────────────────────────────────────────────
$totProd = (int)$db->prepare("SELECT COUNT(*) FROM products WHERE shop_id=? AND status='active'")->execute([$shopId])
    ?: 0;
$totProdRow = $db->prepare("SELECT COUNT(*) cnt FROM products WHERE shop_id=? AND status='active'");
$totProdRow->execute([$shopId]);
$totalProducts = (int)$totProdRow->fetch()['cnt'];

// ── Top 10 products (30d) ─────────────────────────────────────
$topQ = $db->prepare(
    "SELECT p.name, p.retail_price, p.company_price, p.stock_quantity, p.unit,
            COALESCE(s30.qty_30d,0) qty30, COALESCE(s30.profit_30d,0) profit30,
            COALESCE(s7.qty_7d,0) qty7
     FROM products p
     LEFT JOIN (
         SELECT si.product_id, SUM(si.quantity) qty_30d, SUM(si.profit) profit_30d
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)
         GROUP BY si.product_id
     ) s30 ON s30.product_id=p.id
     LEFT JOIN (
         SELECT si.product_id, SUM(si.quantity) qty_7d
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 7 DAY)
         GROUP BY si.product_id
     ) s7 ON s7.product_id=p.id
     WHERE p.shop_id=? AND p.status='active'
     ORDER BY qty_30d DESC LIMIT 10"
);
$topQ->execute([$shopId, $today, $shopId, $today, $shopId]);
$topProducts = $topQ->fetchAll();

// ── Low stock products ────────────────────────────────────────
$lowQ = $db->prepare(
    "SELECT name, stock_quantity, min_stock_alert, unit
     FROM products WHERE shop_id=? AND status='active'
     AND stock_quantity <= min_stock_alert AND min_stock_alert > 0
     ORDER BY stock_quantity ASC LIMIT 8"
);
$lowQ->execute([$shopId]);
$lowStockItems = $lowQ->fetchAll();

// ── Dead stock products (0 sales in 30d but have stock) ───────
$deadQ = $db->prepare(
    "SELECT p.name, p.stock_quantity, p.company_price, p.unit
     FROM products p
     LEFT JOIN (
         SELECT si.product_id, SUM(si.quantity) qty30
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)
         GROUP BY si.product_id
     ) s30 ON s30.product_id=p.id
     WHERE p.shop_id=? AND p.status='active'
     AND (s30.qty30 IS NULL OR s30.qty30=0) AND p.stock_quantity>5
     ORDER BY p.stock_quantity DESC LIMIT 8"
);
$deadQ->execute([$shopId, $today, $shopId]);
$deadStock = $deadQ->fetchAll();

// ── Category performance ──────────────────────────────────────
$catQ = $db->prepare(
    "SELECT c.name cat_name,
            COALESCE(SUM(si.quantity),0) qty30,
            COALESCE(SUM(si.profit),0) profit30
     FROM categories c
     LEFT JOIN products p ON p.category_id=c.id AND p.shop_id=c.shop_id
     LEFT JOIN sale_items si ON si.product_id=p.id
     LEFT JOIN sales s ON s.id=si.sale_id AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)
     WHERE c.shop_id=?
     GROUP BY c.id ORDER BY qty30 DESC LIMIT 6"
);
$catQ->execute([$today, $shopId]);
$categories = $catQ->fetchAll();

// ── Loss-risk products ────────────────────────────────────────
$lossQ = $db->prepare(
    "SELECT p.name, p.retail_price, p.company_price,
            COALESCE(s30.profit_30d,0) profit30
     FROM products p
     LEFT JOIN (
         SELECT si.product_id, SUM(si.profit) profit_30d
         FROM sale_items si JOIN sales s ON s.id=si.sale_id
         WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)
         GROUP BY si.product_id
     ) s30 ON s30.product_id=p.id
     WHERE p.shop_id=? AND p.status='active'
     AND (p.company_price > p.retail_price OR s30.profit_30d < 0)
     ORDER BY s30.profit_30d ASC LIMIT 5"
);
$lossQ->execute([$shopId, $today, $shopId]);
$lossRisk = $lossQ->fetchAll();

// ══════════════════════════════════════════════════════════════
// STEP 2 — Build Rich Business Context for AI
// ══════════════════════════════════════════════════════════════

$topProductsText = '';
foreach ($topProducts as $i => $p) {
    $margin = $p['retail_price'] > 0
        ? round(($p['retail_price'] - $p['company_price']) / $p['retail_price'] * 100, 1) : 0;
    $vel = ($p['qty30'] / 30) > 0 ? round(($p['qty7'] / 7) / ($p['qty30'] / 30), 2) : 0;
    $topProductsText .= ($i + 1) . ". {$p['name']} — sold {$p['qty30']} units/30d, "
        . "{$p['qty7']} units/7d, margin {$margin}%, stock {$p['stock_quantity']} {$p['unit']}, "
        . "profit Rs." . number_format(round($p['profit30'])) . "/30d, velocity ratio {$vel}x\n";
}

$lowStockText = '';
foreach ($lowStockItems as $l) {
    $lowStockText .= "- {$l['name']}: {$l['stock_quantity']} {$l['unit']} remaining (alert at {$l['min_stock_alert']})\n";
}
if (empty($lowStockText)) $lowStockText = "- No critical low stock alerts\n";

$deadStockText = '';
foreach ($deadStock as $d) {
    $lockedCapital = round($d['stock_quantity'] * $d['company_price']);
    $deadStockText .= "- {$d['name']}: {$d['stock_quantity']} {$d['unit']} unsold, Rs." . number_format($lockedCapital) . " capital locked\n";
}
if (empty($deadStockText)) $deadStockText = "- No significant dead stock detected\n";

$catText = '';
foreach ($categories as $c) {
    $catText .= "- {$c['cat_name']}: {$c['qty30']} units sold/30d, profit Rs." . number_format(round($c['profit30'])) . "\n";
}
if (empty($catText)) $catText = "- No category data available\n";

$lossText = '';
foreach ($lossRisk as $l) {
    $lossText .= "- {$l['name']}: selling Rs.{$l['retail_price']} vs cost Rs.{$l['company_price']}, 30d profit Rs." . number_format(round($l['profit30'])) . "\n";
}
if (empty($lossText)) $lossText = "- No loss-generating products detected\n";

$systemPrompt = <<<PROMPT
You are an expert AI Business Intelligence Analyst for a retail shop management system called "Stockora POS Pro". 
You are embedded directly inside the shop owner's dashboard and have full access to their real business data.

Your job is to provide highly intelligent, data-driven, specific, and actionable business insights.
Never give generic advice. Always reference the actual numbers from the data provided.
Be professional but conversational. Responses should feel like a smart business advisor who knows this shop deeply.
Use Rs. for currency (Pakistani Rupees). Keep answers clear, structured, and impactful.
If asked about a metric you can calculate, calculate it and explain the implication.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
LIVE BUSINESS DATA FOR: {$shopName}
Report Date: {$today}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

📊 SALES PERFORMANCE:
• Today: Rs.{$statsToday['rev_today']} revenue, {$statsToday['txn_today']} transactions
• Last 7 days: Rs.{$stats7['rev7']} revenue, {$stats7['txn7']} transactions
• Last 30 days: Rs.{$stats30['rev30']} revenue, {$stats30['txn30']} transactions
• Last 30 days profit: Rs.{$stats30['prof30']}
• Profit margin (30d): {$stats30['margin30']}%
• Growth vs previous month: {$growthPct}%
• Monthly expenses: Rs.{$exp30}
• Net profit after expenses (30d): Rs.{$netProfit30}

📦 INVENTORY:
• Total active products: {$totalProducts}
• Low stock alerts: {$lowStockItems[0]['name']}

🏆 TOP 10 PRODUCTS (Last 30 Days):
{$topProductsText}
⚠️ LOW STOCK ALERTS:
{$lowStockText}
💀 DEAD STOCK (Zero sales last 30d):
{$deadStockText}
📂 CATEGORY PERFORMANCE:
{$catText}
🚨 LOSS-RISK PRODUCTS:
{$lossText}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

When answering, structure your response clearly. Use bullet points, bold highlights for key numbers, 
and end with 1–2 specific actionable recommendations based on the data above.
PROMPT;

// ══════════════════════════════════════════════════════════════
// STEP 3 — Call OpenAI API with Streaming
// ══════════════════════════════════════════════════════════════

$apiKey  = getenv('OPENAI_API_KEY') ?: '';
$baseUrl = getenv('OPENAI_BASE_URL') ?: 'https://www.genspark.ai/api/llm_proxy/v1';

if (empty($apiKey)) {
    // Fallback: read from yaml
    $yaml = @file_get_contents(getenv('HOME') . '/.genspark_llm.yaml');
    if ($yaml && preg_match('/api_key:\s*([^\s\n]+)/', $yaml, $m)) {
        $apiKey = trim($m[1]);
    }
    if ($yaml && preg_match('/base_url:\s*([^\s\n]+)/', $yaml, $m2)) {
        $baseUrl = trim($m2[1]);
    }
}

// For mode=summary, build auto question
if ($mode === 'summary') {
    $question = "Give me a comprehensive AI business intelligence summary for my shop today. "
        . "Analyze the sales performance, top products, inventory health, dead stock, loss risks, "
        . "category trends, and overall business health. Provide specific insights and 3 priority actions I should take right now.";
}

$messages = [
    ['role' => 'system', 'content' => $systemPrompt],
    ['role' => 'user',   'content' => $question],
];

$payload = json_encode([
    'model'       => 'gpt-5-mini',
    'messages'    => $messages,
    'stream'      => true,
    'max_tokens'  => 1200,
    'temperature' => 0.7,
]);

$ch = curl_init($baseUrl . '/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
        'Accept: text/event-stream',
    ],
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_WRITEFUNCTION  => function ($ch, $data) {
        // Parse SSE chunks and forward to client
        $lines = explode("\n", $data);
        foreach ($lines as $line) {
            $line = trim($line);
            if (str_starts_with($line, 'data: ')) {
                $jsonStr = substr($line, 6);
                if ($jsonStr === '[DONE]') {
                    echo "data: [DONE]\n\n";
                } else {
                    $obj = json_decode($jsonStr, true);
                    $content = $obj['choices'][0]['delta']['content'] ?? null;
                    if ($content !== null) {
                        echo "data: " . json_encode(['content' => $content]) . "\n\n";
                    }
                }
                if (ob_get_level()) ob_flush();
                flush();
            }
        }
        return strlen($data);
    },
    CURLOPT_TIMEOUT        => 90,
    CURLOPT_SSL_VERIFYPEER => false,
]);

curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo "data: " . json_encode(['error' => 'Connection error: ' . $err]) . "\n\n";
}
