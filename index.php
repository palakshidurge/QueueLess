<?php
$pageTitle = "Virtual Queue Management System";
require_once __DIR__ . '/config/functions.php';

// Fetch active services and current waiting counts
$services = [];
$totalWaiting = 0;
$totalServing = 0;

if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY counter_number ASC");
        $services = $stmt->fetchAll();

        $statsStmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN status = 'Waiting' THEN 1 ELSE 0 END) as waiting_count,
                SUM(CASE WHEN status = 'Serving' THEN 1 ELSE 0 END) as serving_count
            FROM tokens 
            WHERE DATE(created_at) = CURRENT_DATE()
        ");
        $stats = $statsStmt->fetch();
        $totalWaiting = (int)($stats['waiting_count'] ?? 0);
        $totalServing = (int)($stats['serving_count'] ?? 0);
    } catch (PDOException $e) {
        // Tables might not be initialized yet
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-center py-5" style="padding: 3.5rem 0 2.5rem;">
    <div style="display:inline-block; background:var(--primary-light); color:var(--primary); font-weight:700; font-size:0.85rem; padding:0.4rem 1.25rem; border-radius:var(--radius-full); margin-bottom:1rem;">
        🚀 Smart Campus & Counter Virtual Queuing
    </div>
    <h1 style="font-size:3rem; font-weight:900; letter-spacing:-0.5px; margin-bottom:1rem; max-width:850px; margin-left:auto; margin-right:auto;">
        Say Goodbye to Long Physical Queues with <span style="color:var(--primary);">QueueLess</span>
    </h1>
    <p style="font-size:1.15rem; max-width:680px; margin:0 auto 2rem; color:var(--text-muted);">
        A computerized virtual queue management system for university departments, fee counters, and offices. Generate digital tokens from your phone or PC and track real-time counter status.
    </p>

    <div class="d-flex justify-between" style="justify-content:center; gap:1rem; flex-wrap:wrap;">
        <?php if (isLoggedIn()): ?>
            <a href="book_token.php" class="btn btn-primary btn-lg">⚡ Get A New Token</a>
            <a href="dashboard.php" class="btn btn-outline btn-lg">View My Active Tokens &rarr;</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-primary btn-lg">Get Started Free</a>
            <a href="login.php" class="btn btn-outline btn-lg">Student / User Login</a>
        <?php endif; ?>
        <a href="live_display.php" target="_blank" class="btn btn-secondary btn-lg">📺 View Public Live Screen</a>
    </div>
</section>

<!-- Quick Token Status Search Box -->
<div class="card mb-5" style="max-width:700px; margin:0 auto 3rem; background:#ffffff; box-shadow:var(--shadow-md); border-color:var(--primary-light);">
    <div style="text-align:center; margin-bottom:1rem;">
        <h3 style="font-size:1.25rem;">🔍 Quick Token Status Tracker</h3>
        <p style="font-size:0.9rem;">Already have a token number? Check your current status instantly without logging in.</p>
    </div>
    <form action="track_token.php" method="GET" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <input type="text" name="token" class="form-control" style="flex:1; min-width:220px;" placeholder="e.g. DOC-101, FEE-201, CERT-301" required>
        <button type="submit" class="btn btn-primary">Track Token</button>
    </form>
</div>

<!-- Live Counters Overview -->
<section class="mb-5">
    <div class="card-header" style="border:none; margin-bottom:1.5rem;">
        <div>
            <h2>🏢 Available Service Counters</h2>
            <p>Real-time availability and estimated processing times</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge badge-warning" style="font-size:0.85rem; padding:0.4rem 0.8rem;">
                ⏳ <?= $totalWaiting ?> Waiting Today
            </span>
            <span class="badge badge-primary" style="font-size:0.85rem; padding:0.4rem 0.8rem;">
                🟢 <?= $totalServing ?> In Service
            </span>
        </div>
    </div>

    <?php if (empty($services)): ?>
        <div class="card text-center p-5">
            <p>No active services found or database has not been initialized yet.</p>
            <div class="mt-3">
                <a href="config/setup.php" class="btn btn-primary">⚡ Initialize Database with Sample Data</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($services as $srv): ?>
                <?php
                // Count waiting for this specific service
                $srvWaiting = 0;
                $servingToken = 'None';
                if ($pdo) {
                    $wStmt = $pdo->prepare("SELECT COUNT(*) FROM tokens WHERE service_id = ? AND status = 'Waiting' AND DATE(created_at) = CURRENT_DATE()");
                    $wStmt->execute([$srv['id']]);
                    $srvWaiting = (int)$wStmt->fetchColumn();

                    $sStmt = $pdo->prepare("SELECT token_number FROM tokens WHERE service_id = ? AND status = 'Serving' ORDER BY called_at DESC LIMIT 1");
                    $sStmt->execute([$srv['id']]);
                    $servingToken = $sStmt->fetchColumn() ?: 'Idle';
                }
                ?>
                <div class="card" style="display:flex; flex-direction:column; justify-content:space-between; position:relative; overflow:hidden;">
                    <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:var(--primary);"></div>
                    <div>
                        <div class="d-flex justify-between align-center mb-2">
                            <span class="badge badge-primary">Counter <?= htmlspecialchars($srv['counter_number']) ?></span>
                            <span style="font-weight:700; color:var(--text-muted); font-size:0.85rem;">Code: <?= htmlspecialchars($srv['code']) ?></span>
                        </div>
                        <h3 style="font-size:1.25rem; margin-bottom:0.5rem;"><?= htmlspecialchars($srv['name']) ?></h3>
                        <p style="font-size:0.9rem; margin-bottom:1.25rem; min-height:48px;"><?= htmlspecialchars($srv['description']) ?></p>
                        
                        <div style="background:#f8fafc; border-radius:var(--radius-md); padding:0.75rem 1rem; margin-bottom:1.25rem; font-size:0.88rem;">
                            <div class="d-flex justify-between mb-1">
                                <span class="text-muted">Now Serving:</span>
                                <strong class="text-success"><?= htmlspecialchars($servingToken) ?></strong>
                            </div>
                            <div class="d-flex justify-between mb-1">
                                <span class="text-muted">In Queue:</span>
                                <strong><?= $srvWaiting ?> waiting</strong>
                            </div>
                            <div class="d-flex justify-between">
                                <span class="text-muted">Est. per token:</span>
                                <span><?= (int)$srv['estimated_time'] ?> mins</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="book_token.php?service_id=<?= $srv['id'] ?>" class="btn btn-primary btn-block">
                            Get Token for <?= htmlspecialchars($srv['code']) ?> &rarr;
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Features & Review 1 Document Highlights -->
<section class="card mb-5" style="background:#ffffff; padding:2.5rem;">
    <div class="text-center mb-4">
        <h2>✨ Why QueueLess?</h2>
        <p>Addressing the real challenges of manual counter queues</p>
    </div>

    <div class="grid-3">
        <div style="padding:1rem;">
            <div style="font-size:2rem; margin-bottom:0.5rem;">⏱️</div>
            <h4 style="margin-bottom:0.5rem;">Zero Physical Standing</h4>
            <p style="font-size:0.92rem;">Users obtain digital tokens online and only report to the counter when their token number is called.</p>
        </div>
        <div style="padding:1rem;">
            <div style="font-size:2rem; margin-bottom:0.5rem;">📊</div>
            <h4 style="margin-bottom:0.5rem;">Live Queue Visibility</h4>
            <p style="font-size:0.92rem;">Track real-time queue position, how many people are ahead, and estimated wait duration directly on your screen.</p>
        </div>
        <div style="padding:1rem;">
            <div style="font-size:2rem; margin-bottom:0.5rem;">🎯</div>
            <h4 style="margin-bottom:0.5rem;">Organized Admin Counter</h4>
            <p style="font-size:0.92rem;">Staff members call next, complete, or skip tokens with 1 click, keeping historical audit logs in MySQL.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
