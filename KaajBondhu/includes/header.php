<?php
/** KaajBondhu - Page header. Usage: $pageTitle = '...'; require header.php; */
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = $pageTitle ?? 'KaajBondhu';
$pageCss = $pageCss ?? null;
$flash = kb_take_flash();
$demoMode = kb_demo_mode_enabled();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= kb_e($pageTitle) ?> | KaajBondhu</title>
<meta name="description" content="KaajBondhu - AI-powered everyday problem solving and local worker connection. Find Solutions. Connect Locally. Work Together.">
<meta name="csrf-token" content="<?= kb_e(kb_csrf_token()) ?>">
<link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/responsive.css')) ?>">
<?php if ($pageCss): ?><link rel="stylesheet" href="<?= kb_e(kb_url($pageCss)) ?>"><?php endif; ?>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23176B55'/><text x='50' y='68' font-size='58' text-anchor='middle' fill='white' font-family='sans-serif' font-weight='bold'>K</text></svg>">
</head>
<body>
<?php if ($demoMode): ?>
  <div style="background:#FEF3C7;color:#92400E;border-bottom:1px solid #F59E0B;padding:8px 16px;text-align:center;font-size:.88rem;font-weight:700" role="region" aria-label="Demo mode notice">
    Competition Demo Mode Active — Fictional demo profiles are shown for demonstration and clearly marked “Fictional Demo Profile – Not a Real Service Provider”.
  </div>
<?php endif; ?>
<?php require __DIR__ . '/navbar.php'; ?>
<main id="main">
<?php if ($flash): ?>
  <div class="container"><div class="alert alert-<?= kb_e($flash['type']) ?>" role="status"><?= kb_e($flash['message']) ?></div></div>
<?php endif; ?>
