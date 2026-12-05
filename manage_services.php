
<?php
session_start();
require_once "database.php";

// Admin login protection
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";
$error = "";

// ADD SERVICE
if (isset($_POST['add_service'])) {

    $name = trim($_POST['name']);
    $code = strtoupper(trim($_POST['code']));
    $description = trim($_POST['description']);
    $estimated_time = (int)$_POST['estimated_time'];
    $counter_number = (int)$_POST['counter_number'];

    if ($name === "" || $code === "" || $estimated_time <= 0 || $counter_number <= 0) {
        $error = "Please enter valid service details.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO services
            (name, code, description, estimated_time, counter_number, status)
            VALUES (?, ?, ?, ?, ?, 'active')"
        );

        $stmt->bind_param(
            "sssii",
            $name,
            $code,
            $description,
            $estimated_time,
            $counter_number
        );

        if ($stmt->execute()) {
            $message = "Service added successfully!";
        } else {
            $error = "Unable to add service. Check whether the service code already exists.";
        }

        $stmt->close();
    }
}

// EDIT SERVICE
if (isset($_POST['edit_service'])) {

    $id = (int)$_POST['service_id'];
    $name = trim($_POST['name']);
    $code = strtoupper(trim($_POST['code']));
    $description = trim($_POST['description']);
    $estimated_time = (int)$_POST['estimated_time'];
    $counter_number = (int)$_POST['counter_number'];

    if ($id <= 0 || $name === "" || $code === "" || $estimated_time <= 0 || $counter_number <= 0) {
        $error = "Please enter valid service details.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE services
             SET name = ?, code = ?, description = ?,
                 estimated_time = ?, counter_number = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "sssiii",
            $name,
            $code,
            $description,
            $estimated_time,
            $counter_number,
            $id
        );

        if ($stmt->execute()) {
            $message = "Service updated successfully!";
        } else {
            $error = "Unable to update service. Check whether the service code already exists.";
        }

        $stmt->close();
    }
}

// ACTIVATE / DEACTIVATE SERVICE
if (isset($_POST['toggle_service'])) {

    $id = (int)$_POST['service_id'];
    $new_status = $_POST['new_status'];

    if ($id > 0 && in_array($new_status, ['active', 'inactive'], true)) {

        $stmt = $conn->prepare(
            "UPDATE services SET status = ? WHERE id = ?"
        );

        $stmt->bind_param("si", $new_status, $id);

        if ($stmt->execute()) {
            $message = "Service status updated successfully!";
        } else {
            $error = "Unable to update service status.";
        }

        $stmt->close();
    }
}

// DELETE SERVICE
if (isset($_POST['delete_service'])) {

    $id = (int)$_POST['service_id'];

    if ($id > 0) {

        // Prevent deleting services that already have tokens
        $check = $conn->prepare(
            "SELECT COUNT(*) AS total FROM tokens WHERE service_id = ?"
        );

        $check->bind_param("i", $id);
        $check->execute();

        $total = $check->get_result()->fetch_assoc()['total'];

        $check->close();

        if ($total > 0) {
            $error = "This service has token records and cannot be deleted. You can deactivate it instead.";
        } else {

            $stmt = $conn->prepare(
                "DELETE FROM services WHERE id = ?"
            );

            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Service deleted successfully!";
            } else {
                $error = "Service could not be deleted.";
            }

            $stmt->close();
        }
    }
}

// FETCH SERVICES
$services = $conn->query(
    "SELECT * FROM services ORDER BY id DESC"
);

// FETCH SERVICE FOR EDITING
$edit_service_data = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM services WHERE id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_service_data = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Services - QueueLess</title>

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
            max-width: 1150px;
            margin: auto;
        }

        h1, h2 {
            color: #0B3048;
        }

        .form-box, .table-box {
            background: white;
            padding: 25px;
            margin: 25px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        label {
            display: block;
            margin: 14px 0 6px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        textarea {
            resize: vertical;
        }

        button {
            border: none;
            padding: 11px 17px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .primary {
            background: #B9F12F;
            color: #0B3048;
            margin-top: 18px;
        }

        .edit {
            background: #0B3048;
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 5px;
            display: inline-block;
        }

        .delete {
            background: #b83232;
            color: white;
        }

        .toggle {
            background: #e5e5e5;
            color: #0B3048;
        }

        .message {
            background: #e4f5b5;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        .error {
            background: #ffe0e0;
            color: #a00000;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #0B3048;
            color: white;
        }

        .active {
            color: green;
            font-weight: bold;
        }

        .inactive {
            color: #b83232;
            font-weight: bold;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            background: #0B3048;
            color: white;
            padding: 12px 18px;
            border-radius: 6px;
            text-decoration: none;
        }

        @media(max-width: 750px) {
            body {
                padding: 12px;
            }

            .table-box {
                overflow-x: auto;
            }

            table {
                min-width: 850px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Manage Services</h1>

    <p>Add, edit, activate, deactivate and manage QueueLess services.</p>

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>


    <div class="form-box">

        <h2>
            <?php echo $edit_service_data ? "Edit Service" : "Add New Service"; ?>
        </h2>

        <form method="POST">

            <?php if ($edit_service_data): ?>
                <input type="hidden" name="service_id"
                       value="<?php echo (int)$edit_service_data['id']; ?>">
            <?php endif; ?>

            <label>Service Name</label>
            <input type="text" name="name" required
                   value="<?php echo htmlspecialchars($edit_service_data['name'] ?? ''); ?>">

            <label>Service Code</label>
            <input type="text" name="code" maxlength="10" required
                   value="<?php echo htmlspecialchars($edit_service_data['code'] ?? ''); ?>">

            <label>Description</label>
            <textarea name="description" rows="3"><?php
                echo htmlspecialchars($edit_service_data['description'] ?? '');
            ?></textarea>

            <label>Estimated Time (Minutes)</label>
            <input type="number" name="estimated_time" min="1" required
                   value="<?php echo htmlspecialchars($edit_service_data['estimated_time'] ?? '10'); ?>">

            <label>Counter Number</label>
            <input type="number" name="counter_number" min="1" required
                   value="<?php echo htmlspecialchars($edit_service_data['counter_number'] ?? '1'); ?>">

            <?php if ($edit_service_data): ?>

                <button type="submit" name="edit_service" class="primary">
                    Update Service
                </button>

                <a href="manage_services.php" class="back">Cancel</a>

            <?php else: ?>

                <button type="submit" name="add_service" class="primary">
                    Add Service
                </button>

            <?php endif; ?>

        </form>

    </div>


    <div class="table-box">

        <h2>All Services (<?php echo $services->num_rows; ?>)</h2>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Service Name</th>
                    <th>Code</th>
                    <th>Description</th>
                    <th>Estimated Time</th>
                    <th>Counter</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($service = $services->fetch_assoc()): ?>

                <tr>

                    <td><?php echo (int)$service['id']; ?></td>

                    <td><?php echo htmlspecialchars($service['name']); ?></td>

                    <td><?php echo htmlspecialchars($service['code']); ?></td>

                    <td><?php echo htmlspecialchars($service['description'] ?? ''); ?></td>

                    <td><?php echo (int)$service['estimated_time']; ?> min</td>

                    <td><?php echo (int)$service['counter_number']; ?></td>

                    <td>
                        <span class="<?php echo htmlspecialchars($service['status']); ?>">
                            <?php echo ucfirst(htmlspecialchars($service['status'])); ?>
                        </span>
                    </td>

                    <td>
                        <div class="actions">

                            <a class="edit"
                               href="manage_services.php?edit=<?php echo (int)$service['id']; ?>">
                                Edit
                            </a>

                            <form method="POST">
                                <input type="hidden" name="service_id"
                                       value="<?php echo (int)$service['id']; ?>">

                                <input type="hidden" name="new_status"
                                       value="<?php echo $service['status'] === 'active' ? 'inactive' : 'active'; ?>">

                                <button type="submit" name="toggle_service" class="toggle">
                                    <?php echo $service['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this service?');">

                                <input type="hidden" name="service_id"
                                       value="<?php echo (int)$service['id']; ?>">

                                <button type="submit" name="delete_service" class="delete">
                                    Delete
                                </button>

                            </form>

                        </div>
                    </td>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    </div>

    <a href="admin_dashboard.php" class="back">
        Back to Admin Dashboard
    </a>

</div>

</body>
</html>
