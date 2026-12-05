<?php
$pageTitle = "Active Queue Monitor";
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Handle Token Status changes
if (isset($_GET['action']) && isset($_GET['token_id'])) {
    $action = $_GET['action'];
    $tokenId = (int)$_GET['token_id'];

    if ($action === 'call') {
        $pdo->prepare("UPDATE tokens SET status = 'Serving', called_at = NOW() WHERE id = ?")->execute([$tokenId]);
        setFlash('success', 'Token status updated to Serving.');
    } elseif ($action === 'complete') {
        $pdo->prepare("UPDATE tokens SET status = 'Completed', completed_at = NOW() WHERE id = ?")->execute([$tokenId]);
        setFlash('success', 'Token marked as Completed.');
    } elseif ($action === 'skip') {
        $pdo->prepare("UPDATE tokens SET status = 'Skipped' WHERE id = ?")->execute([$tokenId]);
        setFlash('info', 'Token marked as Skipped.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM tokens WHERE id = ?")->execute([$tokenId]);
        setFlash('danger', 'Token record removed.');
    }

    header('Location: queue.php');
    exit;
}

// Fetch active queue (Waiting & Serving)
$tokens = [];
if ($pdo) {
    $stmt = $pdo->query("
        SELECT t.*, s.name as service_name, s.code as service_code, u.full_name as user_name, u.phone as user_phone, u.email as user_email
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status IN ('Waiting', 'Serving')
        ORDER BY FIELD(t.status, 'Serving', 'Waiting'), t.created_at ASC
    ");
    $tokens = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">
    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>👥 Live Active Queue Monitor</h2>
            <p>Full real-time view of all visitors currently waiting or serving across campus</p>
        </div>
        <div class="d-flex gap-2">
            <a href="counters.php" class="btn btn-primary">Go to Calling Station &rarr;</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3>Tokens in System (<?= count($tokens) ?>)</h3>
            </div>
            <div>
                <input type="text" id="tableSearch" class="form-control" style="width:240px; padding:0.4rem 0.8rem; font-size:0.9rem;" placeholder="Search by name, token #...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table filterable-table">
                <thead>
                    <tr>
                        <th>Token #</th>
                        <th>Status</th>
                        <th>User / Student</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Counter</th>
                        <th>Issued At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tokens)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <h3>All Queues Clear!</h3>
                                <p>No tokens are currently waiting or serving.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tokens as $t): ?>
                            <tr>
                                <td>
                                    <strong style="font-size:1.15rem; color:var(--primary);"><?= htmlspecialchars($t['token_number']) ?></strong>
                                </td>
                                <td><?= formatStatusBadge($t['status']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($t['user_name']) ?></strong>
                                    <?php if ($t['notes']): ?>
                                        <div class="text-muted" style="font-size:0.75rem;">Note: <?= htmlspecialchars($t['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['user_phone']) ?></td>
                                <td><?= htmlspecialchars($t['service_name']) ?></td>
                                <td><span class="badge badge-secondary">Counter <?= htmlspecialchars($t['counter_number']) ?></span></td>
                                <td><?= formatTime($t['created_at']) ?></td>
                                <td>
                                    <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                        <?php if ($t['status'] === 'Waiting'): ?>
                                            <a href="queue.php?action=call&token_id=<?= $t['id'] ?>" class="btn btn-sm btn-primary">Call</a>
                                        <?php elseif ($t['status'] === 'Serving'): ?>
                                            <a href="queue.php?action=complete&token_id=<?= $t['id'] ?>" class="btn btn-sm btn-success">Complete</a>
                                        <?php endif; ?>
                                        <a href="queue.php?action=skip&token_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline text-warning" onclick="return confirm('Skip token?');">Skip</a>
                                        <a href="queue.php?action=delete&token_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline text-danger" onclick="return confirm('Permanently delete token?');">&times;</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
