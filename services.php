<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$sql = "SELECT * FROM services WHERE status = 'Active'";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>QueueLess - Available Services</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Available Services</h1>

<p>Select a service to continue.</p>

<?php if (mysqli_num_rows($result) > 0) { ?>

    <?php while ($service = mysqli_fetch_assoc($result)) { ?>

        <div class="service-card">
            <h2><?php echo htmlspecialchars($service["service_name"]); ?></h2>

            <p><?php echo htmlspecialchars($service["description"]); ?></p>

            <p>
                Estimated Time:
                <?php echo (int)$service["estimated_time"]; ?> minutes
            </p>

            <a href="generate_token.php?service_id=<?php echo (int)$service["id"]; ?>">
                Select Service
            </a>
        </div>

        <hr>

    <?php } ?>

<?php } else { ?>

    <p>No services are currently available.</p>

<?php } ?>

<br>
<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>

