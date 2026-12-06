<?php
/**
 * KaajBondhu - Homepage (index.php)
 */
declare(strict_types=1);

$pageTitle = 'Everyday Problems? Find the Right Solution and the Right Person';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);
$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);

// Fetch genuine available workers today from MySQL (no hardcoded worker records!)
$availableToday = kb_search_workers(['available_only' => '1', 'date' => kb_today()], 1, 6);

$catIcons = [
    'plumber' => '🚰',
    'electrician' => '💡',
    'carpenter' => '🪚',
    'painter' => '🎨',
    'mason' => '🧱',
    'construction-labour' => '🏗️',
    'mechanic' => '🔧',
    'agriculture' => '🌾',
    'cleaning' => '🧹',
    'other' => '🛠️',
];
?>

<!-- SECTION 2: HERO -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <p style="margin:0 0 8px;font-weight:700;color:#F5A623;letter-spacing:.03em">
        PILOT REGION: <?= kb_e(strtoupper($pilotLocation . ', ' . $pilotDistrict . ', ' . $pilotState)) ?>
      </p>
      <h1>Everyday Problems? Find the Right Solution and the Right Person.</h1>
      <p class="lead">Get helpful AI guidance and connect with skilled local workers near you.</p>

      <div class="hero-actions">
        <a class="btn btn-accent" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI for a Solution</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find a Worker</a>
      </div>

      <form class="hero-search" action="<?= kb_e(kb_url('find-worker.php')) ?>" method="get" role="search" aria-label="Quick worker search by location">
        <label class="sr-only" for="heroLocation">Village, Town, District or PIN Code</label>
        <input type="text" id="heroLocation" name="location" placeholder="Enter village, town, district or PIN (e.g. <?= kb_e($pilotLocation) ?>, 721126)">
        <button type="submit" class="btn btn-primary">Search Nearby</button>
      </form>
    </div>

    <div class="hero-art">
      <img src="<?= kb_e(kb_url('assets/images/hero-illustration.svg')) ?>" alt="Illustration showing AI problem guidance and connecting with an available local worker" style="border-radius:12px;margin-bottom:14px">
      <h3><?= kb_e(KB_APP_TAGLINE) ?></h3>
      <ul>
        <li>Safe initial guidance in clear, simple language</li>
        <li>Date-wise daily availability updated by workers</li>
        <li>Privacy-conscious direct contact with local professionals</li>
      </ul>
    </div>
  </div>
</section>

<!-- SECTION 3: POPULAR CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <h2>Popular Service Categories</h2>
      <p>Select a category to browse skilled workers and daily-wage earners in your area.</p>
    </div>
    <div class="grid grid-4">
      <?php foreach ($categories as $cat): ?>
        <a class="card cat-card" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode($cat['slug']))) ?>">
          <div class="cat-icon" aria-hidden="true"><?= $catIcons[$cat['slug']] ?? '🛠️' ?></div>
          <h3><?= kb_e($cat['category_name']) ?></h3>
          <p class="hint" style="margin:6px 0 0"><?= kb_e($cat['description'] ?? '') ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- SECTION 4: HOW IT WORKS -->
<section class="section" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-title">
      <h2>How KaajBondhu Works</h2>
      <p>Two connected paths—whether you want quick guidance first or already know which worker you need.</p>
    </div>
    <div class="steps">
      <div class="card step">
        <h3>Describe Your Problem</h3>
        <p class="hint">Tell our AI Assistant what went wrong—such as a leaking tap, faulty switch, or broken door—or attach a clear photograph.</p>
      </div>
      <div class="card step">
        <h3>Get AI Guidance or Search for a Worker</h3>
        <p class="hint">Read safe initial precautions and identify the right service category, or jump straight to searching workers by location and date.</p>
      </div>
      <div class="card step">
        <h3>Connect With the Right Professional</h3>
        <p class="hint">Check real database profiles, daily availability schedules, and expected wages—then contact the worker according to their privacy settings.</p>
      </div>
    </div>
  </div>
</section>

<!-- SECTION 5: AVAILABLE WORKERS -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <h2>Workers Available Today (<?= kb_e(kb_format_date(kb_today())) ?>)</h2>
      <p>Showing genuine database records with confirmed availability for today.</p>
    </div>

    <?php if (!empty($availableToday['workers'])): ?>
      <div class="grid grid-3">
        <?php foreach ($availableToday['workers'] as $worker): ?>
          <?php require __DIR__ . '/includes/worker-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <div style="text-align:center;margin-top:24px">
        <a class="btn btn-outline" href="<?= kb_e(kb_url('find-worker.php?available_only=1')) ?>">View All Available Workers</a>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="big" aria-hidden="true">🧰</div>
        <h3>No Confirmed Available Workers Yet Today</h3>
        <p class="hint" style="max-width:520px;margin:8px auto 18px">
          Workers appear here only when they have registered on KaajBondhu and updated their availability for today. Browse all registered profiles or invite local skilled workers to join!
        </p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
          <a class="btn btn-primary" href="<?= kb_e(kb_url('find-worker.php')) ?>">Browse All Registered Workers</a>
          <a class="btn btn-outline" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- SECTION 6: BECOME A WORKER -->
<section class="section" style="padding-top:12px">
  <div class="container">
    <div class="card" style="background:linear-gradient(135deg,var(--green-dark),var(--green));color:#fff;display:flex;justify-content:space-between;align-items:center;gap:24px;flex-wrap:wrap;padding:34px">
      <div style="max-width:640px">
        <h2 style="margin-top:0">Are You a Local Skilled or Daily-Wage Worker?</h2>
        <p style="margin:8px 0 0;opacity:.92">
          Create your free KaajBondhu profile, set your expected daily wage, choose your contact privacy preference, and update your daily availability so nearby households and farms can find you easily.
        </p>
      </div>
      <a class="btn btn-accent" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
    </div>
  </div>
</section>

<!-- SECTION 7: WHY KAAJBONDHU -->
<section class="section" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-title">
      <h2>Why KaajBondhu</h2>
      <p>Designed specifically for rural blocks, villages, and small towns.</p>
    </div>
    <div class="why-grid">
      <div class="card">
        <h3>Easy Local Worker Discovery</h3>
        <p class="hint">Search by village, post office, block, town, district, or 6-digit PIN code without middlemen.</p>
      </div>
      <div class="card">
        <h3>AI-Powered Initial Guidance</h3>
        <p class="hint">Understand common household problems and essential safety steps before deciding on repairs.</p>
      </div>
      <div class="card">
        <h3>Daily Availability Updates</h3>
        <p class="hint">Workers publish date-specific availability and hours so residents avoid wasted phone calls.</p>
      </div>
      <div class="card">
        <h3>Direct Communication</h3>
        <p class="hint">Connect via contact request, call, or WhatsApp while respecting each worker's chosen privacy level.</p>
      </div>
      <div class="card">
        <h3>Support for Rural Employment</h3>
        <p class="hint">Helps independent tradespeople, agricultural helpers, and daily-wage workers showcase their skills digitally.</p>
      </div>
      <div class="card">
        <h3>Transparent &amp; Trust-Focused</h3>
        <p class="hint">Clear verification badges, profile reporting, and honest separation between AI guidance and real worker data.</p>
      </div>
    </div>
  </div>
</section>

<!-- SECTION 8: FUTURE IMPACT -->
<section class="section">
  <div class="container">
    <div class="card" style="background:var(--green-light);border-color:#BBE3CF">
      <h2 style="margin-top:0;color:var(--green-dark)">Building Digital Access for Local Livelihoods</h2>
      <p style="margin-bottom:10px">
        In many villages and small towns, skilled workers rely solely on word-of-mouth within a few streets, while households struggle to find reliable help when an urgent repair arises. Starting from our pilot in <?= kb_e($pilotLocation) ?> (<?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?>), KaajBondhu is architected to expand across districts and states—bringing practical AI safety guidance, multilingual accessibility, and dignified digital visibility to local workers everywhere.
      </p>
      <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('about.php')) ?>">Learn More About Our Mission</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
