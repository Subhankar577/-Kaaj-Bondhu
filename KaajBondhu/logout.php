<?php
/**
 * KaajBondhu - Logout (logout.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

kb_logout_user();
kb_flash('info', 'You have been logged out safely.');
kb_redirect('login.php');
