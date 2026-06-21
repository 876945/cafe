<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
$activeNav = 'categories';
$pageTitle = 'Categories';

$error = '';
$success = '';

// Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $error = 'Category name is required.';
    } else {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, (SELECT m FROM (SELECT COALESCE(MAX(sort_order),0)+1 AS m FROM categories) t))");
        try {
            $stmt->execute([$name, $slug . '-' . substr(uniqid(), -4)]);
            $success = 'Category added.';
        } catch (Exception $e) {
            $error = 'Could not add category (maybe it already exists).';
        }
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $count = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE category_id = ?");
    $count->execute([$id]);
    if ($count->fetchColumn() > 0) {
        $error = 'Cannot delete: this category still has menu items. Delete or move those items first.';
    } else {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        $success = 'Category deleted.';
    }
}

// Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    if ($id && $name !== '') {
        $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$name, $id]);
        $success = 'Category updated.';
    }
}

$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM menu_items mi WHERE mi.category_id = c.id) AS item_count
    FROM categories c ORDER BY c.sort_order, c.name
")->fetchAll();

require __DIR__ . '/includes/sidebar.php';
?>
<div class="admin-topbar"><h1>Categories</h1></div>
<div class="alert-banner" id="newPrepaidBanner" style="display:none;"><span class="banner-text"></span><a href="/admin/mark_all_seen.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;">Mark all as seen</a></div>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="panel">
  <h3>Add New Category</h3>
  <form method="POST" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
    <input type="hidden" name="action" value="add">
    <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
      <label for="name">Category name</label>
      <input type="text" id="name" name="name" placeholder="e.g. Beverages" required>
    </div>
    <button class="btn btn-primary">Add Category</button>
  </form>
</div>

<div class="panel">
  <h3>All Categories</h3>
  <table class="data-table">
    <thead><tr><th>Name</th><th>Menu Items</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td>
            <form method="POST" style="display:flex;gap:8px;align-items:center;">
              <input type="hidden" name="action" value="edit">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <input type="text" name="name" value="<?= htmlspecialchars($c['name']) ?>" style="padding:7px 10px;border:1.5px solid var(--line);border-radius:6px;">
              <button class="btn btn-sm btn-outline">Save</button>
            </form>
          </td>
          <td><?= $c['item_count'] ?> item<?= $c['item_count']==1?'':'s' ?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Delete this category?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button class="btn btn-sm btn-danger" <?= $c['item_count']>0?'disabled title="Remove items first"':'' ?>>Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
