<?php
$pageTitle = "Manage Services";

require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$error = '';
$editService = null;
$services = [];

// Generate CSRF token
if (empty($_SESSION['services_csrf_token'])) {
    $_SESSION['services_csrf_token'] = bin2hex(random_bytes(32));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['services_csrf_token'], $csrfToken)
    ) {
        setFlash('danger', 'Invalid request. Please try again.');
        header('Location: services.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {

        // Delete service
        if ($action === 'delete') {

            $delId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);

            if (!$delId || $delId <= 0) {
                setFlash('danger', 'Invalid service ID.');
            } else {

                // Prevent deletion if tokens are associated with this service
                $check = $pdo->prepare("
                    SELECT COUNT(*) FROM tokens WHERE service_id = ?
                ");
                $check->execute([$delId]);

                if ((int)$check->fetchColumn() > 0) {
                    setFlash(
                        'warning',
                        'This service cannot be deleted because it has associated token records. You can deactivate it instead.'
                    );
                } else {

                    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
                    $stmt->execute([$delId]);

                    if ($stmt->rowCount() > 0) {
                        setFlash('success', 'Service department deleted successfully.');
                    } else {
                        setFlash('warning', 'Service not found.');
                    }
                }
            }

            header('Location: services.php');
            exit;
        }

        // Toggle service status
        if ($action === 'toggle') {

            $toggleId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);

            if (!$toggleId || $toggleId <= 0) {
                setFlash('danger', 'Invalid service ID.');
            } else {

                $stmt = $pdo->prepare("
                    UPDATE services
                    SET status = IF(status = 'active', 'inactive', 'active')
                    WHERE id = ?
                ");

                $stmt->execute([$toggleId]);

                if ($stmt->rowCount() > 0) {
                    setFlash('info', 'Service status updated.');
                } else {
                    setFlash('warning', 'Service not found or its status is unchanged.');
                }
            }

            header('Location: services.php');
            exit;
        }

        // Add or update service
        if ($action === 'save') {

            $id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT) ?: 0;

            $name = trim($_POST['name'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $counter = filter_input(INPUT_POST, 'counter_number', FILTER_VALIDATE_INT);
            $estimatedTime = filter_input(INPUT_POST, 'estimated_time', FILTER_VALIDATE_INT);
            $status = $_POST['status'] ?? 'active';
            $desc = trim($_POST['description'] ?? '');

            // Validate input
            if ($name === '' || $code === '') {
                $error = "Service name and prefix code are required.";
            } elseif (strlen($name) > 150) {
                $error = "Service name is too long.";
            } elseif (!preg_match('/^[A-Z0-9]{1,6}$/', $code)) {
                $error = "Prefix code must contain 1–6 letters or numbers.";
            } elseif (!$counter || $counter < 1) {
                $error = "Enter a valid counter number.";
            } elseif (!$estimatedTime || $estimatedTime < 1) {
                $error = "Estimated time must be at least 1 minute.";
            } elseif (!in_array($status, ['active', 'inactive'], true)) {
                $error = "Invalid service status.";
            } elseif (strlen($desc) > 1000) {
                $error = "Description is too long.";
            } else {

                // Check duplicate code, excluding the current service when editing
                $check = $pdo->prepare("
                    SELECT id
                    FROM services
                    WHERE code = ? AND id != ?
                    LIMIT 1
                ");

                $check->execute([$code, $id]);

                if ($check->fetch()) {
                    $error = "A service with code '{$code}' already exists.";
                } else {

                    if ($id > 0) {

                        // Confirm service exists
                        $exists = $pdo->prepare("
                            SELECT id FROM services WHERE id = ? LIMIT 1
                        ");
                        $exists->execute([$id]);

                        if (!$exists->fetch()) {
                            $error = "The service you are trying to edit does not exist.";
                        } else {

                            $stmt = $pdo->prepare("
                                UPDATE services
                                SET name = ?,
                                    code = ?,
                                    counter_number = ?,
                                    estimated_time = ?,
                                    status = ?,
                                    description = ?
                                WHERE id = ?
                            ");

                            $stmt->execute([
                                $name,
                                $code,
                                $counter,
                                $estimatedTime,
                                $status,
                                $desc,
                                $id
                            ]);

                            setFlash('success', "Service '{$name}' updated successfully.");
                        }

                    } else {

                        $stmt = $pdo->prepare("
                            INSERT INTO services
                                (name, code, counter_number, estimated_time, status, description, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, NOW())
                        ");

                        $stmt->execute([
                            $name,
                            $code,
                            $counter,
                            $estimatedTime,
                            $status,
                            $desc
                        ]);

                        setFlash('success', "New service '{$name}' added successfully.");
                    }
                }
            }

            if ($error === '') {
                header('Location: services.php');
                exit;
            }

            // Preserve entered values if validation fails
            $editService = [
                'id' => $id,
                'name' => $name,
                'code' => $code,
                'counter_number' => $counter,
                'estimated_time' => $estimatedTime,
                'status' => $status,
                'description' => $desc
            ];
        }

    } catch (PDOException $e) {
        error_log('Service management error: ' . $e->getMessage());
        $error = 'Unable to complete the operation. Please try again.';
    }
}

// Load edit form using GET (read-only)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {

    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT * FROM services WHERE id = ? LIMIT 1
            ");
            $stmt->execute([$editId]);
            $editService = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$editService) {
                setFlash('warning', 'Service not found.');
                header('Location: services.php');
                exit;
            }

        } catch (PDOException $e) {
            error_log('Service edit fetch error: ' . $e->getMessage());
            $error = 'Unable to load service details.';
        }
    }
}

// Fetch all services
try {
    $stmt = $pdo->query("
        SELECT * FROM services
        ORDER BY counter_number ASC
    ");

    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Service list fetch error: ' . $e->getMessage());
    $error = 'Unable to load services.';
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
        <div class="alert alert-danger mb-3">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="grid-3 mb-4" style="grid-template-columns: 1fr 2fr;">

        <!-- Add / Edit Form -->
        <div class="card">

            <h3 style="font-size:1.25rem; margin-bottom:1rem;">
                <?= $editService ? '✏️ Edit Service' : '➕ Add New Service' ?>
            </h3>

            <form method="POST" action="services.php">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['services_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="action" value="save">

                <?php if ($editService): ?>
                    <input type="hidden" name="service_id"
                        value="<?= (int)$editService['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="name">
                        Service / Department Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="<?= htmlspecialchars($editService['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="e.g. Document Verification"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="grid-2">

                    <div class="form-group">
                        <label class="form-label" for="code">
                            Prefix Code
                        </label>

                        <input
                            type="text"
                            id="code"
                            name="code"
                            class="form-control"
                            value="<?= htmlspecialchars($editService['code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="DOC"
                            maxlength="6"
                            pattern="[A-Za-z0-9]{1,6}"
                            required
                            style="text-transform:uppercase;"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="counter_number">
                            Counter #
                        </label>

                        <input
                            type="number"
                            id="counter_number"
                            name="counter_number"
                            class="form-control"
                            value="<?= htmlspecialchars((string)($editService['counter_number'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>"
                            min="1"
                            required
                        >
                    </div>

                </div>

                <div class="grid-2">

                    <div class="form-group">
                        <label class="form-label" for="estimated_time">
                            Est. Minutes / Token
                        </label>

                        <input
                            type="number"
                            id="estimated_time"
                            name="estimated_time"
                            class="form-control"
                            value="<?= htmlspecialchars((string)($editService['estimated_time'] ?? '10'), ENT_QUOTES, 'UTF-8') ?>"
                            min="1"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="status">
                            Status
                        </label>

                        <select id="status" name="status" class="form-control">

                            <option value="active"
                                <?= ($editService && $editService['status'] === 'active') ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="inactive"
                                <?= ($editService && $editService['status'] === 'inactive') ? 'selected' : '' ?>>
                                Inactive
                            </option>

                        </select>
                    </div>

                </div>

                <div class="form-group">
                    <label class="form-label" for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        maxlength="1000"
                        placeholder="Brief overview of duties conducted at this counter..."
                    ><?= htmlspecialchars($editService['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div style="display:flex; gap:0.5rem;">

                    <button type="submit" class="btn btn-primary btn-block">
                        <?= $editService ? 'Update Service' : 'Create Service' ?>
                    </button>

                    <?php if ($editService): ?>
                        <a href="services.php" class="btn btn-outline">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>
        </div>

        <!-- Services Table -->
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
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No services found.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($services as $s): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            Counter <?= (int)$s['counter_number'] ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <span class="badge badge-secondary">
                                            <?= htmlspecialchars($s['code'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </strong>

                                        <div class="text-muted" style="font-size:0.8rem;">
                                            <?= htmlspecialchars($s['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= (int)$s['estimated_time'] ?> min
                                    </td>

                                    <td>

                                        <form method="POST" action="services.php">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['services_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                            <input type="hidden" name="action" value="toggle">

                                            <input type="hidden" name="service_id"
                                                value="<?= (int)$s['id'] ?>">

                                            <button type="submit"
                                                class="btn btn-sm btn-outline"
                                                title="Click to toggle status">

                                                <?php if ($s['status'] === 'active'): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactive</span>
                                                <?php endif; ?>

                                            </button>

                                        </form>

                                    </td>

                                    <td>

                                        <div style="display:flex; gap:0.35rem;">

                                            <a href="services.php?edit=<?= (int)$s['id'] ?>"
                                                class="btn btn-sm btn-outline">
                                                Edit
                                            </a>

                                            <form method="POST" action="services.php"
                                                onsubmit="return confirm('Delete this service? Services with existing tokens cannot be deleted.');">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['services_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                <input type="hidden" name="action" value="delete">

                                                <input type="hidden" name="service_id"
                                                    value="<?= (int)$s['id'] ?>">

                                                <button type="submit"
                                                    class="btn btn-sm btn-outline text-danger">
                                                    Del
                                                </button>

                                            </form>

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
