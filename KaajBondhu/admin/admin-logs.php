<?php
/**
 * KaajBondhu - Admin Audit Logs (admin/admin-logs.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$logs = kb_pdo()->query(
    'SELECT al.*, u.name AS admin_name, u.mobile AS admin_mobile
     FROM admin_logs al
     JOIN users u ON u.id = al.admin_id
     ORDER BY al.id DESC LIMIT 200'
)->fetchAll();

$pageTitle = 'Admin Audit Logs';
$pageCss = 'assets/css/admin.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>">Workers</a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>">Users</a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a class="active" href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Administrator Audit Logs</h1>
      <?php if (empty($logs)): ?>
        <p class="hint">No administrative actions have been recorded yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Log ID</th><th>Timestamp</th><th>Administrator</th><th>Action</th><th>Target</th></tr></thead>
            <tbody>
              <?php foreach ($logs as $lg): ?>
                <tr>
                  <td>#<?= (int)$lg['id'] ?></td>
                  <td><?= kb_e(kb_format_datetime($lg['created_at'])) ?></td>
                  <td><?= kb_e($lg['admin_name']) ?></td>
                  <td><?= kb_e($lg['action']) ?></td>
                  <td><?= kb_e(($lg['target_type'] ?? '—') . ($lg['target_id'] ? ' #' . (int)$lg['target_id'] : '')) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
