<?php
$pageTitle = "Counter Station Console";
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Fetch active services for counter selector
$services = [];
if ($pdo) {
    $services = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY counter_number ASC")->fetchAll();
}

// Selected Service Counter (defaults to first service)
$selectedServiceId = (int)($_GET['service_id'] ?? ($services[0]['id'] ?? 0));

$currentService = null;
foreach ($services as $s) {
    if ((int)$s['id'] === $selectedServiceId) {
        $currentService = $s;
        break;
    }
}

// Handle Counter Operator Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $currentService) {
    $action = $_POST['action'];
    $tokenId = (int)($_POST['token_id'] ?? 0);

    if ($action === 'call_next') {
        // Fetch oldest waiting token
        $stmt = $pdo->prepare("
            SELECT id, token_number FROM tokens 
            WHERE service_id = ? AND status = 'Waiting' 
            ORDER BY created_at ASC LIMIT 1
        ");
        $stmt->execute([$selectedServiceId]);
        $next = $stmt->fetch();

        if ($next) {
            // Also complete any previously serving token for this counter if still hanging
            $pdo->prepare("UPDATE tokens SET status = 'Completed', completed_at = NOW() WHERE service_id = ? AND status = 'Serving'")
                ->execute([$selectedServiceId]);

            // Set new token to Serving
            $upd = $pdo->prepare("UPDATE tokens SET status = 'Serving', called_at = NOW() WHERE id = ?");
            $upd->execute([$next['id']]);
            setFlash('success', "Now Serving: <strong>{$next['token_number']}</strong> at Counter {$currentService['counter_number']}!");
        } else {
            setFlash('warning', "No waiting tokens in line for {$currentService['name']}.");
        }
    } elseif ($action === 'call_specific' && $tokenId > 0) {
        $pdo->prepare("UPDATE tokens SET status = 'Completed', completed_at = NOW() WHERE service_id = ? AND status = 'Serving'")
            ->execute([$selectedServiceId]);

        $upd = $pdo->prepare("UPDATE tokens SET status = 'Serving', called_at = NOW() WHERE id = ?");
        $upd->execute([$tokenId]);
        setFlash('success', "Called requested token to Counter {$currentService['counter_number']}.");
    } elseif ($action === 'complete' && $tokenId > 0) {
        $pdo->prepare("UPDATE tokens SET status = 'Completed', completed_at = NOW() WHERE id = ?")->execute([$tokenId]);
        setFlash('success', "Token completed successfully.");
    } elseif ($action === 'skip' && $tokenId > 0) {
        $pdo->prepare("UPDATE tokens SET status = 'Skipped' WHERE id = ?")->execute([$tokenId]);
        setFlash('info', "Token marked as Skipped.");
    } elseif ($action === 'recall' && $tokenId > 0) {
        $pdo->prepare("UPDATE tokens SET called_at = NOW() WHERE id = ?")->execute([$tokenId]);
        setFlash('info', "Token re-announced!");
    }

    header("Location: counters.php?service_id=" . $selectedServiceId);
    exit;
}

// Fetch currently serving token for this counter
$servingToken = null;
$waitingTokens = [];
if ($pdo && $selectedServiceId > 0) {
    $sStmt = $pdo->prepare("
        SELECT t.*, u.full_name as user_name, u.phone as user_phone, u.email as user_email
        FROM tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.service_id = ? AND t.status = 'Serving'
        ORDER BY t.called_at DESC LIMIT 1
    ");
    $sStmt->execute([$selectedServiceId]);
    $servingToken = $sStmt->fetch();

    $wStmt = $pdo->prepare("
        SELECT t.*, u.full_name as user_name
        FROM tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.service_id = ? AND t.status = 'Waiting'
        ORDER BY t.created_at ASC
    ");
    $wStmt->execute([$selectedServiceId]);
    $waitingTokens = $wStmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">
    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>📢 Counter Calling Console</h2>
            <p>Live workstation control for counter officers and staff members</p>
        </div>

        <!-- Service Counter Selector -->
        <div>
            <form action="counters.php" method="GET" style="display:flex; align-items:center; gap:0.5rem;">
                <label style="font-weight:700; font-size:0.9rem;">Switch Station:</label>
                <select name="service_id" class="form-control" onchange="this.form.submit()" style="font-weight:600; padding:0.5rem 1rem;">
                    <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($selectedServiceId === (int)$s['id']) ? 'selected' : '' ?>>
                            Counter <?= $s['counter_number'] ?> &bull; <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>

    <?php if (!$currentService): ?>
        <div class="alert alert-warning">No active service selected.</div>
    <?php else: ?>
        <div class="grid-2 mb-4">
            <!-- Left Card: Current Token Station -->
            <div class="counter-box">
                <span class="counter-badge-label">
                    COUNTER <?= htmlspecialchars($currentService['counter_number']) ?> &bull; <?= htmlspecialchars($currentService['name']) ?>
                </span>

                <div class="current-token-display">
                    <div class="text-muted" style="font-size:0.9rem; font-weight:700;">CURRENT TOKEN IN SERVICE</div>
                    <?php if ($servingToken): ?>
                        <div class="token-big"><?= htmlspecialchars($servingToken['token_number']) ?></div>
                        <div class="token-holder-name">👤 <?= htmlspecialchars($servingToken['user_name']) ?></div>
                        <div class="text-muted" style="font-size:0.85rem; margin-top:0.25rem;">
                            📞 <?= htmlspecialchars($servingToken['user_phone']) ?> &bull; Called at <?= formatTime($servingToken['called_at']) ?>
                        </div>
                        <?php if ($servingToken['notes']): ?>
                            <div style="background:#f1f5f9; padding:0.5rem 1rem; border-radius:var(--radius-sm); margin-top:0.75rem; font-size:0.85rem;">
                                <strong>Visitor Purpose:</strong> <?= htmlspecialchars($servingToken['notes']) ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="token-big" style="color:var(--text-subtle); font-size:3rem;">-- IDLE --</div>
                        <p class="text-muted">No visitor is currently being served at this counter.</p>
                    <?php endif; ?>
                </div>

                <!-- Operator Action Controls -->
                <div class="counter-actions">
                    <?php if ($servingToken): ?>
                        <form method="POST" action="counters.php?service_id=<?= $selectedServiceId ?>">
                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="token_id" value="<?= $servingToken['id'] ?>">
                            <button type="submit" class="btn btn-success btn-lg">
                                ✅ Complete Service
                            </button>
                        </form>

                        <form method="POST" action="counters.php?service_id=<?= $selectedServiceId ?>">
                            <input type="hidden" name="action" value="recall">
                            <input type="hidden" name="token_id" value="<?= $servingToken['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-lg" onclick="playTokenCallChime()">
                                🔊 Call Again
                            </button>
                        </form>

                        <form method="POST" action="counters.php?service_id=<?= $selectedServiceId ?>" onsubmit="return confirm('Skip this absent visitor?');">
                            <input type="hidden" name="action" value="skip">
                            <input type="hidden" name="token_id" value="<?= $servingToken['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-lg">
                                ⏭️ Skip Visitor
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" action="counters.php?service_id=<?= $selectedServiceId ?>">
                        <input type="hidden" name="action" value="call_next">
                        <button type="submit" class="btn btn-primary btn-lg" <?= empty($waitingTokens) ? 'disabled style="opacity:0.6;"' : '' ?> onclick="playTokenCallChime()">
                            📣 Call Next Token (<?= count($waitingTokens) ?>) &rarr;
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Card: Waiting Queue List for This Counter -->
            <div class="card" style="display:flex; flex-direction:column;">
                <div class="card-header">
                    <div>
                        <h3>⏳ Waiting Line (<?= count($waitingTokens) ?>)</h3>
                        <p>Next in queue for <?= htmlspecialchars($currentService['name']) ?></p>
                    </div>
                </div>

                <div style="flex:1; overflow-y:auto; max-height:450px;">
                    <?php if (empty($waitingTokens)): ?>
                        <div class="text-center py-5 text-muted">
                            <span style="font-size:2.5rem;">🎉</span>
                            <h4>Queue is Empty</h4>
                            <p>No waiting tokens for this department counter.</p>
                        </div>
                    <?php else: ?>
                        <div style="display:flex; flex-direction:column; gap:0.75rem;">
                            <?php foreach ($waitingTokens as $idx => $w): ?>
                                <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:var(--radius-md); padding:0.85rem 1rem; display:flex; align-items:center; justify-content:space-between;">
                                    <div>
                                        <div class="d-flex align-center gap-2">
                                            <span style="font-weight:700; color:var(--text-muted); font-size:0.85rem;">#<?= $idx + 1 ?></span>
                                            <strong style="font-size:1.15rem; color:var(--primary);"><?= htmlspecialchars($w['token_number']) ?></strong>
                                            <span><?= htmlspecialchars($w['user_name']) ?></span>
                                        </div>
                                        <div class="text-muted" style="font-size:0.8rem; margin-top:0.15rem;">
                                            Waiting since <?= formatTime($w['created_at']) ?>
                                            <?= $w['notes'] ? ' &bull; ' . htmlspecialchars($w['notes']) : '' ?>
                                        </div>
                                    </div>

                                    <div>
                                        <form method="POST" action="counters.php?service_id=<?= $selectedServiceId ?>">
                                            <input type="hidden" name="action" value="call_specific">
                                            <input type="hidden" name="token_id" value="<?= $w['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline" onclick="playTokenCallChime()">
                                                Call Now
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
