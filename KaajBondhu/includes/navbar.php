<?php
/** KaajBondhu - Navigation bar (included by header.php) */
declare(strict_types=1);
$user = kb_current_user();
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
function kb_nav_active(string $file): string {
    global $current;
    return $current === $file ? ' active' : '';
}
?>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="<?= kb_e(kb_url('index.php')) ?>" aria-label="KaajBondhu home">
      <span class="brand-mark" aria-hidden="true">K</span>
      <span class="brand-text">Kaaj<span>Bondhu</span></span>
    </a>
    <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainNav" aria-label="Main navigation">
      <a class="<?= kb_nav_active('index.php') ?>" href="<?= kb_e(kb_url('index.php')) ?>">Home</a>
      <a class="<?= kb_nav_active('about.php') ?>" href="<?= kb_e(kb_url('about.php')) ?>">About</a>
      <a class="<?= kb_nav_active('find-worker.php') ?>" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
      <a class="<?= kb_nav_active('ai-assistant.php') ?>" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">AI Assistant</a>
      <a class="<?= kb_nav_active('become-worker.php') ?>" href="<?= kb_e(kb_url('become-worker.php')) ?>">Become a Worker</a>
      <?php if ($user): ?>
        <a href="<?= kb_e(kb_url(kb_dashboard_url_for_role($user['role']))) ?>">Dashboard</a>
        <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
      <?php else: ?>
        <a class="<?= kb_nav_active('login.php') ?>" href="<?= kb_e(kb_url('login.php')) ?>">Login</a>
        <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('register.php')) ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
