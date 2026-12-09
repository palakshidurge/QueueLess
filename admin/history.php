<?php
$pageTitle = "Queue Records & History";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

// Safely prepare CSV values against spreadsheet formula injection
function safeCsvValue($value) {
    $value = (string)($value ?? '');

    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        $value = "'" . $value;
    }

    return $value;
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    try {
        $exportStmt = $pdo->query("
            SELECT
                t.token_number,
                s.name AS service_name,
                t.counter_number,
                u.full_name AS user_name,
                u.phone AS user_phone,
                t.status,
                t.notes,
                t.created_at,
                t.called_at,
                t.completed_at
            FROM tokens t
            JOIN services s ON t.service_id = s.id
            JOIN users u ON t.user_id = u.id
            ORDER BY t.created_at DESC
        ");

        // Send CSV headers
        header('Content-Type: text/csv; charset=UTF-8');
        header(
            'Content-Disposition: attachment; filename="QueueLess_History_' .
            date('Y-m-d') . '.csv"'
        );
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');

        $output = fopen('php://output', 'w');

        if ($output === false) {
            throw new RuntimeException('Unable to open CSV output.');
        }

        // UTF-8 BOM for spreadsheet compatibility
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, [
            'Token Number',
            'Service Name',
            'Counter',
            'Visitor Name',
            'Visitor Phone',
            'Status',
            'Notes',
            'Created At',
            'Called At',
            'Completed At'
        ]);

        while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {

            $csvRow = [];

            foreach ($row as $value) {
                $csvRow[] = safeCsvValue($value);
            }

            fputcsv($output, $csvRow);
        }

        fclose($output);
        exit;

    } catch (Throwable $e) {
        error_log('History CSV export error: ' . $e->getMessage());

        if (!headers_sent()) {
            header('Location: history.php');
        }

        exit;
    }
}

// Filters
$serviceFilter = filter_input(
    INPUT_GET,
    'service_id',
    FILTER_VALIDATE_INT
);

$serviceFilter = ($serviceFilter && $serviceFilter > 0)
    ? $serviceFilter
    : 0;

$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$allowedStatuses = [
    'Completed',
    'Waiting',
    'Serving',
    'Skipped'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Limit search length
$search = mb_substr($search, 0, 100);

$history = [];
$servicesList = [];
$error = '';

try {

    // Build history query
    $query = "
        SELECT
            t.*,
            s.name AS service_name,
            s.code AS service_code,
            u.full_name AS user_name,
            u.phone AS user_phone
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE 1 = 1
    ";

    $params = [];

    if ($serviceFilter > 0) {
        $query .= " AND t.service_id = ?";
        $params[] = $serviceFilter;
    }

    if ($statusFilter !== '') {
        $query .= " AND t.status = ?";
        $params[] = $statusFilter;
    }

    if ($search !== '') {
        $query .= "
            AND (
                t.token_number LIKE ?
                OR u.full_name LIKE ?
                OR u.phone LIKE ?
            )
        ";

        $like = '%' . $search . '%';

        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $query .= " ORDER BY t.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch services for dropdown
    $servicesStmt = $pdo->query("
        SELECT id, name
        FROM services
        ORDER BY counter_number ASC
    ");

    $servicesList = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('History page database error: ' . $e->getMessage());

    $error = 'Unable to load queue history. Please try again.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap"
         style="gap:1rem;">

        <div>
            <h2>📜 Token Records & Historical Logs</h2>
            <p>
                Audit trail of all generated virtual tokens,
                completion times, and service metrics
            </p>
        </div>

        <div>
            <a href="history.php?export=csv" class="btn btn-outline">
                📥 Export to CSV
            </a>
        </div>

    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger mb-3">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card mb-4" style="padding:1.25rem;">

        <form method="GET" action="history.php"
              class="grid-4" style="align-items:flex-end;">

            <div class="form-group mb-0">

                <label class="form-label" for="search">
                    Search Query
                </label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    class="form-control"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Token #, Student name..."
                    maxlength="100"
                >

            </div>

            <div class="form-group mb-0">

                <label class="form-label" for="service_id">
                    Filter by Department
                </label>

                <select name="service_id" id="service_id"
                        class="form-control">

                    <option value="">All Services</option>

                    <?php foreach ($servicesList as $s): ?>

                        <option
                            value="<?= (int)$s['id'] ?>"
                            <?= ($serviceFilter === (int)$s['id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group mb-0">

                <label class="form-label" for="status">
                    Filter by Status
                </label>

                <select name="status" id="status" class="form-control">

                    <option value="">All Statuses</option>

                    <option value="Completed"
                        <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>
                        Completed
                    </option>

                    <option value="Waiting"
                        <?= $statusFilter === 'Waiting' ? 'selected' : '' ?>>
                        Waiting
                    </option>

                    <option value="Serving"
                        <?= $statusFilter === 'Serving' ? 'selected' : '' ?>>
                        Serving
                    </option>

                    <option value="Skipped"
                        <?= $statusFilter === 'Skipped' ? 'selected' : '' ?>>
                        Skipped
                    </option>

                </select>

            </div>

            <div>
                <button type="submit" class="btn btn-primary btn-block">
                    Filter Records
                </button>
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
                            <td colspan="8"
                                class="text-center py-4 text-muted">
                                No records matching selected criteria.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($history as $h): ?>

                            <tr>

                                <td>
                                    <strong style="color:var(--primary); font-size:1.05rem;">
                                        <?= htmlspecialchars($h['token_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>

                                <td>

                                    <strong>
                                        <?= htmlspecialchars($h['user_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>

                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <?= htmlspecialchars($h['user_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </div>

                                </td>

                                <td>
                                    <?= htmlspecialchars($h['service_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    Counter
                                    <?= htmlspecialchars((string)($h['counter_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= formatStatusBadge($h['status']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(formatDate($h['created_at']), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= !empty($h['completed_at'])
                                        ? htmlspecialchars(formatTime($h['completed_at']), ENT_QUOTES, 'UTF-8')
                                        : '—'
                                    ?>
                                </td>

                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($h['notes'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                                    </small>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
