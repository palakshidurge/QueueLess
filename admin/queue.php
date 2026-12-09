<?php
$pageTitle = "Active Queue Monitor";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Generate CSRF token
if (empty($_SESSION['queue_csrf_token'])) {
    $_SESSION['queue_csrf_token'] = bin2hex(random_bytes(32));
}

// Handle token actions using POST only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $action = $_POST['action'];
    $tokenId = filter_input(INPUT_POST, 'token_id', FILTER_VALIDATE_INT);
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['queue_csrf_token'], $csrfToken)
    ) {
        setFlash('danger', 'Invalid request. Please try again.');
        header('Location: queue.php');
        exit;
    }

    if (!$tokenId || $tokenId <= 0) {
        setFlash('danger', 'Invalid token ID.');
        header('Location: queue.php');
        exit;
    }

    try {
        $success = false;

        switch ($action) {

            case 'call':
                $stmt = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Serving', called_at = NOW()
                    WHERE id = ? AND status = 'Waiting'
                ");
                $stmt->execute([$tokenId]);
                $success = $stmt->rowCount() > 0;

                if ($success) {
                    setFlash('success', 'Token status updated to Serving.');
                }
                break;

            case 'complete':
                $stmt = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Completed', completed_at = NOW()
                    WHERE id = ? AND status = 'Serving'
                ");
                $stmt->execute([$tokenId]);
                $success = $stmt->rowCount() > 0;

                if ($success) {
                    setFlash('success', 'Token marked as Completed.');
                }
                break;

            case 'skip':
                $stmt = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Skipped'
                    WHERE id = ? AND status IN ('Waiting', 'Serving')
                ");
                $stmt->execute([$tokenId]);
                $success = $stmt->rowCount() > 0;

                if ($success) {
                    setFlash('info', 'Token marked as Skipped.');
                }
                break;

            case 'delete':
                $stmt = $pdo->prepare("
                    DELETE FROM tokens
                    WHERE id = ? AND status IN ('Waiting', 'Serving')
                ");
                $stmt->execute([$tokenId]);
                $success = $stmt->rowCount() > 0;

                if ($success) {
                    setFlash('danger', 'Token record removed.');
                }
                break;

            default:
                setFlash('danger', 'Invalid action.');
                header('Location: queue.php');
                exit;
        }

        if (!$success) {
            setFlash('warning', 'Token not found or its status has already changed.');
        }

    } catch (PDOException $e) {
        error_log('Queue action error: ' . $e->getMessage());
        setFlash('danger', 'Unable to update the token. Please try again.');
    }

    header('Location: queue.php');
    exit;
}

// Fetch active queue (Waiting & Serving)
$tokens = [];

try {
    $stmt = $pdo->query("
        SELECT
            t.*,
            s.name AS service_name,
            s.code AS service_code,
            u.full_name AS user_name,
            u.phone AS user_phone,
            u.email AS user_email
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status IN ('Waiting', 'Serving')
        ORDER BY FIELD(t.status, 'Serving', 'Waiting'), t.created_at ASC
    ");

    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Active queue fetch error: ' . $e->getMessage());
    setFlash('danger', 'Unable to load the active queue.');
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
            <a href="counters.php" class="btn btn-primary">
                Go to Calling Station &rarr;
            </a>
        </div>
    </div>

    <div class="card">

        <div class="card-header">
            <div>
                <h3>Tokens in System (<?= count($tokens) ?>)</h3>
            </div>

            <div>
                <input
                    type="text"
                    id="tableSearch"
                    class="form-control"
                    style="width:240px; padding:0.4rem 0.8rem; font-size:0.9rem;"
                    placeholder="Search by name, token #..."
                >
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
                                    <strong style="font-size:1.15rem; color:var(--primary);">
                                        <?= htmlspecialchars($t['token_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= formatStatusBadge($t['status']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($t['user_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>

                                    <?php if (!empty($t['notes'])): ?>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            Note:
                                            <?= htmlspecialchars($t['notes'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($t['user_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($t['service_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <span class="badge badge-secondary">
                                        Counter
                                        <?= htmlspecialchars((string)($t['counter_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(formatTime($t['created_at']), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>

                                    <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">

                                        <?php if ($t['status'] === 'Waiting'): ?>

                                            <form method="POST" action="queue.php">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['queue_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="token_id"
                                                    value="<?= (int)$t['id'] ?>">
                                                <input type="hidden" name="action" value="call">

                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    Call
                                                </button>
                                            </form>

                                        <?php elseif ($t['status'] === 'Serving'): ?>

                                            <form method="POST" action="queue.php">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['queue_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="token_id"
                                                    value="<?= (int)$t['id'] ?>">
                                                <input type="hidden" name="action" value="complete">

                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Complete
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <form method="POST" action="queue.php"
                                            onsubmit="return confirm('Skip this token?');">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['queue_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="token_id"
                                                value="<?= (int)$t['id'] ?>">
                                            <input type="hidden" name="action" value="skip">

                                            <button type="submit" class="btn btn-sm btn-outline text-warning">
                                                Skip
                                            </button>
                                        </form>

                                        <form method="POST" action="queue.php"
                                            onsubmit="return confirm('Permanently delete this token? This cannot be undone.');">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['queue_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="token_id"
                                                value="<?= (int)$t['id'] ?>">
                                            <input type="hidden" name="action" value="delete">

                                            <button type="submit" class="btn btn-sm btn-outline text-danger">
                                                &times;
                                            </button>
                                        </form>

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
