<?php
require_once '../includes/functions.php';
requireShopLogin();
$shopId   = $_SESSION['shop_id']   ?? 1;
$shopName = $_SESSION['shop_name'] ?? 'My Shop';
$pageTitle = 'Online Orders';

// Status filter
$statusFilter = $_GET['status'] ?? 'all';

shopHeader($pageTitle, 'online_orders');
?>

<style>
/* ══════════════════════════════════════════
   ONLINE ORDERS — Commerce Cloud
   ══════════════════════════════════════════ */
:root {
  --oo-teal:   #06B6D4;
  --oo-cyan:   #22D3EE;
  --oo-purple: #7C3AED;
  --oo-violet: #8B5CF6;
  --oo-green:  #10B981;
  --oo-gold:   #F59E0B;
  --oo-red:    #EF4444;
  --oo-glass:  rgba(255,255,255,.04);
  --oo-border: rgba(14,206,206,.12);
}

/* ── Header ── */
.oo-header {
  background: linear-gradient(135deg, rgba(6,182,212,.1), rgba(124,58,237,.07));
  border: 1px solid rgba(6,182,212,.15);
  border-radius: 20px; padding: 1.75rem 2rem;
  margin-bottom: 1.75rem; position: relative; overflow: hidden;
}

/* ── Metric Cards ── */
.oo-metric {
  background: var(--oo-glass);
  border: 1px solid var(--oo-border);
  border-radius: 15px; padding: 1.25rem 1.4rem;
  transition: all .3s;
}
.oo-metric:hover { border-color: rgba(6,182,212,.25); transform: translateY(-2px); }
.oo-metric-icon {
  width: 40px; height: 40px; border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem; margin-bottom: .85rem;
}
.oo-metric-num { font-size: 1.6rem; font-weight: 900; color: #fff; line-height: 1; }
.oo-metric-lbl { font-size: .73rem; color: var(--text2); margin-top: .25rem; }

/* ── Status Tabs ── */
.order-status-tabs {
  display: flex; gap: .5rem; flex-wrap: wrap;
  margin-bottom: 1.5rem;
}
.ost-tab {
  background: var(--oo-glass);
  border: 1px solid rgba(255,255,255,.08);
  border-radius: 30px; padding: .38rem 1rem;
  font-size: .78rem; font-weight: 700; color: var(--text2);
  cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: .4rem;
  text-decoration: none;
}
.ost-tab:hover { border-color: rgba(6,182,212,.3); color: rgba(255,255,255,.8); }
.ost-tab.active {
  background: linear-gradient(135deg, rgba(6,182,212,.15), rgba(124,58,237,.1));
  border-color: rgba(6,182,212,.35); color: var(--oo-cyan);
}
.ost-count {
  background: rgba(255,255,255,.1); color: rgba(255,255,255,.5);
  border-radius: 20px; padding: .04rem .42rem; font-size: .68rem;
}

/* ── Search / Filter Bar ── */
.oo-action-bar {
  display: flex; align-items: center; gap: .75rem;
  flex-wrap: wrap; margin-bottom: 1.25rem;
}
.oo-search {
  flex: 1; min-width: 200px;
  background: rgba(255,255,255,.06);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 11px; padding: .6rem 1rem;
  color: rgba(255,255,255,.85); font-size: .85rem;
  display: flex; align-items: center; gap: .6rem;
}
.oo-search input {
  background: none; border: none; outline: none;
  color: rgba(255,255,255,.85); font-size: .85rem; flex: 1;
  font-family: 'Inter', sans-serif;
}
.oo-search input::placeholder { color: rgba(255,255,255,.3); }

/* ── Orders Table / Cards ── */
.orders-table-wrap {
  background: var(--oo-glass);
  border: 1px solid var(--oo-border);
  border-radius: 16px; overflow: hidden;
}
.orders-table {
  width: 100%; border-collapse: collapse;
  font-size: .83rem;
}
.orders-table th {
  background: rgba(6,182,212,.05);
  padding: .85rem 1rem;
  font-size: .72rem; font-weight: 800;
  color: rgba(255,255,255,.4); text-transform: uppercase;
  letter-spacing: .6px; text-align: left;
  border-bottom: 1px solid var(--oo-border);
  white-space: nowrap;
}
.orders-table td {
  padding: .9rem 1rem;
  border-bottom: 1px solid rgba(255,255,255,.04);
  color: rgba(255,255,255,.78);
  vertical-align: middle;
}
.orders-table tr:last-child td { border-bottom: none; }
.orders-table tr:hover td { background: rgba(255,255,255,.025); }

/* Order status badges */
.order-status {
  display: inline-flex; align-items: center; gap: .35rem;
  font-size: .7rem; font-weight: 800; padding: .2rem .65rem;
  border-radius: 20px; letter-spacing: .2px; white-space: nowrap;
}
.os-pending    { background: rgba(245,158,11,.15); color: #FCD34D; border: 1px solid rgba(245,158,11,.25); }
.os-confirmed  { background: rgba(14,165,233,.15); color: #38BDF8; border: 1px solid rgba(14,165,233,.25); }
.os-processing { background: rgba(124,58,237,.15); color: #A78BFA; border: 1px solid rgba(124,58,237,.25); }
.os-shipped    { background: rgba(6,182,212,.15);  color: #22D3EE; border: 1px solid rgba(6,182,212,.25); }
.os-delivered  { background: rgba(16,185,129,.15); color: #34D399; border: 1px solid rgba(16,185,129,.25); }
.os-cancelled  { background: rgba(239,68,68,.1);   color: #F87171; border: 1px solid rgba(239,68,68,.2); }
.os-refunded   { background: rgba(156,163,175,.1); color: #9CA3AF; border: 1px solid rgba(156,163,175,.2); }

.order-dot {
  width: 7px; height: 7px; border-radius: 50%; display: inline-block;
}
.dot-pending    { background: #FCD34D; }
.dot-confirmed  { background: #38BDF8; }
.dot-processing { background: #A78BFA; animation: pulseOO 2s ease-in-out infinite; }
.dot-shipped    { background: #22D3EE; }
.dot-delivered  { background: #34D399; }
.dot-cancelled  { background: #F87171; }
@keyframes pulseOO { 0%,100%{opacity:1} 50%{opacity:.4} }

/* Action buttons */
.tbl-action {
  background: rgba(255,255,255,.06);
  border: 1px solid rgba(255,255,255,.1);
  color: rgba(255,255,255,.6);
  border-radius: 7px; padding: .28rem .65rem;
  font-size: .72rem; font-weight: 700;
  cursor: pointer; transition: all .2s;
  display: inline-flex; align-items: center; gap: .3rem;
}
.tbl-action:hover { background: rgba(255,255,255,.1); color: #fff; border-color: rgba(255,255,255,.2); }
.tbl-action.primary { background: rgba(6,182,212,.12); color: #22D3EE; border-color: rgba(6,182,212,.25); }
.tbl-action.primary:hover { background: rgba(6,182,212,.22); }

/* Empty state */
.orders-empty {
  text-align: center; padding: 4rem 2rem;
}
.orders-empty-icon {
  width: 80px; height: 80px; border-radius: 20px;
  background: rgba(6,182,212,.1);
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem; color: var(--oo-teal);
  margin: 0 auto 1.5rem;
}

/* Order detail panel (slide-in) */
.order-detail-panel {
  display: none; position: fixed; top: 0; right: 0; bottom: 0; width: 420px;
  background: rgba(10,8,30,.97); backdrop-filter: blur(24px);
  border-left: 1px solid rgba(6,182,212,.2);
  z-index: 9000; overflow-y: auto;
  padding: 1.5rem; box-shadow: -20px 0 60px rgba(0,0,0,.5);
  transition: transform .35s cubic-bezier(.4,0,.2,1);
  transform: translateX(100%);
}
.order-detail-panel.open { display: block; transform: translateX(0); }
.panel-close {
  position: sticky; top: 0; z-index: 10;
  background: none; border: none; color: var(--text2);
  font-size: 1.1rem; cursor: pointer; float: right; margin-bottom: .5rem;
  padding: .25rem;
}
.panel-section-title {
  font-size: .72rem; font-weight: 800; color: rgba(255,255,255,.4);
  text-transform: uppercase; letter-spacing: .6px;
  margin: 1.25rem 0 .75rem;
  padding-bottom: .5rem; border-bottom: 1px solid rgba(255,255,255,.06);
}

/* Timeline */
.order-timeline { position: relative; padding-left: 1.5rem; }
.order-timeline::before { content:''; position:absolute;left:7px;top:0;bottom:0;width:2px;background:rgba(255,255,255,.07); }
.tl-item { position: relative; margin-bottom: 1rem; }
.tl-dot {
  position: absolute; left: -1.5rem; top: .2rem;
  width: 14px; height: 14px; border-radius: 50%;
  border: 2px solid rgba(255,255,255,.15);
  background: rgba(10,8,30,.9);
}
.tl-dot.done { background: #34D399; border-color: #34D399; }
.tl-dot.current { background: #A78BFA; border-color: #A78BFA; animation: pulseOO 2s ease-in-out infinite; }
.tl-label { font-size: .8rem; font-weight: 700; color: rgba(255,255,255,.75); }
.tl-time  { font-size: .7rem; color: var(--text2); }

/* Responsive */
@media(max-width: 992px) {
  .orders-table th:nth-child(3),
  .orders-table td:nth-child(3),
  .orders-table th:nth-child(5),
  .orders-table td:nth-child(5) { display: none; }
}
@media(max-width: 768px) {
  .oo-header { padding: 1.25rem 1rem; }
  .order-detail-panel { width: 100%; border-left: none; border-top: 1px solid rgba(6,182,212,.2); top: auto; height: 80vh; bottom: 0; transform: translateY(100%); }
  .order-detail-panel.open { transform: translateY(0); }
  .orders-table th:nth-child(4),
  .orders-table td:nth-child(4) { display: none; }
}
@media(max-width: 576px) {
  .oo-action-bar { flex-direction: column; align-items: stretch; }
  .oo-search { min-width: 100%; }
}
</style>

<div class="page-content">
<div class="container-fluid px-3 px-md-4">

  <!-- ══ PAGE HEADER ══ -->
  <div class="oo-header">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1rem">
      <div>
        <a href="/shop/commerce_cloud.php" style="color:var(--text2);text-decoration:none;font-size:.78rem;display:inline-flex;align-items:center;gap:.35rem;margin-bottom:.6rem">
          <i class="bi bi-arrow-left"></i> Commerce Cloud
        </a>
        <div style="display:inline-flex;align-items:center;gap:.4rem;background:rgba(6,182,212,.1);border:1px solid rgba(6,182,212,.2);border-radius:30px;padding:.25rem .8rem;font-size:.67rem;font-weight:700;color:#22D3EE;letter-spacing:.5px;text-transform:uppercase;margin-bottom:.5rem">
          <i class="bi bi-bag-check-fill"></i> Online Orders
        </div>
        <h1 style="font-size:1.65rem;font-weight:900;color:#fff;letter-spacing:-.7px;margin:0">Order Management</h1>
        <p style="font-size:.85rem;color:var(--text2);margin-top:.3rem">All online orders from your ecommerce store appear here in real-time</p>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-sm" style="background:rgba(6,182,212,.12);color:#22D3EE;border:1px solid rgba(6,182,212,.25);font-size:.78rem;font-weight:700;display:flex;align-items:center;gap:.4rem">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
        <button class="btn btn-sm" style="background:rgba(16,185,129,.1);color:#34D399;border:1px solid rgba(16,185,129,.2);font-size:.78rem;font-weight:700;display:flex;align-items:center;gap:.4rem">
          <i class="bi bi-download"></i> Export
        </button>
      </div>
    </div>
  </div>

  <!-- ══ METRICS ══ -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="oo-metric">
        <div class="oo-metric-icon" style="background:rgba(6,182,212,.15)"><i class="bi bi-bag-check-fill" style="color:#22D3EE"></i></div>
        <div class="oo-metric-num">0</div>
        <div class="oo-metric-lbl">Total Orders</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="oo-metric">
        <div class="oo-metric-icon" style="background:rgba(245,158,11,.15)"><i class="bi bi-hourglass-split" style="color:#FCD34D"></i></div>
        <div class="oo-metric-num">0</div>
        <div class="oo-metric-lbl">Pending Orders</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="oo-metric">
        <div class="oo-metric-icon" style="background:rgba(16,185,129,.15)"><i class="bi bi-currency-exchange" style="color:#34D399"></i></div>
        <div class="oo-metric-num">Rs.0</div>
        <div class="oo-metric-lbl">Online Revenue</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="oo-metric">
        <div class="oo-metric-icon" style="background:rgba(124,58,237,.15)"><i class="bi bi-truck" style="color:#A78BFA"></i></div>
        <div class="oo-metric-num">0</div>
        <div class="oo-metric-lbl">In Delivery</div>
      </div>
    </div>
  </div>

  <!-- ══ STATUS TABS ══ -->
  <div class="order-status-tabs">
    <a href="?status=all"        class="ost-tab <?= $statusFilter==='all'       ?'active':'' ?>">All Orders <span class="ost-count">0</span></a>
    <a href="?status=pending"    class="ost-tab <?= $statusFilter==='pending'   ?'active':'' ?>"><span class="order-dot dot-pending"></span> Pending <span class="ost-count">0</span></a>
    <a href="?status=confirmed"  class="ost-tab <?= $statusFilter==='confirmed' ?'active':'' ?>"><span class="order-dot dot-confirmed"></span> Confirmed <span class="ost-count">0</span></a>
    <a href="?status=processing" class="ost-tab <?= $statusFilter==='processing'?'active':'' ?>"><span class="order-dot dot-processing"></span> Processing <span class="ost-count">0</span></a>
    <a href="?status=shipped"    class="ost-tab <?= $statusFilter==='shipped'   ?'active':'' ?>"><span class="order-dot dot-shipped"></span> Shipped <span class="ost-count">0</span></a>
    <a href="?status=delivered"  class="ost-tab <?= $statusFilter==='delivered' ?'active':'' ?>"><span class="order-dot dot-delivered"></span> Delivered <span class="ost-count">0</span></a>
    <a href="?status=cancelled"  class="ost-tab <?= $statusFilter==='cancelled' ?'active':'' ?>"><span class="order-dot dot-cancelled"></span> Cancelled <span class="ost-count">0</span></a>
  </div>

  <!-- ══ ACTION BAR ══ -->
  <div class="oo-action-bar">
    <div class="oo-search">
      <i class="bi bi-search" style="color:rgba(255,255,255,.3)"></i>
      <input type="text" placeholder="Search by order ID, customer name or product...">
    </div>
    <select style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:11px;padding:.58rem .9rem;color:rgba(255,255,255,.75);font-size:.83rem;font-family:'Inter',sans-serif;outline:none;cursor:pointer">
      <option value="">All Dates</option>
      <option>Today</option>
      <option>Last 7 Days</option>
      <option>This Month</option>
    </select>
    <select style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:11px;padding:.58rem .9rem;color:rgba(255,255,255,.75);font-size:.83rem;font-family:'Inter',sans-serif;outline:none;cursor:pointer">
      <option value="">Sort: Newest</option>
      <option>Oldest First</option>
      <option>Highest Amount</option>
      <option>Lowest Amount</option>
    </select>
  </div>

  <!-- ══ ORDERS TABLE / EMPTY STATE ══ -->
  <div class="orders-table-wrap">

    <!-- Empty state (shown when no orders / store not launched) -->
    <div class="orders-empty">
      <div class="orders-empty-icon"><i class="bi bi-bag-x"></i></div>
      <h3 style="font-size:1.2rem;font-weight:800;color:#fff;margin-bottom:.5rem">No Online Orders Yet</h3>
      <p style="font-size:.85rem;color:var(--text2);max-width:420px;margin:0 auto 1.5rem;line-height:1.65">
        Your ecommerce store hasn't received any orders yet. Launch your store and publish products to start receiving online orders.
      </p>
      <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
        <a href="/shop/store_wizard.php" class="btn" style="background:linear-gradient(135deg,#7C3AED,#8B5CF6);color:#fff;font-size:.85rem;font-weight:700;padding:.7rem 1.5rem;border-radius:12px;border:none;display:inline-flex;align-items:center;gap:.5rem">
          <i class="bi bi-rocket-takeoff-fill"></i> Launch Your Store
        </a>
        <a href="/shop/commerce_cloud.php" class="btn" style="background:rgba(255,255,255,.06);color:rgba(255,255,255,.7);border:1px solid rgba(255,255,255,.12);font-size:.85rem;font-weight:700;padding:.7rem 1.5rem;border-radius:12px;display:inline-flex;align-items:center;gap:.5rem">
          <i class="bi bi-cloud-fill"></i> Commerce Cloud
        </a>
      </div>

      <!-- What happens after launch preview -->
      <div style="margin-top:3rem;max-width:700px;margin-left:auto;margin-right:auto">
        <div style="font-size:.78rem;font-weight:800;color:rgba(255,255,255,.35);text-transform:uppercase;letter-spacing:.6px;margin-bottom:1rem">What you'll see after launch</div>
        <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:14px;overflow:hidden">
          <table class="orders-table" style="opacity:.4">
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th class="d-none d-md-table-cell">Products</th>
                <th>Amount</th>
                <th class="d-none d-lg-table-cell">Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $sampleOrders = [
                ['#ORD-0001','Ahmed Khan','2 items','Rs. 4,500','Today 9:14 AM','pending'],
                ['#ORD-0002','Sara Raza','1 item','Rs. 12,000','Today 8:45 AM','confirmed'],
                ['#ORD-0003','Muhammad Ali','3 items','Rs. 7,850','Yesterday','shipped'],
                ['#ORD-0004','Fatima Bibi','1 item','Rs. 2,200','2 days ago','delivered'],
              ];
              $initials = ['AK','SR','MA','FB'];
              $colors   = ['#7C3AED','#06B6D4','#10B981','#F59E0B'];
              foreach($sampleOrders as $k=>[$id,$name,$items,$amount,$date,$status]): ?>
              <tr>
                <td><span style="font-family:monospace;color:#A78BFA;font-weight:700"><?= $id ?></span></td>
                <td>
                  <div style="display:flex;align-items:center;gap:.6rem">
                    <div style="width:30px;height:30px;border-radius:50%;background:<?= $colors[$k] ?>;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;color:#fff;flex-shrink:0"><?= $initials[$k] ?></div>
                    <span><?= $name ?></span>
                  </div>
                </td>
                <td class="d-none d-md-table-cell" style="color:var(--text2)"><?= $items ?></td>
                <td style="font-weight:700;color:#fff"><?= $amount ?></td>
                <td class="d-none d-lg-table-cell" style="color:var(--text2);font-size:.78rem"><?= $date ?></td>
                <td><span class="order-status os-<?= $status ?>"><span class="order-dot dot-<?= $status ?>"></span><?= ucfirst($status) ?></span></td>
                <td>
                  <div style="display:flex;gap:.35rem">
                    <button class="tbl-action primary"><i class="bi bi-eye"></i></button>
                    <button class="tbl-action"><i class="bi bi-printer"></i></button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.25);margin-top:.6rem;text-align:center"><i class="bi bi-eye-slash me-1"></i>Preview only — launch your store to see real orders</div>
      </div>
    </div>

  </div><!-- /orders-table-wrap -->

  <!-- ══ ORDER FLOW INFO ══ -->
  <div class="row g-3 mt-3">
    <div class="col-md-4">
      <div style="background:var(--oo-glass);border:1px solid var(--oo-border);border-radius:14px;padding:1.2rem;text-align:center">
        <div style="font-size:1.8rem;margin-bottom:.6rem">🛒</div>
        <div style="font-size:.88rem;font-weight:800;color:#fff;margin-bottom:.35rem">Customer Places Order</div>
        <div style="font-size:.77rem;color:var(--text2);line-height:1.55">Customer browses your store, adds to cart, and completes checkout with payment</div>
      </div>
    </div>
    <div class="col-md-4">
      <div style="background:var(--oo-glass);border:1px solid var(--oo-border);border-radius:14px;padding:1.2rem;text-align:center">
        <div style="font-size:1.8rem;margin-bottom:.6rem">📲</div>
        <div style="font-size:.88rem;font-weight:800;color:#fff;margin-bottom:.35rem">You Get Instant Alert</div>
        <div style="font-size:.77rem;color:var(--text2);line-height:1.55">Order appears here instantly with customer details, items, and payment status</div>
      </div>
    </div>
    <div class="col-md-4">
      <div style="background:var(--oo-glass);border:1px solid var(--oo-border);border-radius:14px;padding:1.2rem;text-align:center">
        <div style="font-size:1.8rem;margin-bottom:.6rem">📦</div>
        <div style="font-size:.88rem;font-weight:800;color:#fff;margin-bottom:.35rem">Process & Fulfill</div>
        <div style="font-size:.77rem;color:var(--text2);line-height:1.55">Update order status, generate invoice, arrange delivery — all from your dashboard</div>
      </div>
    </div>
  </div>

</div><!-- /container -->
</div><!-- /page-content -->

<?php shopFooter(); ?>
