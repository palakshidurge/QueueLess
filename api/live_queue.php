<?php
/**
 * QueueLess - Real-time Queue API Endpoint
 * Returns JSON of currently serving and waiting tokens for today
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if (!$pdo) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

try {
    // 1. Fetch currently serving tokens
    $servingStmt = $pdo->query("
        SELECT t.id, t.token_number, t.counter_number, t.called_at, s.name as service_name, s.code as service_code, u.full_name as user_name
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status = 'Serving'
        ORDER BY t.called_at DESC
    ");
    $serving = $servingStmt->fetchAll();

    // 2. Fetch waiting tokens (up to 15 next in queue)
    $waitingStmt = $pdo->query("
        SELECT t.id, t.token_number, t.counter_number, t.created_at, s.name as service_name, s.code as service_code, u.full_name as user_name
        FROM tokens t
        JOIN services s ON t.service_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status = 'Waiting'
        ORDER BY t.created_at ASC
        LIMIT 15
    ");
    $waiting = $waitingStmt->fetchAll();

    // 3. Overall counts for today
    $countsStmt = $pdo->query("
        SELECT 
            SUM(CASE WHEN status = 'Waiting' THEN 1 ELSE 0 END) as total_waiting,
            SUM(CASE WHEN status = 'Serving' THEN 1 ELSE 0 END) as total_serving,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as total_completed
        FROM tokens 
        WHERE DATE(created_at) = CURRENT_DATE()
    ");
    $counts = $countsStmt->fetch();

    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'serving' => $serving,
        'waiting' => $waiting,
        'counts' => [
            'waiting' => (int)($counts['total_waiting'] ?? 0),
            'serving' => (int)($counts['total_serving'] ?? 0),
            'completed' => (int)($counts['total_completed'] ?? 0)
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
