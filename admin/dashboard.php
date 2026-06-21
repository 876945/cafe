<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
$activeNav = 'dashboard';
$pageTitle = 'Dashboard';

$newPrepaid = $pdo->query("
    SELECT * FROM orders
    WHERE payment_method = 'esewa' AND payment_status = 'paid' AND admin_seen = 0
    ORDER BY created_at DESC
")->fetchAll();

$todayTotal = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status='paid'")->fetchColumn();
$pendingCash = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method='cash' AND payment_status='pending'")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalMenu = $pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();

$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();

require __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-topbar">
  <h1>Dashboard</h1>
  <span style="color:#8a7967;">Welcome back, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
</div>

<div class="alert-banner" id="newPrepaidBanner" style="<?= empty($newPrepaid) ? 'display:none;' : '' ?>">
  <span class="banner-text">🔴 <?= count($newPrepaid) ?> new prepaid order<?= count($newPrepaid)>1?'s':'' ?> just came in — review now!</span>
  <div style="display:flex;gap:10px;">
    <a href="#newPrepaidList" class="btn btn-sm" style="background:#fff;color:var(--danger);">View Below</a>
    <a href="/admin/mark_all_seen.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;">Mark all as seen</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="label">Total Orders</div><div class="value"><?= $totalOrders ?></div></div>
  <div class="stat-card"><div class="label">Today's Paid Revenue</div><div class="value"><?= format_npr($todayTotal) ?></div></div>
  <div class="stat-card"><div class="label">Cash Orders Awaiting Confirmation</div><div class="value"><?= $pendingCash ?></div></div>
  <div class="stat-card"><div class="label">Menu Items</div><div class="value"><?= $totalMenu ?></div></div>
</div>

<?php if (!empty($newPrepaid)): ?>
<div class="panel" id="newPrepaidList">
  <h3 style="color:var(--danger);">🔴 New Prepaid (eSewa) Orders — Unreviewed</h3>
  <table class="data-table">
    <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Amount</th><th>Booking Time</th><th>Ref ID</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($newPrepaid as $o): ?>
        <tr class="row-new-prepaid">
          <td>#<?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['customer_name']) ?><br><small style="color:#8a7967;"><?= htmlspecialchars($o['phone']) ?></small></td>
          <td><a href="/admin/orders.php?view=<?= $o['id'] ?>">View items</a></td>
          <td><strong><?= format_npr($o['total_amount']) ?></strong></td>
          <td><?= date('d M, h:i A', strtotime($o['booking_time'])) ?></td>
          <td><?= htmlspecialchars($o['esewa_ref_id'] ?? '-') ?></td>
          <td style="display:flex;gap:6px;">
            <form method="POST" action="/admin/mark_seen.php"><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="btn btn-sm btn-outline">Mark Seen</button></form>
            <a href="/admin/invoice.php?order_id=<?= $o['id'] ?>" class="btn btn-sm btn-dark">Invoice</a>
            <form method="POST" action="/admin/delete_order.php" onsubmit="return confirm('Delete this order permanently?');"><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="panel">
  <h3>Recent Orders</h3>
  <table class="data-table">
    <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Time</th></tr></thead>
    <tbody>
      <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td>#<?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['customer_name']) ?></td>
          <td><?= format_npr($o['total_amount']) ?></td>
          <td><span class="pill pill-<?= $o['payment_method'] ?>"><?= ucfirst($o['payment_method']) ?></span>
              <span class="pill pill-<?= $o['payment_status']==='paid'?'paid':'pending' ?>"><?= ucfirst($o['payment_status']) ?></span></td>
          <td><span class="pill pill-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
          <td><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div style="margin-top:14px;"><a href="/admin/orders.php" class="btn btn-outline btn-sm">See all orders →</a></div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
