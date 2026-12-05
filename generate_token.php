<?php
session_start();
require_once "database.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if service ID is provided
if (!isset($_GET['service_id'])) {
    die("Please select a service first.");
}

$user_id = $_SESSION['user_id'];
$service_id = intval($_GET['service_id']);

// Get service details
$stmt = $conn->prepare(
    "SELECT service_name FROM services WHERE id = ? AND is_active = 1"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $service_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Invalid service selected.");
}

$service = $result->fetch_assoc();
$service_name = $service['service_name'];

// Get the last token number for this service
$stmt = $conn->prepare(
    "SELECT MAX(token_number) AS last_token
     FROM tokens
     WHERE service_id = ?"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $service_id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

$token_number = ($row['last_token'] ?? 0) + 1;

// Insert new token
$status = "Waiting";

$stmt = $conn->prepare(
    "INSERT INTO tokens (user_id, service_id, token_number, status)
     VALUES (?, ?, ?, ?)"
);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param(
    "iiis",
    $user_id,
    $service_id,
    $token_number,
    $status
);

$success = $stmt->execute();

if (!$success) {
    die("Token generation failed: " . $stmt->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Generated - QueueLess</title>
</head>

<body>

    <h1>QueueLess</h1>

    <h2>Token Generated Successfully!</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?>!
    </p>

    <h3>Your Token Number: <?php echo $token_number; ?></h3>

    <p>
        Service:
        <?php echo htmlspecialchars($service_name); ?>
    </p>

    <p>
        Status:
        <?php echo htmlspecialchars($status); ?>
    </p>

    <br>

    <a href="my_tokens.php">View My Tokens</a>
    <br><br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>
</html>

