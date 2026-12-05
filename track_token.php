<?php
$pageTitle = "Live Token Status Tracker";
require_once __DIR__ . '/config/functions.php';

$queryToken = trim($_GET['token'] ?? '');
$token = null;
$error = '';
$queueAhead = 0;
$estimatedWait = 0;

if (!empty($queryToken) && $pdo) {
    $stmt = $pdo->prepare("
        SELECT t.*, s.name as service_name, s.estimated_time, u.full_name as user_name
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE UPPER(t.token_number) = UPPER(?)
        LIMIT 1
    ");
    $stmt->execute([$queryToken]);
    $token = $stmt->fetch();

    if ($token) {
        if ($token['status'] === 'Waiting') {
            $queueAhead = getQueuePosition($pdo, $token['id'], $token['service_id']);
            $estimatedWait = ($queueAhead + 1) * (int)$token['estimated_time'];
        }
    } else {
        $error = "No token found matching '" . htmlspecialchars($queryToken) . "'. Please verify the number.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 750px;">
    <div class="text-center mb-4">
        <span style="font-size: 2.5rem;">📡</span>
        <h1 style="font-size: 2rem;">Real-Time Token Tracker</h1>
        <p class="text-muted">Check live status, queue position, and counter assignments</p>
    </div>

    <!-- Search Form -->
    <div class="card mb-4" style="box-shadow:var(--shadow-md);">
        <form action="track_token.php" method="GET" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <input type="text" name="token" class="form-control" style="flex:1; min-width:200px; font-size:1.05rem;" 
                   value="<?= htmlspecialchars($queryToken) ?>" 
                   placeholder="Enter Token Number (e.g. DOC-101)" required autofocus>
            <button type="submit" class="btn btn-primary btn-lg">🔍 Track Status</button>
        </form>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($token): ?>
        <div class="card" style="border: 2px solid var(--border-color); box-shadow:var(--shadow-lg);">
            <div class="d-flex justify-between align-center mb-3 flex-wrap" style="gap:1rem; border-bottom:1px solid var(--border-color); padding-bottom:1rem;">
                <div>
                    <span class="text-muted" style="font-size:0.85rem; font-weight:700; text-transform:uppercase;">Department Service</span>
                    <h3 style="font-size:1.35rem; color:var(--primary);"><?= htmlspecialchars($token['service_name']) ?></h3>
                </div>
                <div>
                    <?= formatStatusBadge($token['status']) ?>
                </div>
            </div>

            <div class="text-center py-4">
                <div class="text-muted" style="font-size:0.9rem; font-weight:700;">YOUR TOKEN NUMBER</div>
                <div class="token-big" style="font-size:4.5rem; margin:0.5rem 0;">
                    <?= htmlspecialchars($token['token_number']) ?>
                </div>
                <div style="font-size:1.35rem; font-weight:800; color:var(--text-main);">
                    Assigned to Counter <?= htmlspecialchars($token['counter_number']) ?>
                </div>
            </div>

            <!-- Dynamic Status Banner -->
            <?php if ($token['status'] === 'Serving'): ?>
                <div class="alert alert-success text-center py-3" style="font-size:1.15rem; font-weight:700; border-width:2px; animation: pulse-green 2s infinite;">
                    🔔 YOUR TOKEN IS CURRENTLY BEING SERVED! <br>
                    <span style="font-size:0.95rem; font-weight:500;">Please proceed immediately to Counter <?= htmlspecialchars($token['counter_number']) ?>.</span>
                </div>
            <?php elseif ($token['status'] === 'Waiting'): ?>
                <div class="grid-2 text-center" style="background:#fef3c7; border:1px solid #fde68a; border-radius:var(--radius-md); padding:1.25rem; margin-bottom:1.5rem;">
                    <div>
                        <div style="font-size:0.85rem; font-weight:700; color:#92400e;">PEOPLE AHEAD OF YOU</div>
                        <div style="font-size:2.2rem; font-weight:900; color:#b45309;">
                            <?= $queueAhead ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:0.85rem; font-weight:700; color:#92400e;">ESTIMATED WAIT TIME</div>
                        <div style="font-size:2.2rem; font-weight:900; color:#b45309;">
                            ~<?= $estimatedWait ?> <span style="font-size:1rem; font-weight:600;">min</span>
                        </div>
                    </div>
                </div>
            <?php elseif ($token['status'] === 'Completed'): ?>
                <div class="alert alert-info text-center">
                    ✅ This token was completed at <?= formatTime($token['completed_at']) ?>. Thank you!
                </div>
            <?php elseif ($token['status'] === 'Skipped'): ?>
                <div class="alert alert-warning text-center">
                    ⚠️ This token was skipped or cancelled by the user/counter staff.
                </div>
            <?php endif; ?>

            <div class="table-responsive mt-3">
                <table class="table">
                    <tr>
                        <td class="text-muted" style="width:40%;">Token Holder:</td>
                        <td><strong><?= htmlspecialchars($token['user_name']) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Issued Time:</td>
                        <td><?= formatDate($token['created_at']) ?></td>
                    </tr>
                    <?php if ($token['called_at']): ?>
                        <tr>
                            <td class="text-muted">Called Time:</td>
                            <td><?= formatTime($token['called_at']) ?></td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="d-flex justify-between align-center mt-3 flex-wrap" style="gap:1rem; padding-top:1rem; border-top:1px solid var(--border-color);">
                <div class="text-muted" style="font-size:0.85rem;">
                    Auto-refreshing every 10 seconds...
                </div>
                <div>
                    <a href="view_token.php?id=<?= $token['id'] ?>" class="btn btn-outline btn-sm">View Full Slip</a>
                </div>
            </div>
        </div>

        <script>
        // Auto reload to keep tracker live
        setTimeout(function() {
            window.location.reload();
        }, 10000);
        </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
