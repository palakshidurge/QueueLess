<?php
/**
 * QueueLess - Secure Admin Login
 */

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/database.php";

// Redirect already logged-in admins
if (!empty($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";
$email = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process login form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST['email'] ?? ""));
    $password = $_POST['password'] ?? "";
    $csrfToken = $_POST['csrf_token'] ?? "";

    // Verify CSRF token
    if (
        empty($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } elseif (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } else {

        // Find administrator account
        $stmt = $conn->prepare(
            "SELECT id, name, email, password
             FROM admins
             WHERE LOWER(email) = ?
             LIMIT 1"
        );

        if (!$stmt) {

            error_log("Admin login query preparation failed: " . $conn->error);
            $error = "Something went wrong. Please try again.";

        } else {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {

                $admin = $result->fetch_assoc();

                if (password_verify($password, $admin['password'])) {

                    // Regenerate session ID after successful login
                    session_regenerate_id(true);

                    // Remove previous student session
                    unset(
                        $_SESSION['user_id'],
                        $_SESSION['user_name'],
                        $_SESSION['user_email'],
                        $_SESSION['role']
                    );

                    // Set administrator session
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_email'] = $admin['email'];

                    // Generate a new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: admin_dashboard.php");
                    exit();

                } else {
                    $error = "Incorrect email or password.";
                }

            } else {
                $error = "Incorrect email or password.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login - QueueLess</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 15px;
        }

        .login-box {
            background: white;
            width: 100%;
            max-width: 380px;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.1);
        }

        h1, h2 {
            text-align: center;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #4b6cb7;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #354f91;
        }

        .error {
            color: #d93025;
            text-align: center;
            background: #fde8e7;
            padding: 10px;
            border-radius: 5px;
        }
    </style>

</head>

<body>

    <div class="login-box">

        <h1>QueueLess</h1>
        <h2>Admin Login</h2>

        <?php if (!empty($error)): ?>
            <p class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="email"
                name="email"
                placeholder="Admin Email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password"
                required
            >

            <button type="submit">Login</button>

        </form>

    </div>

</body>
</html>