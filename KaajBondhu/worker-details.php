<?php
/**
 * KaajBondhu - Worker Details & Contact Page (worker-details.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$workerId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$worker = $workerId > 0 ? kb_get_worker_by_id($workerId) : null;

if (!$worker || ($worker['user_status'] ?? 'active') !== 'active' || ($worker['verification_status'] ?? '') === 'rejected') {
    http_response_code(404);
    $pageTitle = 'Worker Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state"><div class="big">👷</div><h2>Worker Profile Not Found</h2><p class="hint">This worker profile may have been removed or is not publicly available.</p><a class="btn btn-primary" href="' . kb_e(kb_url('find-worker.php')) . '">Back to Find Workers</a></div></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$currentUser = kb_current_user();

// Handle POST actions (Save, Contact Request, Report) for full no-JS & progressive support
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $formAction = (string)($_POST['form_action'] ?? '');

    if ($formAction === 'save_worker') {
        if (!$currentUser) {
            kb_flash('error', 'Please log in to save worker profiles.');
            kb_redirect('login.php');
        }
        $uid = (int)$currentUser['id'];
        if (kb_is_worker_saved($uid, $workerId)) {
            kb_pdo()->prepare('DELETE FROM saved_workers WHERE user_id = ? AND worker_id = ?')->execute([$uid, $workerId]);
            kb_flash('info', 'Worker removed from your saved list.');
        } else {
            kb_pdo()->prepare('INSERT INTO saved_workers (user_id, worker_id) VALUES (?, ?)')->execute([$uid, $workerId]);
            kb_flash('success', 'Worker saved to your dashboard.');
        }
        kb_redirect('worker-details.php?id=' . $workerId);
    }

    if ($formAction === 'contact_worker') {
        if (!$currentUser) {
            kb_flash('error', 'Please log in to send a contact request.');
            kb_redirect('login.php');
        }
        if ((int)$worker['user_id'] === (int)$currentUser['id']) {
            kb_flash('error', 'You cannot send a contact request to your own profile.');
            kb_redirect('worker-details.php?id=' . $workerId . '#contact');
        }
        if ($worker['contact_visibility'] === 'hidden') {
            kb_flash('error', 'This worker has temporarily paused incoming contact requests.');
            kb_redirect('worker-details.php?id=' . $workerId . '#contact');
        }
        $consent = !empty($_POST['consent']);
        $msg = kb_clean((string)($_POST['message'] ?? ''), 1000);
        if (!$consent) {
            kb_flash('error', 'Please tick the consent box before sending a contact request.');
        } elseif (mb_strlen($msg) < 5) {
            kb_flash('error', 'Please enter a short description of the work needed (at least 5 characters).');
        } else {
            kb_pdo()->prepare('INSERT INTO contact_requests (user_id, worker_id, message, status) VALUES (?, ?, ?, \'new\')')
                ->execute([(int)$currentUser['id'], $workerId, $msg]);
            kb_flash('success', 'Your contact request has been sent to ' . $worker['user_name'] . '.');
        }
        kb_redirect('worker-details.php?id=' . $workerId . '#contact');
    }

    if ($formAction === 'report_worker') {
        $reason = kb_clean((string)($_POST['reason'] ?? ''), 250);
        $desc = kb_clean((string)($_POST['description'] ?? ''), 1500);
        if (mb_strlen($reason) < 3) {
            kb_flash('error', 'Please select a valid reason for reporting.');
        } else {
            $repId = $currentUser ? (int)$currentUser['id'] : null;
            kb_pdo()->prepare('INSERT INTO reports (reporter_id, worker_id, reason, description, status) VALUES (?, ?, ?, ?, \'open\')')
                ->execute([$repId, $workerId, $reason, $desc !== '' ? $desc : null]);
            kb_flash('success', 'Report submitted. Our administrator team will review this profile.');
        }
        kb_redirect('worker-details.php?id=' . $workerId);
    }
}

$isDemo = kb_is_demo_worker($worker);
$verified = !$isDemo && ($worker['verification_status'] === 'verified');
$catLabel = $worker['category_name'] ?? 'General Services';
if (($worker['category_slug'] ?? '') === 'other' && !empty($worker['other_category'])) {
    $catLabel .= ' (' . $worker['other_category'] . ')';
}

$todayAvail = kb_availability_on($workerId, kb_today());
$schedule = kb_worker_upcoming_availability($workerId, 14);
$scheduleByDate = [];
$latestAvailUpdate = null;
foreach ($schedule as $s) {
    $scheduleByDate[$s['available_date']] = $s;
    if ($latestAvailUpdate === null || $s['updated_at'] > $latestAvailUpdate) {
        $latestAvailUpdate = $s['updated_at'];
    }
}

$isSaved = $currentUser ? kb_is_worker_saved((int)$currentUser['id'], $workerId) : false;

// Phone/WhatsApp visibility rules: NEVER expose private phone without worker's 'public' consent, and NEVER expose fictional demo numbers as dialable real numbers
$canShowDirectPhone = ($worker['contact_visibility'] === 'public') && !$isDemo && !empty($worker['user_mobile']);
$phoneDigits = $canShowDirectPhone ? kb_normalize_mobile((string)$worker['user_mobile']) : '';
$waUrl = $canShowDirectPhone
    ? 'https://wa.me/91' . $phoneDigits . '?text=' . rawurlencode('Hello ' . $worker['user_name'] . ', I found your profile on KaajBondhu and would like to discuss local work.')
    : '';

$pageTitle = $worker['user_name'] . ' – ' . $catLabel;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:32px">
  <div class="container">
    <p style="margin:0 0 14px"><a href="<?= kb_e(kb_url('find-worker.php')) ?>">← Back to Find Workers</a></p>

    <?php if ($isDemo): ?>
      <div class="demo-label" style="font-size:.95rem;padding:12px 16px;margin-bottom:18px">
        Fictional Demo Profile – Not a Real Service Provider. This profile exists solely for competition demonstration; phone/WhatsApp links are disabled.
      </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:22px">
      <div class="profile-hero">
        <img src="<?= kb_e(kb_worker_photo_url($worker['profile_photo'] ?? null)) ?>" alt="Profile photograph of <?= kb_e($worker['user_name']) ?>">
        <div style="flex:1;min-width:240px">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <h1 style="margin:0;font-size:1.8rem"><?= kb_e($worker['user_name']) ?></h1>
            <span class="badge <?= $verified ? 'badge-verified' : 'badge-pending' ?>">
              <?= $verified ? '✓ Admin Verified Profile' : ($isDemo ? 'Fictional Demo Profile' : 'Pending Verification') ?>
            </span>
          </div>
          <p class="worker-cat" style="font-size:1.1rem;margin:4px 0"><?= kb_e($catLabel) ?></p>
          <p class="worker-loc">
            <?= kb_e(kb_location_label($worker)) ?>
            <?= !empty($worker['post_office']) ? ' · PO: ' . kb_e($worker['post_office']) : '' ?>
            <?= !empty($worker['pin_code']) ? ' · PIN: ' . kb_e($worker['pin_code']) : '' ?>
          </p>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>" class="inline-form">
            <?= kb_csrf_field() ?>
            <input type="hidden" name="form_action" value="save_worker">
            <button type="submit" class="btn <?= $isSaved ? 'btn-accent' : 'btn-outline' ?> btn-sm">
              <?= $isSaved ? '★ Saved' : '☆ Save Worker' ?>
            </button>
          </form>
          <a class="btn btn-primary btn-sm" href="#contact">Contact Worker</a>
          <a class="btn btn-outline btn-sm" href="#report">Report Profile</a>
        </div>
      </div>

      <hr style="border:0;border-top:1px solid var(--border);margin:20px 0">

      <div class="grid grid-3">
        <div>
          <strong>Experience</strong>
          <p style="margin:4px 0 0"><?= (int)$worker['experience'] ?> year(s)</p>
        </div>
        <div>
          <strong>Expected Daily Wage</strong>
          <p style="margin:4px 0 0"><?= kb_e(kb_format_wage($worker['daily_wage'])) ?></p>
        </div>
        <div>
          <strong>Today's Status (<?= kb_e(kb_format_date(kb_today())) ?>)</strong>
          <p style="margin:4px 0 0">
            <?php if ($todayAvail && $todayAvail['status'] === 'available'): ?>
              <span class="avail-ok">Available Today</span>
              <?php if ($todayAvail['start_time'] && $todayAvail['end_time']): ?>
                (<?= kb_e(substr($todayAvail['start_time'], 0, 5)) ?> – <?= kb_e(substr($todayAvail['end_time'], 0, 5)) ?>)
              <?php endif; ?>
            <?php elseif ($todayAvail && $todayAvail['status'] === 'partial'): ?>
              <span class="avail-warn">Partially Available Today</span>
              <?php if ($todayAvail['start_time'] && $todayAvail['end_time']): ?>
                (<?= kb_e(substr($todayAvail['start_time'], 0, 5)) ?> – <?= kb_e(substr($todayAvail['end_time'], 0, 5)) ?>)
              <?php endif; ?>
            <?php elseif ($todayAvail && $todayAvail['status'] === 'not_available'): ?>
              <span class="avail-muted">Marked Not Available Today</span>
            <?php else: ?>
              <span class="avail-muted">No availability confirmed for today</span>
            <?php endif; ?>
          </p>
        </div>
      </div>

      <div style="margin-top:18px">
        <h3>Skills &amp; Services</h3>
        <p><?= !empty($worker['skills']) ? nl2br(kb_e($worker['skills'])) : '<span class="hint">No specific skills listed yet.</span>' ?></p>
      </div>

      <div style="margin-top:14px">
        <h3>About This Worker</h3>
        <p><?= !empty($worker['description']) ? nl2br(kb_e($worker['description'])) : '<span class="hint">No additional description provided.</span>' ?></p>
      </div>
    </div>

    <!-- Availability Schedule (Next 14 Days) -->
    <div class="card" style="margin-bottom:22px">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:14px">
        <h2 style="margin:0;font-size:1.35rem">14-Day Availability Schedule</h2>
        <span class="hint">
          <?= $latestAvailUpdate ? 'Last availability update: ' . kb_e(kb_format_datetime($latestAvailUpdate)) : 'No recent availability updates recorded' ?>
        </span>
      </div>
      <p class="hint" style="margin-top:0">Dates without an explicit update default to unconfirmed/unavailable. Always confirm timing and wage directly before work begins.</p>

      <div class="avail-calendar">
        <?php for ($d = 0; $d < 14; $d++):
            $iso = date('Y-m-d', strtotime("+{$d} days"));
            $rec = $scheduleByDate[$iso] ?? null;
            $st = $rec['status'] ?? 'unconfirmed';
            $cls = in_array($st, ['available', 'partial', 'not_available'], true) ? $st : '';
            $lbl = match ($st) {
                'available' => 'Available',
                'partial' => 'Partial',
                'not_available' => 'Not Available',
                default => 'Not Confirmed',
            };
        ?>
          <div class="avail-day <?= kb_e($cls) ?>">
            <strong><?= kb_e(date('D, d M', strtotime($iso))) ?></strong>
            <div style="margin-top:4px;font-weight:700"><?= kb_e($lbl) ?></div>
            <?php if ($rec && ($st === 'available' || $st === 'partial')): ?>
              <?php if ($rec['start_time'] && $rec['end_time']): ?>
                <div class="hint"><?= kb_e(substr($rec['start_time'], 0, 5)) ?>–<?= kb_e(substr($rec['end_time'], 0, 5)) ?></div>
              <?php endif; ?>
              <?php if ($rec['daily_wage']): ?>
                <div class="hint"><?= kb_e(kb_format_wage($rec['daily_wage'])) ?></div>
              <?php endif; ?>
              <?php if (!empty($rec['note'])): ?>
                <div class="hint"><?= kb_e($rec['note']) ?></div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Contact Section -->
    <div id="contact" class="grid grid-2" style="margin-bottom:22px">
      <div class="card">
        <h2 style="margin-top:0;font-size:1.35rem">Contact <?= kb_e($worker['user_name']) ?></h2>

        <?php if ($canShowDirectPhone): ?>
          <p class="hint">This worker has consented to share direct contact options publicly:</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px">
            <a class="btn btn-primary" href="<?= kb_e('tel:+91' . $phoneDigits) ?>">📞 Call +91 <?= kb_e($phoneDigits) ?></a>
            <a class="btn btn-accent" href="<?= kb_e($waUrl) ?>" target="_blank" rel="noopener noreferrer">💬 WhatsApp</a>
          </div>
        <?php elseif ($worker['contact_visibility'] === 'request_only'): ?>
          <p class="hint">To protect personal privacy, this worker receives inquiries via KaajBondhu Contact Requests first.</p>
        <?php else: ?>
          <div class="alert alert-info">This worker has currently hidden contact details and paused new requests.</div>
        <?php endif; ?>

        <?php if ($worker['contact_visibility'] !== 'hidden'): ?>
          <?php if ($currentUser): ?>
            <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId . '#contact')) ?>">
              <?= kb_csrf_field() ?>
              <input type="hidden" name="form_action" value="contact_worker">
              <div class="field" style="margin-bottom:12px">
                <label for="contact_msg">Send a Contact Request</label>
                <textarea id="contact_msg" name="message" rows="3" required minlength="5" maxlength="1000"
                          placeholder="Describe your work requirement, village/landmark, and preferred date…"></textarea>
              </div>
              <label style="display:flex;gap:8px;align-items:flex-start;font-weight:500;font-size:.9rem;margin-bottom:14px">
                <input type="checkbox" name="consent" value="1" required style="width:auto;margin-top:4px">
                <span>I consent to share my registered name and mobile number with this worker so they can respond to my request.</span>
              </label>
              <button type="submit" class="btn btn-primary">Send Contact Request</button>
            </form>
          <?php else: ?>
            <p>Please <a href="<?= kb_e(kb_url('login.php')) ?>">log in</a> or <a href="<?= kb_e(kb_url('register.php')) ?>">create an account</a> to send a contact request.</p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Report Profile -->
      <div id="report" class="card">
        <h2 style="margin-top:0;font-size:1.35rem">Report Concern About This Profile</h2>
        <p class="hint">Help keep KaajBondhu trustworthy. Report inaccurate details, impersonation, or unsafe conduct for admin review.</p>
        <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId . '#report')) ?>">
          <?= kb_csrf_field() ?>
          <input type="hidden" name="form_action" value="report_worker">
          <div class="field" style="margin-bottom:12px">
            <label for="rep_reason">Reason</label>
            <select id="rep_reason" name="reason" required>
              <option value="">Select a reason…</option>
              <option value="Incorrect contact or location details">Incorrect contact or location details</option>
              <option value="Suspicious or fake profile">Suspicious or fake profile</option>
              <option value="Unprofessional behaviour">Unprofessional behaviour</option>
              <option value="Safety concern">Safety concern</option>
              <option value="Other concern">Other concern</option>
            </select>
          </div>
          <div class="field" style="margin-bottom:14px">
            <label for="rep_desc">Additional Details (Optional)</label>
            <textarea id="rep_desc" name="description" rows="3" maxlength="1500" placeholder="Provide brief context for administrators…"></textarea>
          </div>
          <button type="submit" class="btn btn-outline btn-sm">Submit Report</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
