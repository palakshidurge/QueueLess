<?php
$pageTitle = "Manage Services";
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$error = '';
$editService = null;

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$delId]);
    setFlash('success', 'Service department deleted successfully.');
    header('Location: services.php');
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $toggleId = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE services SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $stmt->execute([$toggleId]);
    setFlash('info', 'Service status updated.');
    header('Location: services.php');
    exit;
}

// Handle Edit Mode Load
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$editId]);
    $editService = $stmt->fetch();
}

// Handle Form Submission (Add or Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['service_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $counter = (int)($_POST['counter_number'] ?? 1);
    $estimatedTime = (int)($_POST['estimated_time'] ?? 10);
    $status = $_POST['status'] ?? 'active';
    $desc = trim($_POST['description'] ?? '');

    if (empty($name) || empty($code)) {
        $error = "Service name and prefix code are required.";
    } else {
        if ($id > 0) {
            // Update
            $stmt = $pdo->prepare("
                UPDATE services 
                SET name = ?, code = ?, counter_number = ?, estimated_time = ?, status = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $code, $counter, $estimatedTime, $status, $desc, $id]);
            setFlash('success', "Service '{$name}' updated successfully.");
        } else {
            // Check unique code
            $check = $pdo->prepare("SELECT id FROM services WHERE code = ?");
            $check->execute([$code]);
            if ($check->fetch()) {
                $error = "A service with code '{$code}' already exists.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO services (name, code, counter_number, estimated_time, status, description, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$name, $code, $counter, $estimatedTime, $status, $desc]);
                setFlash('success', "New service '{$name}' added successfully.");
            }
        }

        if (empty($error)) {
            header('Location: services.php');
            exit;
        }
    }
}

// Fetch all services
$services = [];
if ($pdo) {
    $services = $pdo->query("SELECT * FROM services ORDER BY counter_number ASC")->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-3">
    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="d-flex justify-between align-center mb-4 flex-wrap" style="gap:1rem;">
        <div>
            <h2>🏢 Manage Service Counters</h2>
            <p>Configure university departments, counter numbers, and estimated wait durations</p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger mb-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="grid-3 mb-4" style="grid-template-columns: 1fr 2fr;">
        <!-- Left Column: Add / Edit Form -->
        <div class="card">
            <h3 style="font-size:1.25rem; margin-bottom:1rem;">
                <?= $editService ? '✏️ Edit Service' : '➕ Add New Service' ?>
            </h3>

            <form method="POST" action="services.php">
                <?php if ($editService): ?>
                    <input type="hidden" name="service_id" value="<?= $editService['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="name">Service / Department Name</label>
                    <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($editService['name'] ?? '') ?>" placeholder="e.g. Document Verification" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="code">Prefix Code</label>
                        <input type="text" id="code" name="code" class="form-control" value="<?= htmlspecialchars($editService['code'] ?? '') ?>" placeholder="DOC" maxlength="6" required style="text-transform:uppercase;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="counter_number">Counter #</label>
                        <input type="number" id="counter_number" name="counter_number" class="form-control" value="<?= htmlspecialchars($editService['counter_number'] ?? '1') ?>" min="1" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="estimated_time">Est. Minutes / Token</label>
                        <input type="number" id="estimated_time" name="estimated_time" class="form-control" value="<?= htmlspecialchars($editService['estimated_time'] ?? '10') ?>" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="active" <?= ($editService && $editService['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editService && $editService['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" placeholder="Brief overview of duties conducted at this counter..."><?= htmlspecialchars($editService['description'] ?? '') ?></textarea>
                </div>

                <div style="display:flex; gap:0.5rem;">
                    <button type="submit" class="btn btn-primary btn-block">
                        <?= $editService ? 'Update Service' : 'Create Service' ?>
                    </button>
                    <?php if ($editService): ?>
                        <a href="services.php" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Right Column: Services Table -->
        <div class="card">
            <div class="card-header">
                <h3>Department Counters List (<?= count($services) ?>)</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Counter</th>
                            <th>Code</th>
                            <th>Service Name</th>
                            <th>Est. Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($services)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No services found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($services as $s): ?>
                                <tr>
                                    <td><strong>Counter <?= htmlspecialchars($s['counter_number']) ?></strong></td>
                                    <td><span class="badge badge-secondary"><?= htmlspecialchars($s['code']) ?></span></td>
                                    <td>
                                        <strong><?= htmlspecialchars($s['name']) ?></strong>
                                        <div class="text-muted" style="font-size:0.8rem;"><?= htmlspecialchars($s['description']) ?></div>
                                    </td>
                                    <td><?= (int)$s['estimated_time'] ?> min</td>
                                    <td>
                                        <a href="services.php?toggle=<?= $s['id'] ?>" title="Click to toggle">
                                            <?= $s['status'] === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:0.35rem;">
                                            <a href="services.php?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                            <a href="services.php?delete=<?= $s['id'] ?>" class="btn btn-sm btn-outline text-danger" onclick="return confirm('Delete this service? This will delete all associated tokens.');">Del</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
