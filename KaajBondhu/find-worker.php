<?php
/**
 * KaajBondhu - Find Worker Marketplace (find-worker.php)
 */
declare(strict_types=1);

$pageTitle = 'Find Local Workers';
$pageJs = 'assets/js/worker-search.js';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);

$filters = [
    'q' => kb_clean((string)($_GET['q'] ?? ''), 120),
    'category' => kb_clean((string)($_GET['category'] ?? ''), 80),
    'location' => kb_clean((string)($_GET['location'] ?? ''), 120),
    'village' => kb_clean((string)($_GET['village'] ?? ''), 120),
    'town' => kb_clean((string)($_GET['town'] ?? ''), 120),
    'district' => kb_clean((string)($_GET['district'] ?? ''), 120),
    'pin_code' => kb_clean((string)($_GET['pin_code'] ?? ''), 10),
    'date' => kb_clean((string)($_GET['date'] ?? ''), 10),
    'time' => kb_clean((string)($_GET['time'] ?? ''), 5),
    'min_wage' => isset($_GET['min_wage']) && is_numeric($_GET['min_wage']) ? (string)$_GET['min_wage'] : '',
    'max_wage' => isset($_GET['max_wage']) && is_numeric($_GET['max_wage']) ? (string)$_GET['max_wage'] : '',
    'min_experience' => isset($_GET['min_experience']) && is_numeric($_GET['min_experience']) ? (string)$_GET['min_experience'] : '',
    'available_only' => !empty($_GET['available_only']) ? '1' : '',
];

$pinError = '';
if ($filters['pin_code'] !== '' && !kb_valid_pin($filters['pin_code'])) {
    $pinError = 'Invalid 6-digit PIN code ignored.';
    $filters['pin_code'] = '';
}

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$result = kb_search_workers($filters, $page, KB_ITEMS_PER_PAGE);

$currentUser = kb_current_user();
if ($currentUser) {
    kb_record_search_history((int)$currentUser['id'], $filters);
}

$queryWithoutPage = $_GET;
unset($queryWithoutPage['page']);
$basePaginationUrl = kb_url('find-worker.php') . (!empty($queryWithoutPage) ? '?' . http_build_query($queryWithoutPage) : '');
?>

<section class="section" style="padding-top:32px">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:18px">
      <div>
        <h1 style="margin:0">Find Local Skilled Workers</h1>
        <p class="hint" style="margin:4px 0 0">Filter by category, village/town/PIN, expected wage, and confirmed date/time availability.</p>
      </div>
      <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Not sure who to call? Ask AI</a>
    </div>

    <?php if ($pinError): ?>
      <div class="alert alert-error"><?= kb_e($pinError) ?></div>
    <?php endif; ?>

    <form id="workerSearchForm" class="filters" method="get" action="<?= kb_e(kb_url('find-worker.php')) ?>"
          data-api="<?= kb_e(kb_url('api/search-workers.php')) ?>"
          data-details-url="<?= kb_e(kb_url('worker-details.php')) ?>">
      <div class="form-grid">
        <div class="field">
          <label for="f_q">Search by Work / Skill</label>
          <input type="text" id="f_q" name="q" value="<?= kb_e($filters['q']) ?>" placeholder="e.g. tap repair, wiring, tiles">
        </div>
        <div class="field">
          <label for="f_cat">Service Category</label>
          <select id="f_cat" name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= kb_e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                <?= kb_e($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="f_loc">Location (Any Area / Block)</label>
          <input type="text" id="f_loc" name="location" value="<?= kb_e($filters['location']) ?>" placeholder="e.g. Debra, Balichak">
        </div>
        <div class="field">
          <label for="f_pin">PIN Code</label>
          <input type="text" id="f_pin" name="pin_code" value="<?= kb_e($filters['pin_code']) ?>" maxlength="6" inputmode="numeric" placeholder="6-digit PIN">
        </div>

        <div class="field">
          <label for="f_village">Village</label>
          <input type="text" id="f_village" name="village" value="<?= kb_e($filters['village']) ?>" placeholder="Village name">
        </div>
        <div class="field">
          <label for="f_town">Town</label>
          <input type="text" id="f_town" name="town" value="<?= kb_e($filters['town']) ?>" placeholder="Town name">
        </div>
        <div class="field">
          <label for="f_district">District</label>
          <input type="text" id="f_district" name="district" value="<?= kb_e($filters['district']) ?>" placeholder="e.g. Paschim Medinipur">
        </div>
        <div class="field">
          <label for="f_exp">Min Experience (Years)</label>
          <input type="number" id="f_exp" name="min_experience" min="0" max="60" value="<?= kb_e($filters['min_experience']) ?>" placeholder="0">
        </div>

        <div class="field">
          <label for="f_date">Available Date</label>
          <input type="date" id="f_date" name="date" min="<?= kb_e(kb_today()) ?>" value="<?= kb_e($filters['date']) ?>">
        </div>
        <div class="field">
          <label for="f_time">Available Time</label>
          <input type="time" id="f_time" name="time" value="<?= kb_e($filters['time']) ?>">
        </div>
        <div class="field">
          <label for="f_minw">Min Daily Wage (₹)</label>
          <input type="number" id="f_minw" name="min_wage" min="0" step="50" value="<?= kb_e($filters['min_wage']) ?>" placeholder="e.g. 300">
        </div>
        <div class="field">
          <label for="f_maxw">Max Daily Wage (₹)</label>
          <input type="number" id="f_maxw" name="max_wage" min="0" step="50" value="<?= kb_e($filters['max_wage']) ?>" placeholder="e.g. 1000">
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:16px">
        <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
          <input type="checkbox" name="available_only" value="1" style="width:auto" <?= $filters['available_only'] === '1' ? 'checked' : '' ?>>
          <span>Show only workers with confirmed availability on selected date (or today)</span>
        </label>
        <div style="display:flex;gap:10px">
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear Filters</a>
          <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
        </div>
      </div>
    </form>

    <p id="workerCountBanner" class="hint" style="margin:0 0 14px">
      <?= (int)$result['total'] ?> worker(s) matched your criteria
      <?php if ($filters['date'] !== '' || $filters['available_only'] === '1'): ?>
        for <?= kb_e(kb_format_date($result['target_date'])) ?>
      <?php endif; ?>
    </p>

    <div id="workerResults">
      <?php if (!empty($result['workers'])): ?>
        <div class="grid grid-3">
          <?php foreach ($result['workers'] as $worker): ?>
            <?php require __DIR__ . '/includes/worker-card.php'; ?>
          <?php endforeach; ?>
        </div>
        <?= kb_pagination_html($result, $basePaginationUrl) ?>
      <?php else: ?>
        <div class="empty-state">
          <div class="big" aria-hidden="true">🔍</div>
          <h3>No Workers Found</h3>
          <p class="hint" style="max-width:520px;margin:8px auto 18px">
            No database records matched your current filters. Remember that workers appear as confirmed available only when they have submitted an availability update for that date.
          </p>
          <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear All Filters</a>
            <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
