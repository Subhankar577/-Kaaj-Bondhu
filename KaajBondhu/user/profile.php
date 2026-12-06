<?php
/**
 * KaajBondhu - User Account Settings (user/profile.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $name = kb_clean((string)($_POST['name'] ?? ''), 120);
    $rawMobile = trim((string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');

    if (mb_strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($newPass !== '') $errors = array_merge($errors, kb_valid_password($newPass));

    $mobileNorm = kb_normalize_mobile($rawMobile);
    $emailNorm = $email !== '' ? strtolower($email) : null;
    $pdo = kb_pdo();

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE (mobile = ? OR (email IS NOT NULL AND email = ?)) AND id != ? LIMIT 1');
        $dup->execute([$mobileNorm, $emailNorm ?? '', $userId]);
        if ($dup->fetch()) $errors[] = 'Mobile number or email is already used by another account.';
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, password_hash = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, $userId]);
        }
        kb_flash('success', 'Account settings saved.');
        kb_redirect('user/profile.php');
    }
}

$pageTitle = 'Account Settings';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">Saved Workers</a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>">AI &amp; Search History</a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">Contact History</a>
      <a class="active" href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Account Settings</h1>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:18px">
            <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= kb_e(kb_url('user/profile.php')) ?>">
        <?= kb_csrf_field() ?>
        <div class="form-grid">
          <div class="field">
            <label for="up_name">Full Name *</label>
            <input type="text" id="up_name" name="name" required maxlength="120" value="<?= kb_e($user['name']) ?>">
          </div>
          <div class="field">
            <label for="up_mob">Mobile Number *</label>
            <input type="tel" id="up_mob" name="mobile" required maxlength="14" value="<?= kb_e($user['mobile']) ?>">
          </div>
          <div class="field">
            <label for="up_em">Email Address</label>
            <input type="email" id="up_em" name="email" maxlength="190" value="<?= kb_e((string)($user['email'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="up_pw">New Password (leave blank to keep current)</label>
            <input type="password" id="up_pw" name="new_password" minlength="8" autocomplete="new-password">
          </div>
        </div>
        <div style="margin-top:18px">
          <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
