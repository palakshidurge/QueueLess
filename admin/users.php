<?php
$pageTitle = "Registered Users";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Prevent browser caching of admin data
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Generate CSRF token
if (empty($_SESSION['users_csrf_token'])) {
    $_SESSION['users_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['users_csrf_token'];

$users = [];
$errorMessage = '';

// Handle role changes using POST only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        setFlash('danger', 'Invalid security token. Please try again.');
        header('Location: users.php');
        exit;
    }

    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newRole = $_POST['new_role'] ?? '';

    if (!$userId || $userId <= 0) {
        setFlash('warning', 'Invalid user selected.');
        header('Location: users.php');
        exit;
    }

    if (!in_array($newRole, ['admin', 'user'], true)) {
        setFlash('warning', 'Invalid role selected.');
        header('Location: users.php');
        exit;
    }

    try {
        // Find the selected account
        $stmt = $pdo->prepare(
            "SELECT id, email, role FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$userId]);
        $selectedUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$selectedUser) {
            setFlash('warning', 'User account not found.');
        } else {
            // Prevent changing the role of the currently logged-in admin
            $adminEmail = strtolower(trim($_SESSION['admin_email'] ?? ''));
            $selectedEmail = strtolower(trim($selectedUser['email']));

            if (
                $adminEmail !== '' &&
                $adminEmail === $selectedEmail
            ) {
                setFlash('warning', 'You cannot change your own admin role.');
            } elseif ($selectedUser['role'] === $newRole) {
                setFlash('info', 'The account already has this role.');
            } else {
                $updateStmt = $pdo->prepare(
                    "UPDATE users SET role = ? WHERE id = ?"
                );

                $updateStmt->execute([$newRole, $userId]);

                setFlash('success', 'User role updated successfully.');
            }
        }

        // Rotate CSRF token after the action
        $_SESSION['users_csrf_token'] = bin2hex(random_bytes(32));

    } catch (PDOException $e) {
        error_log('Users role update error: ' . $e->getMessage());
        setFlash('danger', 'Unable to update the user role. Please try again.');
    }

    header('Location: users.php');
    exit;
}

// Fetch registered users and their token counts
try {
    $stmt = $pdo->query("
        SELECT
            u.id,
            u.full_name,
            u.email,
            u.phone,
            u.role,
            u.created_at,
            COUNT(DISTINCT t.id) AS total_tokens
        FROM users u
        LEFT JOIN tokens t ON u.id = t.user_id
        GROUP BY
            u.id,
            u.full_name,
            u.email,
            u.phone,
            u.role,
            u.created_at
        ORDER BY u.created_at DESC
    ");

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Users list error: ' . $e->getMessage());
    $errorMessage = 'Unable to load registered users. Please try again later.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>👤 Registered Accounts</h2>
            <p>Directory of students, campus visitors, and system administrators</p>
        </div>
    </div>

    <div class="card">

        <div class="card-header">
            <h3>All Users (<?= count($users) ?>)</h3>

            <input
                type="text"
                id="tableSearch"
                class="form-control"
                style="width:220px; padding:0.4rem 0.8rem; font-size:0.88rem;"
                placeholder="Search users..."
            >
        </div>

        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table filterable-table">

                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Registered Date</th>
                            <th>Tokens Generated</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($users)): ?>

                            <tr>
                                <td colspan="8" class="text-center">
                                    No registered users found.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($users as $u): ?>

                                <?php
                                $userId = (int) $u['id'];
                                $userRole = $u['role'];
                                $isCurrentAdmin = (
                                    !empty($_SESSION['admin_email']) &&
                                    strtolower(trim($_SESSION['admin_email'])) ===
                                    strtolower(trim($u['email']))
                                );
                                ?>

                                <tr>

                                    <td>#<?= $userId ?></td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($u['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($u['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($u['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= $userRole === 'admin' ? 'badge-primary' : 'badge-secondary' ?>">
                                            <?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(formatDate($u['created_at']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <span class="badge badge-warning">
                                            <?= (int) $u['total_tokens'] ?> tokens
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($isCurrentAdmin): ?>

                                            <span class="text-muted" style="font-size:0.8rem;">
                                                (You)
                                            </span>

                                        <?php else: ?>

                                            <form method="POST" action="users.php"
                                                  onsubmit="return confirm('Are you sure you want to change this account role?');">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $userId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="new_role"
                                                    value="<?= $userRole === 'admin' ? 'user' : 'admin' ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="change_role"
                                                    value="1"
                                                    class="btn btn-sm btn-outline"
                                                >
                                                    <?= $userRole === 'admin' ? 'Demote to User' : 'Make Admin' ?>
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>