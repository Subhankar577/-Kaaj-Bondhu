<?php
/**
 * KaajBondhu - Login Page (login.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (kb_is_logged_in()) {
    kb_redirect(kb_dashboard_url_for_role(kb_user_role()));
}

$error = '';
$identifier = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter both your mobile number/email and password.';
    } else {
        $throttleKey = strtolower($identifier);
        if (kb_login_attempts_count($throttleKey) >= KB_LOGIN_MAX_ATTEMPTS) {
            $error = 'Too many failed login attempts. Please wait ' . KB_LOGIN_LOCKOUT_MINUTES . ' minutes and try again.';
        } else {
            $pdo = kb_pdo();
            if (strpos($identifier, '@') !== false) {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([strtolower($identifier)]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ? LIMIT 1');
                $stmt->execute([kb_normalize_mobile($identifier)]);
            }
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string)$user['password_hash'])) {
                kb_login_record_failure($throttleKey);
                $error = 'Invalid mobile number/email or password.';
            } elseif ($user['status'] === 'suspended') {
                $error = 'This account has been suspended by an administrator.';
            } else {
                kb_login_clear_failures($throttleKey);
                kb_login_user($user);
                kb_flash('success', 'Welcome back, ' . $user['name'] . '!');
                kb_redirect(kb_dashboard_url_for_role($user['role']));
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="form-card" style="max-width:460px">
      <h1 style="margin-top:0">Log In to KaajBondhu</h1>
      <p class="hint">Access your user, worker, or administrator dashboard.</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= kb_e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= kb_e(kb_url('login.php')) ?>">
        <?= kb_csrf_field() ?>
        <div class="field" style="margin-bottom:14px">
          <label for="login_id">Mobile Number or Email</label>
          <input type="text" id="login_id" name="identifier" required autocomplete="username" value="<?= kb_e($identifier) ?>" placeholder="10-digit mobile or email">
        </div>
        <div class="field" style="margin-bottom:18px">
          <label for="login_pw">Password</label>
          <input type="password" id="login_pw" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log In</button>
      </form>

      <p class="hint" style="text-align:center;margin-top:16px">
        New here? <a href="<?= kb_e(kb_url('register.php')) ?>">Register as User</a> · <a href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as Worker</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
