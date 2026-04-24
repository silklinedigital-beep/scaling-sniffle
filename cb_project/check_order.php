<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');
requireVerified();

$sessionId = $_GET['session_id'] ?? '';
if (!$sessionId) { echo json_encode(['fulfilled' => false]); exit; }

$stmt = db()->prepare("
    SELECT o.status, rd.email_sent
    FROM orders o
    LEFT JOIN report_deliveries rd ON rd.order_id = o.id
    WHERE o.stripe_session_id = ? AND o.user_id = ?
");
$stmt->execute([$sessionId, $_SESSION['user_id']]);
$row = $stmt->fetch();

echo json_encode([
    'fulfilled' => $row && $row['status'] === 'fulfilled' && $row['email_sent']
]);
