<?php
/**
 * KaajBondhu - Admin Worker Verification & Management (admin/workers.php)
 * Never permits marking fictional demo profiles (is_demo=1) as verified real workers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $wid = isset($_POST['worker_id']) && ctype_digit((string)$_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    $op = (string)($_POST['op'] ?? '');
    $wRow = $wid > 0 ? kb_get_worker_by_id($wid, true) : null;

    if (!$wRow) {
        kb_flash('error', 'Worker record not found.');
        kb_redirect('admin/workers.php');
    }

    if ($op === 'verify') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles cannot be marked as real verified workers.');
        } else {
            $pdo->prepare("UPDATE workers SET verification_status = 'verified' WHERE id = ?")->execute([$wid]);
            kb_admin_log($adminId, "Verified worker #{$wid} ({$wRow['user_name']})", 'worker', $wid);
            kb_flash('success', "Worker {$wRow['user_name']} marked as Verified.");
        }
    } elseif ($op === 'reject') {
        $pdo->prepare("UPDATE workers SET verification_status = 'rejected' WHERE id = ?")->execute([$wid]);
        kb_admin_log($adminId, "Rejected worker application #{$wid} ({$wRow['user_name']})", 'worker', $wid);
        kb_flash('info', "Worker application for {$wRow['user_name']} rejected.");
    } elseif ($op === 'pending') {
        $pdo->prepare("UPDATE workers SET verification_status = 'pending' WHERE id = ?")->execute([$wid]);
        kb_admin_log($adminId, "Set worker #{$wid} ({$wRow['user_name']}) to pending", 'worker', $wid);
        kb_flash('info', "Worker {$wRow['user_name']} set to Pending.");
    } elseif ($op === 'suspend') {
        $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role != 'admin'")->execute([(int)$wRow['user_id']]);
        kb_admin_log($adminId, "Suspended worker user account #{$wRow['user_id']} ({$wRow['user_name']})", 'user', (int)$wRow['user_id']);
        kb_flash('info', "Suspended account for {$wRow['user_name']}.");
    } elseif ($op === 'activate') {
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([(int)$wRow['user_id']]);
        kb_admin_log($adminId, "Reactivated worker user account #{$wRow['user_id']} ({$wRow['user_name']})", 'user', (int)$wRow['user_id']);
        kb_flash('success', "Reactivated account for {$wRow['user_name']}.");
    }
    kb_redirect('admin/workers.php');
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$where = ['1=1'];
$params = [];
if (in_array($statusFilter, ['pending', 'verified', 'rejected'], true)) {
    $where[] = 'w.verification_status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare(
    'SELECT w.*, u.name AS user_name, u.mobile AS user_mobile, u.status AS user_status, c.category_name
     FROM workers w
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY w.is_demo ASC, w.created_at DESC'
);
$stmt->execute($params);
$workers = $stmt->fetchAll();

$pageTitle = 'Manage Workers';
$pageCss = 'assets/css/admin.css';
$pageJs = 'assets/js/dashboard.js';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a class="active" href="<?= kb_e(kb_url('admin/workers.php')) ?>">Workers</a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>">Users</a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports</a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px">
        <h1 style="margin:0">Worker Verification &amp; Moderation</h1>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <a class="btn <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php')) ?>">All</a>
          <a class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=pending')) ?>">Pending</a>
          <a class="btn <?= $statusFilter === 'verified' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=verified')) ?>">Verified</a>
          <a class="btn <?= $statusFilter === 'rejected' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=rejected')) ?>">Rejected</a>
        </div>
      </div>

      <?php if (empty($workers)): ?>
        <div class="empty-state"><h3>No Worker Records Match</h3></div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>ID</th><th>Worker</th><th>Category</th><th>Location</th><th>Wage</th><th>Verification</th><th>Account</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($workers as $w): ?>
                <tr>
                  <td>#<?= (int)$w['id'] ?></td>
                  <td>
                    <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$w['id'])) ?>"><strong><?= kb_e($w['user_name']) ?></strong></a>
                    <div class="hint"><?= kb_e($w['user_mobile']) ?></div>
                    <?php if (!empty($w['is_demo'])): ?><span class="admin-badge pending">Fictional Demo</span><?php endif; ?>
                  </td>
                  <td><?= kb_e($w['category_name'] ?? '—') ?></td>
                  <td><?= kb_e(($w['village'] ?? '') . ', ' . ($w['district'] ?? '') . ' ' . ($w['pin_code'] ?? '')) ?></td>
                  <td><?= kb_e(kb_format_wage($w['daily_wage'])) ?></td>
                  <td><span class="admin-badge <?= kb_e($w['verification_status']) ?>"><?= kb_e(ucfirst($w['verification_status'])) ?></span></td>
                  <td><span class="admin-badge <?= $w['user_status'] === 'suspended' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($w['user_status'])) ?></span></td>
                  <td style="white-space:nowrap">
                    <?php if (empty($w['is_demo']) && $w['verification_status'] !== 'verified'): ?>
                      <form method="post" class="inline-form" style="display:inline">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="op" value="verify">
                        <button type="submit" class="btn btn-primary btn-sm">Verify</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($w['verification_status'] !== 'rejected'): ?>
                      <form method="post" class="inline-form" style="display:inline">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="op" value="reject">
                        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Reject this worker application?">Reject</button>
                      </form>
                    <?php else: ?>
                      <form method="post" class="inline-form" style="display:inline">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="op" value="pending">
                        <button type="submit" class="btn btn-outline btn-sm">Set Pending</button>
                      </form>
                    <?php endif; ?>

                    <?php if ($w['user_status'] === 'active'): ?>
                      <form method="post" class="inline-form" style="display:inline">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="op" value="suspend">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend this worker account?">Suspend</button>
                      </form>
                    <?php else: ?>
                      <form method="post" class="inline-form" style="display:inline">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                        <input type="hidden" name="op" value="activate">
                        <button type="submit" class="btn btn-outline btn-sm">Activate</button>
                      </form>
                    <?php endif; ?>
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
