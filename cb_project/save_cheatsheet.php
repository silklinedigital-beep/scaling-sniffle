<?php
// =============================================================
// save_cheatsheet.php — POST endpoint
// Called after user downloads free cheatsheet.
// Calls Render.com /api/cheatsheet server-side and saves the PDF
// so the user can re-download from their dashboard at any time.
// =============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !$_SESSION['is_verified']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']); exit;
}

$resultId = (int)($_SESSION['result_id'] ?? 0);
if (!$resultId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No result in session']); exit;
}

// Check if already saved
$stmt = db()->prepare('SELECT cheatsheet_path FROM assessment_results WHERE id = ? AND user_id = ?');
$stmt->execute([$resultId, $_SESSION['user_id']]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Result not found']); exit;
}

if ($row['cheatsheet_path']) {
    // Already saved
    echo json_encode(['success' => true, 'already_saved' => true]); exit;
}

// Build payload for Render.com
$fullRow = db()->prepare('
    SELECT ar.*, u.first_name, u.last_name, u.email
    FROM assessment_results ar
    JOIN users u ON u.id = ar.user_id
    WHERE ar.id = ?
')->execute([$resultId]);
// Re-fetch with join
$stmt2 = db()->prepare('
    SELECT ar.*, u.first_name, u.last_name, u.email
    FROM assessment_results ar
    JOIN users u ON u.id = ar.user_id
    WHERE ar.id = ? AND ar.user_id = ?
');
$stmt2->execute([$resultId, $_SESSION['user_id']]);
$fullRow = $stmt2->fetch();

if (!$fullRow) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Result not found']); exit;
}

$user    = ['first_name' => $fullRow['first_name'], 'last_name' => $fullRow['last_name'], 'email' => $fullRow['email']];
$payload = buildRenderPayload($fullRow, $user);

// Call Render.com
$pdfBinary = callRenderApi('/api/cheatsheet', $payload);

if ($pdfBinary === false) {
    // Not fatal — the user already got the client-side download
    // We just couldn't save a server copy
    echo json_encode(['success' => true, 'saved' => false, 'note' => 'Client download succeeded; server copy pending']); exit;
}

// Save to disk
if (!is_dir(CHEATSHEETS_DIR)) mkdir(CHEATSHEETS_DIR, 0750, true);
$filename = 'cheatsheet_' . $_SESSION['user_id'] . '_' . $resultId . '.pdf';
$path     = CHEATSHEETS_DIR . '/' . $filename;
file_put_contents($path, $pdfBinary);

// Update DB
db()->prepare('
    UPDATE assessment_results
    SET cheatsheet_path = ?, cheatsheet_saved_at = NOW()
    WHERE id = ?
')->execute(['cheatsheets/' . $filename, $resultId]);

echo json_encode(['success' => true, 'saved' => true]);
