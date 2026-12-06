<?php
/**
 * KaajBondhu - Admin Dashboard (admin/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$pdo = kb_pdo();
$demoMode = kb_demo_mode_enabled();
$demoWhere = $demoMode ? '' : ' AND is_demo = 0';

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE 1=1 {$demoWhere}")->fetchColumn();
$verifiedWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE verification_status = 'verified' AND is_demo = 0")->fetchColumn();
$pendingWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE verification_status = 'pending' {$demoWhere}")->fetchColumn();
$availToday = (int)$pdo->query(
    "SELECT COUNT(DISTINCT a.worker_id) FROM availability a JOIN workers w ON w.id = a.worker_id
     WHERE a.available_date = CURDATE() AND a.status IN ('available','partial') " . ($demoMode ? '' : 'AND w.is_demo = 0')
)->fetchColumn();
$reportedProfiles = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('open','reviewed')")->fetchColumn();
$totalAiRequests = (int)$pdo->query("SELECT COUNT(*) FROM ai_messages WHERE sender = 'user'")->fetchColumn();

$pendingList = $pdo->query(
    "SELECT w.id, u.name, u.mobile, c.category_name, w.village, w.district, w.is_demo, w.created_at
     FROM workers w JOIN users u ON u.id = w.user_id LEFT JOIN categories c ON c.id = w.category_id
     WHERE w.verification_status = 'pending' " . ($demoMode ? '' : 'AND w.is_demo = 0') . "
     ORDER BY w.created_at DESC LIMIT 6"
)->fetchAll();

$recentLogs = $pdo->query(
    'SELECT al.*, u.name AS admin_name FROM admin_logs al JOIN users u ON u.id = al.admin_id ORDER BY al.id DESC LIMIT 6'
)->fetchAll();

$pageTitle = 'Admin Control Panel';
$pageCss = 'assets/css/admin.css';
$pageJs = 'assets/js/dashboard.js';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a class="active" href="<?= kb_e(kb_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>">Workers</a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>">Users</a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports<?= $reportedProfiles > 0 ? ' (' . $reportedProfiles . ')' : '' ?></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px">
        <div>
          <h1 style="margin:0">Administrator Dashboard</h1>
          <p class="hint" style="margin:4px 0 0">Mode: <strong><?= $demoMode ? 'Competition Demo Mode' : 'Live Production Mode' ?></strong></p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('admin/settings.php')) ?>">Platform Settings</a>
      </div>

      <div class="stat-grid" style="margin-bottom:14px">
        <div class="stat"><div class="num"><?= $totalUsers ?></div><div class="lbl">Total Users</div></div>
        <div class="stat"><div class="num"><?= $totalWorkers ?></div><div class="lbl">Total Workers</div></div>
        <div class="stat"><div class="num"><?= $verifiedWorkers ?></div><div class="lbl">Verified Workers</div></div>
        <div class="stat"><div class="num"><?= $pendingWorkers ?></div><div class="lbl">Pending Verification</div></div>
      </div>
      <div class="stat-grid" style="margin-bottom:22px">
        <div class="stat"><div class="num"><?= $availToday ?></div><div class="lbl">Available Workers Today</div></div>
        <div class="stat"><div class="num"><?= $reportedProfiles ?></div><div class="lbl">Open Reported Profiles</div></div>
        <div class="stat"><div class="num"><?= $totalAiRequests ?></div><div class="lbl">Total AI Requests</div></div>
        <div class="stat"><div class="num"><?= count(kb_get_categories(true)) ?></div><div class="lbl">Active Categories</div></div>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Workers Awaiting Review</h2>
            <a href="<?= kb_e(kb_url('admin/workers.php?status=pending')) ?>">Manage All</a>
          </div>
          <?php if (empty($pendingList)): ?>
            <p class="hint" style="margin:0">No pending worker applications right now.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table style="min-width:400px">
                <thead><tr><th>Name</th><th>Category</th><th>Area</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($pendingList as $pw): ?>
                    <tr>
                      <td>
                        <?= kb_e($pw['name']) ?>
                        <?php if (!empty($pw['is_demo'])): ?><span class="admin-badge pending">Demo</span><?php endif; ?>
                      </td>
                      <td><?= kb_e($pw['category_name'] ?? '—') ?></td>
                      <td><?= kb_e(($pw['village'] ?? '') . ', ' . ($pw['district'] ?? '')) ?></td>
                      <td><a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('admin/workers.php')) ?>">Review</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Recent Admin Activity</h2>
            <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Full Log</a>
          </div>
          <?php if (empty($recentLogs)): ?>
            <p class="hint" style="margin:0">No administrative actions logged yet.</p>
          <?php else: ?>
            <ul class="log-list" style="padding-left:18px;margin:0;display:grid;gap:6px">
              <?php foreach ($recentLogs as $lg): ?>
                <li>
                  <strong><?= kb_e($lg['admin_name']) ?>:</strong> <?= kb_e($lg['action']) ?>
                  (<?= kb_e(kb_format_datetime($lg['created_at'])) ?>)
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
