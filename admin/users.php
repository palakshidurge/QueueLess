<?php
$pageTitle = "Registered Users";
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Handle Role Change
if (isset($_GET['toggle_role'])) {
    $userId = (int)$_GET['toggle_role'];
    if ($userId !== (int)$_SESSION['user_id']) {
        $stmt = $pdo->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = ?");
        $stmt->execute([$userId]);
        setFlash('info', 'User role updated.');
    } else {
        setFlash('warning', 'You cannot change your own admin role.');
    }
    header('Location: users.php');
    exit;
}

// Fetch users with token count
$users = [];
if ($pdo) {
    $stmt = $pdo->query("
        SELECT u.*, COUNT(t.id) as total_tokens
        FROM users u
        LEFT JOIN tokens t ON u.id = t.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll();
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
            <input type="text" id="tableSearch" class="form-control" style="width:220px; padding:0.4rem 0.8rem; font-size:0.88rem;" placeholder="Search users...">
        </div>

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
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= $u['id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['phone']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : 'badge-secondary' ?>">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td><?= formatDate($u['created_at']) ?></td>
                            <td>
                                <span class="badge badge-warning"><?= (int)$u['total_tokens'] ?> tokens</span>
                            </td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="users.php?toggle_role=<?= $u['id'] ?>" class="btn btn-sm btn-outline" onclick="return confirm('Toggle admin/user role for this account?');">
                                        <?= $u['role'] === 'admin' ? 'Demote to User' : 'Make Admin' ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.8rem;">(You)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
