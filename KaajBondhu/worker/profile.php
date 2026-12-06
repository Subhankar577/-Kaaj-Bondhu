<?php
/**
 * KaajBondhu - Worker Profile Management (worker/profile.php)
 * Workers can edit ONLY their own profile.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$userId = (int)$user['id'];
$worker = kb_get_worker_by_user_id($userId);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile missing.');
}

$categories = kb_get_categories(true);
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $name = kb_clean((string)($_POST['name'] ?? ''), 120);
    $rawMobile = trim((string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');
    $catId = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $otherCategory = kb_clean((string)($_POST['other_category'] ?? ''), 120);
    $village = kb_clean((string)($_POST['village'] ?? ''), 120);
    $postOffice = kb_clean((string)($_POST['post_office'] ?? ''), 120);
    $pinCode = trim((string)($_POST['pin_code'] ?? ''));
    $block = kb_clean((string)($_POST['block'] ?? ''), 120);
    $town = kb_clean((string)($_POST['town'] ?? ''), 120);
    $district = kb_clean((string)($_POST['district'] ?? ''), 120);
    $state = kb_clean((string)($_POST['state'] ?? ''), 120);
    $experience = isset($_POST['experience']) && is_numeric($_POST['experience']) ? max(0, min(70, (int)$_POST['experience'])) : 0;
    $dailyWage = isset($_POST['daily_wage']) && is_numeric($_POST['daily_wage']) ? (float)$_POST['daily_wage'] : 0;
    $skills = kb_clean((string)($_POST['skills'] ?? ''), 1000);
    $description = kb_clean((string)($_POST['description'] ?? ''), 2000);
    $visibility = in_array(($_POST['contact_visibility'] ?? 'request_only'), ['public', 'request_only', 'hidden'], true)
        ? $_POST['contact_visibility']
        : 'request_only';

    if (mb_strlen($name) < 2) $errors[] = 'Full name is required.';
    if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($newPass !== '') $errors = array_merge($errors, kb_valid_password($newPass));

    $catRow = $catId > 0 ? kb_category_by_id($catId) : null;
    if (!$catRow) $errors[] = 'Please select a valid category.';
    if ($catRow && $catRow['slug'] === 'other' && $otherCategory === '') $errors[] = 'Please specify your service under Other Category.';
    if ($village === '' && $town === '') $errors[] = 'Please enter your village or town.';
    if (!kb_valid_pin($pinCode)) $errors[] = 'Please enter a valid 6-digit PIN code.';
    if ($district === '') $errors[] = 'District is required.';
    if ($state === '') $errors[] = 'State is required.';
    if ($dailyWage <= 0 || $dailyWage > 100000) $errors[] = 'Please enter a valid expected daily wage.';

    $mobileNorm = kb_normalize_mobile($rawMobile);
    $emailNorm = $email !== '' ? strtolower($email) : null;
    $pdo = kb_pdo();

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE (mobile = ? OR (email IS NOT NULL AND email = ?)) AND id != ? LIMIT 1');
        $dup->execute([$mobileNorm, $emailNorm ?? '', $userId]);
        if ($dup->fetch()) $errors[] = 'Mobile number or email is already used by another account.';
    }

    $photoFile = $worker['profile_photo'];
    if (empty($errors) && !empty($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $err, $safeName] = kb_validate_image_upload($_FILES['profile_photo'], __DIR__ . '/../uploads/worker-photos');
        if (!$ok) $errors[] = $err;
        else $photoFile = $safeName;
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        if ($newPass !== '') {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, password_hash = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, $userId]);
        }

        $pdo->prepare(
            'UPDATE workers
             SET category_id = ?, other_category = ?, profile_photo = ?, village = ?, post_office = ?,
                 pin_code = ?, block = ?, town = ?, district = ?, state = ?, experience = ?, daily_wage = ?,
                 skills = ?, description = ?, contact_visibility = ?
             WHERE user_id = ?'
        )->execute([
            $catId, $otherCategory !== '' ? $otherCategory : null, $photoFile,
            $village !== '' ? $village : null, $postOffice !== '' ? $postOffice : null,
            $pinCode, $block !== '' ? $block : null, $town !== '' ? $town : null,
            $district, $state, $experience, $dailyWage,
            $skills !== '' ? $skills : null, $description !== '' ? $description : null,
            $visibility, $userId,
        ]);
        $pdo->commit();

        kb_flash('success', 'Your worker profile has been updated.');
        kb_redirect('worker/profile.php');
    }
}

$pageTitle = 'Edit Worker Profile';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <a href="<?= kb_e(kb_url('worker/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>">Daily Availability</a>
      <a class="active" href="<?= kb_e(kb_url('worker/profile.php')) ?>">Edit Profile</a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>">Manage Services</a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">Contact Requests</a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$worker['id'])) ?>">Public Profile ↗</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Edit Your Worker Profile</h1>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:18px">
            <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= kb_e(kb_url('worker/profile.php')) ?>" enctype="multipart/form-data">
        <?= kb_csrf_field() ?>
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px">
          <img src="<?= kb_e(kb_worker_photo_url($worker['profile_photo'] ?? null)) ?>" alt="Current profile photograph" style="width:78px;height:78px;border-radius:50%;object-fit:cover;background:var(--green-light)">
          <div class="field" style="flex:1">
            <label for="wp_photo">Change Profile Photograph (JPG, PNG, WebP · max 2 MB)</label>
            <input type="file" id="wp_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp">
          </div>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="wp_name">Full Name *</label>
            <input type="text" id="wp_name" name="name" required maxlength="120" value="<?= kb_e($user['name']) ?>">
          </div>
          <div class="field">
            <label for="wp_mob">Mobile Number *</label>
            <input type="tel" id="wp_mob" name="mobile" required maxlength="14" value="<?= kb_e($user['mobile']) ?>">
          </div>
          <div class="field">
            <label for="wp_em">Email Address</label>
            <input type="email" id="wp_em" name="email" maxlength="190" value="<?= kb_e((string)($user['email'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="wp_pw">New Password (leave blank to keep current)</label>
            <input type="password" id="wp_pw" name="new_password" minlength="8" autocomplete="new-password">
          </div>

          <div class="field">
            <label for="wp_cat">Work Category *</label>
            <select id="wp_cat" name="category_id" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)$worker['category_id'] ? 'selected' : '' ?>>
                  <?= kb_e($cat['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="wp_other">Other Category Specification</label>
            <input type="text" id="wp_other" name="other_category" maxlength="120" value="<?= kb_e((string)($worker['other_category'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="wp_vil">Village *</label>
            <input type="text" id="wp_vil" name="village" maxlength="120" value="<?= kb_e((string)($worker['village'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="wp_po">Post Office</label>
            <input type="text" id="wp_po" name="post_office" maxlength="120" value="<?= kb_e((string)($worker['post_office'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="wp_pin">PIN Code *</label>
            <input type="text" id="wp_pin" name="pin_code" required maxlength="6" value="<?= kb_e((string)($worker['pin_code'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="wp_blk">Block</label>
            <input type="text" id="wp_blk" name="block" maxlength="120" value="<?= kb_e((string)($worker['block'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="wp_twn">Town</label>
            <input type="text" id="wp_twn" name="town" maxlength="120" value="<?= kb_e((string)($worker['town'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="wp_dst">District *</label>
            <input type="text" id="wp_dst" name="district" required maxlength="120" value="<?= kb_e((string)($worker['district'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="wp_st">State *</label>
            <input type="text" id="wp_st" name="state" required maxlength="120" value="<?= kb_e((string)($worker['state'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="wp_exp">Experience (Years) *</label>
            <input type="number" id="wp_exp" name="experience" required min="0" max="70" value="<?= (int)$worker['experience'] ?>">
          </div>

          <div class="field">
            <label for="wp_wage">Expected Daily Wage (₹) *</label>
            <input type="number" id="wp_wage" name="daily_wage" required min="50" max="100000" step="10" value="<?= kb_e((string)$worker['daily_wage']) ?>">
          </div>
          <div class="field">
            <label for="wp_vis">Contact Visibility *</label>
            <select id="wp_vis" name="contact_visibility">
              <option value="request_only" <?= $worker['contact_visibility'] === 'request_only' ? 'selected' : '' ?>>Contact Request Only (Recommended)</option>
              <option value="public" <?= $worker['contact_visibility'] === 'public' ? 'selected' : '' ?>>Show Direct Call &amp; WhatsApp Publicly</option>
              <option value="hidden" <?= $worker['contact_visibility'] === 'hidden' ? 'selected' : '' ?>>Hidden (Pause requests)</option>
            </select>
          </div>

          <div class="field full">
            <label for="wp_sk">Skills</label>
            <input type="text" id="wp_sk" name="skills" maxlength="1000" value="<?= kb_e((string)($worker['skills'] ?? '')) ?>">
          </div>

          <div class="field full">
            <label for="wp_ds">Description</label>
            <textarea id="wp_ds" name="description" rows="4" maxlength="2000"><?= kb_e((string)($worker['description'] ?? '')) ?></textarea>
          </div>
        </div>

        <div style="margin-top:18px">
          <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
