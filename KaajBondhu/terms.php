<?php
/**
 * KaajBondhu - Terms & Conditions (terms.php)
 */
declare(strict_types=1);

$pageTitle = 'Terms and Conditions';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="card">
      <h1 style="margin-top:0">Terms &amp; Conditions</h1>
      <p class="hint">Last updated: <?= date('d F Y') ?></p>

      <h2>1. Role of KaajBondhu</h2>
      <p>KaajBondhu is an informational discovery platform connecting residents and independent local workers. KaajBondhu does not employ listed workers, guarantee work quality, or process wages/payments in this MVP.</p>

      <h2>2. AI Guidance Disclaimer</h2>
      <p>Responses from the KaajBondhu AI Assistant (text or image-based) are general informational suggestions only and <strong>do not constitute professional engineering, electrical, plumbing, structural, or safety diagnosis</strong>. Users must prioritize personal safety—never touch live wires, operate switches during suspected gas leaks, or enter unstable structures.</p>

      <h2>3. Worker Availability &amp; Wages</h2>
      <p>Displayed availability schedules and expected daily wages depend on each worker's latest self-reported update. Residents and workers should mutually confirm scope, timing, safety requirements, and wages directly before starting any job.</p>

      <h2>4. Accurate Registration &amp; Conduct</h2>
      <p>Users and workers agree to provide truthful identity, skill, and location details, respect personal privacy, and refrain from fraudulent listings, harassment, or misuse. Administrators may mark profiles unverified, reject applications, or suspend accounts that violate community trust.</p>

      <h2>5. Verification Disclaimer</h2>
      <p>An “Admin Verified” badge indicates administrative review of profile details on KaajBondhu only; it does not represent formal trade licensing or criminal background clearance unless explicitly stated in future verified tiers.</p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
