<?php
session_start();

$pageTitle = "Sign In";

require_once __DIR__ . '/config/functions.php';

// If an admin is already logged in, open Admin Dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

// If a student is already logged in, open Student Dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";

    } elseif (!$pdo) {
        $error = "Database is not connected. Please run database setup first.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {

            // Verify password
            $valid = password_verify($password, $user['password']);
            if ($valid) {

                // Only allow student accounts on the student login page
                if ($user['role'] !== 'user') {
                    $error = "Please use the Admin Portal to log in as an administrator.";

                } else {

                    // Regenerate session ID
                    session_regenerate_id(true);

                    // Clear any previous admin session
                    unset(
                        $_SESSION['admin_id'],
                        $_SESSION['admin_name'],
                        $_SESSION['admin_email']
                    );

                    // Set student session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['role'] = 'user';

                    setFlash(
                        'success',
                        'Welcome back, ' . $user['full_name'] . '!'
                    );

                    header('Location: dashboard.php');
                    exit;
                }

            } else {
                $error = "Invalid password. Please check your password.";
            }

        } else {
            $error = "No account found with this email address.";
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
            <p class="auth-subtitle">Sign in to manage and view your queue tokens</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= htmlspecialchars($email) ?>"
                    placeholder="e.g. palak@example.com"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">

                <div class="d-flex justify-between align-center mb-1">
                    <label class="form-label" for="password" style="margin-bottom:0;">
                        Password
                    </label>
                </div>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >

            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-3">
                Sign In &rarr;
            </button>

        </form>

        <div class="credentials-box mt-4">
            <h4 style="font-size:0.85rem; font-weight:700; text-transform:uppercase; margin-bottom:0.4rem;">
                💡 Quick Demo Logins:
            </h4>

            <div style="font-size:0.85rem; display:flex; flex-direction:column; gap:0.25rem;">
                <div>
                    <strong>Student:</strong>
                    <code>palak@example.com</code>
                    (Pass: <code>user123</code>)
                </div>

                <div>
                    <strong>Admin:</strong>
                    <code>admin@queueless.com</code>
                    (Use Admin Portal)
                </div>
            </div>
        </div>

        <div class="auth-footer text-center mt-4">
            <p>
                Don't have an account yet?
                <a href="register.php" style="font-weight:700;">Create an account</a>
            </p>

            <p class="mt-1">
                <a href="admin_login.php" class="text-muted" style="font-size:0.85rem;">
                    Go to Admin Portal &rarr;
                </a>
            </p>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>