<?php
/**
 * KaajBondhu - Worker Services & Wage Settings (worker/my-services.php)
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
    $catId = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $otherCategory = kb_clean((string)($_POST['other_category'] ?? ''), 120);
    $dailyWage = isset($_POST['daily_wage']) && is_numeric($_POST['daily_wage']) ? (float)$_POST['daily_wage'] : 0;
    $experience = isset($_POST['experience']) && is_numeric($_POST['experience']) ? max(0, min(70, (int)$_POST['experience'])) : 0;
    $skills = kb_clean((string)($_POST['skills'] ?? ''), 1000);
    $description = kb_clean((string)($_POST['description'] ?? ''), 2000);
    $visibility = in_array(($_POST['contact_visibility'] ?? 'request_only'), ['public', 'request_only', 'hidden'], true)
        ? $_POST['contact_visibility']
        : 'request_only';

    $catRow = $catId > 0 ? kb_category_by_id($catId) : null;
    if (!$catRow) $errors[] = 'Please select a valid category.';
    if ($catRow && $catRow['slug'] === 'other' && $otherCategory === '') $errors[] = 'Please describe your service under Other Category.';
    if ($dailyWage <= 0 || $dailyWage > 100000) $errors[] = 'Please enter a valid expected daily wage.';

    if (empty($errors)) {
        kb_pdo()->prepare(
            'UPDATE workers SET category_id = ?, other_category = ?, daily_wage = ?, experience = ?, skills = ?, description = ?, contact_visibility = ? WHERE user_id = ?'
        )->execute([
            $catId,
            $otherCategory !== '' ? $otherCategory : null,
            $dailyWage,
            $experience,
            $skills !== '' ? $skills : null,
            $description !== '' ? $description : null,
            $visibility,
            $userId,
        ]);
        kb_flash('success', 'Services, wage, and privacy settings updated.');
        kb_redirect('worker/my-services.php');
    }
}

$pageTitle = 'Manage My Services';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <a href="<?= kb_e(kb_url('worker/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>">Daily Availability</a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>">Edit Profile</a>
      <a class="active" href="<?= kb_e(kb_url('worker/my-services.php')) ?>">Manage Services</a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">Contact Requests</a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$worker['id'])) ?>">Public Profile ↗</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Manage Services &amp; Privacy</h1>
      <p class="hint">Keep your primary work category, skills list, expected daily wage, and contact privacy accurate so matching works reliably.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:18px">
            <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= kb_e(kb_url('worker/my-services.php')) ?>">
        <?= kb_csrf_field() ?>
        <div class="form-grid">
          <div class="field">
            <label for="ms_cat">Primary Service Category *</label>
            <select id="ms_cat" name="category_id" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)$worker['category_id'] ? 'selected' : '' ?>>
                  <?= kb_e($cat['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="ms_other">Other Category Specification</label>
            <input type="text" id="ms_other" name="other_category" maxlength="120" value="<?= kb_e((string)($worker['other_category'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="ms_wage">Standard Expected Daily Wage (₹) *</label>
            <input type="number" id="ms_wage" name="daily_wage" required min="50" max="100000" step="10" value="<?= kb_e((string)$worker['daily_wage']) ?>">
          </div>
          <div class="field">
            <label for="ms_exp">Years of Experience *</label>
            <input type="number" id="ms_exp" name="experience" required min="0" max="70" value="<?= (int)$worker['experience'] ?>">
          </div>
          <div class="field full">
            <label for="ms_vis">Contact Visibility &amp; Privacy *</label>
            <select id="ms_vis" name="contact_visibility">
              <option value="request_only" <?= $worker['contact_visibility'] === 'request_only' ? 'selected' : '' ?>>Contact Request Only — Do not show my phone number publicly</option>
              <option value="public" <?= $worker['contact_visibility'] === 'public' ? 'selected' : '' ?>>Public — Allow visitors to Call or WhatsApp me directly</option>
              <option value="hidden" <?= $worker['contact_visibility'] === 'hidden' ? 'selected' : '' ?>>Hidden — Pause incoming contact requests temporarily</option>
            </select>
          </div>
          <div class="field full">
            <label for="ms_skills">Detailed Skills (comma-separated)</label>
            <input type="text" id="ms_skills" name="skills" maxlength="1000" value="<?= kb_e((string)($worker['skills'] ?? '')) ?>">
          </div>
          <div class="field full">
            <label for="ms_desc">Service Description &amp; Coverage Area</label>
            <textarea id="ms_desc" name="description" rows="4" maxlength="2000"><?= kb_e((string)($worker['description'] ?? '')) ?></textarea>
          </div>
        </div>
        <div style="margin-top:18px">
          <button type="submit" class="btn btn-primary">Save Service Settings</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
