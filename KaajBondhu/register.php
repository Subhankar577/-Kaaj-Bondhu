<?php
/**
 * KaajBondhu - Normal User Registration Page (register.php)
 * Public registration creates role='user' only; never creates admin accounts.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (kb_is_logged_in()) {
    kb_redirect(kb_dashboard_url_for_role(kb_user_role()));
}

$errors = [];
$old = ['name' => '', 'mobile' => '', 'email' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $old['name'] = trim((string)($_POST['name'] ?? ''));
    $old['mobile'] = trim((string)($_POST['mobile'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen(kb_clean($old['name'], 120)) < 2) $errors[] = 'Please enter your full name.';
    if (!kb_valid_indian_mobile($old['mobile'])) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    $errors = array_merge($errors, kb_valid_password($password));
    if ($password !== $confirm) $errors[] = 'Password confirmation does not match.';

    $mobileNorm = kb_normalize_mobile($old['mobile']);
    $emailNorm = $old['email'] !== '' ? strtolower($old['email']) : null;

    if (empty($errors)) {
        $pdo = kb_pdo();
        $chk = $pdo->prepare('SELECT id FROM users WHERE mobile = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
        $chk->execute([$mobileNorm, $emailNorm ?? '']);
        if ($chk->fetch()) {
            $errors[] = 'An account with this mobile number or email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, mobile, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'user\', \'active\')');
            $ins->execute([kb_clean($old['name'], 120), $mobileNorm, $emailNorm, $hash]);
            $uid = (int)$pdo->lastInsertId();
            kb_login_user(['id' => $uid, 'role' => 'user']);
            kb_flash('success', 'Your KaajBondhu account is ready!');
            kb_redirect('user/dashboard.php');
        }
    }
}

$pageTitle = 'Create User Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="form-card" style="max-width:520px">
      <h1 style="margin-top:0">Create a Resident / User Account</h1>
      <p class="hint">Save trusted local workers, track AI conversations, and send contact requests.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:18px">
            <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= kb_e(kb_url('register.php')) ?>">
        <?= kb_csrf_field() ?>
        <div class="field" style="margin-bottom:14px">
          <label for="u_name">Full Name *</label>
          <input type="text" id="u_name" name="name" required maxlength="120" value="<?= kb_e($old['name']) ?>">
        </div>
        <div class="field" style="margin-bottom:14px">
          <label for="u_mobile">Mobile Number (10-digit Indian) *</label>
          <input type="tel" id="u_mobile" name="mobile" required maxlength="14" inputmode="numeric" placeholder="98XXXXXXXX" value="<?= kb_e($old['mobile']) ?>">
        </div>
        <div class="field" style="margin-bottom:14px">
          <label for="u_email">Email Address (Optional)</label>
          <input type="email" id="u_email" name="email" maxlength="190" value="<?= kb_e($old['email']) ?>">
        </div>
        <div class="form-grid" style="margin-bottom:18px">
          <div class="field">
            <label for="u_pw">Password *</label>
            <input type="password" id="u_pw" name="password" required minlength="8" autocomplete="new-password">
          </div>
          <div class="field">
            <label for="u_pw2">Confirm Password *</label>
            <input type="password" id="u_pw2" name="password_confirm" required minlength="8" autocomplete="new-password">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
      </form>

      <p class="hint" style="text-align:center;margin-top:16px">
        Want to offer skilled or daily-wage work instead? <a href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a><br>
        Already registered? <a href="<?= kb_e(kb_url('login.php')) ?>">Log In</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
