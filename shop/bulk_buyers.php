<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = safeInt($_POST['buyer_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $business = sanitize($_POST['business_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $creditLimit = safeFloat($_POST['credit_limit'] ?? 0);
    
    if (($action === 'create' || $action === 'update') && !$name) {
        $msg = ['type'=>'error','text'=>'Name is required'];
    } elseif ($action === 'create') {
        $db->prepare("INSERT INTO bulk_buyers (shop_id, name, business_name, phone, email, city, address, credit_limit) VALUES (?,?,?,?,?,?,?,?)")->execute([$shopId, $name, $business, $phone, $email, $city, $address, $creditLimit]);
        $msg = ['type'=>'success','text'=>"Buyer '{$name}' added!"];
    } elseif ($action === 'update') {
        $db->prepare("UPDATE bulk_buyers SET name=?, business_name=?, phone=?, email=?, city=?, address=?, credit_limit=? WHERE id=? AND shop_id=?")->execute([$name, $business, $phone, $email, $city, $address, $creditLimit, $id, $shopId]);
        $msg = ['type'=>'success','text'=>'Buyer updated!'];
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM bulk_buyers WHERE id=? AND shop_id=?")->execute([$id, $shopId]);
        $msg = ['type'=>'success','text'=>'Buyer deleted.'];
    }
}

$stmt = $db->prepare("SELECT * FROM bulk_buyers WHERE shop_id=? ORDER BY total_purchases DESC");
$stmt->execute([$shopId]);
$buyers = $stmt->fetchAll();

shopHeader('Bulk Buyers', 'buyers');
?>
<?php if ($msg): ?><div class="alert alert-<?= $msg['type']==='error'?'danger':'success' ?> alert-dismissible fade show rounded-3"><i class="bi bi-<?= $msg['type']==='error'?'x-circle':'check-circle' ?>-fill me-2"></i><?= htmlspecialchars($msg['text']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="page-title"><i class="bi bi-building me-2 text-primary"></i>Bulk Buyers</h1>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#buyerModal" onclick="resetBuyerModal()"><i class="bi bi-plus me-1"></i>Add Buyer</button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Name / Business</th><th>Phone</th><th>City</th><th>Total Purchases</th><th>Credit Limit</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($buyers as $i => $b): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><div class="fw-semibold"><?= htmlspecialchars($b['name']) ?></div><?php if ($b['business_name']): ?><small class="text-muted"><?= htmlspecialchars($b['business_name']) ?></small><?php endif; ?></td>
                    <td><?= htmlspecialchars($b['phone'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($b['city'] ?? '-') ?></td>
                    <td class="fw-bold text-success"><?= formatCurrency($b['total_purchases']) ?></td>
                    <td><?= $b['credit_limit'] > 0 ? formatCurrency($b['credit_limit']) : '<span class="text-muted">-</span>' ?></td>
                    <td>
                        <button onclick="editBuyer(<?= htmlspecialchars(json_encode($b)) ?>)" class="btn btn-xs btn-outline-primary" style="padding:0.2rem 0.5rem;font-size:0.75rem;"><i class="bi bi-pencil"></i></button>
                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="delete"><input type="hidden" name="buyer_id" value="<?= $b['id'] ?>"><button type="submit" class="btn btn-xs btn-outline-danger" style="padding:0.2rem 0.5rem;font-size:0.75rem;" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($buyers)): ?><tr><td colspan="7" class="text-center py-4 text-muted">No bulk buyers added yet</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="buyerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="buyerModalTitle">Add Bulk Buyer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST"><input type="hidden" name="action" id="buyerAction" value="create"><input type="hidden" name="buyer_id" id="buyerId">
            <div class="modal-body"><div class="row g-3">
                <div class="col-md-6"><label class="form-label">Contact Name *</label><input type="text" class="form-control" name="name" id="bName" required></div>
                <div class="col-md-6"><label class="form-label">Business Name</label><input type="text" class="form-control" name="business_name" id="bBusiness"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone" id="bPhone"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" id="bEmail"></div>
                <div class="col-md-6"><label class="form-label">City</label><input type="text" class="form-control" name="city" id="bCity"></div>
                <div class="col-md-6"><label class="form-label">Credit Limit (PKR)</label><input type="number" class="form-control" name="credit_limit" id="bCredit" min="0" step="0.01" placeholder="0 = No credit"></div>
                <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" id="bAddress" rows="2"></textarea></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Buyer</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function resetBuyerModal() { document.getElementById('buyerAction').value='create'; document.getElementById('buyerModalTitle').textContent='Add Bulk Buyer'; ['buyerId','bName','bBusiness','bPhone','bEmail','bCity','bCredit','bAddress'].forEach(id => document.getElementById(id).value=''); }
function editBuyer(b) { document.getElementById('buyerAction').value='update'; document.getElementById('buyerModalTitle').textContent='Edit Buyer'; document.getElementById('buyerId').value=b.id; document.getElementById('bName').value=b.name; document.getElementById('bBusiness').value=b.business_name||''; document.getElementById('bPhone').value=b.phone||''; document.getElementById('bEmail').value=b.email||''; document.getElementById('bCity').value=b.city||''; document.getElementById('bCredit').value=b.credit_limit||''; document.getElementById('bAddress').value=b.address||''; new bootstrap.Modal(document.getElementById('buyerModal')).show(); }
</script>
<?php shopFooter(); ?>
