
<?php
$pageTitle = "Admin Dashboard";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle dashboard actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // Validate CSRF token
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page and try again.');
    }

    $action = $_POST['action'];
    $tokenId = (int)($_POST['token_id'] ?? 0);
    $serviceId = (int)($_POST['service_id'] ?? 0);

    if ($action === 'call_next' && $serviceId > 0) {

        $nextStmt = $pdo->prepare("
            SELECT id, token_number
            FROM tokens
            WHERE service_id = ? AND status = 'Waiting'
            ORDER BY created_at ASC
            LIMIT 1
        ");

        $nextStmt->execute([$serviceId]);
        $nextToken = $nextStmt->fetch();

        if ($nextToken) {
            $upd = $pdo->prepare("
                UPDATE tokens
                SET status = 'Serving', called_at = NOW()
                WHERE id = ? AND status = 'Waiting'
            ");

            $upd->execute([$nextToken['id']]);

            if ($upd->rowCount() > 0) {
                setFlash(
                    'success',
                    "Called Token <strong>" .
                    htmlspecialchars($nextToken['token_number']) .
                    "</strong> to Counter!"
                );
            } else {
                setFlash('warning', 'Token could not be called. Please refresh.');
            }
        } else {
            setFlash('warning', 'No waiting tokens found for this service.');
        }

    } elseif ($action === 'complete' && $tokenId > 0) {

        $upd = $pdo->prepare("
            UPDATE tokens
            SET status = 'Completed', completed_at = NOW()
            WHERE id = ? AND status = 'Serving'
        ");

        $upd->execute([$tokenId]);

        if ($upd->rowCount() > 0) {
            setFlash('success', 'Token marked as Completed.');
        } else {
            setFlash('warning', 'Token could not be completed.');
        }

    } elseif ($action === 'skip' && $tokenId > 0) {

        $upd = $pdo->prepare("
            UPDATE tokens
            SET status = 'Skipped'
            WHERE id = ? AND status = 'Serving'
        ");

        $upd->execute([$tokenId]);

        if ($upd->rowCount() > 0) {
            setFlash('info', 'Token marked as Skipped.');
        } else {
            setFlash('warning', 'Token could not be skipped.');
        }

    } else {
        setFlash('warning', 'Invalid action.');
    }

    header('Location: index.php');
    exit;
}

// Fetch Metrics
$todayStats = [
    'total' => 0,
    'waiting' => 0,
    'serving' => 0,
    'completed' => 0,
    'skipped' => 0
];

$totalServices = 0;
$totalUsers = 0;
$servicesWithCounters = [];
$recentTokens = [];

if ($pdo) {

    // 1. Today's statistics
    $statsStmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'Waiting' THEN 1 ELSE 0 END) AS waiting,
            SUM(CASE WHEN status = 'Serving' THEN 1 ELSE 0 END) AS serving,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status = 'Skipped' THEN 1 ELSE 0 END) AS skipped
        FROM tokens
        WHERE DATE(created_at) = CURRENT_DATE()
    ");

    $todayStats = $statsStmt->fetch() ?: $todayStats;

    // 2. Service and user counts
    $totalServices = (int)$pdo->query("
        SELECT COUNT(*)
        FROM services
        WHERE status = 'active'
    ")->fetchColumn();

    $totalUsers = (int)$pdo->query("
        SELECT COUNT(*)
        FROM users
        WHERE role = 'user'
    ")->fetchColumn();

    // 3. Status per service counter
    $srvStmt = $pdo->query("
        SELECT *
        FROM services
        WHERE status = 'active'
        ORDER BY counter_number ASC
    ");

    $servicesList = $srvStmt->fetchAll();

    foreach ($servicesList as $srv) {

        // Currently serving token
        $sStmt = $pdo->prepare("
            SELECT t.*, u.full_name AS user_name
            FROM tokens t
            JOIN users u ON t.user_id = u.id
            WHERE t.service_id = ?
            AND t.status = 'Serving'
            ORDER BY t.called_at DESC
            LIMIT 1
        ");

        $sStmt->execute([$srv['id']]);
        $currentServing = $sStmt->fetch();

        // Waiting count
        $wStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM tokens
            WHERE service_id = ?
            AND status = 'Waiting'
            AND DATE(created_at) = CURRENT_DATE()
        ");

        $wStmt->execute([$srv['id']]);
        $waitingCount = (int)$wStmt->fetchColumn();

        $servicesWithCounters[] = [
            'service' => $srv,
            'serving' => $currentServing,
            'waiting_count' => $waitingCount
        ];
    }

    // 4. Recent activity
    $recentStmt = $pdo->query("
        SELECT
            t.*,
            s.name AS service_name,
            s.counter_number,
            u.full_name AS user_name
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
        LIMIT 8
    ");

    $recentTokens = $recentStmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>📊 Administrator Operations Hub</h2>
            <p>Real-time queue monitoring, counter controls, and service management</p>
        </div>

        <div class="d-flex gap-2">
            <a href="counters.php" class="btn btn-primary">
                📢 Counter Calling Console
            </a>

            <a href="../live_display.php" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                📺 Open Public Board
            </a>
        </div>
    </div>

    <!-- Key Metrics -->
    <div class="stats-grid">

        <div class="stat-card stat-primary">
            <div class="stat-info">
                <h4>Today's Tokens</h4>
                <div class="stat-number"><?= (int)$todayStats['total'] ?></div>
            </div>
            <div class="stat-icon">🎫</div>
        </div>

        <div class="stat-card stat-warning">
            <div class="stat-info">
                <h4>Waiting in Line</h4>
                <div class="stat-number"><?= (int)$todayStats['waiting'] ?></div>
            </div>
            <div class="stat-icon">⏳</div>
        </div>

        <div class="stat-card stat-info-card">
            <div class="stat-info">
                <h4>Currently Serving</h4>
                <div class="stat-number"><?= (int)$todayStats['serving'] ?></div>
            </div>
            <div class="stat-icon">🔔</div>
        </div>

        <div class="stat-card stat-success">
            <div class="stat-info">
                <h4>Completed Today</h4>
                <div class="stat-number"><?= (int)$todayStats['completed'] ?></div>
            </div>
            <div class="stat-icon">✅</div>
        </div>

        <div class="stat-card stat-danger">
            <div class="stat-info">
                <h4>Skipped / Cancelled</h4>
                <div class="stat-number"><?= (int)$todayStats['skipped'] ?></div>
            </div>
            <div class="stat-icon">⏭️</div>
        </div>

    </div>

    <!-- Live Counter Stations -->
    <div class="card mb-4">

        <div class="card-header">
            <div>
                <h3>📢 Live Counter Controls</h3>
                <p>Call next token, complete service, or skip absent visitors per counter</p>
            </div>

            <a href="services.php" class="btn btn-outline btn-sm">
                Manage Services &rarr;
            </a>
        </div>

        <div class="grid-3">

            <?php foreach ($servicesWithCounters as $item): ?>

                <?php
                $srv = $item['service'];
                $serving = $item['serving'];
                $wCount = $item['waiting_count'];
                ?>

                <div class="card" style="border:2px solid <?= $serving ? 'var(--primary)' : 'var(--border-color)' ?>; display:flex; flex-direction:column; justify-content:space-between;">

                    <div>

                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-primary">
                                Counter <?= htmlspecialchars((string)$srv['counter_number']) ?>
                            </span>

                            <span class="badge badge-warning">
                                <?= $wCount ?> Waiting
                            </span>
                        </div>

                        <h4 style="font-size:1.15rem; margin-bottom:0.25rem;">
                            <?= htmlspecialchars($srv['name']) ?>
                        </h4>

                        <div class="text-muted" style="font-size:0.85rem; margin-bottom:1rem;">
                            Code: <?= htmlspecialchars($srv['code']) ?>
                        </div>

                        <div style="background:#f8fafc; border-radius:var(--radius-md); padding:1rem; text-align:center; margin-bottom:1.25rem;">

                            <div class="text-muted" style="font-size:0.78rem; font-weight:700;">
                                CURRENTLY SERVING
                            </div>

                            <?php if ($serving): ?>

                                <div style="font-size:2.2rem; font-weight:900; color:var(--primary); line-height:1.1; margin:0.25rem 0;">
                                    <?= htmlspecialchars($serving['token_number']) ?>
                                </div>

                                <div style="font-size:0.9rem; font-weight:600; color:var(--text-main);">
                                    <?= htmlspecialchars($serving['user_name']) ?>
                                </div>

                                <div class="text-muted" style="font-size:0.75rem;">
                                    Called at <?= htmlspecialchars(formatTime($serving['called_at'])) ?>
                                </div>

                            <?php else: ?>

                                <div style="font-size:1.5rem; font-weight:700; color:var(--text-subtle); padding:0.8rem 0;">
                                    Counter Idle
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- Action Buttons -->
                    <div style="display:flex; flex-direction:column; gap:0.5rem;">

                        <?php if ($serving): ?>

                            <div style="display:flex; gap:0.5rem;">

                                <form method="POST" action="index.php" style="flex:1;">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action" value="complete">

                                    <input type="hidden" name="token_id" value="<?= (int)$serving['id'] ?>">

                                    <button type="submit" class="btn btn-success btn-sm btn-block">
                                        ✅ Complete
                                    </button>

                                </form>

                                <form method="POST" action="index.php" style="flex:1;">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action" value="skip">

                                    <input type="hidden" name="token_id" value="<?= (int)$serving['id'] ?>">

                                    <button type="submit" class="btn btn-danger btn-sm btn-block">
                                        ⏭️ Skip
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                        <form method="POST" action="index.php">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="call_next">

                            <input type="hidden" name="service_id" value="<?= (int)$srv['id'] ?>">

                            <button type="submit"
                                    class="btn btn-primary btn-sm btn-block"
                                    <?= ($wCount === 0) ? 'disabled style="opacity:0.6;"' : '' ?>>

                                📣 Call Next (<?= $wCount ?> in line)

                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- Recent Tokens Table -->
    <div class="card">

        <div class="card-header">
            <div>
                <h3>🕒 Latest Token Movements</h3>
                <p>Real-time log of recent tokens generated and processed</p>
            </div>

            <a href="queue.php" class="btn btn-outline btn-sm">
                View Full Queue &rarr;
            </a>
        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>Token #</th>
                        <th>User Name</th>
                        <th>Department</th>
                        <th>Counter</th>
                        <th>Status</th>
                        <th>Generated</th>
                        <th>Called</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($recentTokens)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No token records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentTokens as $t): ?>

                            <tr>

                                <td>
                                    <strong style="color:var(--primary); font-size:1.05rem;">
                                        <?= htmlspecialchars($t['token_number']) ?>
                                    </strong>
                                </td>

                                <td><?= htmlspecialchars($t['user_name']) ?></td>

                                <td><?= htmlspecialchars($t['service_name']) ?></td>

                                <td>Counter <?= htmlspecialchars((string)$t['counter_number']) ?></td>

                                <td><?= formatStatusBadge($t['status']) ?></td>

                                <td><?= htmlspecialchars(formatTime($t['created_at'])) ?></td>

                                <td><?= htmlspecialchars(formatTime($t['called_at'])) ?></td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
