<?php
/** KaajBondhu - Reusable worker card. Expects $worker array. */
declare(strict_types=1);
$w = $worker;
$isDemo = kb_is_demo_worker($w);
$verified = !$isDemo && (($w['verification_status'] ?? '') === 'verified');
$avail = $w['avail_status'] ?? null;
$availLabel = match ($avail) {
    'available' => 'Available',
    'partial' => 'Partially Available',
    'not_available' => 'Not Available',
    default => 'Availability not confirmed',
};
$availClass = match ($avail) {
    'available' => 'ok',
    'partial' => 'warn',
    default => 'muted',
};
$wage = $w['avail_wage'] ?? ($w['daily_wage'] ?? null);
$catLabel = $w['category_name'] ?? 'General Services';
if (($w['category_slug'] ?? '') === 'other' && !empty($w['other_category'])) {
    $catLabel .= ' (' . $w['other_category'] . ')';
}
$lastUpdated = $w['avail_updated_at'] ?? ($w['updated_at'] ?? null);
?>
<article class="worker-card">
  <div class="worker-card-top">
    <img src="<?= kb_e(kb_worker_photo_url($w['profile_photo'] ?? null)) ?>" alt="Profile photo of <?= kb_e($w['user_name'] ?? 'worker') ?>" loading="lazy" class="worker-photo">
    <div class="worker-head">
      <h3><?= kb_e($w['user_name'] ?? 'Worker') ?></h3>
      <p class="worker-cat"><?= kb_e($catLabel) ?></p>
      <p class="worker-loc"><?= kb_e(kb_location_label($w)) ?><?= !empty($w['pin_code']) ? ' · PIN ' . kb_e($w['pin_code']) : '' ?></p>
    </div>
    <span class="badge <?= $verified ? 'badge-verified' : 'badge-pending' ?>">
      <?= $verified ? '✓ Verified' : ($isDemo ? 'Demo Profile' : 'Unverified') ?>
    </span>
  </div>
  <?php if ($isDemo): ?>
    <p class="demo-label">Fictional Demo Profile – Not a Real Service Provider</p>
  <?php endif; ?>
  <ul class="worker-meta">
    <li><strong>Experience:</strong> <?= (int)($w['experience'] ?? 0) ?> yr<?= (int)($w['experience'] ?? 0) === 1 ? '' : 's' ?></li>
    <li><strong>Expected wage:</strong> <?= kb_e(kb_format_wage($wage)) ?></li>
    <li><strong>Availability:</strong> <span class="avail avail-<?= $availClass ?>"><?= kb_e($availLabel) ?></span>
      <?php if (!empty($w['avail_date'])): ?> (<?= kb_e(kb_format_date($w['avail_date'])) ?>)<?php endif; ?></li>
    <?php if (($avail === 'available' || $avail === 'partial') && (!empty($w['start_time']) || !empty($w['end_time']))): ?>
      <li><strong>Hours:</strong> <?= kb_e(substr((string)$w['start_time'], 0, 5)) ?> – <?= kb_e(substr((string)$w['end_time'], 0, 5)) ?></li>
    <?php endif; ?>
    <?php if ($lastUpdated): ?>
      <li class="hint">Updated: <?= kb_e(kb_format_datetime($lastUpdated)) ?></li>
    <?php endif; ?>
  </ul>
  <div class="card-actions">
    <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$w['id'])) ?>">View Profile</a>
    <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$w['id'] . '#contact')) ?>">Contact Worker</a>
  </div>
</article>
