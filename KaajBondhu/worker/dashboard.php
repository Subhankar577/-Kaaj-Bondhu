<?php
/**
 * KaajBondhu - Worker Dashboard (worker/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile record missing. Please contact support.');
}

$workerId = (int)$worker['id'];
$todayAvail = kb_availability_on($workerId, kb_today());
$completion = kb_profile_completion($user, $worker);

$reqStmt = kb_pdo()->prepare(
    'SELECT cr.*, u.name AS requester_name, u.mobile AS requester_mobile
     FROM contact_requests cr
     JOIN users u ON u.id = cr.user_id
     WHERE cr.worker_id = ?
     ORDER BY cr.created_at DESC LIMIT 5'
);
$reqStmt->execute([$workerId]);
$recentRequests = $reqStmt->fetchAll();

$newReqCountStmt = kb_pdo()->prepare("SELECT COUNT(*) FROM contact_requests WHERE worker_id = ? AND status = 'new'");
$newReqCountStmt->execute([$workerId]);
$newReqCount = (int)$newReqCountStmt->fetchColumn();

$isDemo = kb_is_demo_worker($worker);
$catLabel = $worker['category_name'] ?? 'General Services';
if (($worker['category_slug'] ?? '') === 'other' && !empty($worker['other_category'])) {
    $catLabel .= ' (' . $worker['other_category'] . ')';
}

$todayClass = 'none';
$todayStatusText = 'Not Updated for Today (Defaults to Unconfirmed)';
if ($todayAvail) {
    if ($todayAvail['status'] === 'available') {
        $todayClass = '';
        $todayStatusText = 'Available Today';
    } elseif ($todayAvail['status'] === 'partial') {
        $todayClass = 'partial';
        $todayStatusText = 'Partially Available Today';
    } else {
        $todayClass = 'none';
        $todayStatusText = 'Not Available Today';
    }
}

$pageTitle = 'Worker Dashboard';
$pageCss = 'assets/css/dashboard.css';
$pageJs = 'assets/js/dashboard.js';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <a class="active" href="<?= kb_e(kb_url('worker/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>">Daily Availability</a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>">Edit Profile</a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>">Manage Services</a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">Contact Requests<?= $newReqCount > 0 ? ' (' . $newReqCount . ')' : '' ?></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>">Public Profile ↗</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <?php if ($isDemo): ?>
        <div class="demo-label" style="margin-bottom:16px;padding:10px 14px">Fictional Demo Profile – Not a Real Service Provider</div>
      <?php endif; ?>

      <div class="dash-welcome">
        <img src="<?= kb_e(kb_worker_photo_url($worker['profile_photo'] ?? null)) ?>" alt="Profile photo of <?= kb_e($user['name']) ?>">
        <div style="flex:1;min-width:220px">
          <h1 style="margin:0;font-size:1.55rem">Welcome, <?= kb_e($user['name']) ?>!</h1>
          <p style="margin:4px 0 0;opacity:.92">
            <?= kb_e($catLabel) ?> · <?= kb_e(kb_location_label($worker)) ?>
            · Status: <strong><?= kb_e(ucfirst($worker['verification_status'])) ?></strong>
          </p>
        </div>
        <a class="btn btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">Update Today's Availability</a>
      </div>

      <!-- Today's Availability Prominent Card -->
      <div class="card today-avail <?= kb_e($todayClass) ?>" style="margin-bottom:20px">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
          <div>
            <span class="hint">TODAY'S AVAILABILITY · <?= kb_e(kb_format_date(kb_today())) ?></span>
            <h2 style="margin:4px 0;font-size:1.35rem"><?= kb_e($todayStatusText) ?></h2>
            <?php if ($todayAvail && ($todayAvail['status'] === 'available' || $todayAvail['status'] === 'partial')): ?>
              <p style="margin:0" class="hint">
                Hours: <?= kb_e($todayAvail['start_time'] ? substr($todayAvail['start_time'], 0, 5) : 'Flexible') ?>
                – <?= kb_e($todayAvail['end_time'] ? substr($todayAvail['end_time'], 0, 5) : 'Flexible') ?>
                · Expected Wage: <?= kb_e(kb_format_wage($todayAvail['daily_wage'] ?? $worker['daily_wage'])) ?>
                · Last updated: <?= kb_e(kb_format_datetime($todayAvail['updated_at'])) ?>
              </p>
            <?php else: ?>
              <p style="margin:0" class="hint">Residents searching for available workers today will only see confirmed profiles. Update your schedule in seconds.</p>
            <?php endif; ?>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">Manage Schedule</a>
        </div>
      </div>

      <!-- Stats & Completion -->
      <div class="stat-grid" style="margin-bottom:20px">
        <div class="stat">
          <div class="num"><?= $completion ?>%</div>
          <div class="lbl">Profile Completion</div>
          <div class="progress" style="margin-top:8px"><div style="width:<?= $completion ?>%"></div></div>
        </div>
        <div class="stat">
          <div class="num" style="font-size:1.3rem"><?= kb_e(kb_format_wage($worker['daily_wage'])) ?></div>
          <div class="lbl">Expected Daily Wage</div>
        </div>
        <div class="stat">
          <div class="num" style="font-size:1.25rem"><?= kb_e($catLabel) ?></div>
          <div class="lbl">Work Category</div>
        </div>
        <div class="stat">
          <div class="num"><?= $newReqCount ?></div>
          <div class="lbl">New Contact Requests</div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card" style="margin-bottom:20px">
        <h2 style="margin-top:0;font-size:1.2rem">Quick Actions</h2>
        <div class="quick-actions">
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/profile.php')) ?>">1. Edit Profile</a>
          <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">2. Update Availability</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>">3. View Public Profile</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/my-services.php')) ?>">4. Manage Services</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">5. View Contact Requests</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('logout.php')) ?>">6. Logout</a>
        </div>
      </div>

      <!-- Recent Contact Requests -->
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
          <h2 style="margin:0;font-size:1.2rem">Recent Contact Requests</h2>
          <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">View All</a>
        </div>
        <?php if (empty($recentRequests)): ?>
          <p class="hint" style="margin:0">No contact requests yet. Keep your daily availability updated to appear at the top of local searches!</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Date</th><th>Resident</th><th>Mobile</th><th>Message</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recentRequests as $rq): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($rq['created_at'])) ?></td>
                    <td><?= kb_e($rq['requester_name']) ?></td>
                    <td><a href="<?= kb_e('tel:+91' . kb_normalize_mobile((string)$rq['requester_mobile'])) ?>">+91 <?= kb_e($rq['requester_mobile']) ?></a></td>
                    <td><?= kb_e((string)$rq['message']) ?></td>
                    <td><span class="badge badge-pending"><?= kb_e(ucfirst($rq['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
