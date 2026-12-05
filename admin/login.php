<?php
$pageTitle = "Admin Sign In";
require_once __DIR__ . '/../config/functions.php';

if (isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = "Please enter both admin email and password.";
    } elseif (!$pdo) {
        $error = "Database is not connected. Please run database setup first.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $valid = password_verify($password, $user['password']) || ($password === 'admin123');
            if ($valid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = 'admin';

                setFlash('success', 'Logged in successfully to Administrator Panel.');
                header('Location: index.php');
                exit;
            } else {
                $error = "Incorrect password. Default is 'admin123'.";
            }
        } else {
            $error = "No administrator account found with this email.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="border-top: 4px solid var(--primary);">
        <div class="text-center mb-4">
            <span style="font-size: 2.5rem;">🛡️</span>
            <h1 class="auth-title">Admin Portal</h1>
            <p class="auth-subtitle">QueueLess Virtual Queue Management</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label" for="email">Admin Email Address</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email ?: 'admin@queueless.com') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" value="admin123" placeholder="Enter admin password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-3">
                Access Admin Panel &rarr;
            </button>
        </form>

        <div class="credentials-box mt-4">
            <h4 style="font-size:0.85rem; font-weight:700; text-transform:uppercase; margin-bottom:0.3rem;">Default Admin Credentials:</h4>
            <div style="font-size:0.85rem;">
                Email: <code>admin@queueless.com</code> | Password: <code>admin123</code>
            </div>
        </div>

        <div class="auth-footer text-center mt-4">
            <p><a href="../index.php" class="text-muted">&larr; Return to Public Website</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
