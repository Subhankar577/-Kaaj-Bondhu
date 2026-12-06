<?php
/**
 * KaajBondhu - Normal User Dashboard (user/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$pdo = kb_pdo();

$savedStmt = $pdo->prepare(
    'SELECT sw.created_at AS saved_at, w.id AS worker_id, u.name AS worker_name, c.category_name, w.village, w.district, w.daily_wage, w.is_demo
     FROM saved_workers sw
     JOIN workers w ON w.id = sw.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE sw.user_id = ?
     ORDER BY sw.created_at DESC LIMIT 4'
);
$savedStmt->execute([$userId]);
$savedWorkers = $savedStmt->fetchAll();

$searchStmt = $pdo->prepare('SELECT * FROM search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$searchStmt->execute([$userId]);
$recentSearches = $searchStmt->fetchAll();

$convStmt = $pdo->prepare('SELECT * FROM ai_conversations WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$convStmt->execute([$userId]);
$aiConvs = $convStmt->fetchAll();

$contactStmt = $pdo->prepare(
    'SELECT cr.*, u.name AS worker_name, c.category_name
     FROM contact_requests cr
     JOIN workers w ON w.id = cr.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE cr.user_id = ?
     ORDER BY cr.created_at DESC LIMIT 5'
);
$contactStmt->execute([$userId]);
$contacts = $contactStmt->fetchAll();

$savedTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM saved_workers WHERE user_id = ?');
$savedTotalStmt->execute([$userId]);
$savedTotal = (int)$savedTotalStmt->fetchColumn();

$convTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM ai_conversations WHERE user_id = ?');
$convTotalStmt->execute([$userId]);
$convTotal = (int)$convTotalStmt->fetchColumn();

$contactTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM contact_requests WHERE user_id = ?');
$contactTotalStmt->execute([$userId]);
$contactTotal = (int)$contactTotalStmt->fetchColumn();

$pageTitle = 'My Dashboard';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <a class="active" href="<?= kb_e(kb_url('user/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">Saved Workers (<?= $savedTotal ?>)</a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>">AI &amp; Search History</a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">Contact History (<?= $contactTotal ?>)</a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <div class="dash-welcome">
        <div style="flex:1">
          <h1 style="margin:0;font-size:1.55rem">Hello, <?= kb_e($user['name']) ?>!</h1>
          <p style="margin:4px 0 0;opacity:.92">Mobile: +91 <?= kb_e($user['mobile']) ?><?= !empty($user['email']) ? ' · ' . kb_e($user['email']) : '' ?></p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <a class="btn btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI Assistant</a>
          <a class="btn btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
        </div>
      </div>

      <div class="stat-grid" style="margin-bottom:20px">
        <div class="stat"><div class="num"><?= $savedTotal ?></div><div class="lbl">Saved Workers</div></div>
        <div class="stat"><div class="num"><?= count($recentSearches) ?></div><div class="lbl">Recent Searches</div></div>
        <div class="stat"><div class="num"><?= $convTotal ?></div><div class="lbl">AI Conversations</div></div>
        <div class="stat"><div class="num"><?= $contactTotal ?></div><div class="lbl">Contact Requests Sent</div></div>
      </div>

      <div class="grid grid-2" style="margin-bottom:20px">
        <!-- Saved Workers -->
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Saved Workers</h2>
            <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">View All</a>
          </div>
          <?php if (empty($savedWorkers)): ?>
            <p class="hint" style="margin:0">You have not saved any worker profiles yet.</p>
          <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px">
              <?php foreach ($savedWorkers as $sw): ?>
                <li style="display:flex;justify-content:space-between;align-items:center;gap:8px;border-bottom:1px solid var(--border);padding-bottom:8px">
                  <div>
                    <strong><?= kb_e($sw['worker_name']) ?></strong>
                    <?php if (!empty($sw['is_demo'])): ?><span class="badge badge-pending">Demo</span><?php endif; ?>
                    <div class="hint"><?= kb_e($sw['category_name'] ?? 'Service') ?> · <?= kb_e(kb_format_wage($sw['daily_wage'])) ?></div>
                  </div>
                  <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$sw['worker_id'])) ?>">View</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- Recent Searches -->
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Recent Worker Searches</h2>
            <a href="<?= kb_e(kb_url('user/history.php')) ?>">History</a>
          </div>
          <?php if (empty($recentSearches)): ?>
            <p class="hint" style="margin:0">Your recent searches on Find Workers will appear here.</p>
          <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
              <?php foreach ($recentSearches as $rs): ?>
                <li style="display:flex;justify-content:space-between;align-items:center;gap:8px;border-bottom:1px solid var(--border);padding-bottom:6px">
                  <span style="font-size:.9rem"><?= kb_e($rs['query_summary']) ?></span>
                  <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?' . $rs['query_string'])) ?>">Run</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid grid-2">
        <!-- Previous AI Conversations -->
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Previous AI Conversations</h2>
            <a href="<?= kb_e(kb_url('user/history.php')) ?>">View All</a>
          </div>
          <?php if (empty($aiConvs)): ?>
            <p class="hint" style="margin:0">No AI conversations yet. <a href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask the AI Assistant</a> about a household issue.</p>
          <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
              <?php foreach ($aiConvs as $cv): ?>
                <li style="border-bottom:1px solid var(--border);padding-bottom:6px">
                  <a href="<?= kb_e(kb_url('user/history.php?conv=' . (int)$cv['id'])) ?>"><strong><?= kb_e($cv['title'] ?: 'Conversation #' . (int)$cv['id']) ?></strong></a>
                  <div class="hint"><?= kb_e(kb_format_datetime($cv['created_at'])) ?></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- Contact History & Account Settings -->
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 style="margin:0;font-size:1.18rem">Recent Contact Requests</h2>
            <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">View All</a>
          </div>
          <?php if (empty($contacts)): ?>
            <p class="hint">You have not sent any worker contact requests yet.</p>
          <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0 0 14px;display:grid;gap:8px">
              <?php foreach ($contacts as $ct): ?>
                <li style="border-bottom:1px solid var(--border);padding-bottom:6px;display:flex;justify-content:space-between;gap:8px">
                  <div>
                    <strong><?= kb_e($ct['worker_name']) ?></strong> (<?= kb_e($ct['category_name'] ?? 'Worker') ?>)
                    <div class="hint"><?= kb_e(kb_format_datetime($ct['created_at'])) ?></div>
                  </div>
                  <span class="badge badge-pending"><?= kb_e(ucfirst($ct['status'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings &amp; Password</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
