<?php
$pageTitle = "Queue Records & History";
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="QueueLess_History_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Token Number', 'Service Name', 'Counter', 'Visitor Name', 'Visitor Phone', 'Status', 'Notes', 'Created At', 'Called At', 'Completed At']);

    $exportStmt = $pdo->query("
        SELECT t.token_number, s.name as service_name, t.counter_number, u.full_name as user_name, u.phone as user_phone, t.status, t.notes, t.created_at, t.called_at, t.completed_at
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
    ");
    while ($row = $exportStmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// Filters
$serviceFilter = (int)($_GET['service_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT t.*, s.name as service_name, s.code as service_code, u.full_name as user_name, u.phone as user_phone
    FROM tokens t
    JOIN services s ON t.service_id = s.id
    JOIN users u ON t.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($serviceFilter > 0) {
    $query .= " AND t.service_id = ?";
    $params[] = $serviceFilter;
}

if (!empty($statusFilter)) {
    $query .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if (!empty($search)) {
    $query .= " AND (t.token_number LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY t.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$history = $stmt->fetchAll();

// Fetch services for dropdown
$servicesList = $pdo->query("SELECT id, name FROM services ORDER BY counter_number ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">
    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>📜 Token Records & Historical Logs</h2>
            <p>Audit trail of all generated virtual tokens, completion times, and service metrics</p>
        </div>
        <div>
            <a href="history.php?export=csv" class="btn btn-outline">📥 Export to CSV</a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4" style="padding:1.25rem;">
        <form method="GET" action="history.php" class="grid-4" style="align-items:flex-end;">
            <div class="form-group mb-0">
                <label class="form-label">Search Query</label>
                <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Token #, Student name...">
            </div>

            <div class="form-group mb-0">
                <label class="form-label">Filter by Department</label>
                <select name="service_id" class="form-control">
                    <option value="">All Services</option>
                    <?php foreach ($servicesList as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($serviceFilter === (int)$s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mb-0">
                <label class="form-label">Filter by Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Waiting" <?= $statusFilter === 'Waiting' ? 'selected' : '' ?>>Waiting</option>
                    <option value="Serving" <?= $statusFilter === 'Serving' ? 'selected' : '' ?>>Serving</option>
                    <option value="Skipped" <?= $statusFilter === 'Skipped' ? 'selected' : '' ?>>Skipped</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-primary btn-block">Filter Records</button>
            </div>
        </form>
    </div>

    <!-- History Table -->
    <div class="card">
        <div class="card-header">
            <h3>Archived Tokens (<?= count($history) ?> records)</h3>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Token #</th>
                        <th>Student / User</th>
                        <th>Department</th>
                        <th>Counter</th>
                        <th>Status</th>
                        <th>Issued Date/Time</th>
                        <th>Completed Time</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No records matching selected criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><strong style="color:var(--primary); font-size:1.05rem;"><?= htmlspecialchars($h['token_number']) ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($h['user_name']) ?></strong>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($h['user_phone']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($h['service_name']) ?></td>
                                <td>Counter <?= htmlspecialchars($h['counter_number']) ?></td>
                                <td><?= formatStatusBadge($h['status']) ?></td>
                                <td><?= formatDate($h['created_at']) ?></td>
                                <td><?= $h['completed_at'] ? formatTime($h['completed_at']) : '—' ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($h['notes'] ?: '—') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
