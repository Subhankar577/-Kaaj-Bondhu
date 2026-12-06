<?php
/**
 * KaajBondhu - Worker Contact Requests (worker/contact-requests.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile missing.');
}
$workerId = (int)$worker['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $reqId = isset($_POST['request_id']) && ctype_digit((string)$_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $newStatus = (string)($_POST['status'] ?? '');
    if ($reqId > 0 && in_array($newStatus, ['seen', 'replied', 'closed'], true)) {
        $pdo->prepare('UPDATE contact_requests SET status = ? WHERE id = ? AND worker_id = ?')
            ->execute([$newStatus, $reqId, $workerId]);
        kb_flash('success', 'Contact request marked as ' . $newStatus . '.');
        kb_redirect('worker/contact-requests.php');
    }
}

$stmt = $pdo->prepare(
    'SELECT cr.*, u.name AS requester_name, u.mobile AS requester_mobile
     FROM contact_requests cr
     JOIN users u ON u.id = cr.user_id
     WHERE cr.worker_id = ?
     ORDER BY cr.created_at DESC'
);
$stmt->execute([$workerId]);
$requests = $stmt->fetchAll();

$pageTitle = 'Incoming Contact Requests';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <a href="<?= kb_e(kb_url('worker/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>">Daily Availability</a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>">Edit Profile</a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>">Manage Services</a>
      <a class="active" href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">Contact Requests</a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>">Public Profile ↗</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Incoming Contact Requests</h1>
      <p class="hint">Residents listed below consented to share their name and mobile number so you can discuss their work requirement.</p>

      <?php if (empty($requests)): ?>
        <div class="empty-state">
          <div class="big">📬</div>
          <h3>No Contact Requests Yet</h3>
          <p class="hint">When a local resident submits an inquiry on your profile, it will appear here.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Date</th><th>Resident</th><th>Contact Options</th><th>Work Message</th><th>Status</th><th>Update</th></tr>
            </thead>
            <tbody>
              <?php foreach ($requests as $rq):
                  $digits = kb_normalize_mobile((string)$rq['requester_mobile']);
                  $waHref = 'https://wa.me/91' . $digits . '?text=' . rawurlencode('Hello ' . $rq['requester_name'] . ', responding to your KaajBondhu work request.');
              ?>
                <tr>
                  <td><?= kb_e(kb_format_datetime($rq['created_at'])) ?></td>
                  <td><strong><?= kb_e($rq['requester_name']) ?></strong></td>
                  <td style="white-space:nowrap">
                    <a class="btn btn-outline btn-sm" href="<?= kb_e('tel:+91' . $digits) ?>">📞 +91 <?= kb_e($digits) ?></a>
                    <a class="btn btn-outline btn-sm" href="<?= kb_e($waHref) ?>" target="_blank" rel="noopener noreferrer">💬 WhatsApp</a>
                  </td>
                  <td><?= kb_e((string)$rq['message']) ?></td>
                  <td><span class="badge <?= $rq['status'] === 'replied' ? 'badge-verified' : 'badge-pending' ?>"><?= kb_e(ucfirst($rq['status'])) ?></span></td>
                  <td>
                    <form method="post" action="<?= kb_e(kb_url('worker/contact-requests.php')) ?>" style="display:flex;gap:6px">
                      <?= kb_csrf_field() ?>
                      <input type="hidden" name="request_id" value="<?= (int)$rq['id'] ?>">
                      <select name="status" aria-label="Request status" style="padding:6px 8px;font-size:.85rem;width:auto">
                        <option value="seen" <?= $rq['status'] === 'seen' ? 'selected' : '' ?>>Seen</option>
                        <option value="replied" <?= $rq['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                        <option value="closed" <?= $rq['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                      </select>
                      <button type="submit" class="btn btn-primary btn-sm">Save</button>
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
