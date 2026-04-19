<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$db = getDB();
$msg = '';
$preProductId = safeInt($_GET['product_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = safeInt($_POST['product_id'] ?? 0);
    $qty = safeInt($_POST['quantity'] ?? 0);
    $unitPrice = safeFloat($_POST['unit_price'] ?? 0);
    $supplier = sanitize($_POST['supplier_name'] ?? '');
    $purchaseDate = $_POST['purchase_date'] ?? date('Y-m-d');
    $invoiceNo = sanitize($_POST['invoice_no'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!$productId || $qty <= 0) {
        $msg = ['type'=>'error','text'=>'Product and quantity are required'];
    } else {
        $db->beginTransaction();
        try {
            // Check product belongs to shop
            $p = $db->prepare("SELECT * FROM products WHERE id=? AND shop_id=?");
            $p->execute([$productId, $shopId]);
            $product = $p->fetch();
            if (!$product) throw new Exception("Product not found");
            
            $total = $qty * $unitPrice;
            
            // Insert purchase
            $db->prepare("INSERT INTO purchases (shop_id, product_id, supplier_name, quantity, unit_price, total_amount, purchase_date, invoice_no, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)")
               ->execute([$shopId, $productId, $supplier, $qty, $unitPrice, $total, $purchaseDate, $invoiceNo, $notes, $_SESSION['user_id']]);
            
            $beforeQty = $product['stock_quantity'];
            $afterQty = $beforeQty + $qty;
            
            // Update stock
            $db->prepare("UPDATE products SET stock_quantity=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$afterQty, $productId]);
            
            // Stock movement
            $db->prepare("INSERT INTO stock_movements (shop_id, product_id, movement_type, quantity, before_quantity, after_quantity, notes, created_by) VALUES (?,?,'purchase',?,?,?,?,?)")
               ->execute([$shopId, $productId, $qty, $beforeQty, $afterQty, "Purchase from: {$supplier}", $_SESSION['user_id']]);
            
            // Update company price if provided
            if ($unitPrice > 0) {
                $db->prepare("UPDATE products SET company_price=? WHERE id=?")->execute([$unitPrice, $productId]);
            }
            
            $db->commit();
            $msg = ['type'=>'success','text'=>"Stock updated! {$product['name']} stock: {$beforeQty} → {$afterQty}"];
        } catch (Exception $e) {
            $db->rollback();
            $msg = ['type'=>'error','text'=>'Error: ' . $e->getMessage()];
        }
    }
}

$products = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.shop_id=? AND p.status='active' ORDER BY p.name");
$products->execute([$shopId]);
$products = $products->fetchAll();

$purchases = $db->prepare("SELECT pur.*, p.name as product_name FROM purchases pur JOIN products p ON p.id=pur.product_id WHERE pur.shop_id=? ORDER BY pur.created_at DESC LIMIT 30");
$purchases->execute([$shopId]);
$purchases = $purchases->fetchAll();

shopHeader('Purchase Entry', 'purchases');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type']==='error'?'danger':'success' ?> alert-dismissible fade show rounded-3">
    <i class="bi bi-<?= $msg['type']==='error'?'x-circle':'check-circle' ?>-fill me-2"></i>
    <?= htmlspecialchars($msg['text']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-truck me-2 text-primary"></i>Purchase Entry</h1>
    <p class="page-subtitle">Add stock through purchase entries</p>
</div>

<div class="row g-3">
    <!-- Purchase Form -->
    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2 text-success"></i>New Purchase Entry</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <select class="form-select" name="product_id" id="productSel" required onchange="updateProductInfo(this)">
                            <option value="">Select product...</option>
                            <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>" 
                                    data-stock="<?= $p['stock_quantity'] ?>"
                                    data-price="<?= $p['company_price'] ?>"
                                    data-unit="<?= htmlspecialchars($p['unit']) ?>"
                                    <?= $preProductId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['cat_name'] ?? '') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="currentStockInfo" class="mt-1 small text-muted"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Quantity *</label>
                            <input type="number" class="form-control" name="quantity" id="purQty" min="1" required placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Unit Price (Rs.)</label>
                            <input type="number" class="form-control" name="unit_price" id="purUnitPrice" min="0" step="0.01" placeholder="0.00" oninput="calcTotal()">
                        </div>
                    </div>
                    <div class="mb-2 mt-2">
                        <div class="bg-light rounded p-2 text-center">
                            <small class="text-muted">Total Amount:</small>
                            <div class="fw-bold text-primary" id="purTotal">Rs. 0.00</div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Supplier Name</label>
                        <input type="text" class="form-control" name="supplier_name" placeholder="Supplier / vendor name">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Invoice No.</label>
                            <input type="text" class="form-control" name="invoice_no" placeholder="Supplier invoice #">
                        </div>
                    </div>
                    <div class="mt-2">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100 mt-3">
                        <i class="bi bi-plus-circle me-1"></i>Add Stock Entry
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Purchase History -->
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Purchases (Last 30)</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th><th>Supplier</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($purchases as $pur): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($pur['product_name']) ?></td>
                            <td class="text-success fw-bold">+<?= $pur['quantity'] ?></td>
                            <td><?= formatCurrency($pur['unit_price']) ?></td>
                            <td class="fw-bold"><?= formatCurrency($pur['total_amount']) ?></td>
                            <td><small><?= htmlspecialchars($pur['supplier_name'] ?: '-') ?></small></td>
                            <td><small><?= date('d M', strtotime($pur['purchase_date'])) ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($purchases)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No purchases yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
function updateProductInfo(sel) {
    const opt = sel.options[sel.selectedIndex];
    const stock = opt.dataset.stock;
    const price = opt.dataset.price;
    const info = document.getElementById('currentStockInfo');
    if (sel.value) {
        info.textContent = `Current stock: ${stock} ${opt.dataset.unit}`;
        if (price > 0) document.getElementById('purUnitPrice').value = price;
        calcTotal();
    } else { info.textContent = ''; }
}
function calcTotal() {
    const qty = parseFloat(document.getElementById('purQty').value) || 0;
    const price = parseFloat(document.getElementById('purUnitPrice').value) || 0;
    document.getElementById('purTotal').textContent = 'Rs. ' + (qty * price).toFixed(2);
}
document.getElementById('purQty').addEventListener('input', calcTotal);
if (<?= $preProductId ?>) {
    const sel = document.getElementById('productSel');
    if (sel.value) updateProductInfo(sel);
}
</script>
<?php shopFooter(); ?>
