<?php
$pageTitle = "My Dashboard";
require_once __DIR__ . '/config/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];

// 1. Fetch current active token (Waiting or Serving)
$activeToken = null;
$queueAhead = 0;
$estimatedWait = 0;

if ($pdo) {
    $stmt = $pdo->prepare("
        SELECT t.*, s.name as service_name, s.code as service_code, s.estimated_time, s.counter_number as default_counter
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        WHERE t.user_id = ? AND t.status IN ('Waiting', 'Serving')
        ORDER BY t.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $activeToken = $stmt->fetch();

    if ($activeToken && $activeToken['status'] === 'Waiting') {
        $queueAhead = getQueuePosition($pdo, $activeToken['id'], $activeToken['service_id']);
        $estimatedWait = ($queueAhead + 1) * (int)$activeToken['estimated_time'];
    }

    // 2. Fetch past token history
    $historyStmt = $pdo->prepare("
        SELECT t.*, s.name as service_name, s.code as service_code
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        WHERE t.user_id = ?
        ORDER BY t.created_at DESC
    ");
    $historyStmt->execute([$userId]);
    $tokenHistory = $historyStmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
    <div>
        <h2>👋 Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>
        <p>Manage your virtual queue tokens and track live counter status</p>
    </div>
    <div>
        <a href="book_token.php" class="btn btn-primary btn-lg">+ Get New Token</a>
    </div>
</div>

<!-- Active Token Spotlight -->
<?php if ($activeToken): ?>
    <div class="card mb-4" style="border: 2px solid var(--primary); background: linear-gradient(to right, #ffffff, #f8fafc);">
        <div class="d-flex justify-between align-center flex-wrap mb-3" style="gap:1rem;">
            <div class="d-flex align-center gap-2">
                <span style="font-size: 1.75rem;">🎫</span>
                <div>
                    <h3 style="font-size:1.35rem; margin-bottom:0.1rem;">Active Token in Progress</h3>
                    <p style="font-size:0.88rem;">Assigned to <?= htmlspecialchars($activeToken['service_name']) ?></p>
                </div>
            </div>
            <div>
                <?= formatStatusBadge($activeToken['status']) ?>
            </div>
        </div>

        <div class="grid-3" style="background:#f1f5f9; border-radius:var(--radius-md); padding:1.25rem; margin-bottom:1.25rem;">
            <div class="text-center">
                <div class="text-muted" style="font-size:0.85rem; font-weight:600;">TOKEN NUMBER</div>
                <div class="token-big" style="font-size:2.8rem;"><?= htmlspecialchars($activeToken['token_number']) ?></div>
            </div>
            <div class="text-center" style="display:flex; flex-direction:column; justify-content:center;">
                <div class="text-muted" style="font-size:0.85rem; font-weight:600;">ASSIGNED COUNTER</div>
                <div style="font-size:1.8rem; font-weight:800; color:var(--text-main);">
                    Counter <?= htmlspecialchars($activeToken['counter_number']) ?>
                </div>
            </div>
            <div class="text-center" style="display:flex; flex-direction:column; justify-content:center;">
                <?php if ($activeToken['status'] === 'Serving'): ?>
                    <div class="text-success" style="font-size:0.85rem; font-weight:700;">STATUS UPDATE</div>
                    <div style="font-size:1.25rem; font-weight:800; color:var(--success);">
                        🔔 Please proceed to Counter <?= htmlspecialchars($activeToken['counter_number']) ?>!
                    </div>
                <?php else: ?>
                    <div class="text-muted" style="font-size:0.85rem; font-weight:600;">PEOPLE AHEAD</div>
                    <div style="font-size:1.8rem; font-weight:800; color:var(--warning);">
                        <?= $queueAhead ?> ahead (~<?= $estimatedWait ?> mins)
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-between align-center flex-wrap" style="gap:1rem;">
            <div style="font-size:0.88rem; color:var(--text-muted);">
                Generated at <?= formatDate($activeToken['created_at']) ?>
            </div>
            <div class="d-flex gap-2">
                <a href="view_token.php?id=<?= $activeToken['id'] ?>" class="btn btn-outline btn-sm">📄 View / Print Slip</a>
                <a href="track_token.php?token=<?= urlencode($activeToken['token_number']) ?>" class="btn btn-secondary btn-sm">Live Tracker</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card mb-4 text-center py-4" style="background:#ffffff; border: 2px dashed var(--border-color);">
        <div style="font-size: 3rem; margin-bottom: 0.5rem;">✨</div>
        <h3 style="margin-bottom: 0.25rem;">You have no active tokens in line</h3>
        <p style="margin-bottom: 1.25rem;">Need to visit a campus counter or department? Generate your virtual token now.</p>
        <div>
            <a href="book_token.php" class="btn btn-primary">+ Generate Digital Token</a>
        </div>
    </div>
<?php endif; ?>

<!-- Token History Section -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>📜 Your Token History</h3>
            <p>List of all tokens booked from this account</p>
        </div>
        <div>
            <input type="text" id="tableSearch" class="form-control" style="width:200px; padding:0.4rem 0.75rem; font-size:0.85rem;" placeholder="Filter tokens...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table filterable-table">
            <thead>
                <tr>
                    <th>Token #</th>
                    <th>Service</th>
                    <th>Counter</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                    <th>Notes</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tokenHistory)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No past tokens found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tokenHistory as $row): ?>
                        <tr>
                            <td>
                                <strong style="color:var(--primary); font-size:1.05rem;"><?= htmlspecialchars($row['token_number']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($row['service_name']) ?></td>
                            <td>Counter <?= htmlspecialchars($row['counter_number']) ?></td>
                            <td><?= formatStatusBadge($row['status']) ?></td>
                            <td><?= formatDate($row['created_at']) ?></td>
                            <td><small class="text-muted"><?= htmlspecialchars($row['notes'] ?: '—') ?></small></td>
                            <td>
                                <a href="view_token.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline">View Slip</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
