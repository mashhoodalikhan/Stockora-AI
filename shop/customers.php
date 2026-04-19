<?php
require_once '../includes/functions.php';
requireShop();
require_once '../includes/shop_layout.php';

$shopId = (int)$_SESSION['shop_id'];
$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = safeInt($_POST['cust_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if ($action === 'create') {
        if (!$name) { $msg = ['type'=>'error','text'=>'Name required']; }
        else {
            $db->prepare("INSERT INTO customers (shop_id, name, phone, email, address, notes) VALUES (?,?,?,?,?,?)")->execute([$shopId, $name, $phone, $email, $address, $notes]);
            $msg = ['type'=>'success','text'=>"Customer '{$name}' added!"];
        }
    } elseif ($action === 'update') {
        $db->prepare("UPDATE customers SET name=?, phone=?, email=?, address=?, notes=? WHERE id=? AND shop_id=?")->execute([$name, $phone, $email, $address, $notes, $id, $shopId]);
        $msg = ['type'=>'success','text'=>'Customer updated!'];
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM customers WHERE id=? AND shop_id=?")->execute([$id, $shopId]);
        $msg = ['type'=>'success','text'=>'Customer deleted.'];
    }
}

$search = sanitize($_GET['search'] ?? '');
$q = "SELECT c.*, (SELECT COUNT(*) FROM sales WHERE customer_id=c.id) as sale_count FROM customers c WHERE c.shop_id=?";
$params = [$shopId];
if ($search) { $q .= " AND c.name LIKE ?"; $params[] = "%{$search}%"; }
$q .= " ORDER BY c.total_purchases DESC";
$stmt = $db->prepare($q);
$stmt->execute($params);
$customers = $stmt->fetchAll();

shopHeader('Customers', 'customers');
?>
<?php if ($msg): ?><div class="alert alert-<?= $msg['type']==='error'?'danger':'success' ?> alert-dismissible fade show rounded-3"><i class="bi bi-<?= $msg['type']==='error'?'x-circle':'check-circle' ?>-fill me-2"></i><?= htmlspecialchars($msg['text']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="page-title"><i class="bi bi-people me-2 text-primary"></i>Retail Customers</h1>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#custModal" onclick="resetModal()"><i class="bi bi-plus me-1"></i>Add Customer</button>
</div>

<div class="card mb-3"><div class="card-body p-3"><form method="GET" class="d-flex gap-2"><div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span><input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search customers..."></div><button type="submit" class="btn btn-primary">Search</button><a href="customers.php" class="btn btn-outline-secondary">Clear</a></form></div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Email</th><th>Total Purchases</th><th>Visits</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($customers as $i => $c): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><div class="fw-semibold"><?= htmlspecialchars($c['name']) ?></div><?php if ($c['address']): ?><small class="text-muted"><?= htmlspecialchars($c['address']) ?></small><?php endif; ?></td>
                    <td><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
                    <td><small><?= htmlspecialchars($c['email'] ?? '-') ?></small></td>
                    <td class="fw-bold text-success"><?= formatCurrency($c['total_purchases']) ?></td>
                    <td><span class="badge bg-light text-dark"><?= $c['visit_count'] ?></span></td>
                    <td>
                        <button onclick="editCust(<?= htmlspecialchars(json_encode($c)) ?>)" class="btn btn-xs btn-outline-primary" style="padding:0.2rem 0.5rem;font-size:0.75rem;"><i class="bi bi-pencil"></i></button>
                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="delete"><input type="hidden" name="cust_id" value="<?= $c['id'] ?>"><button type="submit" class="btn btn-xs btn-outline-danger" style="padding:0.2rem 0.5rem;font-size:0.75rem;" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($customers)): ?><tr><td colspan="7" class="text-center py-4 text-muted">No customers found</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="custModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="custModalTitle">Add Customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST"><input type="hidden" name="action" id="custAction" value="create"><input type="hidden" name="cust_id" id="custId">
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Name *</label><input type="text" class="form-control" name="name" id="custName" required></div>
                    <div class="col-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone" id="custPhone"></div>
                    <div class="col-12"><label class="form-label">Email</label><input type="email" class="form-control" name="email" id="custEmail"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" id="custAddress" rows="2"></textarea></div>
                    <div class="col-12"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" id="custNotes"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function resetModal() { document.getElementById('custAction').value='create'; document.getElementById('custModalTitle').textContent='Add Customer'; document.getElementById('custId').value=''; ['custName','custPhone','custEmail','custAddress','custNotes'].forEach(id => document.getElementById(id).value=''); }
function editCust(c) { document.getElementById('custAction').value='update'; document.getElementById('custModalTitle').textContent='Edit Customer'; document.getElementById('custId').value=c.id; document.getElementById('custName').value=c.name; document.getElementById('custPhone').value=c.phone||''; document.getElementById('custEmail').value=c.email||''; document.getElementById('custAddress').value=c.address||''; document.getElementById('custNotes').value=c.notes||''; new bootstrap.Modal(document.getElementById('custModal')).show(); }
</script>
<?php shopFooter(); ?>
