<?php
/**
 * KaajBondhu - User Contact Request History (user/contact-history.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];

$stmt = kb_pdo()->prepare(
    'SELECT cr.*, w.id AS wid, w.is_demo, u.name AS worker_name, c.category_name
     FROM contact_requests cr
     JOIN workers w ON w.id = cr.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE cr.user_id = ?
     ORDER BY cr.created_at DESC'
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$pageTitle = 'Contact History';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">Saved Workers</a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>">AI &amp; Search History</a>
      <a class="active" href="<?= kb_e(kb_url('user/contact-history.php')) ?>">Contact History</a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">My Sent Contact Requests</h1>
      <?php if (empty($rows)): ?>
        <div class="empty-state">
          <div class="big">📨</div>
          <h3>No Contact Requests Sent</h3>
          <p class="hint">When you contact a worker through KaajBondhu, your request and its status appear here.</p>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Sent On</th><th>Worker</th><th>Category</th><th>Message</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= kb_e(kb_format_datetime($r['created_at'])) ?></td>
                  <td>
                    <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$r['wid'])) ?>"><strong><?= kb_e($r['worker_name']) ?></strong></a>
                    <?php if (!empty($r['is_demo'])): ?><span class="badge badge-pending">Demo</span><?php endif; ?>
                  </td>
                  <td><?= kb_e($r['category_name'] ?? 'General') ?></td>
                  <td><?= kb_e((string)$r['message']) ?></td>
                  <td><span class="badge <?= $r['status'] === 'replied' ? 'badge-verified' : 'badge-pending' ?>"><?= kb_e(ucfirst($r['status'])) ?></span></td>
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
