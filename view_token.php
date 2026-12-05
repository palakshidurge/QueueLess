<?php
$pageTitle = "Token Details";
require_once __DIR__ . '/config/functions.php';

$tokenId = (int)($_GET['id'] ?? 0);

if ($tokenId <= 0 || !$pdo) {
    setFlash('danger', 'Invalid token identifier.');
    header('Location: dashboard.php');
    exit;
}

// Handle Cancel Token action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    requireLogin();
    $cancelStmt = $pdo->prepare("UPDATE tokens SET status = 'Skipped' WHERE id = ? AND user_id = ? AND status = 'Waiting'");
    $cancelStmt->execute([$tokenId, $_SESSION['user_id']]);
    if ($cancelStmt->rowCount() > 0) {
        setFlash('info', 'Your token has been successfully cancelled.');
        header("Location: view_token.php?id=" . $tokenId);
        exit;
    }
}

// Fetch token data
$stmt = $pdo->prepare("
    SELECT t.*, s.name as service_name, s.code as service_code, s.estimated_time, u.full_name as user_name, u.email as user_email
    FROM tokens t
    JOIN services s ON t.service_id = s.id
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ?
    LIMIT 1
");
$stmt->execute([$tokenId]);
$token = $stmt->fetch();

if (!$token) {
    setFlash('danger', 'Token record not found.');
    header('Location: dashboard.php');
    exit;
}

$queueAhead = 0;
$estimatedWait = 0;
if ($token['status'] === 'Waiting') {
    $queueAhead = getQueuePosition($pdo, $token['id'], $token['service_id']);
    $estimatedWait = ($queueAhead + 1) * (int)$token['estimated_time'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="ticket-wrapper">
        <div class="token-ticket">
            <!-- Ticket Header -->
            <div class="ticket-header">
                <h3>⚡ QUEUELESS</h3>
                <p>Virtual Queue Management System</p>
                <div style="margin-top:0.5rem;">
                    <?= formatStatusBadge($token['status']) ?>
                </div>
            </div>

            <!-- Ticket Body -->
            <div class="ticket-body">
                <div class="text-muted" style="font-size:0.85rem; font-weight:700; text-transform:uppercase; letter-spacing:1px;">
                    <?= htmlspecialchars($token['service_name']) ?>
                </div>

                <div class="ticket-number">
                    <?= htmlspecialchars($token['token_number']) ?>
                </div>

                <div style="font-size:1.15rem; font-weight:700; color:var(--text-main);">
                    Assigned to Counter <?= htmlspecialchars($token['counter_number']) ?>
                </div>

                <?php if ($token['status'] === 'Serving'): ?>
                    <div class="alert alert-success mt-3 mb-2" style="font-size:0.9rem; text-align:left;">
                        🔔 <strong>Now Serving!</strong> Please proceed to <strong>Counter <?= htmlspecialchars($token['counter_number']) ?></strong>.
                    </div>
                <?php elseif ($token['status'] === 'Waiting'): ?>
                    <div style="background:#fef3c7; border:1px solid #fde68a; border-radius:var(--radius-md); padding:0.75rem; margin-top:1rem; color:#92400e; font-size:0.9rem;">
                        <strong><?= $queueAhead ?> people ahead of you</strong>
                        <div style="font-size:0.8rem; margin-top:0.2rem;">Estimated wait time: ~<?= $estimatedWait ?> minutes</div>
                    </div>
                <?php endif; ?>

                <div class="ticket-divider">
                    <span class="notch-right"></span>
                </div>

                <!-- Ticket Details Rows -->
                <div class="ticket-details">
                    <div class="ticket-row">
                        <span class="ticket-label">Token Holder:</span>
                        <span class="ticket-value"><?= htmlspecialchars($token['user_name']) ?></span>
                    </div>
                    <div class="ticket-row">
                        <span class="ticket-label">Issued At:</span>
                        <span class="ticket-value"><?= formatDate($token['created_at']) ?></span>
                    </div>
                    <?php if ($token['called_at']): ?>
                        <div class="ticket-row">
                            <span class="ticket-label">Called At:</span>
                            <span class="ticket-value"><?= formatTime($token['called_at']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($token['notes']): ?>
                        <div class="ticket-row">
                            <span class="ticket-label">Purpose/Notes:</span>
                            <span class="ticket-value"><?= htmlspecialchars($token['notes']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="barcode-mockup"></div>
                <small class="text-muted" style="font-size:0.75rem; display:block; margin-top:0.25rem;">
                    BCA Semester 3 &bull; Palakshi Durge & Pragati Chauhan
                </small>
            </div>
        </div>

        <!-- Action Buttons (Hidden when printing) -->
        <div class="action-buttons mt-4 no-print text-center" style="display:flex; flex-direction:column; gap:0.75rem;">
            <div style="display:flex; gap:0.75rem; justify-content:center;">
                <button type="button" class="btn btn-primary" onclick="window.print();">
                    🖨️ Print Token Slip
                </button>
                <a href="track_token.php?token=<?= urlencode($token['token_number']) ?>" class="btn btn-secondary">
                    🔄 Live Status Tracker
                </a>
            </div>

            <?php if (isLoggedIn() && $token['user_id'] == $_SESSION['user_id'] && $token['status'] === 'Waiting'): ?>
                <form method="POST" action="view_token.php?id=<?= $token['id'] ?>" onsubmit="return confirm('Are you sure you want to cancel this token?');">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-outline text-danger btn-sm">
                        ✕ Cancel Token Request
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-2">
                <a href="dashboard.php" class="text-muted" style="font-size:0.9rem;">&larr; Back to My Dashboard</a>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh every 15 seconds if waiting or serving to keep status in sync
<?php if (in_array($token['status'], ['Waiting', 'Serving'])): ?>
setTimeout(function() {
    window.location.reload();
}, 15000);
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
