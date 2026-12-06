<?php
/**
 * KaajBondhu - Admin Application Settings (admin/settings.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $allowedKeys = [
        'app_name' => kb_clean((string)($_POST['app_name'] ?? 'KaajBondhu'), 80),
        'pilot_location' => kb_clean((string)($_POST['pilot_location'] ?? 'Debra'), 100),
        'pilot_district' => kb_clean((string)($_POST['pilot_district'] ?? KB_PILOT_DISTRICT), 100),
        'pilot_state' => kb_clean((string)($_POST['pilot_state'] ?? KB_PILOT_STATE), 100),
        'contact_email' => kb_clean((string)($_POST['contact_email'] ?? ''), 150),
        'demo_mode' => !empty($_POST['demo_mode']) ? '1' : '0',
    ];

    foreach ($allowedKeys as $k => $v) {
        kb_set_setting($k, $v);
    }
    kb_admin_log($adminId, 'Updated application settings (demo_mode=' . $allowedKeys['demo_mode'] . ')', 'settings', null);
    kb_flash('success', 'Application settings updated.');
    kb_redirect('admin/settings.php');
}

$pageTitle = 'Application Settings';
$pageCss = 'assets/css/admin.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>">Dashboard</a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>">Workers</a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>">Users</a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>">Categories</a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>">Reports</a>
      <a class="active" href="<?= kb_e(kb_url('admin/settings.php')) ?>">Settings</a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Admin Logs</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div class="card">
      <h1 style="margin-top:0">Platform Settings</h1>
      <p class="hint">Configure pilot region defaults and switch cleanly between Live Mode and Competition Demo Mode.</p>

      <form method="post" action="<?= kb_e(kb_url('admin/settings.php')) ?>">
        <?= kb_csrf_field() ?>
        <div class="form-grid">
          <div class="field">
            <label for="s_name">Application Name</label>
            <input type="text" id="s_name" name="app_name" required value="<?= kb_e(kb_setting('app_name', 'KaajBondhu')) ?>">
          </div>
          <div class="field">
            <label for="s_email">Support Contact Email</label>
            <input type="email" id="s_email" name="contact_email" value="<?= kb_e(kb_setting('contact_email', 'support@kaajbondhu.example')) ?>">
          </div>
          <div class="field">
            <label for="s_loc">Default Pilot Block / Town</label>
            <input type="text" id="s_loc" name="pilot_location" required value="<?= kb_e(kb_setting('pilot_location', 'Debra')) ?>">
          </div>
          <div class="field">
            <label for="s_dist">Default Pilot District</label>
            <input type="text" id="s_dist" name="pilot_district" required value="<?= kb_e(kb_setting('pilot_district', KB_PILOT_DISTRICT)) ?>">
          </div>
          <div class="field">
            <label for="s_state">Default Pilot State</label>
            <input type="text" id="s_state" name="pilot_state" required value="<?= kb_e(kb_setting('pilot_state', KB_PILOT_STATE)) ?>">
          </div>
          <div class="field full" style="background:var(--green-light);padding:14px;border-radius:10px">
            <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer">
              <input type="checkbox" name="demo_mode" value="1" style="width:auto;margin-top:4px" <?= kb_demo_mode_enabled() ? 'checked' : '' ?>>
              <span>
                <strong>Enable Competition Demo Mode</strong><br>
                <span class="hint">When unchecked (Live Mode), fictional demo records (<code>is_demo = 1</code>) are completely hidden from public listings and searches. When checked, fictional demo profiles are shown with a prominent banner and labelled “Fictional Demo Profile – Not a Real Service Provider”.</span>
              </span>
            </label>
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
