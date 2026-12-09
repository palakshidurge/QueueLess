<?php
/**
 * QueueLess - Global Utility Functions
 */

require_once __DIR__ . '/db.php';


/* ==============================
   INPUT SANITIZATION
============================== */

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }

    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}


/* ==============================
   LOGIN SESSION MANAGEMENT
============================== */

function isLoggedIn() {
    return (
        !empty($_SESSION['user_id']) ||
        !empty($_SESSION['admin_id'])
    );
}

function isAdmin() {
    return !empty($_SESSION['admin_id']);
}

function isStudent() {
    return !empty($_SESSION['user_id']) &&
           ($_SESSION['role'] ?? '') === 'user';
}


/* ==============================
   PAGE ACCESS PROTECTION
============================== */

function requireLogin() {

    if (isAdmin()) {
        header('Location: ' . getBasePath() . 'admin_dashboard.php');
        exit;
    }

    if (!isStudent()) {
        setFlash('warning', 'Please login to access this page.');
        header('Location: ' . getBasePath() . 'login.php');
        exit;
    }
}

function requireAdmin() {

    if (!isAdmin()) {
        setFlash('danger', 'Admin access required. Please sign in as an administrator.');
        header('Location: ' . getBasePath() . 'admin_login.php');
        exit;
    }
}


/* ==============================
   CURRENT USER DETAILS
============================== */

function currentUser() {

    if (isAdmin()) {
        return [
            'id' => $_SESSION['admin_id'],
            'name' => $_SESSION['admin_name'] ?? 'Admin',
            'email' => $_SESSION['admin_email'] ?? '',
            'role' => 'admin'
        ];
    }

    if (!isStudent()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? 'User',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => 'user'
    ];
}


/* ==============================
   FLASH MESSAGES
============================== */

function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {

    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }

    return null;
}

function displayFlash() {

    $flash = getFlash();

    if ($flash) {
        $type = htmlspecialchars($flash['type']);
        $msg = htmlspecialchars($flash['message']);

        echo "<div class='alert alert-{$type} fade-in' role='alert'>
                <span>{$msg}</span>
                <button type='button' class='alert-close'
                onclick='this.parentElement.remove();'>&times;</button>
              </div>";
    }
}


/* ==============================
   BASE PATH
============================== */

function getBasePath() {

    $script = $_SERVER['SCRIPT_NAME'] ?? '';

    // Files inside admin and config folders need one-level-up paths.
    if (
        strpos($script, '/admin/') !== false ||
        strpos($script, '/config/') !== false
    ) {
        return '../';
    }

    return '';
}


/* ==============================
   TOKEN GENERATION
============================== */

function generateNextToken($pdo, $service_id, $user_id, $notes = '') {

    try {

        $stmt = $pdo->prepare("
            SELECT *
            FROM services
            WHERE id = ? AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$service_id]);
        $service = $stmt->fetch();

        if (!$service) {
            return [
                'success' => false,
                'error' => 'Selected service is currently inactive or not found.'
            ];
        }

        $seqStmt = $pdo->prepare("
            SELECT MAX(sequence_number) AS max_seq
            FROM tokens
            WHERE service_id = ?
        ");

        $seqStmt->execute([$service_id]);
        $row = $seqStmt->fetch();

        $startSeq = 101;

        $nextSeq = ($row && $row['max_seq'] !== null)
            ? ((int)$row['max_seq'] + 1)
            : $startSeq;

        $tokenNumber = $service['code'] . '-' . $nextSeq;

        $insertStmt = $pdo->prepare("
            INSERT INTO tokens
            (
                token_number,
                sequence_number,
                user_id,
                service_id,
                counter_number,
                status,
                notes,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, 'Waiting', ?, NOW())
        ");

        $insertStmt->execute([
            $tokenNumber,
            $nextSeq,
            $user_id,
            $service['id'],
            $service['counter_number'],
            $notes
        ]);

        $tokenId = $pdo->lastInsertId();

        return [
            'success' => true,
            'token_id' => $tokenId,
            'token_number' => $tokenNumber,
            'service_name' => $service['name']
        ];

    } catch (PDOException $e) {

        return [
            'success' => false,
            'error' => 'Token generation failed. Please try again.'
        ];
    }
}


/* ==============================
   QUEUE POSITION
============================== */

function getQueuePosition($pdo, $tokenId, $serviceId) {

    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS count
        FROM tokens
        WHERE service_id = ?
          AND status = 'Waiting'
          AND id < ?
    ");

    $stmt->execute([$serviceId, $tokenId]);
    $result = $stmt->fetch();

    return (int)($result['count'] ?? 0);
}


/* ==============================
   STATUS BADGE
============================== */

function formatStatusBadge($status) {

    $class = 'badge-secondary';

    switch (strtolower($status)) {

        case 'waiting':
            $class = 'badge-warning';
            break;

        case 'serving':
        case 'in progress':
            $class = 'badge-primary';
            break;

        case 'completed':
            $class = 'badge-success';
            break;

        case 'skipped':
            $class = 'badge-danger';
            break;
    }

    return "<span class='badge {$class}'>" .
        htmlspecialchars($status, ENT_QUOTES, 'UTF-8') .
        "</span>";
}


/* ==============================
   DATE AND TIME FORMATTING
============================== */

function formatTime($datetime) {

    if (!$datetime) {
        return '—';
    }

    return date('h:i A', strtotime($datetime));
}

function formatDate($datetime) {

    if (!$datetime) {
        return '—';
    }

    return date('d M Y, h:i A', strtotime($datetime));
}

?>