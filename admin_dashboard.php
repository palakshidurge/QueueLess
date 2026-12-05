
<?php
session_start();
require_once "database.php";

// Show PHP errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get admin name
$admin_name = $_SESSION['admin_name'];

// Count registered students only
$user_query = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
);

if (!$user_query) {
    die("Users Query Error: " . $conn->error);
}

$total_users = $user_query->fetch_assoc()['total'];

// Count active services only
$service_query = $conn->query(
    "SELECT COUNT(*) AS total FROM services WHERE status = 'active'"
);

if (!$service_query) {
    die("Services Query Error: " . $conn->error);
}

$total_services = $service_query->fetch_assoc()['total'];

// Count all generated tokens
$token_query = $conn->query(
    "SELECT COUNT(*) AS total FROM tokens"
);

if (!$token_query) {
    die("Tokens Query Error: " . $conn->error);
}

$total_tokens = $token_query->fetch_assoc()['total'];

// Count waiting tokens
$waiting_query = $conn->query(
    "SELECT COUNT(*) AS total FROM tokens WHERE status = 'Waiting'"
);

if (!$waiting_query) {
    die("Waiting Query Error: " . $conn->error);
}

$waiting_tokens = $waiting_query->fetch_assoc()['total'];

// Count tokens currently in progress
$serving_query = $conn->query(
    "SELECT COUNT(*) AS total FROM tokens WHERE status = 'In Progress'"
);

if (!$serving_query) {
    die("In Progress Query Error: " . $conn->error);
}

$serving_tokens = $serving_query->fetch_assoc()['total'];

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

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }
    </style>

</head>

<body>

<header>
    <h1>QueueLess Admin Panel</h1>
    <a href="admin_logout.php" class="logout">Logout</a>
</header>

<div class="container">

    <div class="welcome">
        <h2>
            Welcome, <?php echo htmlspecialchars($admin_name); ?>!
        </h2>

        <p>Manage your virtual queue system from one place.</p>
    </div>

    <!-- Dashboard Statistics -->

    <div class="cards">

        <div class="card">
            <h3>Total Registered Students</h3>
            <h2><?php echo $total_users; ?></h2>
        </div>

        <div class="card">
            <h3>Available Services</h3>
            <h2><?php echo $total_services; ?></h2>
        </div>

        <div class="card">
            <h3>Total Tokens Generated</h3>
            <h2><?php echo $total_tokens; ?></h2>
        </div>

        <div class="card">
            <h3>Waiting Tokens</h3>
            <h2><?php echo $waiting_tokens; ?></h2>
        </div>

        <div class="card">
            <h3>In Progress Tokens</h3>
            <h2><?php echo $serving_tokens; ?></h2>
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
