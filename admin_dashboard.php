<?php
/**
 * QueueLess - Secure Admin Dashboard
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/database.php";

// Disable public error display
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Prevent browser caching of authenticated dashboard
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Check administrator authentication
if (empty($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get admin name safely
$admin_name = $_SESSION['admin_name'] ?? 'Administrator';

// Initialize dashboard statistics
$total_users = 0;
$total_services = 0;
$total_tokens = 0;
$waiting_tokens = 0;
$serving_tokens = 0;

try {

    // Count registered students
    $user_query = $conn->query(
        "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
    );

    $total_users = (int)$user_query->fetch_assoc()['total'];


    // Count active services
    $service_query = $conn->query(
        "SELECT COUNT(*) AS total FROM services WHERE status = 'active'"
    );

    $total_services = (int)$service_query->fetch_assoc()['total'];


    // Count generated tokens
    $token_query = $conn->query(
        "SELECT COUNT(*) AS total FROM tokens"
    );

    $total_tokens = (int)$token_query->fetch_assoc()['total'];


    // Count waiting tokens
    $waiting_query = $conn->query(
        "SELECT COUNT(*) AS total
         FROM tokens
         WHERE status = 'Waiting'"
    );

    $waiting_tokens = (int)$waiting_query->fetch_assoc()['total'];


    // Count tokens in progress
    $serving_query = $conn->query(
        "SELECT COUNT(*) AS total
         FROM tokens
         WHERE status = 'In Progress'"
    );

    $serving_tokens = (int)$serving_query->fetch_assoc()['total'];

} catch (mysqli_sql_exception $e) {

    error_log("Admin dashboard database error: " . $e->getMessage());

    $dashboard_error = "Unable to load dashboard statistics. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - QueueLess</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        header {
            background: #283c63;
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 25px;
        }

        .logout {
            background: #e74c3c;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 5px;
        }

        .container {
            padding: 35px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h2 {
            color: #283c63;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #666;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #666;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .card h2 {
            color: #283c63;
            font-size: 30px;
        }

        .section-title {
            margin-bottom: 20px;
            color: #283c63;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .menu a {
            display: block;
            background: white;
            padding: 22px;
            border-radius: 8px;
            text-decoration: none;
            color: #283c63;
            font-weight: bold;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: 0.3s;
        }

        .menu a:hover {
            background: #283c63;
            color: white;
        }

        .error-message {
            background: #fde8e7;
            color: #b42318;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }

        @media (max-width: 600px) {

            header {
                padding: 18px;
                gap: 15px;
            }

            header h1 {
                font-size: 19px;
            }

            .container {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>QueueLess Admin Panel</h1>

    <a href="admin_logout.php" class="logout">
        Logout
    </a>

</header>


<div class="container">

    <div class="welcome">

        <h2>
            Welcome, <?= htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8') ?>!
        </h2>

        <p>Manage your virtual queue system from one place.</p>

    </div>


    <?php if (isset($dashboard_error)): ?>

        <div class="error-message">
            <?= htmlspecialchars($dashboard_error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <!-- Dashboard Statistics -->

    <div class="cards">

        <div class="card">
            <h3>Total Registered Students</h3>
            <h2><?= $total_users ?></h2>
        </div>

        <div class="card">
            <h3>Available Services</h3>
            <h2><?= $total_services ?></h2>
        </div>

        <div class="card">
            <h3>Total Tokens Generated</h3>
            <h2><?= $total_tokens ?></h2>
        </div>

        <div class="card">
            <h3>Waiting Tokens</h3>
            <h2><?= $waiting_tokens ?></h2>
        </div>

        <div class="card">
            <h3>In Progress Tokens</h3>
            <h2><?= $serving_tokens ?></h2>
        </div>

    </div>


    <!-- Admin Management Options -->

    <h2 class="section-title">Admin Management</h2>

    <div class="menu">

        <a href="admin_tokens.php">View All Tokens</a>

        <a href="manage_tokens.php">Manage Token Status</a>

        <a href="manage_services.php">Manage Services</a>

        <a href="admin_users.php">View Registered Students</a>

    </div>

</div>


<footer>
    QueueLess - Virtual Queue Management System
</footer>

</body>
</html>