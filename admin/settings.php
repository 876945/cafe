<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
$activeNav = 'settings';
$pageTitle = 'Settings';

$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = ['cafe_name','cafe_phone','cafe_address','esewa_mode','esewa_merchant_code','esewa_secret_key'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            set_setting($pdo, $k, trim($_POST[$k]));
        }
    }
    $success = 'Settings saved.';
}

$s = get_all_settings($pdo);

require __DIR__ . '/includes/sidebar.php';
?>
<div class="admin-topbar"><h1>Settings</h1></div>
<div class="alert-banner" id="newPrepaidBanner" style="display:none;"><span class="banner-text"></span><a href="/admin/mark_all_seen.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;">Mark all as seen</a></div>

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<form method="POST">
  <div class="panel">
    <h3>Cafe Information</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
      <div class="form-group">
        <label for="cafe_name">Cafe name</label>
        <input type="text" id="cafe_name" name="cafe_name" value="<?= htmlspecialchars($s['cafe_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="cafe_phone">Phone</label>
        <input type="text" id="cafe_phone" name="cafe_phone" value="<?= htmlspecialchars($s['cafe_phone'] ?? '') ?>">
      </div>
      <div class="form-group" style="grid-column:1/-1;">
        <label for="cafe_address">Address</label>
        <input type="text" id="cafe_address" name="cafe_address" value="<?= htmlspecialchars($s['cafe_address'] ?? '') ?>">
      </div>
    </div>
  </div>

  <div class="panel">
    <h3>eSewa Payment API</h3>
    <p style="color:#6b5a4a;font-size:14px;">Connect your eSewa merchant account so customers can pre-pay online. Use <strong>sandbox</strong> mode with the test credentials below to try it out before going live.</p>

    <div class="form-group">
      <label for="esewa_mode">Mode</label>
      <select id="esewa_mode" name="esewa_mode">
        <option value="sandbox" <?= ($s['esewa_mode']??'')==='sandbox'?'selected':'' ?>>Sandbox / Test</option>
        <option value="live" <?= ($s['esewa_mode']??'')==='live'?'selected':'' ?>>Live / Production</option>
      </select>
    </div>
    <div class="form-group">
      <label for="esewa_merchant_code">Merchant (Product) Code</label>
      <input type="text" id="esewa_merchant_code" name="esewa_merchant_code" value="<?= htmlspecialchars($s['esewa_merchant_code'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="esewa_secret_key">Secret Key</label>
      <input type="text" id="esewa_secret_key" name="esewa_secret_key" value="<?= htmlspecialchars($s['esewa_secret_key'] ?? '') ?>">
    </div>
    <div class="alert alert-info" style="margin-top:6px;">
      Sandbox test login — eSewa ID: <strong>9806800001</strong>, Password: <strong>Nepal@123</strong>, MPIN: <strong>1122</strong>, OTP: <strong>123456</strong>
    </div>
  </div>

  <button class="btn btn-primary">Save Settings</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
