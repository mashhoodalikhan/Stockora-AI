<?php
require_once '../includes/functions.php';
requireAdmin();
require_once '../includes/admin_layout.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$shopId = safeInt($_GET['id'] ?? 0);
$msg = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'create_shop') {
        $name = sanitize($_POST['shop_name'] ?? '');
        $ownerName = sanitize($_POST['owner_name'] ?? '');
        $email = strtolower(trim($_POST['owner_email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $subMonths = safeInt($_POST['sub_months'] ?? 1);
        
        if (!$name || !$email || !$password) {
            $msg = ['type' => 'error', 'text' => 'Shop name, email and password are required.'];
        } else {
            // Check email unique
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $msg = ['type' => 'error', 'text' => 'Email already in use.'];
            } else {
                // Handle logo upload
                $logo = null;
                if (!empty($_FILES['logo']['name'])) {
                    $logo = uploadLogo($_FILES['logo'], 'shop');
                }
                
                $db->beginTransaction();
                try {
                    // Create shop
                    $stmt = $db->prepare("INSERT INTO shops (name, owner_name, email, phone, address, city, logo, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                    $stmt->execute([$name, $ownerName, $email, $phone, $address, $city, $logo]);
                    $newShopId = $db->lastInsertId();
                    
                    // Create user
                    $stmt = $db->prepare("INSERT INTO users (shop_id, name, email, password, role, status) VALUES (?, ?, ?, ?, 'owner', 'active')");
                    $stmt->execute([$newShopId, $ownerName, $email, hashPassword($password)]);
                    
                    // Create subscription
                    if ($subMonths > 0) {
                        $startDate = date('Y-m-d');
                        $endDate = date('Y-m-d', strtotime("+{$subMonths} months"));
                        $amount = SUBSCRIPTION_PRICE * $subMonths;
                        $stmt = $db->prepare("INSERT INTO subscriptions (shop_id, plan_name, amount, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, 'active', ?)");
                        $stmt->execute([$newShopId, 'Monthly x'.$subMonths, $amount, $startDate, $endDate, $_SESSION['admin_id']]);
                        $subId = $db->lastInsertId();
                        
                        // Record payment
                        $stmt = $db->prepare("INSERT INTO payments (shop_id, subscription_id, amount, payment_date, status, created_by) VALUES (?, ?, ?, ?, 'completed', ?)");
                        $stmt->execute([$newShopId, $subId, $amount, $startDate, $_SESSION['admin_id']]);
                    }
                    
                    $db->commit();
                    $msg = ['type' => 'success', 'text' => "Shop '{$name}' created successfully! Login: {$email} / {$password}"];
                    $action = 'list';
                } catch (Exception $e) {
                    $db->rollback();
                    $msg = ['type' => 'error', 'text' => 'Error: ' . $e->getMessage()];
                }
            }
        }
    }
    
    if ($postAction === 'update_shop') {
        $id = safeInt($_POST['shop_id'] ?? 0);
        $name = sanitize($_POST['shop_name'] ?? '');
        $ownerName = sanitize($_POST['owner_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['active','inactive','suspended']) ? $_POST['status'] : 'active';
        $newPassword = $_POST['new_password'] ?? '';
        
        $logo = null;
        if (!empty($_FILES['logo']['name'])) {
            $logo = uploadLogo($_FILES['logo'], 'shop');
        }
        
        $db->beginTransaction();
        try {
            if ($logo) {
                $db->prepare("UPDATE shops SET name=?, owner_name=?, phone=?, address=?, city=?, status=?, logo=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$name, $ownerName, $phone, $address, $city, $status, $logo, $id]);
            } else {
                $db->prepare("UPDATE shops SET name=?, owner_name=?, phone=?, address=?, city=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$name, $ownerName, $phone, $address, $city, $status, $id]);
            }
            
            if ($newPassword) {
                $db->prepare("UPDATE users SET password=? WHERE shop_id=? AND role='owner'")->execute([hashPassword($newPassword), $id]);
            }
            
            $db->commit();
            $msg = ['type' => 'success', 'text' => 'Shop updated successfully!'];
            $action = 'list';
        } catch (Exception $e) {
            $db->rollback();
            $msg = ['type' => 'error', 'text' => 'Update failed: ' . $e->getMessage()];
        }
    }
    
    if ($postAction === 'delete_shop') {
        $id = safeInt($_POST['shop_id'] ?? 0);
        $db->prepare("DELETE FROM shops WHERE id=?")->execute([$id]);
        $msg = ['type' => 'success', 'text' => 'Shop deleted.'];
        $action = 'list';
    }
    
    if ($postAction === 'toggle_status') {
        $id = safeInt($_POST['shop_id'] ?? 0);
        $db->prepare("UPDATE shops SET status = CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([$id]);
        header('Location: /admin/shops.php?msg=Status+updated&type=success');
        exit;
    }
}

// Get shop for edit
$editShop = null;
if ($action === 'edit' && $shopId) {
    $editShop = $db->prepare("SELECT s.*, u.email as owner_email FROM shops s LEFT JOIN users u ON u.shop_id=s.id AND u.role='owner' WHERE s.id=?")->execute([$shopId]) ? null : null;
    $stmt = $db->prepare("SELECT s.*, u.email as owner_email FROM shops s LEFT JOIN users u ON u.shop_id=s.id AND u.role='owner' WHERE s.id=?");
    $stmt->execute([$shopId]);
    $editShop = $stmt->fetch();
}

// Get all shops
$shops = $db->query("SELECT s.*, u.email as owner_email, u.last_login,
    (SELECT sub.status FROM subscriptions sub WHERE sub.shop_id=s.id ORDER BY sub.end_date DESC LIMIT 1) as sub_status,
    (SELECT sub.end_date FROM subscriptions sub WHERE sub.shop_id=s.id ORDER BY sub.end_date DESC LIMIT 1) as sub_end,
    (SELECT COUNT(*) FROM sales WHERE shop_id=s.id) as total_sales,
    (SELECT COUNT(*) FROM products WHERE shop_id=s.id) as total_products
    FROM shops s LEFT JOIN users u ON u.shop_id=s.id AND u.role='owner'
    ORDER BY s.created_at DESC")->fetchAll();

adminHeader('Manage Shops', 'shops');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show rounded-3">
    <i class="bi bi-<?= $msg['type'] === 'error' ? 'x-circle' : 'check-circle' ?>-fill me-2"></i>
    <?= htmlspecialchars($msg['text']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-shop me-2 text-primary"></i>Manage Shops</h1>
        <p class="page-subtitle"><?= count($shops) ?> shops registered on the platform</p>
    </div>
    <button class="btn btn-primary" onclick="showCreateModal()">
        <i class="bi bi-plus-circle me-1"></i>Create New Shop
    </button>
</div>

<!-- Search -->
<div class="card mb-3">
    <div class="card-body p-3">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" id="shopSearch" placeholder="Search shops by name, email, city..." oninput="filterTable('shopSearch','shopsTable')">
        </div>
    </div>
</div>

<!-- Shops Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table" id="shopsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Shop</th>
                    <th>Owner / Email</th>
                    <th>City</th>
                    <th>Subscription</th>
                    <th>Expires</th>
                    <th>Sales</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shops as $i => $shop): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($shop['logo']): ?>
                            <img src="/assets/uploads/<?= htmlspecialchars($shop['logo']) ?>" width="36" height="36" style="border-radius:8px;object-fit:cover;" alt="">
                            <?php else: ?>
                            <div style="width:36px;height:36px;background:linear-gradient(135deg,#6C63FF,#3ECFCF);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;">
                                <?= strtoupper(substr($shop['name'],0,2)) ?>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars($shop['name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($shop['phone'] ?? '') ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div><?= htmlspecialchars($shop['owner_name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($shop['owner_email'] ?? '') ?></small>
                    </td>
                    <td><?= htmlspecialchars($shop['city'] ?? '-') ?></td>
                    <td>
                        <?php
                        $subSt = $shop['sub_status'];
                        if ($shop['sub_end'] && $shop['sub_end'] < date('Y-m-d')) $subSt = 'expired';
                        $cls = match($subSt) { 'active'=>'status-active','expired'=>'status-expired','pending'=>'status-pending',default=>'status-inactive' };
                        ?>
                        <span class="badge <?= $cls ?>"><?= ucfirst($subSt ?: 'None') ?></span>
                    </td>
                    <td><small><?= $shop['sub_end'] ? date('d M Y', strtotime($shop['sub_end'])) : '-' ?></small></td>
                    <td><span class="badge bg-light text-dark"><?= $shop['total_sales'] ?></span></td>
                    <td><span class="badge bg-light text-dark"><?= $shop['total_products'] ?></span></td>
                    <td>
                        <span class="badge <?= $shop['status']==='active'?'status-active':'status-inactive' ?>"><?= ucfirst($shop['status']) ?></span>
                    </td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <button onclick="editShop(<?= htmlspecialchars(json_encode($shop)) ?>)" class="btn btn-xs btn-outline-primary" style="padding:0.2rem 0.5rem;font-size:0.75rem;" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="/admin/subscriptions.php?shop_id=<?= $shop['id'] ?>" class="btn btn-xs btn-outline-success" style="padding:0.2rem 0.5rem;font-size:0.75rem;" title="Subscription">
                                <i class="bi bi-calendar-plus"></i>
                            </a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="shop_id" value="<?= $shop['id'] ?>">
                                <button type="submit" class="btn btn-xs btn-outline-warning" style="padding:0.2rem 0.5rem;font-size:0.75rem;" title="Toggle Status">
                                    <i class="bi bi-toggle-<?= $shop['status']==='active'?'on':'off' ?>"></i>
                                </button>
                            </form>
                            <button onclick="deleteShop(<?= $shop['id'] ?>, '<?= htmlspecialchars($shop['name']) ?>')" class="btn btn-xs btn-outline-danger" style="padding:0.2rem 0.5rem;font-size:0.75rem;" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($shops)): ?>
                <tr><td colspan="10" class="text-center py-5">
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-shop"></i></div>
                        <h5>No Shops Yet</h5>
                        <p class="text-muted">Create your first shop to get started</p>
                        <button class="btn btn-primary" onclick="showCreateModal()"><i class="bi bi-plus me-1"></i>Create Shop</button>
                    </div>
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Shop Modal -->
<div class="modal fade" id="createShopModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shop me-2"></i>Create New Shop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="createShopForm">
                <input type="hidden" name="action" value="create_shop">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Shop Name *</label>
                            <input type="text" class="form-control" name="shop_name" required placeholder="e.g. Ahmed General Store">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Owner Name *</label>
                            <input type="text" class="form-control" name="owner_name" required placeholder="e.g. Muhammad Ahmed">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Owner Email (Login) *</label>
                            <input type="email" class="form-control" name="owner_email" required placeholder="owner@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password *</label>
                            <input type="text" class="form-control" name="password" required placeholder="Set login password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="text" class="form-control" name="phone" placeholder="03XX-XXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" placeholder="e.g. Lahore">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Shop Address</label>
                            <textarea class="form-control" name="address" rows="2" placeholder="Full shop address"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subscription (Months)</label>
                            <select class="form-select" name="sub_months">
                                <option value="0">No subscription now</option>
                                <option value="1" selected>1 Month - Rs. 10,000</option>
                                <option value="3">3 Months - Rs. 30,000</option>
                                <option value="6">6 Months - Rs. 60,000</option>
                                <option value="12">12 Months - Rs. 120,000</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Shop Logo</label>
                            <input type="file" class="form-control" name="logo" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Create Shop</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Shop Modal -->
<div class="modal fade" id="editShopModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Shop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_shop">
                <input type="hidden" name="shop_id" id="editShopId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Shop Name *</label>
                            <input type="text" class="form-control" name="shop_name" id="editShopName" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Owner Name</label>
                            <input type="text" class="form-control" name="owner_name" id="editOwnerName">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" id="editPhone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" id="editCity">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" id="editAddress" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="editStatus">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Logo (optional)</label>
                            <input type="file" class="form-control" name="logo" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Change Password (leave empty to keep current)</label>
                            <input type="text" class="form-control" name="new_password" placeholder="New password for shop owner">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteShopModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <i class="bi bi-trash-fill text-danger" style="font-size:3rem;"></i>
                <h5 class="mt-3 mb-2">Delete Shop?</h5>
                <p class="text-muted mb-1">Shop: <strong id="deleteShopName"></strong></p>
                <p class="text-muted small mb-4">This will delete all products, sales, and data for this shop.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="delete_shop">
                    <input type="hidden" name="shop_id" id="deleteShopId">
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showCreateModal() {
    new bootstrap.Modal(document.getElementById('createShopModal')).show();
}

function editShop(shop) {
    document.getElementById('editShopId').value = shop.id;
    document.getElementById('editShopName').value = shop.name;
    document.getElementById('editOwnerName').value = shop.owner_name || '';
    document.getElementById('editPhone').value = shop.phone || '';
    document.getElementById('editCity').value = shop.city || '';
    document.getElementById('editAddress').value = shop.address || '';
    document.getElementById('editStatus').value = shop.status || 'active';
    new bootstrap.Modal(document.getElementById('editShopModal')).show();
}

function deleteShop(id, name) {
    document.getElementById('deleteShopId').value = id;
    document.getElementById('deleteShopName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteShopModal')).show();
}
</script>

<?php adminFooter(); ?>
