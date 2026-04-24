<?php
// =============================================================
// download.php
// Serves PDFs securely. Files are behind .htaccess deny-all.
// Only accessible via this script after ownership verification.
// Usage:
//   download.php?type=cheatsheet
//   download.php?type=deepdive&order_id=42
// =============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireVerified();

$type    = $_GET['type']     ?? '';
$orderId = (int)($_GET['order_id'] ?? 0);
$userId  = (int)$_SESSION['user_id'];

if ($type === 'cheatsheet') {
    // Load user's result
    $stmt = db()->prepare('
        SELECT cheatsheet_path, primary_style, secondary_style, profile_payload,
               ordered_scores, dominance_clarity
        FROM assessment_results
        WHERE user_id = ?
        ORDER BY completed_at DESC LIMIT 1
    ');
    $stmt->execute([$userId]);
    $result = $stmt->fetch();

    if (!$result) {
        http_response_code(404); die('No assessment result found. Please complete the assessment first.');
    }

    // If saved copy exists, serve it
    if ($result['cheatsheet_path']) {
        $absPath = REPORTS_DIR . '/' . $result['cheatsheet_path'];
        if (file_exists($absPath)) {
            $name = ucfirst($result['primary_style']) . '-' . ucfirst($result['secondary_style']) . '-Cheatsheet.pdf';
            serveFileDownload($absPath, $name);
        }
    }

    // No saved copy yet — generate it now via Render.com
    $userStmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();

    $resultStmt = db()->prepare('SELECT * FROM assessment_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1');
    $resultStmt->execute([$userId]);
    $fullResult = $resultStmt->fetch();

    $payload   = buildRenderPayload($fullResult, $user);
    $pdfBinary = callRenderApi('/api/cheatsheet', $payload);

    if ($pdfBinary === false) {
        // Render.com unavailable (IP not whitelisted yet in dev).
        // Redirect to assessment page where client-side jsPDF works instead.
        header('Location: ' . SITE_URL . '/assessment.php?cheatsheet=1');
        exit;
    }

    // Save for future downloads
    if (!is_dir(CHEATSHEETS_DIR)) mkdir(CHEATSHEETS_DIR, 0750, true);
    $filename = 'cheatsheet_' . $userId . '_' . $fullResult['id'] . '.pdf';
    $absPath  = CHEATSHEETS_DIR . '/' . $filename;
    file_put_contents($absPath, $pdfBinary);

    db()->prepare('UPDATE assessment_results SET cheatsheet_path = ?, cheatsheet_saved_at = NOW() WHERE id = ?')
        ->execute(['cheatsheets/' . $filename, $fullResult['id']]);

    $name = ucfirst($result['primary_style']) . '-' . ucfirst($result['secondary_style']) . '-Cheatsheet.pdf';
    serveFileDownload($absPath, $name);

} elseif ($type === 'deepdive') {

    if (!$orderId) { http_response_code(400); die('Invalid request.'); }

    // Verify this order belongs to this user and is fulfilled
    $stmt = db()->prepare("
        SELECT o.status, rd.report_path
        FROM orders o
        LEFT JOIN report_deliveries rd ON rd.order_id = o.id
        WHERE o.id = ? AND o.user_id = ? AND o.status = 'fulfilled'
    ");
    $stmt->execute([$orderId, $userId]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(403);
        die('This report is not available. Please check your dashboard or contact support.');
    }

    if (!$row['report_path']) {
        http_response_code(404);
        die('Report file not found. Please contact support at hello@brainpowerrocks.com');
    }

    $absPath = REPORTS_DIR . '/' . $row['report_path'];
    serveFileDownload($absPath, 'CognitiveBlueprint-DeepDive-Report.pdf');

} else {
    http_response_code(400);
    die('Invalid download request.');
}
