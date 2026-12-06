<?php
/**
 * KaajBondhu - Contact Page (contact.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$submitted = false;
$error = '';
$old = ['name' => '', 'contact' => '', 'subject' => '', 'message' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $old['name'] = kb_clean((string)($_POST['name'] ?? ''), 120);
    $old['contact'] = kb_clean((string)($_POST['contact'] ?? ''), 120);
    $old['subject'] = kb_clean((string)($_POST['subject'] ?? ''), 150);
    $old['message'] = kb_clean((string)($_POST['message'] ?? ''), 2000);

    if (mb_strlen($old['name']) < 2 || mb_strlen($old['contact']) < 5 || mb_strlen($old['message']) < 10) {
        $error = 'Please fill in your name, mobile/email, and a message of at least 10 characters.';
    } elseif (!kb_rate_limit_check('public_contact', 5, 3600)) {
        $error = 'Too many messages sent recently. Please try again later.';
    } else {
        $logLine = sprintf("[%s] Contact inquiry from %s (%s) | %s: %s\n", date('c'), $old['name'], $old['contact'], $old['subject'], str_replace(["\r", "\n"], ' ', $old['message']));
        @file_put_contents(__DIR__ . '/logs/contact-inquiries.log', $logLine, FILE_APPEND | LOCK_EX);
        $submitted = true;
        $old = ['name' => '', 'contact' => '', 'subject' => '', 'message' => ''];
    }
}

$pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/header.php';
$supportEmail = kb_setting('contact_email', 'support@kaajbondhu.example');
?>

<section class="section">
  <div class="container">
    <div class="grid grid-2">
      <div class="card">
        <h1 style="margin-top:0">Contact KaajBondhu</h1>
        <p class="hint">Have questions about worker registration, community partnerships in Paschim Medinipur, or platform safety? Reach out to our team.</p>

        <h3>Pilot Coordination</h3>
        <p>Debra &amp; nearby villages<br>Paschim Medinipur, West Bengal, India</p>

        <h3>Support Email</h3>
        <p><?= kb_e($supportEmail) ?></p>

        <h3>Reporting a Profile?</h3>
        <p class="hint">To report a specific worker profile, open that worker's page and use the <strong>Report Profile</strong> form so administrators receive the exact profile reference.</p>
      </div>

      <div class="card">
        <h2 style="margin-top:0">Send Us a Message</h2>
        <?php if ($submitted): ?>
          <div class="alert alert-success">Thank you! Your message has been recorded and our team will review it shortly.</div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-error"><?= kb_e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= kb_e(kb_url('contact.php')) ?>">
          <?= kb_csrf_field() ?>
          <div class="field" style="margin-bottom:12px">
            <label for="c_name">Your Name *</label>
            <input type="text" id="c_name" name="name" required maxlength="120" value="<?= kb_e($old['name']) ?>">
          </div>
          <div class="field" style="margin-bottom:12px">
            <label for="c_contact">Mobile Number or Email *</label>
            <input type="text" id="c_contact" name="contact" required maxlength="120" value="<?= kb_e($old['contact']) ?>">
          </div>
          <div class="field" style="margin-bottom:12px">
            <label for="c_sub">Subject</label>
            <input type="text" id="c_sub" name="subject" maxlength="150" value="<?= kb_e($old['subject']) ?>">
          </div>
          <div class="field" style="margin-bottom:16px">
            <label for="c_msg">Message *</label>
            <textarea id="c_msg" name="message" rows="4" required minlength="10" maxlength="2000"><?= kb_e($old['message']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
