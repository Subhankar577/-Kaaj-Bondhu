<?php
/**
 * KaajBondhu - Saved Workers (user/saved-workers.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $wid = isset($_POST['worker_id']) && ctype_digit((string)$_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    if ($wid > 0) {
        $pdo->prepare('DELETE FROM saved_workers WHERE user_id = ? AND worker_id = ?')->execute([$userId, $wid]);
        kb_flash('info', 'Removed worker from saved list.');
        kb_redirect('user/saved-workers.php');
    }
}

$demoFilter = kb_demo_mode_enabled() ? '' : ' AND w.is_demo = 0';
$stmt = $pdo->prepare(
    "SELECT w.*, u.name AS user_name, c.category_name, c.slug AS category_slug,
            a.status AS avail_status, a.available_date AS avail_date, a.start_time, a.end_time,
            a.daily_wage AS avail_wage, a.updated_at AS avail_updated_at
     FROM saved_workers sw
     JOIN workers w ON w.id = sw.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     LEFT JOIN availability a ON a.worker_id = w.id AND a.available_date = CURDATE()
     WHERE sw.user_id = ? {$demoFilter}
     ORDER BY sw.created_at DESC"
);
$stmt->execute([$userId]);
$savedWorkers = $stmt->fetchAll();

$pageTitle = 'Saved Workers';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>">Overview</a>
      <a class="active" href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">Saved Workers</a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>">AI &amp; Search History</a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">Contact History</a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <h1 style="margin-top:0">Saved Local Workers</h1>
      <?php if (empty($savedWorkers)): ?>
        <div class="empty-state">
          <div class="big">⭐</div>
          <h3>No Saved Workers Yet</h3>
          <p class="hint">Click “Save Worker” on any worker profile to bookmark them here for quick access.</p>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Browse Workers</a>
        </div>
      <?php else: ?>
        <div class="grid grid-2">
          <?php foreach ($savedWorkers as $worker): ?>
            <div>
              <?php require __DIR__ . '/../includes/worker-card.php'; ?>
              <form method="post" action="<?= kb_e(kb_url('user/saved-workers.php')) ?>" style="margin-top:8px">
                <?= kb_csrf_field() ?>
                <input type="hidden" name="worker_id" value="<?= (int)$worker['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">Remove from Saved</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
