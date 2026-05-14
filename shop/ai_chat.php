<?php
/**
 * Stockora AI — Business Data Endpoint
 * Endpoint: POST /shop/ai_chat.php
 * Returns: JSON with live business data + system prompt + API config
 * OpenAI call is done directly from the browser (SSE streaming)
 */
require_once '../includes/functions.php';
requireShop();

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store');

$shopId = (int)$_SESSION['shop_id'];
$db     = getDB();
$today  = date('Y-m-d');

$input    = json_decode(file_get_contents('php://input'), true);
$question = trim($input['question'] ?? '');
$mode     = $input['mode'] ?? 'chat';

if (empty($question) && $mode === 'chat') {
    echo json_encode(['error' => 'No question provided']);
    exit;
}

// ══════════════════════════════════════════════════════════════
// STEP 1 — Collect Real Business Data
// ══════════════════════════════════════════════════════════════

// ── Shop info ─────────────────────────────────────────────────
$shopRow = $db->prepare("SELECT name FROM shops WHERE id=?");
$shopRow->execute([$shopId]);
$shopName = $shopRow->fetchColumn() ?: 'My Shop';

// ── 30-day sales stats ────────────────────────────────────────
$s30 = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev30, COALESCE(COUNT(*),0) txn30
     FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$s30->execute([$shopId, $today]);
$stats30 = $s30->fetch(PDO::FETCH_ASSOC);

$p30 = $db->prepare(
    "SELECT COALESCE(SUM(si.profit),0) prof30
     FROM sale_items si JOIN sales s ON s.id=si.sale_id
     WHERE s.shop_id=? AND DATE(s.sale_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$p30->execute([$shopId, $today]);
$stats30['prof30']   = (float)$p30->fetchColumn();
$stats30['margin30'] = $stats30['rev30'] > 0
    ? round($stats30['prof30'] / $stats30['rev30'] * 100, 1) : 0;

// ── 7-day stats ───────────────────────────────────────────────
$s7 = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev7, COALESCE(COUNT(*),0) txn7
     FROM sales WHERE shop_id=? AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 7 DAY)"
);
$s7->execute([$shopId, $today]);
$stats7 = $s7->fetch(PDO::FETCH_ASSOC);

// ── Today stats ───────────────────────────────────────────────
$st = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev_today, COALESCE(COUNT(*),0) txn_today
     FROM sales WHERE shop_id=? AND DATE(sale_date)=?"
);
$st->execute([$shopId, $today]);
$statsToday = $st->fetch(PDO::FETCH_ASSOC);

// ── Growth vs last month ──────────────────────────────────────
$slm = $db->prepare(
    "SELECT COALESCE(SUM(grand_total),0) rev_lm
     FROM sales WHERE shop_id=?
     AND DATE(sale_date)>=DATE_SUB(?,INTERVAL 60 DAY)
     AND DATE(sale_date)<DATE_SUB(?,INTERVAL 30 DAY)"
);
$slm->execute([$shopId, $today, $today]);
$revLM     = (float)$slm->fetchColumn();
$growthPct = $revLM > 0
    ? round(((float)$stats30['rev30'] - $revLM) / $revLM * 100, 1) : 0;

// ── Expenses 30d ──────────────────────────────────────────────
$exp = $db->prepare(
    "SELECT COALESCE(SUM(amount),0) exp30
     FROM expenses WHERE shop_id=? AND DATE(expense_date)>=DATE_SUB(?,INTERVAL 30 DAY)"
);
$exp->execute([$shopId, $today]);
$exp30      = (float)$exp->fetchColumn();
$netProfit30 = (float)$stats30['prof30'] - $exp30;

// ── Total products ────────────────────────────────────────────
$totProdRow = $db->prepare("SELECT COUNT(*) FROM products WHERE shop_id=? AND status='active'");
$totProdRow->execute([$shopId]);
$totalProducts = (int)$totProdRow->fetchColumn();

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
$topProducts = $topQ->fetchAll(PDO::FETCH_ASSOC);

// ── Low stock products ────────────────────────────────────────
$lowQ = $db->prepare(
    "SELECT name, stock_quantity, min_stock_alert, unit
     FROM products WHERE shop_id=? AND status='active'
     AND stock_quantity <= min_stock_alert AND min_stock_alert > 0
     ORDER BY stock_quantity ASC LIMIT 8"
);
$lowQ->execute([$shopId]);
$lowStockItems = $lowQ->fetchAll(PDO::FETCH_ASSOC);
$lowStockCount = count($lowStockItems);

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
$deadStock = $deadQ->fetchAll(PDO::FETCH_ASSOC);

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
$categories = $catQ->fetchAll(PDO::FETCH_ASSOC);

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
$lossRisk = $lossQ->fetchAll(PDO::FETCH_ASSOC);

// ══════════════════════════════════════════════════════════════
// STEP 2 — Build Rich System Prompt
// ══════════════════════════════════════════════════════════════

$topProductsText = '';
foreach ($topProducts as $i => $p) {
    $margin = $p['retail_price'] > 0
        ? round(($p['retail_price'] - $p['company_price']) / $p['retail_price'] * 100, 1) : 0;
    $topProductsText .= ($i + 1) . ". {$p['name']} — sold {$p['qty30']} units/30d, "
        . "{$p['qty7']} units/7d, margin {$margin}%, stock {$p['stock_quantity']} {$p['unit']}, "
        . "profit Rs." . number_format(round($p['profit30'])) . "/30d\n";
}
if (!$topProductsText) $topProductsText = "- No sales data available yet\n";

$lowStockText = '';
foreach ($lowStockItems as $l) {
    $lowStockText .= "- {$l['name']}: {$l['stock_quantity']} {$l['unit']} remaining (alert at {$l['min_stock_alert']})\n";
}
if (!$lowStockText) $lowStockText = "- No critical low stock alerts\n";

$deadStockText = '';
foreach ($deadStock as $d) {
    $lockedCapital = round($d['stock_quantity'] * $d['company_price']);
    $deadStockText .= "- {$d['name']}: {$d['stock_quantity']} {$d['unit']} unsold, Rs." . number_format($lockedCapital) . " capital locked\n";
}
if (!$deadStockText) $deadStockText = "- No significant dead stock detected\n";

$catText = '';
foreach ($categories as $c) {
    $catText .= "- {$c['cat_name']}: {$c['qty30']} units sold/30d, profit Rs." . number_format(round($c['profit30'])) . "\n";
}
if (!$catText) $catText = "- No category data available\n";

$lossText = '';
foreach ($lossRisk as $l) {
    $lossText .= "- {$l['name']}: selling Rs.{$l['retail_price']} vs cost Rs.{$l['company_price']}, 30d profit Rs." . number_format(round($l['profit30'])) . "\n";
}
if (!$lossText) $lossText = "- No loss-generating products detected\n";

$systemPrompt = "You are an expert AI Business Intelligence Analyst for a retail shop management system called \"Stockora POS Pro\".\n"
    . "You are embedded directly inside the shop owner's dashboard and have full access to their real business data.\n\n"
    . "Your job is to provide highly intelligent, data-driven, specific, and actionable business insights.\n"
    . "Never give generic advice. Always reference the actual numbers from the data provided.\n"
    . "Be professional but conversational. Responses should feel like a smart business advisor who knows this shop deeply.\n"
    . "Use Rs. for currency (Pakistani Rupees). Keep answers clear, structured, and impactful.\n"
    . "If asked about a metric you can calculate, calculate it and explain the implication.\n\n"
    . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
    . "LIVE BUSINESS DATA FOR: {$shopName}\n"
    . "Report Date: {$today}\n"
    . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
    . "📊 SALES PERFORMANCE:\n"
    . "• Today: Rs.{$statsToday['rev_today']} revenue, {$statsToday['txn_today']} transactions\n"
    . "• Last 7 days: Rs.{$stats7['rev7']} revenue, {$stats7['txn7']} transactions\n"
    . "• Last 30 days: Rs.{$stats30['rev30']} revenue, {$stats30['txn30']} transactions\n"
    . "• Last 30 days profit: Rs.{$stats30['prof30']}\n"
    . "• Profit margin (30d): {$stats30['margin30']}%\n"
    . "• Growth vs previous month: {$growthPct}%\n"
    . "• Monthly expenses: Rs.{$exp30}\n"
    . "• Net profit after expenses (30d): Rs.{$netProfit30}\n\n"
    . "📦 INVENTORY:\n"
    . "• Total active products: {$totalProducts}\n"
    . "• Low stock alerts: {$lowStockCount} products\n\n"
    . "🏆 TOP 10 PRODUCTS (Last 30 Days):\n{$topProductsText}\n"
    . "⚠️ LOW STOCK ALERTS:\n{$lowStockText}\n"
    . "💀 DEAD STOCK (Zero sales last 30d):\n{$deadStockText}\n"
    . "📂 CATEGORY PERFORMANCE:\n{$catText}\n"
    . "🚨 LOSS-RISK PRODUCTS:\n{$lossText}\n"
    . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n"
    . "When answering, structure your response clearly. Use bullet points, bold highlights for key numbers,\n"
    . "and end with 1–2 specific actionable recommendations based on the data above.";

// For summary mode — build auto question
if ($mode === 'summary') {
    $question = "Give me a comprehensive AI business intelligence summary for my shop today. "
        . "Analyze the sales performance, top products, inventory health, dead stock, loss risks, "
        . "category trends, and overall business health. Provide specific insights and 3 priority actions I should take right now.";
}

// ══════════════════════════════════════════════════════════════
// STEP 3 — Stream from local Node.js AI server (port 3001) as SSE
// ══════════════════════════════════════════════════════════════

// Switch to SSE output
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache, no-store');
header('X-Accel-Buffering: no');
header('Connection: keep-alive');

// Clear any output buffers
while (ob_get_level()) ob_end_clean();

set_time_limit(120);

$payload = json_encode([
    'model'       => 'gpt-5-mini',
    'messages'    => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user',   'content' => $question],
    ],
    'max_tokens'  => 1200,
    'temperature' => 0.7,
]);

$sock = @stream_socket_client('tcp://127.0.0.1:3001', $errno, $errstr, 5);
if (!$sock) {
    echo "data: " . json_encode(['error' => 'AI server unavailable. Please try again shortly.']) . "\n\n";
    echo "data: [DONE]\n\n";
    flush();
    exit;
}

$httpReq = "POST /stream HTTP/1.1\r\n"
         . "Host: 127.0.0.1:3001\r\n"
         . "Content-Type: application/json\r\n"
         . "Content-Length: " . strlen($payload) . "\r\n"
         . "Connection: close\r\n\r\n"
         . $payload;

fwrite($sock, $httpReq);
stream_set_timeout($sock, 90);

// Skip HTTP response headers — read until blank line
$headerDone = false;
$buf        = '';
while (!feof($sock)) {
    $byte = fread($sock, 1);
    if ($byte === false) break;
    $buf .= $byte;
    if (!$headerDone && strpos($buf, "\r\n\r\n") !== false) {
        $headerDone = true;
        // Check for chunked transfer or plain body start
        $buf = substr($buf, strpos($buf, "\r\n\r\n") + 4);
        break;
    }
}

// Stream SSE lines from the Node.js response body to the browser
$lineBuf = $buf;
while (!feof($sock)) {
    $chunk = fread($sock, 4096);
    if ($chunk === false || $chunk === '') break;

    // Handle chunked transfer encoding (strip chunk-size lines)
    // Simple passthrough: just forward data: lines as-is
    $lineBuf .= $chunk;

    // Extract and forward complete SSE lines
    while (($pos = strpos($lineBuf, "\n")) !== false) {
        $line    = substr($lineBuf, 0, $pos + 1);
        $lineBuf = substr($lineBuf, $pos + 1);

        // Skip chunked transfer encoding size lines (hex\r\n)
        $trimmed = trim($line);
        if (preg_match('/^[0-9a-fA-F]+$/', $trimmed)) continue;
        if ($trimmed === '') {
            echo "\n";
            flush();
            continue;
        }

        // Forward SSE data lines directly to browser
        if (strpos($trimmed, 'data:') === 0) {
            echo $trimmed . "\n";
            flush();
        }
    }
}

fclose($sock);
