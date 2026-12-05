
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once "database.php";

$message = "";

// CALL NEXT TOKEN FOR SELECTED SERVICE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['call_next'])) {

    $service_id = intval($_POST['service_id']);

    if ($service_id > 0) {

        $conn->begin_transaction();

        try {
            // Find the oldest waiting token for this service
            $stmt = $conn->prepare("
                SELECT id, token_number
                FROM tokens
                WHERE service_id = ? AND status = 'Waiting'
                ORDER BY sequence_number ASC, created_at ASC, id ASC
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->bind_param("i", $service_id);
            $stmt->execute();

            $result = $stmt->get_result();
            $token = $result->fetch_assoc();
            $stmt->close();

            if ($token) {

                // Change token status to In Progress
                $update = $conn->prepare("
                    UPDATE tokens
                    SET status = 'In Progress',
                        called_at = NOW(),
                        completed_at = NULL
                    WHERE id = ? AND status = 'Waiting'
                ");

                $update->bind_param("i", $token['id']);
                $update->execute();

                if ($update->affected_rows === 1) {
                    $message = "Token " . $token['token_number'] .
                               " has been called successfully!";
                } else {
                    throw new Exception("Token could not be updated.");
                }

                $update->close();

            } else {
                $message = "No waiting tokens available for this service.";
            }

            $conn->commit();

        } catch (Exception $e) {

            $conn->rollback();
            $message = "Unable to call next token. Please try again.";
        }

    } else {
        $message = "Please select a valid service.";
    }
}


// MANUAL STATUS UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {

    $token_id = intval($_POST['token_id']);
    $new_status = $_POST['status'];

    $allowed_statuses = [
        'Waiting',
        'In Progress',
        'Completed',
        'Skipped'
    ];

    if (in_array($new_status, $allowed_statuses, true)) {

        if ($new_status === 'Completed') {

            $stmt = $conn->prepare("
                UPDATE tokens
                SET status = ?, completed_at = NOW()
                WHERE id = ?
            ");

        } elseif ($new_status === 'In Progress') {

            $stmt = $conn->prepare("
                UPDATE tokens
                SET status = ?, called_at = NOW(), completed_at = NULL
                WHERE id = ?
            ");

        } else {

            $stmt = $conn->prepare("
                UPDATE tokens
                SET status = ?, completed_at = NULL
                WHERE id = ?
            ");
        }

        $stmt->bind_param("si", $new_status, $token_id);

        if ($stmt->execute()) {
            $message = "Token status updated successfully!";
        } else {
            $message = "Unable to update token status.";
        }

        $stmt->close();

    } else {
        $message = "Invalid status selected.";
    }
}


// FETCH ACTIVE SERVICES
$services_query = "
    SELECT id, name
    FROM services
    WHERE status = 'active'
    ORDER BY name ASC
";

$services_result = $conn->query($services_query);


// FETCH ACTIVE TOKENS
$active_query = "
    SELECT
        tokens.id,
        tokens.token_number,
        tokens.status,
        tokens.created_at,
        users.full_name AS user_name,
        services.name AS service_name
    FROM tokens
    INNER JOIN users ON tokens.user_id = users.id
    INNER JOIN services ON tokens.service_id = services.id
    WHERE tokens.status != 'Completed'
    ORDER BY tokens.id DESC
";

$active_result = $conn->query($active_query);


// FETCH COMPLETED TOKENS
$completed_query = "
    SELECT
        tokens.id,
        tokens.token_number,
        tokens.status,
        tokens.created_at,
        tokens.completed_at,
        users.full_name AS user_name,
        services.name AS service_name
    FROM tokens
    INNER JOIN users ON tokens.user_id = users.id
    INNER JOIN services ON tokens.service_id = services.id
    WHERE tokens.status = 'Completed'
    ORDER BY tokens.completed_at DESC, tokens.id DESC
";

$completed_result = $conn->query($completed_query);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Tokens - QueueLess</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #F2F0E9;
            color: #0B3048;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            margin-bottom: 25px;
            color: #526773;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 22px;
            padding: 10px 16px;
            background: #0B3048;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .section {
            background: white;
            padding: 22px;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h2 {
            margin-top: 0;
            padding-bottom: 12px;
            border-bottom: 2px solid #B9F12F;
        }

        .message {
            background: #e4f4bd;
            color: #254000;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .call-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        select {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 5px;
            color: #0B3048;
        }

        button {
            padding: 9px 14px;
            background: #0B3048;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #174b68;
        }

        .call-button {
            background: #B9F12F;
            color: #0B3048;
            font-weight: bold;
        }

        .call-button:hover {
            background: #a4dc1d;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e5e5e5;
        }

        th {
            background: #0B3048;
            color: white;
        }

        tr:hover {
            background: #f7f8f3;
        }

        .status {
            font-weight: bold;
        }

        .waiting {
            color: #a36b00;
        }

        .progress {
            color: #176b9a;
        }

        .completed {
            color: #347a28;
        }

        .skipped {
            color: #a33b3b;
        }

        .empty {
            padding: 18px;
            text-align: center;
            color: #657781;
        }

        .count {
            display: inline-block;
            background: #B9F12F;
            color: #0B3048;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 14px;
            margin-left: 5px;
        }

    </style>

</head>

<body>

<div class="container">

    <a href="admin_dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

    <h1>Manage Tokens</h1>

    <p class="subtitle">
        Manage student tokens and control the virtual queue.
    </p>


    <?php if ($message != ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- CALL NEXT TOKEN -->

    <div class="section">

        <h2>Call Next Token</h2>

        <p>
            Select a service to call its oldest waiting token.
        </p>

        <form method="POST" class="call-form">

            <select name="service_id" required>

                <option value="">Select Service</option>

                <?php if ($services_result): ?>

                    <?php while ($service = $services_result->fetch_assoc()): ?>

                        <option value="<?php echo $service['id']; ?>">
                            <?php echo htmlspecialchars($service['name']); ?>
                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>

            <button type="submit" name="call_next" class="call-button">
                Call Next Token
            </button>

        </form>

    </div>


    <!-- ACTIVE TOKENS -->

    <div class="section">

        <h2>
            Active Tokens

            <span class="count">
                <?php echo $active_result ? $active_result->num_rows : 0; ?>
            </span>
        </h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Token No.</th>
                    <th>Student Name</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Current Status</th>
                    <th>Update Status</th>
                </tr>

                <?php if ($active_result && $active_result->num_rows > 0): ?>

                    <?php while ($row = $active_result->fetch_assoc()): ?>

                        <?php
                        $status_class = '';

                        if ($row['status'] === 'Waiting') {
                            $status_class = 'waiting';
                        } elseif ($row['status'] === 'In Progress') {
                            $status_class = 'progress';
                        } elseif ($row['status'] === 'Skipped') {
                            $status_class = 'skipped';
                        }
                        ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row['token_number']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['user_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['service_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['created_at']); ?>
                            </td>

                            <td class="status <?php echo $status_class; ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </td>

                            <td>

                                <form method="POST">

                                    <input type="hidden"
                                           name="token_id"
                                           value="<?php echo $row['id']; ?>">

                                    <select name="status" required>

                                        <?php
                                        $statuses = [
                                            'Waiting',
                                            'In Progress',
                                            'Completed',
                                            'Skipped'
                                        ];

                                        foreach ($statuses as $status):
                                        ?>

                                            <option value="<?php echo $status; ?>"
                                                <?php if ($row['status'] === $status) echo 'selected'; ?>>

                                                <?php echo $status; ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" name="update_status">
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No active tokens available.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>


    <!-- COMPLETED TOKENS -->

    <div class="section">

        <h2>
            Completed Tokens

            <span class="count">
                <?php echo $completed_result ? $completed_result->num_rows : 0; ?>
            </span>
        </h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Token No.</th>
                    <th>Student Name</th>
                    <th>Service</th>
                    <th>Created Date</th>
                    <th>Completed Date</th>
                    <th>Status</th>
                </tr>

                <?php if ($completed_result && $completed_result->num_rows > 0): ?>

                    <?php while ($row = $completed_result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row['token_number']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['user_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['service_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['created_at']); ?>
                            </td>

                            <td>
                                <?php
                                echo $row['completed_at']
                                    ? htmlspecialchars($row['completed_at'])
                                    : 'Not available';
                                ?>
                            </td>

                            <td class="status completed">
                                Completed
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No completed tokens yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
