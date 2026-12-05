<?php
$adminCurrentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-subnav mb-4" style="background:#ffffff; border:1px solid var(--border-color); border-radius:var(--radius-md); padding:0.5rem 1rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
        <span style="font-weight:800; font-size:0.95rem; color:var(--primary); margin-right:0.5rem;">⚙️ Admin Menu:</span>
        <a href="index.php" class="btn btn-sm <?= $adminCurrentPage === 'index.php' ? 'btn-primary' : 'btn-outline' ?>">📊 Dashboard</a>
        <a href="counters.php" class="btn btn-sm <?= $adminCurrentPage === 'counters.php' ? 'btn-primary' : 'btn-outline' ?>">📢 Counter Station</a>
        <a href="queue.php" class="btn btn-sm <?= $adminCurrentPage === 'queue.php' ? 'btn-primary' : 'btn-outline' ?>">👥 Active Queue</a>
        <a href="services.php" class="btn btn-sm <?= $adminCurrentPage === 'services.php' ? 'btn-primary' : 'btn-outline' ?>">🏢 Services</a>
        <a href="history.php" class="btn btn-sm <?= $adminCurrentPage === 'history.php' ? 'btn-primary' : 'btn-outline' ?>">📜 History & Records</a>
        <a href="users.php" class="btn btn-sm <?= $adminCurrentPage === 'users.php' ? 'btn-primary' : 'btn-outline' ?>">👤 Users</a>
    </div>

    <div style="display:flex; align-items:center; gap:0.5rem;">
        <a href="../live_display.php" target="_blank" class="btn btn-sm btn-outline text-primary">📺 Fullscreen Board</a>
        <a href="../index.php" class="btn btn-sm btn-outline">Exit Admin</a>
    </div>
</div>
