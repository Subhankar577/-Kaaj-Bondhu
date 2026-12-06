<?php
/**
 * KaajBondhu - Custom 404 Not Found Page (404.php)
 */
declare(strict_types=1);

http_response_code(404);
$pageTitle = 'Page Not Found (404)';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="empty-state">
      <div class="big" aria-hidden="true">🧭</div>
      <h1>404 – Page Not Found</h1>
      <p class="hint" style="max-width:480px;margin:8px auto 20px">
        The page you requested could not be found or may have moved. Use the links below to continue exploring KaajBondhu.
      </p>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="btn btn-primary" href="<?= kb_e(kb_url('index.php')) ?>">Go to Homepage</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Local Workers</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI Assistant</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
