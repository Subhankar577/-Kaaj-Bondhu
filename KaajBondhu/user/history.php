<?php
/**
 * KaajBondhu - User AI Conversations & Recent Search History (user/history.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    if (($_POST['action'] ?? '') === 'clear_searches') {
        $pdo->prepare('DELETE FROM search_history WHERE user_id = ?')->execute([$userId]);
        kb_flash('info', 'Search history cleared.');
        kb_redirect('user/history.php');
    }
}

$convStmt = $pdo->prepare('SELECT * FROM ai_conversations WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$convStmt->execute([$userId]);
$conversations = $convStmt->fetchAll();

$selectedConvId = isset($_GET['conv']) && ctype_digit((string)$_GET['conv']) ? (int)$_GET['conv'] : 0;
if ($selectedConvId === 0 && !empty($conversations)) {
    $selectedConvId = (int)$conversations[0]['id'];
}

$messages = [];
if ($selectedConvId > 0) {
    $ownChk = $pdo->prepare('SELECT id FROM ai_conversations WHERE id = ? AND user_id = ? LIMIT 1');
    $ownChk->execute([$selectedConvId, $userId]);
    if ($ownChk->fetch()) {
        $mStmt = $pdo->prepare('SELECT * FROM ai_messages WHERE conversation_id = ? ORDER BY id ASC');
        $mStmt->execute([$selectedConvId]);
        $messages = $mStmt->fetchAll();
    }
}

$searchStmt = $pdo->prepare('SELECT * FROM search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
$searchStmt->execute([$userId]);
$searches = $searchStmt->fetchAll();

$pageTitle = 'AI & Search History';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:28px">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>">Overview</a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">Saved Workers</a>
      <a class="active" href="<?= kb_e(kb_url('user/history.php')) ?>">AI &amp; Search History</a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">Contact History</a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
      <a href="<?= kb_e(kb_url('logout.php')) ?>">Logout</a>
    </aside>

    <div>
      <div class="card" style="margin-bottom:20px">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
          <h1 style="margin:0;font-size:1.35rem">Previous AI Conversations</h1>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Start New AI Chat</a>
        </div>

        <?php if (empty($conversations)): ?>
          <p class="hint" style="margin:0">You have no recorded AI conversations yet.</p>
        <?php else: ?>
          <div class="grid grid-2">
            <div>
              <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
                <?php foreach ($conversations as $cv): ?>
                  <li>
                    <a class="card" style="display:block;padding:12px;<?= (int)$cv['id'] === $selectedConvId ? 'border-color:var(--green);background:var(--green-light)' : '' ?>"
                       href="<?= kb_e(kb_url('user/history.php?conv=' . (int)$cv['id'])) ?>">
                      <strong><?= kb_e($cv['title'] ?: 'Conversation #' . (int)$cv['id']) ?></strong>
                      <div class="hint"><?= kb_e(kb_format_datetime($cv['created_at'])) ?></div>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <div style="background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:14px;max-height:420px;overflow-y:auto">
              <?php if (empty($messages)): ?>
                <p class="hint">Select a conversation to view messages.</p>
              <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:10px">
                  <?php foreach ($messages as $m): ?>
                    <div class="msg <?= $m['sender'] === 'user' ? 'msg-user' : 'msg-ai' ?>">
                      <div><?= kb_e($m['message']) ?></div>
                      <?php if (!empty($m['category'])): ?>
                        <div style="margin-top:6px"><a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode((string)$m['category']))) ?>">Find <?= kb_e((string)$m['category']) ?></a></div>
                      <?php endif; ?>
                      <span class="msg-time"><?= kb_e(kb_format_datetime($m['created_at'])) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
          <h2 style="margin:0;font-size:1.2rem">Recent Worker Searches</h2>
          <?php if (!empty($searches)): ?>
            <form method="post" action="<?= kb_e(kb_url('user/history.php')) ?>">
              <?= kb_csrf_field() ?>
              <input type="hidden" name="action" value="clear_searches">
              <button type="submit" class="btn btn-outline btn-sm">Clear Search History</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (empty($searches)): ?>
          <p class="hint" style="margin:0">No recent worker searches saved.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Searched On</th><th>Filters Used</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($searches as $s): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($s['created_at'])) ?></td>
                    <td><?= kb_e($s['query_summary']) ?></td>
                    <td><a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?' . $s['query_string'])) ?>">Repeat Search</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
