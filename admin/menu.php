<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
$activeNav = 'menu';
$pageTitle = 'Menu Items';

$error = '';
$success = '';
$uploadDir = __DIR__ . '/../uploads/';

function handle_image_upload(): ?string {
    global $uploadDir;
    if (empty($_FILES['image_file']['name'])) return null;
    $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) return null;
    $newName = 'item_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $newName)) {
        return '/uploads/' . $newName;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $catId = (int)($_POST['category_id'] ?? 0);
        $imageUrl = trim($_POST['image_url'] ?? '');
        $available = isset($_POST['is_available']) ? 1 : 0;

        $uploaded = handle_image_upload();
        if ($uploaded) $imageUrl = $uploaded;

        if ($name === '' || $price <= 0 || $catId <= 0) {
            $error = 'Please fill in name, a valid price and category.';
        } elseif ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO menu_items (category_id, name, description, price, image_url, is_available) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$catId, $name, $desc, $price, $imageUrl, $available]);
            $success = 'Menu item added.';
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE menu_items SET category_id=?, name=?, description=?, price=?, image_url=?, is_available=? WHERE id=?");
            $stmt->execute([$catId, $name, $desc, $price, $imageUrl, $available, $id]);
            $success = 'Menu item updated.';
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM menu_items WHERE id = ?")->execute([$id]);
        $success = 'Menu item deleted.';
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();
$items = $pdo->query("
    SELECT mi.*, c.name AS cat_name FROM menu_items mi
    JOIN categories c ON c.id = mi.category_id
    ORDER BY mi.created_at DESC
")->fetchAll();

$editItem = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

require __DIR__ . '/includes/sidebar.php';
?>
<div class="admin-topbar"><h1>Menu Items</h1></div>
<div class="alert-banner" id="newPrepaidBanner" style="display:none;"><span class="banner-text"></span><a href="/admin/mark_all_seen.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;">Mark all as seen</a></div>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="panel">
  <h3><?= $editItem ? 'Edit Menu Item' : 'Add New Menu Item' ?></h3>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
      <div>
        <div class="form-group">
          <label for="name">Item name</label>
          <input type="text" id="name" name="name" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id" required>
            <option value="">— Select —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>" <?= ($editItem && $editItem['category_id']==$c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="price">Price (Rs.)</label>
          <input type="number" id="price" name="price" step="0.01" min="0" value="<?= htmlspecialchars($editItem['price'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label><input type="checkbox" name="is_available" <?= (!$editItem || $editItem['is_available']) ? 'checked' : '' ?> style="width:auto;margin-right:8px;"> Available for ordering</label>
        </div>
      </div>
      <div>
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="3"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label for="image_url">Image URL (or upload below)</label>
          <input type="text" id="image_url" name="image_url" placeholder="https://..." value="<?= htmlspecialchars($editItem['image_url'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="image_file">Or upload an image</label>
          <input type="file" id="image_file" name="image_file" accept="image/*">
        </div>
      </div>
    </div>

    <button class="btn btn-primary"><?= $editItem ? 'Save Changes' : 'Add Item' ?></button>
    <?php if ($editItem): ?><a href="/admin/menu.php" class="btn btn-outline">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel">
  <h3>All Menu Items</h3>
  <table class="data-table">
    <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><div style="width:50px;height:50px;border-radius:8px;overflow:hidden;background:var(--cream);">
            <?php if ($it['image_url']): ?><img src="<?= htmlspecialchars($it['image_url']) ?>" style="width:100%;height:100%;object-fit:cover;"><?php endif; ?>
          </div></td>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td><?= htmlspecialchars($it['cat_name']) ?></td>
          <td><?= format_npr($it['price']) ?></td>
          <td><?= $it['is_available'] ? '<span class="pill pill-paid">Available</span>' : '<span class="pill pill-cancelled">Sold out</span>' ?></td>
          <td style="display:flex;gap:6px;">
            <a href="/admin/menu.php?edit=<?= $it['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
            <form method="POST" onsubmit="return confirm('Delete this menu item?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $it['id'] ?>">
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($items)): ?><tr><td colspan="6" style="text-align:center;color:#9a8a78;padding:30px;">No menu items yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
