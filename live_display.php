<?php
$pageTitle = "Public Live Queue Board";
require_once __DIR__ . '/config/functions.php';

// Initial server-side query for serving & waiting tokens
$serving = [];
$waiting = [];

if ($pdo) {
    try {
        $servingStmt = $pdo->query("
            SELECT t.id, t.token_number, t.counter_number, s.name as service_name
            FROM tokens t
            JOIN services s ON t.service_id = s.id
            WHERE t.status = 'Serving'
            ORDER BY t.counter_number ASC
        ");
        $serving = $servingStmt->fetchAll();

        $waitingStmt = $pdo->query("
            SELECT t.id, t.token_number, t.counter_number, s.name as service_name, t.created_at
            FROM tokens t
            JOIN services s ON t.service_id = s.id
            WHERE t.status = 'Waiting'
            ORDER BY t.created_at ASC
            LIMIT 12
        ");
        $waiting = $waitingStmt->fetchAll();
    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📺 Live Queue Display - QueueLess</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="live-board">

    <!-- Header bar -->
    <header class="board-header">
        <div class="board-title">
            <span style="font-size:2rem;">⚡</span>
            <div>
                <h1 style="font-size:1.6rem; color:#ffffff; margin:0; line-height:1.1;">QUEUELESS VIRTUAL DISPLAY</h1>
                <p style="color:#94a3b8; font-size:0.85rem; margin:0;">Live Counter Queue & Token Announcements</p>
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:2rem;">
            <button type="button" id="audioToggleBtn" class="btn btn-sm btn-outline" style="color:#cbd5e1; border-color:#475569;" onclick="toggleAudioChime()">
                🔊 Audio Alerts: ON
            </button>
            <div class="text-right">
                <div class="board-clock" id="liveClock">--:--:--</div>
                <div style="font-size:0.8rem; color:#94a3b8;"><?= date('l, d F Y') ?></div>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="board-content">
        <!-- Left Panel: Currently Serving -->
        <section class="board-panel">
            <div class="board-panel-title" style="color:#34d399;">
                <span>🟢</span> NOW SERVING AT COUNTERS
            </div>

            <div class="serving-cards-grid" id="servingGrid">
                <?php if (empty($serving)): ?>
                    <div style="grid-column: 1 / -1; display:flex; align-items:center; justify-content:center; flex-direction:column; min-height:280px; color:#64748b;">
                        <span style="font-size:3rem; margin-bottom:0.5rem;">☕</span>
                        <h3>All Counters Currently Idle</h3>
                        <p style="color:#64748b;">Next waiting tokens will be called shortly</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($serving as $srv): ?>
                        <div class="serving-card">
                            <div class="serving-counter-tag">COUNTER <?= htmlspecialchars($srv['counter_number']) ?></div>
                            <div class="serving-token-num"><?= htmlspecialchars($srv['token_number']) ?></div>
                            <div class="serving-service-tag"><?= htmlspecialchars($srv['service_name']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Right Panel: Next in Line / Waiting -->
        <section class="board-panel" style="background:#131c2e;">
            <div class="board-panel-title" style="color:#fbbf24; justify-content:space-between;">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <span>⏳</span> NEXT IN LINE
                </div>
                <span class="badge badge-warning" id="waitingBadgeCount" style="font-size:0.9rem; padding:0.3rem 0.8rem;">
                    <?= count($waiting) ?> Waiting
                </span>
            </div>

            <div class="waiting-list" id="waitingList">
                <?php if (empty($waiting)): ?>
                    <div style="text-align:center; padding:3rem 1rem; color:#64748b;">
                        <p>No waiting tokens in queue.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($waiting as $w): ?>
                        <div class="waiting-item">
                            <div>
                                <div class="waiting-token-no"><?= htmlspecialchars($w['token_number']) ?></div>
                                <div class="waiting-meta"><?= htmlspecialchars($w['service_name']) ?></div>
                            </div>
                            <div class="text-right">
                                <span class="badge badge-secondary" style="background:#334155; color:#f8fafc;">
                                    Counter <?= htmlspecialchars($w['counter_number']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Bottom Marquee Ticker -->
    <footer style="background:#090d16; padding:0.85rem 2rem; border-top:1px solid #1e293b; color:#94a3b8; font-size:0.85rem; display:flex; justify-content:space-between;">
        <div>
            📢 <strong>Notice:</strong> Please present your token slip or digital token on your mobile screen when called.
        </div>
        <div>
            QueueLess Virtual Queue System &bull; BCA Semester 3 &bull; Palakshi Durge & Pragati Chauhan
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
    <script>
    let audioEnabled = true;
    let previousServingTokens = [];

    function toggleAudioChime() {
        audioEnabled = !audioEnabled;
        const btn = document.getElementById('audioToggleBtn');
        btn.textContent = audioEnabled ? '🔊 Audio Alerts: ON' : '🔈 Audio Alerts: OFF';
        btn.style.color = audioEnabled ? '#cbd5e1' : '#64748b';
    }

    // Dynamic Live Polling function
    function pollLiveQueue() {
        fetch('api/live_queue.php')
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;

                // 1. Check if new token was called
                const currentServingTokens = (data.serving || []).map(item => item.token_number);
                const hasNewCall = currentServingTokens.some(tkn => !previousServingTokens.includes(tkn));
                
                if (hasNewCall && previousServingTokens.length > 0 && audioEnabled) {
                    playTokenCallChime();
                }
                previousServingTokens = currentServingTokens;

                // 2. Render Serving Cards
                const servingGrid = document.getElementById('servingGrid');
                if (data.serving && data.serving.length > 0) {
                    let html = '';
                    data.serving.forEach(item => {
                        html += `
                            <div class="serving-card">
                                <div class="serving-counter-tag">COUNTER ${escapeHtml(item.counter_number)}</div>
                                <div class="serving-token-num">${escapeHtml(item.token_number)}</div>
                                <div class="serving-service-tag">${escapeHtml(item.service_name)}</div>
                            </div>
                        `;
                    });
                    servingGrid.innerHTML = html;
                } else {
                    servingGrid.innerHTML = `
                        <div style="grid-column: 1 / -1; display:flex; align-items:center; justify-content:center; flex-direction:column; min-height:280px; color:#64748b;">
                            <span style="font-size:3rem; margin-bottom:0.5rem;">☕</span>
                            <h3>All Counters Currently Idle</h3>
                            <p style="color:#64748b;">Next waiting tokens will be called shortly</p>
                        </div>
                    `;
                }

                // 3. Render Waiting List
                const waitingList = document.getElementById('waitingList');
                const badgeCount = document.getElementById('waitingBadgeCount');
                if (badgeCount) badgeCount.textContent = (data.waiting ? data.waiting.length : 0) + ' Waiting';

                if (data.waiting && data.waiting.length > 0) {
                    let wHtml = '';
                    data.waiting.forEach(w => {
                        wHtml += `
                            <div class="waiting-item">
                                <div>
                                    <div class="waiting-token-no">${escapeHtml(w.token_number)}</div>
                                    <div class="waiting-meta">${escapeHtml(w.service_name)}</div>
                                </div>
                                <div class="text-right">
                                    <span class="badge badge-secondary" style="background:#334155; color:#f8fafc;">
                                        Counter ${escapeHtml(w.counter_number)}
                                    </span>
                                </div>
                            </div>
                        `;
                    });
                    waitingList.innerHTML = wHtml;
                } else {
                    waitingList.innerHTML = `
                        <div style="text-align:center; padding:3rem 1rem; color:#64748b;">
                            <p>No waiting tokens in queue.</p>
                        </div>
                    `;
                }
            })
            .catch(err => console.error('Error fetching live queue:', err));
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    // Run poll every 3.5 seconds
    setInterval(pollLiveQueue, 3500);
    </script>
</body>
</html>
