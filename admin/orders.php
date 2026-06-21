<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
$activeNav = 'orders';
$pageTitle = 'Orders & Billing';

$filter = $_GET['filter'] ?? 'all'; // all | esewa | cash | pending_cash | new_prepaid
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($filter === 'esewa') { $where[] = "payment_method = 'esewa'"; }
if ($filter === 'cash') { $where[] = "payment_method = 'cash'"; }
if ($filter === 'pending_cash') { $where[] = "payment_method = 'cash' AND payment_status = 'pending'"; }
if ($filter === 'new_prepaid') { $where[] = "payment_method = 'esewa' AND payment_status = 'paid' AND admin_seen = 0"; }

if ($search !== '') {
    $where[] = "(customer_name LIKE ? OR phone LIKE ? OR id = ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = is_numeric($search) ? (int)$search : -1;
}

$sql = "SELECT * FROM orders";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY (payment_method='esewa' AND payment_status='paid' AND admin_seen=0) DESC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// preload items per order for the expandable view
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");

$viewId = (int)($_GET['view'] ?? 0);

require __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-topbar">
  <h1>Orders &amp; Billing</h1>
</div>

<div class="alert-banner" id="newPrepaidBanner" style="display:none;">
  <span class="banner-text"></span>
  <a href="/admin/mark_all_seen.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;">Mark all as seen</a>
</div>

<div class="panel">
  <div class="toolbar">
    <form method="GET" style="display:flex;gap:10px;">
      <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
      <input type="text" name="q" class="search-input" placeholder="Search name, phone or order #" value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-outline btn-sm">Search</button>
    </form>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="?filter=all" class="btn btn-sm <?= $filter==='all'?'btn-dark':'btn-outline' ?>">All</a>
      <a href="?filter=new_prepaid" class="btn btn-sm <?= $filter==='new_prepaid'?'btn-dark':'btn-outline' ?>">🔴 New Prepaid</a>
      <a href="?filter=esewa" class="btn btn-sm <?= $filter==='esewa'?'btn-dark':'btn-outline' ?>">eSewa</a>
      <a href="?filter=cash" class="btn btn-sm <?= $filter==='cash'?'btn-dark':'btn-outline' ?>">Cash</a>
      <a href="?filter=pending_cash" class="btn btn-sm <?= $filter==='pending_cash'?'btn-dark':'btn-outline' ?>">Cash — Unbilled</a>
    </div>
  </div>

  <table class="data-table">
    <thead>
      <tr><th>Order</th><th>Customer</th><th>Items</th><th>Amount</th><th>Payment</th><th>Order Status</th><th>Time</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o):
        $isBlinking = $o['payment_method']==='esewa' && $o['payment_status']==='paid' && !$o['admin_seen'];
        $itemsStmt->execute([$o['id']]);
        $oItems = $itemsStmt->fetchAll();
      ?>
      <tr class="<?= $isBlinking ? 'row-new-prepaid' : '' ?>">
        <td>#<?= $o['id'] ?></td>
        <td><?= htmlspecialchars($o['customer_name']) ?><br><small style="color:#8a7967;"><?= htmlspecialchars($o['phone']) ?></small></td>
        <td>
          <details>
            <summary style="cursor:pointer;color:var(--terracotta);font-weight:600;"><?= count($oItems) ?> item(s)</summary>
            <ul style="margin:8px 0 0;padding-left:18px;font-size:13px;color:#5a4a3a;">
              <?php foreach ($oItems as $it): ?>
                <li><?= $it['qty'] ?> × <?= htmlspecialchars($it['item_name']) ?> — Rs. <?= number_format($it['price']*$it['qty'],2) ?></li>
              <?php endforeach; ?>
            </ul>
          </details>
        </td>
        <td><strong><?= format_npr($o['total_amount']) ?></strong></td>
        <td>
          <span class="pill pill-<?= $o['payment_method'] ?>"><?= $o['payment_method']==='esewa'?'eSewa':'Cash' ?></span>
          <span class="pill pill-<?= $o['payment_status']==='paid'?'paid':'pending' ?>"><?= ucfirst($o['payment_status']) ?></span>
        </td>
        <td><span class="pill pill-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
        <td><?= date('d M, h:i A', strtotime($o['booking_time'])) ?></td>
        <td>
          <div style="display:flex;flex-direction:column;gap:6px;min-width:140px;">
            <?php if ($isBlinking): ?>
              <form method="POST" action="/admin/mark_seen.php"><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="btn btn-sm btn-outline btn-block">Mark Seen</button></form>
            <?php endif; ?>

            <?php if ($o['payment_method'] === 'cash' && $o['payment_status'] === 'pending'): ?>
              <form method="POST" action="/admin/update_order.php">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <input type="hidden" name="action" value="confirm_cash">
                <button class="btn btn-sm btn-primary btn-block">Confirm Cash Paid</button>
              </form>
            <?php endif; ?>

            <?php if ($o['order_status'] === 'confirmed'): ?>
              <form method="POST" action="/admin/update_order.php">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <input type="hidden" name="action" value="complete">
                <button class="btn btn-sm btn-outline btn-block">Mark Completed</button>
              </form>
            <?php endif; ?>

            <a href="/admin/invoice.php?order_id=<?= $o['id'] ?>" class="btn btn-sm btn-dark btn-block">
              <?= $o['payment_method']==='esewa' ? 'View Receipt' : 'Generate Bill' ?>
            </a>

            <form method="POST" action="/admin/delete_order.php" onsubmit="return confirm('Delete this order permanently?');">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <button class="btn btn-sm btn-danger btn-block">Delete</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($orders)): ?>
        <tr><td colspan="8" style="text-align:center;color:#9a8a78;padding:30px;">No orders found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
