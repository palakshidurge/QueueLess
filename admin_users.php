<?php
session_start();
require_once "database.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch all registered users
$sql = "SELECT id, full_name, email, role FROM users WHERE role = 'user' ORDER BY id DESC";
$result = $conn->query($sql);

if (!$result) {
    die("Database error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Students | QueueLess</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #F2F0E9;
            color: #0B3048;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0;
        }

        .back-btn {
            background: #0B3048;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 6px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        .count {
            font-size: 16px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #0B3048;
            color: white;
        }

        tr:hover {
            background: #f5f7f7;
        }

        .role {
            background: #B9F12F;
            color: #0B3048;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 13px;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 25px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Registered Students</h1>
        <a href="admin_dashboard.php" class="back-btn">Back to Dashboard</a>
    </div>

    <div class="card">

        <div class="count">
            <strong>Total Registered Students:</strong>
            <?php echo $result->num_rows; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student Name</th>
                    <th>Email Address</th>
                    <th>Role</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0): ?>

                    <?php while ($user = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>

                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>

                            <td><?php echo htmlspecialchars($user['email']); ?></td>

                            <td>
                                <span class="role">
                                    <?php echo htmlspecialchars($user['role']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No registered students found.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>

<?php
$result->free();
$conn->close();
?>
