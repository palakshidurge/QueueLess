<?php
$pageTitle = "Create an Account";

require_once __DIR__ . '/config/functions.php';

// Redirect already logged-in users
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Prevent browser caching of registration page
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$error = '';
$fullName = '';
$email = '';
$phone = '';

// Generate CSRF token
if (empty($_SESSION['register_csrf_token'])) {
    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $submittedToken = $_POST['csrf_token'] ?? '';

    // 1. Verify CSRF token
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['register_csrf_token'], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    // 2. Check required fields
    } elseif (
        $fullName === '' ||
        $email === '' ||
        $phone === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $error = "All fields are required.";

    // 3. Validate name
    } elseif (
        strlen($fullName) > 100 ||
        strlen($fullName) < 2
    ) {
        $error = "Name must contain between 2 and 100 characters.";

    // 4. Validate email
    } elseif (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $error = "Please provide a valid email address.";

    // 5. Validate phone number
    } elseif (!preg_match('/^\+?[0-9\s()\-]{7,20}$/', $phone)) {
        $error = "Please provide a valid phone number.";

    // 6. Validate password
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";

    } elseif (strlen($password) > 72) {
        $error = "Password must not exceed 72 characters.";

    // 7. Confirm password
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = "Passwords do not match.";

    } elseif (!isset($pdo) || !$pdo instanceof PDO) {
        $error = "Database connection is unavailable. Please try again.";

    } else {

        try {

            // 8. Hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException('Password hashing failed.');
            }

            // 9. Insert new student
            // The database should have a UNIQUE constraint on email.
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

            // 10. Get newly created user ID
            $userId = $pdo->lastInsertId();

            // 11. Regenerate session ID
            session_regenerate_id(true);

            // Clear previous admin session
            unset(
                $_SESSION['admin_id'],
                $_SESSION['admin_name'],
                $_SESSION['admin_email']
            );

            // Create student session
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $fullName;
            $_SESSION['user_email'] = $email;
            $_SESSION['role'] = 'user';

            // Rotate CSRF token
            unset($_SESSION['register_csrf_token']);

            // 12. Set success message
            setFlash(
                'success',
                'Registration successful! You can now generate your virtual token.'
            );

            header('Location: dashboard.php');
            exit;

        } catch (PDOException $e) {

            // Handle duplicate email
            if ($e->getCode() === '23000') {
                $error = "An account with this email already exists. Please sign in.";
            } else {
                error_log("QueueLess registration database error: " . $e->getMessage());
                $error = "Registration could not be completed. Please try again.";
            }

        } catch (Throwable $e) {

            error_log("QueueLess registration error: " . $e->getMessage());
            $error = "Something went wrong. Please try again.";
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

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger mb-3">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['register_csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label class="form-label" for="full_name">
                    Full Name
                </label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your full name"
                    maxlength="100"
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
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your email"
                    maxlength="254"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">
                    Phone / Mobile Number
                </label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    class="form-control"
                    value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your mobile number"
                    maxlength="20"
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
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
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
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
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