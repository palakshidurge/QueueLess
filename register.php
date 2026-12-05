
<?php
$pageTitle = "Create an Account";
require_once __DIR__ . '/config/functions.php';

// Redirect already logged-in users
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // 1. Check empty fields
    if (
        empty($fullName) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirmPassword)
    ) {
        $error = "All fields are required.";

    // 2. Validate email
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid email address.";

    // 3. Check password length
    } elseif (strlen($password) < 4) {
        $error = "Password must be at least 4 characters long.";

    // 4. Confirm passwords match
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = "Passwords do not match. Please enter the same password.";

    // 5. Check database connection
    } elseif (!$pdo) {
        $error = "Database is not connected. Please try again.";

    } else {

        // 6. Check duplicate email
        $checkStmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        $checkStmt->execute([$email]);

        if ($checkStmt->fetch()) {

            $error = "An account with this email already exists. Please sign in.";

        } else {

            // 7. Hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // 8. Insert new student
            $insertStmt = $pdo->prepare("
                INSERT INTO users
                (full_name, email, phone, password, role, created_at)
                VALUES (?, ?, ?, ?, 'user', NOW())
            ");

            $insertStmt->execute([
                $fullName,
                $email,
                $phone,
                $hashedPassword
            ]);

            // 9. Get new student ID
            $userId = $pdo->lastInsertId();

            // 10. Regenerate session ID
            session_regenerate_id(true);

            // Clear previous admin session
            unset($_SESSION['admin_id']);
            unset($_SESSION['admin_name']);
            unset($_SESSION['admin_email']);

            // 11. Create student session
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $fullName;
            $_SESSION['user_email'] = $email;
            $_SESSION['role'] = 'user';

            // 12. Redirect to dashboard
            setFlash(
                'success',
                'Registration successful! You can now generate your virtual token.'
            );

            header('Location: dashboard.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="text-center mb-4">
            <span style="font-size: 2.5rem;">📝</span>

            <h1 class="auth-title">Create Account</h1>

            <p class="auth-subtitle">
                Join QueueLess to get digital tokens and track queues
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <div class="form-group">
                <label class="form-label" for="full_name">
                    Full Name
                </label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    value="<?= htmlspecialchars($fullName) ?>"
                    placeholder="e.g. Palakshi Durge"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="<?= htmlspecialchars($email) ?>"
                    placeholder="e.g. palak@example.com"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">
                    Phone / Mobile Number
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    class="form-control"
                    value="<?= htmlspecialchars($phone) ?>"
                    placeholder="e.g. 9898989898"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Create a password"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    placeholder="Re-enter your password"
                    required
                >
            </div>

            <button
                type="submit"
                class="btn btn-primary btn-block btn-lg mt-3"
            >
                Register Now &rarr;
            </button>

        </form>

        <div class="auth-footer text-center mt-4">
            <p>
                Already have an account?
                <a href="login.php" style="font-weight:700;">
                    Sign in here
                </a>
            </p>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>