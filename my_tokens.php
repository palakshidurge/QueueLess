<?php
session_start();
require_once "database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT tokens.id, tokens.token_number, tokens.status,
               tokens.created_at, services.name AS service_name
        FROM tokens
        INNER JOIN services ON tokens.service_id = services.id
        WHERE tokens.user_id = ?
        ORDER BY tokens.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tokens - QueueLess</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        h1 {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #4b6cb7;
            color: white;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            color: #4b6cb7;
        }

        .view-btn {
            display: inline-block;
            padding: 8px 14px;
            background: #4b6cb7;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 0;
        }

        .view-btn:hover {
            background: #354f91;
        }
    </style>
</head>

<body>

<h1>My Tokens</h1>

<p>Here are your generated tokens.</p>

<?php if ($result->num_rows > 0): ?>

<table>
    <tr>
        <th>Token Number</th>
        <th>Service</th>
        <th>Status</th>
        <th>Created At</th>
        <th>Action</th>
    </tr>

    <?php while ($token = $result->fetch_assoc()): ?>
    <tr>
        <td><?php echo htmlspecialchars($token['token_number']); ?></td>

        <td><?php echo htmlspecialchars($token['service_name']); ?></td>

        <td><?php echo htmlspecialchars($token['status']); ?></td>

        <td><?php echo htmlspecialchars($token['created_at']); ?></td>

        <td>
            <a class="view-btn"
               href="view_token.php?id=<?php echo (int)$token['id']; ?>">
                View Token
            </a>
        </td>
    </tr>
    <?php endwhile; ?>

</table>

<?php else: ?>

<p>You have not generated any tokens yet.</p>

<?php endif; ?>

<br>

<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>
