<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/functions.php';

$pageTitle = $pageTitle ?? 'QueueLess - Virtual Queue Management System';
$basePath = getBasePath();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/dashboard.css">
</head>

<body>

<header class="navbar">
    <div class="nav-container">
        <a href="<?= $basePath ?>index.php" class="brand">
            ⚡ QueueLess
            <span class="brand-badge">Virtual Queue</span>
        </a>

        <nav>
            <ul class="nav-links">
                <li><a href="<?= $basePath ?>index.php">Home</a></li>

                <?php if (isLoggedIn()): ?>
                    <li><a href="<?= $basePath ?>dashboard.php">Dashboard</a></li>
                    <li><a href="<?= $basePath ?>book_token.php">Get Token</a></li>
                    <li><a href="<?= $basePath ?>logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="<?= $basePath ?>login.php">Login</a></li>
                    <li><a href="<?= $basePath ?>register.php">Register</a></li>
                <?php endif; ?>

                <li><a href="<?= $basePath ?>live_display.php">Live Display</a></li>
            </ul>
        </nav>
    </div>
</header>

<main class="container" style="flex:1; padding-top:2rem; padding-bottom:2rem;">