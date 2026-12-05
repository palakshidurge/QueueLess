<?php
session_start();
require_once "database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch Waiting and In Progress tokens
$sql = "SELECT
            tokens.id,
            tokens.token_number,
            tokens.status,
            tokens.created_at,
            tokens.called_at,
            services.name AS service_name,

            CASE
                WHEN tokens.status = 'Waiting' THEN (
                    SELECT COUNT(*)
                    FROM tokens AS t2
                    WHERE t2.service_id = tokens.service_id
                    AND t2.status = 'Waiting'
                    AND (
                        t2.sequence_number < tokens.sequence_number
                        OR (
                            t2.sequence_number = tokens.sequence_number
                            AND t2.id < tokens.id
                        )
                    )
                )
                ELSE 0
            END AS people_ahead

        FROM tokens

        INNER JOIN services
        ON tokens.service_id = services.id

        WHERE tokens.user_id = ?
        AND tokens.status IN ('Waiting', 'In Progress')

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

    <title>Queue Status - QueueLess</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F2F0E9;
            color: #0B3048;
            padding: 30px;
            margin: 0;
        }

        h1 {
            color: #0B3048;
        }

        .subtitle {
            color: #555;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            margin: 20px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            max-width: 650px;
        }

        .token-number {
            font-size: 26px;
            font-weight: bold;
            color: #0B3048;
        }

        .status {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-weight: bold;
        }

        .waiting {
            background: #fff0c2;
            color: #996600;
        }

        .in-progress {
            background: #e4f5b5;
            color: #315000;
        }

        .info {
            margin: 15px 0;
            line-height: 1.6;
        }

        .back-btn {
            display: inline-block;
            background: #0B3048;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 7px;
            margin-top: 15px;
        }

        .back-btn:hover {
            background: #164d6b;
        }

        .empty {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 650px;
        }
    </style>
</head>

<body>

    <h1>Queue Status</h1>

    <p class="subtitle">
        Check your current position and token status in the queue.
    </p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($queue = $result->fetch_assoc()): ?>

            <div class="card">

                <div class="token-number">
                    Token: <?php echo htmlspecialchars($queue['token_number']); ?>
                </div>

                <div class="info">

                    <p>
                        <strong>Service:</strong>
                        <?php echo htmlspecialchars($queue['service_name']); ?>
                    </p>

                    <p>
                        <strong>Status:</strong>

                        <?php if ($queue['status'] == 'Waiting'): ?>

                            <span class="status waiting">Waiting</span>

                        <?php else: ?>

                            <span class="status in-progress">In Progress</span>

                        <?php endif; ?>

                    </p>

                    <?php if ($queue['status'] == 'Waiting'): ?>

                        <p>
                            <strong>People Ahead:</strong>
                            <?php echo (int)$queue['people_ahead']; ?>
                        </p>

                    <?php else: ?>

                        <p>
                            <strong>Queue Position:</strong>
                            Your token is currently being served.
                        </p>

                        <?php if (!empty($queue['called_at'])): ?>
                            <p>
                                <strong>Called At:</strong>
                                <?php echo htmlspecialchars($queue['called_at']); ?>
                            </p>
                        <?php endif; ?>

                    <?php endif; ?>

                    <p>
                        <strong>Booked At:</strong>
                        <?php echo htmlspecialchars($queue['created_at']); ?>
                    </p>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <p>You do not have any active tokens currently.</p>
        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="back-btn">
        Back to Dashboard
    </a>

</body>
</html>
