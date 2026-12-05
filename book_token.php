<?php
$pageTitle = "Get Virtual Token";
require_once __DIR__ . '/config/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];
$error = '';
$preselectedService = (int)($_GET['service_id'] ?? 0);

// Fetch all active services
$services = [];
if ($pdo) {
    $stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY counter_number ASC");
    $services = $stmt->fetchAll();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    // Check if user already has an active token for this service
    if ($pdo && $serviceId > 0) {
        $existingCheck = $pdo->prepare("
            SELECT id, token_number FROM tokens 
            WHERE user_id = ? AND service_id = ? AND status IN ('Waiting', 'Serving') 
            LIMIT 1
        ");
        $existingCheck->execute([$userId, $serviceId]);
        $existing = $existingCheck->fetch();

        if ($existing) {
            $error = "You already have an active token (" . $existing['token_number'] . ") for this service!";
        } else {
            $result = generateNextToken($pdo, $serviceId, $userId, $notes);
            if ($result['success']) {
                setFlash('success', "Token <strong>{$result['token_number']}</strong> issued successfully for {$result['service_name']}!");
                header("Location: view_token.php?id=" . $result['token_id']);
                exit;
            } else {
                $error = $result['error'] ?? "Failed to issue token. Please try again.";
            }
        }
    } else {
        $error = "Please select a valid service counter.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper" style="min-height: auto; padding: 2rem 0;">
    <div class="auth-card" style="max-width: 650px;">
        <div class="text-center mb-4">
            <span style="font-size: 2.5rem;">🎫</span>
            <h1 class="auth-title">Get Virtual Queue Token</h1>
            <p class="auth-subtitle">Select your required department or counter to join the queue</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="book_token.php">
            <div class="form-group mb-4">
                <label class="form-label" for="service_id">Select Service Department / Counter</label>
                <select id="service_id" name="service_id" class="form-control" required style="font-size:1rem; padding:0.85rem;">
                    <option value="">-- Choose a Service --</option>
                    <?php foreach ($services as $srv): ?>
                        <?php
                        // Waiting count
                        $wCount = 0;
                        if ($pdo) {
                            $wc = $pdo->prepare("SELECT COUNT(*) FROM tokens WHERE service_id = ? AND status = 'Waiting' AND DATE(created_at) = CURRENT_DATE()");
                            $wc->execute([$srv['id']]);
                            $wCount = (int)$wc->fetchColumn();
                        }
                        $selected = ($preselectedService === (int)$srv['id']) ? 'selected' : '';
                        ?>
                        <option value="<?= $srv['id'] ?>" <?= $selected ?>>
                            [Counter <?= $srv['counter_number'] ?>] <?= htmlspecialchars($srv['name']) ?> (<?= htmlspecialchars($srv['code']) ?>) — <?= $wCount ?> waiting (est. <?= (int)$srv['estimated_time'] ?> min/token)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mb-4">
                <label class="form-label" for="notes">Purpose / Additional Notes (Optional)</label>
                <textarea id="notes" name="notes" class="form-control" placeholder="e.g. Bonafide certificate for scholarship, 3rd semester fee receipt collection..."></textarea>
                <small class="text-muted">Brief notes help the counter staff prepare your documents faster.</small>
            </div>

            <div class="card mb-4" style="background:#f8fafc; border-style:dashed;">
                <h4 style="font-size:0.95rem; margin-bottom:0.5rem;">ℹ️ Virtual Queue Instructions:</h4>
                <ul style="font-size:0.88rem; color:var(--text-muted); padding-left:1.25rem; line-height:1.6;">
                    <li>Once generated, keep your token page or number handy.</li>
                    <li>You can monitor the live queue progress on your phone or on the public display screen.</li>
                    <li>Proceed to your designated counter only when your token is marked <strong>Serving</strong>.</li>
                </ul>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                ⚡ Issue My Digital Token &rarr;
            </button>
        </form>

        <div class="text-center mt-3">
            <a href="dashboard.php" class="text-muted">&larr; Back to My Dashboard</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
