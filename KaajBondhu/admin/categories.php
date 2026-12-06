<?php
/**
 * KaajBondhu - Admin Service Categories Management (admin/categories.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $op = (string)($_POST['op'] ?? '');

    if ($op === 'create') {
        $name = kb_clean((string)($_POST['category_name'] ?? ''), 100);
        $slugRaw = strtolower(trim((string)($_POST['slug'] ?? $name)));
        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slugRaw), '-');
        $desc = kb_clean((string)($_POST['description'] ?? ''), 500);

        if ($name === '' || $slug === '') {
            kb_flash('error', 'Category name and slug are required.');
        } else {
            try {
                $ins = $pdo->prepare("INSERT INTO categories (category_name, slug, description, status) VALUES (?, ?, ?, 'active')");
                $ins->execute([$name, $slug, $desc !== '' ? $desc : null]);
                kb_admin_log($adminId, "Created category '{$name}' ({$slug})", 'category', (int)$pdo->lastInsertId());
                kb_flash('success', "Category '{$name}' added.");
            } catch (Throwable $e) {
                kb_flash('error', 'A category with that slug already exists.');
            }
        }
        kb_redirect('admin/categories.php');
    }

    if ($op === 'toggle') {
        $cid = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $cat = kb_category_by_id($cid);
        if ($cat) {
            $next = $cat['status'] === 'active' ? 'inactive' : 'active';
            $pdo->prepare('UPDATE categories SET status = ? WHERE id = ?')->execute([$next, $cid]);
            kb_admin_log($adminId, "Set category #{$cid} ({$cat['category_name']}) to {$next}", 'category', $cid);
            kb_flash('info', "Category '{$cat['category_name']}' is now {$next}.");
        }
        kb_redirect('admin/categories.php');
    }

    if ($op === 'update') {
        $cid = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $name = kb_clean((string)($_POST['category_name'] ?? ''), 100);
        $desc = kb_clean((string)($_POST['description'] ?? ''), 500);
        if ($cid > 0 && $name !== '') {
            $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE id = ?')
                ->execute([$name, $desc !== '' ? $desc : null, $cid]);
            kb_admin_log($adminId, "Updated category #{$cid} ({$name})", 'category', $cid);
            kb_flash('success', "Category '{$name}' updated.");
        }
        kb_redirect('admin/categories.php');
    }
}

$categories = kb_get_categories(false);

$pageTitle = 'Manage Categories';
$pageCss = 'assets/css/admin.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>">Workers</a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>">Users</a>
      <a class="active" href="<?= kb_e(kb_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <div class="card" style="margin-bottom:20px">
        <h1 style="margin-top:0;font-size:1.35rem">Add New Service Category</h1>
        <form method="post" action="<?= kb_e(kb_url('admin/categories.php')) ?>">
          <?= kb_csrf_field() ?>
          <input type="hidden" name="op" value="create">
          <div class="form-grid">
            <div class="field">
              <label for="cat_name">Category Name *</label>
              <input type="text" id="cat_name" name="category_name" required maxlength="100" placeholder="e.g. Solar Technician">
            </div>
            <div class="field">
              <label for="cat_slug">URL Slug *</label>
              <input type="text" id="cat_slug" name="slug" required maxlength="100" placeholder="e.g. solar-technician">
            </div>
            <div class="field full">
              <label for="cat_desc">Short Description</label>
              <input type="text" id="cat_desc" name="description" maxlength="500" placeholder="Brief description shown on category cards">
            </div>
          </div>
          <div style="margin-top:14px"><button type="submit" class="btn btn-primary btn-sm">Add Category</button></div>
        </form>
      </div>

      <div class="card">
        <h2 style="margin-top:0;font-size:1.2rem">Existing Categories</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Name &amp; Description</th><th>Slug</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($categories as $c): ?>
                <tr>
                  <td>
                    <form method="post" action="<?= kb_e(kb_url('admin/categories.php')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                      <?= kb_csrf_field() ?>
                      <input type="hidden" name="op" value="update">
                      <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                      <input type="text" name="category_name" value="<?= kb_e($c['category_name']) ?>" required style="width:160px;padding:6px 8px" aria-label="Category name">
                      <input type="text" name="description" value="<?= kb_e((string)($c['description'] ?? '')) ?>" style="width:240px;padding:6px 8px" aria-label="Category description">
                      <button type="submit" class="btn btn-outline btn-sm">Save</button>
                    </form>
                  </td>
                  <td><code><?= kb_e($c['slug']) ?></code></td>
                  <td><span class="admin-badge <?= $c['status'] === 'active' ? 'verified' : 'suspended' ?>"><?= kb_e(ucfirst($c['status'])) ?></span></td>
                  <td>
                    <form method="post" action="<?= kb_e(kb_url('admin/categories.php')) ?>" style="display:inline">
                      <?= kb_csrf_field() ?>
                      <input type="hidden" name="op" value="toggle">
                      <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm"><?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
