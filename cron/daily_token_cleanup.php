<?php

date_default_timezone_set('Asia/Kolkata');

// Connect to QueueLess database
require_once __DIR__ . '/../database.php';

// Today's date
$today = date('Y-m-d');

// Update unfinished tokens from previous days
$sql = "
    UPDATE tokens
    SET status = 'Skipped'
    WHERE created_at < ?
    AND status IN ('Waiting', 'In Progress', 'Serving')
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query preparation failed: " . $conn->error);
}

$stmt->bind_param("s", $today);

if ($stmt->execute()) {

    $updated = $stmt->affected_rows;

    echo "Daily token cleanup completed successfully.\n";
    echo "Date: " . $today . "\n";
    echo "Tokens marked as Skipped: " . $updated . "\n";

} else {

    echo "Token cleanup failed: " . $stmt->error;

}

$stmt->close();
$conn->close();

?>