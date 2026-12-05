<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/functions.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$base = getBasePath();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - QueueLess' : 'QueueLess - Virtual Queue Management System' ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- CSS Stylesheets -->
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/print.css" media="print">
</head>
<body>

<header class="navbar no-print">
    <div class="nav-container">
        <a href="<?= $base ?>index.php" class="brand">
            <span>⚡</span>
            <span>QueueLess</span>
            <span class="brand-badge">Virtual Queue</span>
        </a>

        <ul class="nav-links" id="navLinks">
            <li><a href="<?= $base ?>index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= $base ?>track_token.php" class="<?= $currentPage === 'track_token.php' ? 'active' : '' ?>">Track Token</a></li>
            <li><a href="<?= $base ?>live_display.php" target="_blank" class="text-primary font-bold">📺 Live Board</a></li>
            
            <?php if (isLoggedIn()): ?>
                <li><a href="<?= $base ?>dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">My Tokens</a></li>
                <li><a href="<?= $base ?>book_token.php" class="<?= $currentPage === 'book_token.php' ? 'active' : '' ?>">+ Get Token</a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-cta">
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="<?= $base ?>admin/index.php" class="btn btn-sm btn-outline">Admin Panel</a>
                <?php endif; ?>
                <span class="d-none-sm" style="font-size:0.9rem; font-weight:600; color:var(--text-muted);">
                    Hi, <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
                </span>
                <a href="<?= $base ?>logout.php" class="btn btn-sm btn-outline text-danger">Logout</a>
            <?php else: ?>
                <a href="<?= $base ?>login.php" class="btn btn-sm btn-outline">Sign In</a>
                <a href="<?= $base ?>register.php" class="btn btn-sm btn-primary">Register</a>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline d-block-sm" id="mobileNavToggle" style="display:none;">☰</button>
        </div>
    </div>
</header>

<main class="main-content">
    <div class="container mt-3">
        <?php displayFlash(); ?>
    </div>
