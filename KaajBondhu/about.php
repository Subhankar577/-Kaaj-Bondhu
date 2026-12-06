<?php
/**
 * KaajBondhu - About Page (about.php)
 */
declare(strict_types=1);

$pageTitle = 'About KaajBondhu';
require_once __DIR__ . '/includes/header.php';

$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);
?>

<section class="section">
  <div class="container">
    <div class="card" style="margin-bottom:22px">
      <h1 style="margin-top:0">About KaajBondhu</h1>
      <p style="font-size:1.1rem;color:var(--green);font-weight:700"><?= kb_e(KB_APP_TAGLINE) ?></p>
      <p>
        KaajBondhu is an AI-powered local problem-solving and worker discovery platform created to connect households, shopkeepers, and farmers with nearby skilled tradespeople and daily-wage workers.
      </p>
      <p>
        Launched with an initial pilot focus in <strong><?= kb_e($pilotLocation) ?>, <?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?></strong>, our architecture supports villages, post offices, blocks, towns, districts, and 6-digit PIN codes so communities across West Bengal and India can adopt it seamlessly.
      </p>
    </div>

    <div class="grid grid-2" style="margin-bottom:22px">
      <div class="card">
        <h2>1. AI-Powered Problem Guidance</h2>
        <p class="hint">
          Ordinary residents often face sudden problems—a leaking pipe, non-working ceiling fan, cracked plaster, or damaged door—without knowing immediate safety steps or which specialist to call. KaajBondhu's AI Assistant offers clear, cautious initial precautions, highlights safety hazards, and links directly to the relevant local worker category.
        </p>
      </div>
      <div class="card">
        <h2>2. Local Worker Discovery &amp; Daily Availability</h2>
        <p class="hint">
          Skilled workers and daily-wage earners frequently miss work simply because nearby households do not know who is free on a given day. On KaajBondhu, workers manage their own expected daily wages, contact privacy preferences, and date-by-date availability schedules.
        </p>
      </div>
    </div>

    <div class="card">
      <h2>Our Commitment to Safety, Honesty &amp; Privacy</h2>
      <ul>
        <li><strong>Real Database Truth:</strong> Only genuine database worker profiles and worker-submitted availability dates are shown—never fabricated listings.</li>
        <li><strong>Privacy Controls:</strong> Workers decide whether to display Call/WhatsApp publicly, accept Contact Requests only, or pause requests.</li>
        <li><strong>Clear Verification Status:</strong> Newly registered workers remain marked <em>Pending Verification</em> until reviewed by an administrator, and competition demo records are explicitly labelled as fictional.</li>
      </ul>
      <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px">
        <a class="btn btn-primary" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Local Workers</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
