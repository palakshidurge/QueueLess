<?php

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = "Sign In";

require_once __DIR__ . '/config/functions.php';

// Prevent caching of login page
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Redirect already authenticated users
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Generate CSRF token
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf_token'], $csrfToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } elseif ($email === '' || $password === '') {
        $error = "Please enter both email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($email) > 254 || strlen($password) > 4096) {
        $error = "Invalid email or password.";

    } elseif (!$pdo) {
        $error = "Unable to connect to the database. Please try again later.";

    } else {

        try {

            $stmt = $pdo->prepare(
                "SELECT id, full_name, email, password, role
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Use a generic error to avoid revealing registered emails
            if (
                !$user ||
                !password_verify($password, $user['password'])
            ) {
                $error = "Invalid email or password.";

            } elseif ($user['role'] !== 'user') {

                $error = "Please use the Admin Portal to log in as an administrator.";

            } else {

                // Regenerate session ID after successful authentication
                session_regenerate_id(true);

                // Clear any previous admin session
                unset(
                    $_SESSION['admin_id'],
                    $_SESSION['admin_name'],
                    $_SESSION['admin_email']
                );

                // Set student session
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = 'user';

                // Remove old login CSRF token
                unset($_SESSION['login_csrf_token']);

                setFlash('success', 'Welcome back!');

                header('Location: dashboard.php');
                exit;
            }

        } catch (PDOException $e) {

            error_log('Student login error: ' . $e->getMessage());

            $error = "Unable to process your login. Please try again later.";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="text-center mb-4">
            <span style="font-size: 2.5rem;">🔐</span>
            <h1 class="auth-title">Welcome Back</h1>
            <p class="auth-subtitle">
                Sign in to manage and view your queue tokens
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger mb-3">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label class="form-label" for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your email address"
                    maxlength="254"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">

                <label
                    class="form-label"
                    for="password"
                    style="margin-bottom:0;"
                >
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    maxlength="4096"
                    required
                >

            </div>

            <button
                type="submit"
                class="btn btn-primary btn-block btn-lg mt-3"
            >
                Sign In &rarr;
            </button>

        </form>

        <div class="auth-footer text-center mt-4">

            <p>
                Don't have an account yet?
                <a href="register.php" style="font-weight:700;">
                    Create an account
                </a>
            </p>

            <p class="mt-1">
                <a
                    href="admin_login.php"
                    class="text-muted"
                    style="font-size:0.85rem;"
                >
                    Go to Admin Portal &rarr;
                </a>
            </p>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>