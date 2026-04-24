<?php
// =============================================================
// save_result.php — POST endpoint
// Called by assessment.php JS after scoring.
// Saves full result to DB. Returns JSON {success, result_id}.
// =============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

// Must be authenticated and verified
if (!isLoggedIn() || !$_SESSION['is_verified']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

// Validate required fields
$required = ['primary', 'secondary', 'dominanceClarity', 'ordered', 'rawAnswers', 'profile'];
foreach ($required as $field) {
    if (!isset($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Missing field: {$field}"]);
        exit;
    }
}

$allowedStyles = ['architect', 'visionary', 'integrator', 'catalyst'];
if (!in_array($data['primary'], $allowedStyles) || !in_array($data['secondary'], $allowedStyles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid style value']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Check if this user already has a result — update it (one result per user, re-takeable)
$existing = db()->prepare('SELECT id FROM assessment_results WHERE user_id = ?');
$existing->execute([$userId]);
$existingRow = $existing->fetch();

$orderedJson  = json_encode($data['ordered']);
$rawJson      = json_encode($data['rawAnswers']);
$profileJson  = json_encode($data['profile']);
$clarity      = (float)$data['dominanceClarity'];

if ($existingRow) {
    // Update existing result, clear any old cheatsheet path
    db()->prepare('
        UPDATE assessment_results
        SET primary_style = ?, secondary_style = ?, dominance_clarity = ?,
            ordered_scores = ?, raw_answers = ?, profile_payload = ?,
            cheatsheet_path = NULL, cheatsheet_saved_at = NULL,
            completed_at = NOW()
        WHERE id = ?
    ')->execute([
        $data['primary'], $data['secondary'], $clarity,
        $orderedJson, $rawJson, $profileJson,
        $existingRow['id']
    ]);
    $resultId = $existingRow['id'];
} else {
    db()->prepare('
        INSERT INTO assessment_results
            (user_id, primary_style, secondary_style, dominance_clarity,
             ordered_scores, raw_answers, profile_payload, completed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ')->execute([
        $userId, $data['primary'], $data['secondary'], $clarity,
        $orderedJson, $rawJson, $profileJson
    ]);
    $resultId = (int)db()->lastInsertId();
}

// Store result_id in session for checkout
$_SESSION['result_id'] = $resultId;

echo json_encode(['success' => true, 'result_id' => $resultId]);
