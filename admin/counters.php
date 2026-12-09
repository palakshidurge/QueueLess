
<?php
$pageTitle = "Counter Station Console";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch active services
$services = [];

if ($pdo) {
    $services = $pdo->query("
        SELECT *
        FROM services
        WHERE status = 'active'
        ORDER BY counter_number ASC
    ")->fetchAll();
}

// Select service
$selectedServiceId = (int)($_GET['service_id'] ?? ($services[0]['id'] ?? 0));

$currentService = null;

foreach ($services as $s) {
    if ((int)$s['id'] === $selectedServiceId) {
        $currentService = $s;
        break;
    }
}

// Handle counter actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page and try again.');
    }

    if (!$currentService) {
        http_response_code(400);
        exit('Invalid service selected.');
    }

    $action = $_POST['action'] ?? '';
    $tokenId = (int)($_POST['token_id'] ?? 0);

    try {

        if ($action === 'call_next') {

            $pdo->beginTransaction();

            // Lock the oldest waiting token
            $stmt = $pdo->prepare("
                SELECT id, token_number
                FROM tokens
                WHERE service_id = ?
                AND status = 'Waiting'
                ORDER BY created_at ASC
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$selectedServiceId]);
            $next = $stmt->fetch();

            if ($next) {

                // Complete any previously serving token
                $completeStmt = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Completed',
                        completed_at = NOW()
                    WHERE service_id = ?
                    AND status = 'Serving'
                ");

                $completeStmt->execute([$selectedServiceId]);

                // Call next token
                $upd = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Serving',
                        called_at = NOW()
                    WHERE id = ?
                    AND service_id = ?
                    AND status = 'Waiting'
                ");

                $upd->execute([$next['id'], $selectedServiceId]);

                if ($upd->rowCount() > 0) {
                    $pdo->commit();

                    setFlash(
                        'success',
                        "Now Serving: <strong>" .
                        htmlspecialchars($next['token_number']) .
                        "</strong> at Counter " .
                        htmlspecialchars((string)$currentService['counter_number']) . "!"
                    );
                } else {
                    $pdo->rollBack();
                    setFlash('warning', 'Token could not be called. Please refresh.');
                }

            } else {
                $pdo->commit();

                setFlash(
                    'warning',
                    "No waiting tokens in line for " .
                    htmlspecialchars($currentService['name']) . "."
                );
            }

        } elseif ($action === 'call_specific' && $tokenId > 0) {

            $pdo->beginTransaction();

            // Lock and verify the selected waiting token
            $checkStmt = $pdo->prepare("
                SELECT id, token_number
                FROM tokens
                WHERE id = ?
                AND service_id = ?
                AND status = 'Waiting'
                FOR UPDATE
            ");

            $checkStmt->execute([$tokenId, $selectedServiceId]);
            $token = $checkStmt->fetch();

            if (!$token) {
                $pdo->rollBack();
                setFlash('warning', 'This token is no longer waiting.');
            } else {

                // Complete previously serving token
                $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Completed',
                        completed_at = NOW()
                    WHERE service_id = ?
                    AND status = 'Serving'
                ")->execute([$selectedServiceId]);

                // Call selected token
                $upd = $pdo->prepare("
                    UPDATE tokens
                    SET status = 'Serving',
                        called_at = NOW()
                    WHERE id = ?
                    AND service_id = ?
                    AND status = 'Waiting'
                ");

                $upd->execute([$tokenId, $selectedServiceId]);

                if ($upd->rowCount() > 0) {
                    $pdo->commit();
                    setFlash('success', 'Requested token called successfully.');
                } else {
                    $pdo->rollBack();
                    setFlash('warning', 'Unable to call this token.');
                }
            }

        } elseif (
            ($action === 'complete' || $action === 'skip' || $action === 'recall')
            && $tokenId > 0
        ) {

            // Verify that the token belongs to this service
            $checkStmt = $pdo->prepare("
                SELECT id
                FROM tokens
                WHERE id = ?
                AND service_id = ?
                AND status = 'Serving'
            ");

            $checkStmt->execute([$tokenId, $selectedServiceId]);
            $token = $checkStmt->fetch();

            if (!$token) {
                setFlash('warning', 'Token not found or no longer being served.');
            } else {

                if ($action === 'complete') {

                    $upd = $pdo->prepare("
                        UPDATE tokens
                        SET status = 'Completed',
                            completed_at = NOW()
                        WHERE id = ?
                        AND service_id = ?
                        AND status = 'Serving'
                    ");

                    $upd->execute([$tokenId, $selectedServiceId]);

                    setFlash('success', 'Token completed successfully.');

                } elseif ($action === 'skip') {

                    $upd = $pdo->prepare("
                        UPDATE tokens
                        SET status = 'Skipped'
                        WHERE id = ?
                        AND service_id = ?
                        AND status = 'Serving'
                    ");

                    $upd->execute([$tokenId, $selectedServiceId]);

                    setFlash('info', 'Token marked as Skipped.');

                } elseif ($action === 'recall') {

                    $upd = $pdo->prepare("
                        UPDATE tokens
                        SET called_at = NOW()
                        WHERE id = ?
                        AND service_id = ?
                        AND status = 'Serving'
                    ");

                    $upd->execute([$tokenId, $selectedServiceId]);

                    setFlash('info', 'Token re-announced!');
                }

                if ($upd->rowCount() === 0) {
                    setFlash('warning', 'The token could not be updated.');
                }
            }

        } else {
            setFlash('warning', 'Invalid counter action.');
        }

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Counter action error: ' . $e->getMessage());

        setFlash('error', 'Something went wrong. Please try again.');
    }

    header("Location: counters.php?service_id=" . $selectedServiceId);
    exit;
}

// Fetch current serving token and waiting queue
$servingToken = null;
$waitingTokens = [];

if ($pdo && $selectedServiceId > 0 && $currentService) {

    // Currently serving token
    $sStmt = $pdo->prepare("
        SELECT
            t.*,
            u.full_name AS user_name,
            u.phone AS user_phone,
            u.email AS user_email
        FROM tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.service_id = ?
        AND t.status = 'Serving'
        ORDER BY t.called_at DESC
        LIMIT 1
    ");

    $sStmt->execute([$selectedServiceId]);
    $servingToken = $sStmt->fetch();

    // Waiting tokens
    $wStmt = $pdo->prepare("
        SELECT
            t.*,
            u.full_name AS user_name
        FROM tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.service_id = ?
        AND t.status = 'Waiting'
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
            <form action="counters.php" method="GET"
                  style="display:flex; align-items:center; gap:0.5rem;">

                <label style="font-weight:700; font-size:0.9rem;">
                    Switch Station:
                </label>

                <select name="service_id"
                        class="form-control"
                        onchange="this.form.submit()"
                        style="font-weight:600; padding:0.5rem 1rem;">

                    <?php foreach ($services as $s): ?>

                        <option value="<?= (int)$s['id'] ?>"
                            <?= ($selectedServiceId === (int)$s['id']) ? 'selected' : '' ?>>

                            Counter <?= htmlspecialchars((string)$s['counter_number']) ?>
                            &bull;
                            <?= htmlspecialchars($s['name']) ?>
                            (<?= htmlspecialchars($s['code']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>
            </form>
        </div>

    </div>

    <?php if (!$currentService): ?>

        <div class="alert alert-warning">
            No active service selected.
        </div>

    <?php else: ?>

        <div class="grid-2 mb-4">

            <!-- Current Token Station -->
            <div class="counter-box">

                <span class="counter-badge-label">
                    COUNTER <?= htmlspecialchars((string)$currentService['counter_number']) ?>
                    &bull;
                    <?= htmlspecialchars($currentService['name']) ?>
                </span>

                <div class="current-token-display">

                    <div class="text-muted" style="font-size:0.9rem; font-weight:700;">
                        CURRENT TOKEN IN SERVICE
                    </div>

                    <?php if ($servingToken): ?>

                        <div class="token-big">
                            <?= htmlspecialchars($servingToken['token_number']) ?>
                        </div>

                        <div class="token-holder-name">
                            👤 <?= htmlspecialchars($servingToken['user_name']) ?>
                        </div>

                        <div class="text-muted" style="font-size:0.85rem; margin-top:0.25rem;">
                            📞 <?= htmlspecialchars((string)$servingToken['user_phone']) ?>
                            &bull;
                            Called at <?= htmlspecialchars(formatTime($servingToken['called_at'])) ?>
                        </div>

                        <?php if (!empty($servingToken['notes'])): ?>

                            <div style="background:#f1f5f9; padding:0.5rem 1rem; border-radius:var(--radius-sm); margin-top:0.75rem; font-size:0.85rem;">
                                <strong>Visitor Purpose:</strong>
                                <?= htmlspecialchars($servingToken['notes']) ?>
                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <div class="token-big"
                             style="color:var(--text-subtle); font-size:3rem;">
                            -- IDLE --
                        </div>

                        <p class="text-muted">
                            No visitor is currently being served at this counter.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Operator Action Controls -->
                <div class="counter-actions">

                    <?php if ($servingToken): ?>

                        <form method="POST"
                              action="counters.php?service_id=<?= $selectedServiceId ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="complete">

                            <input type="hidden" name="token_id"
                                   value="<?= (int)$servingToken['id'] ?>">

                            <button type="submit" class="btn btn-success btn-lg">
                                ✅ Complete Service
                            </button>

                        </form>

                        <form method="POST"
                              action="counters.php?service_id=<?= $selectedServiceId ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="recall">

                            <input type="hidden" name="token_id"
                                   value="<?= (int)$servingToken['id'] ?>">

                            <button type="submit"
                                    class="btn btn-outline btn-lg"
                                    onclick="playTokenCallChime()">

                                🔊 Call Again

                            </button>

                        </form>

                        <form method="POST"
                              action="counters.php?service_id=<?= $selectedServiceId ?>"
                              onsubmit="return confirm('Skip this absent visitor?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="skip">

                            <input type="hidden" name="token_id"
                                   value="<?= (int)$servingToken['id'] ?>">

                            <button type="submit" class="btn btn-danger btn-lg">
                                ⏭️ Skip Visitor
                            </button>

                        </form>

                    <?php endif; ?>

                    <form method="POST"
                          action="counters.php?service_id=<?= $selectedServiceId ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <input type="hidden" name="action" value="call_next">

                        <button type="submit"
                                class="btn btn-primary btn-lg"
                                <?= empty($waitingTokens) ? 'disabled style="opacity:0.6;"' : '' ?>
                                onclick="playTokenCallChime()">

                            📣 Call Next Token (<?= count($waitingTokens) ?>) &rarr;

                        </button>

                    </form>

                </div>

            </div>

            <!-- Waiting Queue List -->
            <div class="card" style="display:flex; flex-direction:column;">

                <div class="card-header">

                    <div>
                        <h3>⏳ Waiting Line (<?= count($waitingTokens) ?>)</h3>

                        <p>
                            Next in queue for <?= htmlspecialchars($currentService['name']) ?>
                        </p>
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

                                            <span style="font-weight:700; color:var(--text-muted); font-size:0.85rem;">
                                                #<?= $idx + 1 ?>
                                            </span>

                                            <strong style="font-size:1.15rem; color:var(--primary);">
                                                <?= htmlspecialchars($w['token_number']) ?>
                                            </strong>

                                            <span>
                                                <?= htmlspecialchars($w['user_name']) ?>
                                            </span>

                                        </div>

                                        <div class="text-muted" style="font-size:0.8rem; margin-top:0.15rem;">

                                            Waiting since <?= htmlspecialchars(formatTime($w['created_at'])) ?>

                                            <?= !empty($w['notes']) ? ' &bull; ' . htmlspecialchars($w['notes']) : '' ?>

                                        </div>

                                    </div>

                                    <div>

                                        <form method="POST"
                                              action="counters.php?service_id=<?= $selectedServiceId ?>">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="call_specific">

                                            <input type="hidden" name="token_id"
                                                   value="<?= (int)$w['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline"
                                                    onclick="playTokenCallChime()">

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
