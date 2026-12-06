<?php
/**
 * KaajBondhu - Admin Profile Reports Management (admin/reports.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $repId = isset($_POST['report_id']) && ctype_digit((string)$_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $status = (string)($_POST['status'] ?? '');
    $suspendWorker = !empty($_POST['suspend_worker']);

    $rStmt = $pdo->prepare('SELECT r.*, w.user_id AS worker_user_id, u.name AS worker_name FROM reports r JOIN workers w ON w.id = r.worker_id JOIN users u ON u.id = w.user_id WHERE r.id = ? LIMIT 1');
    $rStmt->execute([$repId]);
    $rep = $rStmt->fetch();

    if ($rep && in_array($status, ['open', 'reviewed', 'resolved', 'dismissed'], true)) {
        $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$status, $repId]);
        kb_admin_log($adminId, "Updated report #{$repId} on {$rep['worker_name']} to {$status}", 'report', $repId);

        if ($suspendWorker) {
            $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role != 'admin'")->execute([(int)$rep['worker_user_id']]);
            kb_admin_log($adminId, "Suspended reported worker user #{$rep['worker_user_id']} ({$rep['worker_name']})", 'user', (int)$rep['worker_user_id']);
        }
        kb_flash('success', 'Report updated successfully.');
    }
    kb_redirect('admin/reports.php');
}

$reports = $pdo->query(
    'SELECT r.*, w.id AS wid, wu.name AS worker_name, wu.status AS worker_account_status,
            ru.name AS reporter_name
     FROM reports r
     JOIN workers w ON w.id = r.worker_id
     JOIN users wu ON wu.id = w.user_id
     LEFT JOIN users ru ON ru.id = r.reporter_id
     ORDER BY FIELD(r.status, \'open\', \'reviewed\', \'resolved\', \'dismissed\'), r.created_at DESC'
)->fetchAll();

$pageTitle = 'Reported Profiles';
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
      <a class="active" href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">User Reports on Worker Profiles</h1>
      <?php if (empty($reports)): ?>
        <div class="empty-state"><h3>No Reports Submitted</h3><p class="hint">All clear—no profile reports have been filed.</p></div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Reported Worker</th><th>Reporter</th><th>Reason &amp; Details</th><th>Status</th><th>Review Action</th></tr></thead>
            <tbody>
              <?php foreach ($reports as $rp): ?>
                <tr>
                  <td><?= kb_e(kb_format_datetime($rp['created_at'])) ?></td>
                  <td>
                    <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$rp['wid'])) ?>"><strong><?= kb_e($rp['worker_name']) ?></strong></a>
                    <div class="hint">Account: <?= kb_e($rp['worker_account_status']) ?></div>
                  </td>
                  <td><?= kb_e($rp['reporter_name'] ?? 'Guest Visitor') ?></td>
                  <td>
                    <strong><?= kb_e($rp['reason']) ?></strong>
                    <?php if (!empty($rp['description'])): ?><div class="hint"><?= kb_e($rp['description']) ?></div><?php endif; ?>
                  </td>
                  <td><span class="admin-badge <?= $rp['status'] === 'open' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($rp['status'])) ?></span></td>
                  <td>
                    <form method="post" action="<?= kb_e(kb_url('admin/reports.php')) ?>" style="display:grid;gap:6px">
                      <?= kb_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= (int)$rp['id'] ?>">
                      <select name="status" aria-label="Report status" style="padding:6px 8px;font-size:.85rem">
                        <option value="open" <?= $rp['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="reviewed" <?= $rp['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                        <option value="resolved" <?= $rp['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        <option value="dismissed" <?= $rp['status'] === 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                      </select>
                      <label style="font-size:.8rem;font-weight:600;display:flex;gap:6px;align-items:center">
                        <input type="checkbox" name="suspend_worker" value="1" style="width:auto"> Suspend worker
                      </label>
                      <button type="submit" class="btn btn-primary btn-sm">Update</button>
                    </form>
                  </td>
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
