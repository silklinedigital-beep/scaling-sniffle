<?php
// =============================================================
// Shared utility functions
// =============================================================

// ── Call Render.com PDF API (server-to-server) ────────────────
// NOTE: Requires Render.com allowlist to include Hostinger server IP.
//       Update this on the Zoom call with Melissa.
function callRenderApi(string $endpoint, array $payload): string|false {
    $url  = RENDER_API_BASE . $endpoint;
    $json = json_encode($payload);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $json,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($json),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 90,      // PDF generation can take up to 60s
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err || $httpCode !== 200) {
        error_log("Render.com API error [{$httpCode}] {$endpoint}: {$err} — {$response}");
        return false;
    }
    return $response; // raw PDF binary
}

// ── Build the full payload for Render.com ────────────────────
function buildRenderPayload(array $result, array $user): array {
    $profile = $result['profile_payload']
        ? (is_string($result['profile_payload'])
            ? json_decode($result['profile_payload'], true)
            : $result['profile_payload'])
        : [];

    return [
        'name'      => trim($user['first_name'] . ' ' . $user['last_name']),
        'email'     => $user['email'],
        'primary'   => $result['primary_style'],
        'secondary' => $result['secondary_style'],
        'cps'       => $result['dominance_clarity'],
        'ordered'   => is_string($result['ordered_scores'])
                         ? json_decode($result['ordered_scores'], true)
                         : $result['ordered_scores'],
        'profile'   => $profile,
    ];
}

// ── Generate and save deep dive PDF ──────────────────────────
// Called by stripe_webhook.php after payment confirmed
function generateAndDeliverDeepDive(int $orderId): bool {
    $pdo = db();

    // Load order with user and result
    $stmt = $pdo->prepare('
        SELECT o.*, u.first_name, u.last_name, u.email,
               ar.primary_style, ar.secondary_style, ar.dominance_clarity,
               ar.ordered_scores, ar.profile_payload
        FROM orders o
        JOIN users u ON u.id = o.user_id
        JOIN assessment_results ar ON ar.id = o.result_id
        WHERE o.id = ?
    ');
    $stmt->execute([$orderId]);
    $row = $stmt->fetch();
    if (!$row) {
        error_log("generateAndDeliverDeepDive: order {$orderId} not found");
        return false;
    }

    $user   = ['first_name' => $row['first_name'], 'last_name' => $row['last_name'], 'email' => $row['email']];
    $payload = buildRenderPayload($row, $user);

    // Call Render.com
    $pdfBinary = callRenderApi('/api/deepdive', $payload);
    if ($pdfBinary === false) {
        return false;
    }

    // Save PDF to disk
    $filename = 'deepdive_' . $row['user_id'] . '_' . $orderId . '_' . time() . '.pdf';
    $path     = DEEPDIVE_DIR . '/' . $filename;
    if (!is_dir(DEEPDIVE_DIR)) {
        mkdir(DEEPDIVE_DIR, 0750, true);
    }
    if (file_put_contents($path, $pdfBinary) === false) {
        error_log("generateAndDeliverDeepDive: failed to save PDF to {$path}");
        return false;
    }

    // Log delivery record
    $pdo->prepare('
        INSERT INTO report_deliveries (order_id, report_path, created_at)
        VALUES (?, ?, NOW())
    ')->execute([$orderId, 'deepdive/' . $filename]);

    // Update order status
    $pdo->prepare("UPDATE orders SET status = 'fulfilled' WHERE id = ?")
        ->execute([$orderId]);

    // Send email
    $order = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $order->execute([$orderId]);
    $orderRow = $order->fetch();

    $emailSent = sendReportEmail($user, $orderRow, $path);

    // Mark email sent
    $pdo->prepare('
        UPDATE report_deliveries SET email_sent = ?, email_sent_at = NOW()
        WHERE order_id = ?
    ')->execute([$emailSent ? 1 : 0, $orderId]);

    return true;
}

// ── Secure file download ──────────────────────────────────────
function serveFileDownload(string $absolutePath, string $downloadName): void {
    if (!file_exists($absolutePath)) {
        http_response_code(404);
        exit('File not found.');
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($absolutePath));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    ob_end_clean();
    readfile($absolutePath);
    exit;
}

// ── Sanitize output ───────────────────────────────────────────
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// ── Flash messages ────────────────────────────────────────────
function flashSet(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flashGet(): array|null {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function flashRender(): string {
    $flash = flashGet();
    if (!$flash) return '';
    $type  = in_array($flash['type'], ['success','error','info']) ? $flash['type'] : 'info';
    $msg   = e($flash['message']);
    return "<div class='flash flash--{$type}'>{$msg}</div>";
}

// ── Product settings helpers ──────────────────────────────────
function getProductSettings(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $rows  = db()->query('SELECT setting_key, setting_value FROM product_settings')->fetchAll();
        $cache = array_column($rows, 'setting_value', 'setting_key');
    } catch (\Exception $e) {
        // Table may not exist yet — return safe defaults
        $cache = [];
    }
    return $cache;
}

function getProductSetting(string $key, string $default = ''): string {
    $settings = getProductSettings();
    return $settings[$key] ?? $default;
}

function saveProductSetting(string $key, string $value): void {
    db()->prepare('
        INSERT INTO product_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
    ')->execute([$key, $value]);
}
