<?php
// =============================================================
// stripe_webhook.php
// Stripe sends a POST to this URL server-to-server the moment
// payment is confirmed. Do NOT require auth headers — Stripe
// sends this, not the user's browser.
//
// Register this URL in Stripe Dashboard:
//   Developers → Webhooks → Add endpoint
//   URL: https://brainpowerrocks.com/stripe_webhook.php
//   Event: checkout.session.completed
// =============================================================

// No session needed for webhook
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

// Read raw body BEFORE any output
$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
    $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, STRIPE_WEBHOOK_SECRET);
} catch (\UnexpectedValueException $e) {
    error_log('Stripe webhook invalid payload: ' . $e->getMessage());
    http_response_code(400); exit;
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    error_log('Stripe webhook signature failed: ' . $e->getMessage());
    http_response_code(400); exit;
}

if ($event->type === 'checkout.session.completed') {
    $session   = $event->data->object;
    $sessionId = $session->id;
    $paymentIntent = $session->payment_intent ?? null;
    $amountTotal   = $session->amount_total   ?? 0;

    // Find the pending order
    $stmt = db()->prepare('SELECT * FROM orders WHERE stripe_session_id = ?');
    $stmt->execute([$sessionId]);
    $order = $stmt->fetch();

    if (!$order) {
        // Fallback: try metadata
        $userId   = $session->metadata->user_id   ?? null;
        $resultId = $session->metadata->result_id ?? null;
        if ($userId && $resultId) {
            $stmt2 = db()->prepare("SELECT * FROM orders WHERE user_id = ? AND result_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
            $stmt2->execute([$userId, $resultId]);
            $order = $stmt2->fetch();
        }
    }

    if (!$order) {
        error_log("Webhook: order not found for session {$sessionId}");
        http_response_code(200); exit; // Return 200 so Stripe doesn't retry indefinitely
    }

    // Idempotency — don't process twice
    if (in_array($order['status'], ['paid', 'fulfilled'])) {
        http_response_code(200); exit;
    }

    // Mark as paid
    db()->prepare("
        UPDATE orders
        SET status = 'paid', stripe_payment_intent = ?, amount_paid = ?, paid_at = NOW()
        WHERE id = ?
    ")->execute([$paymentIntent, $amountTotal, $order['id']]);

    // Reload updated order
    $orderRow = db()->prepare('SELECT * FROM orders WHERE id = ?');
    $orderRow->execute([$order['id']]);
    $order = $orderRow->fetch();

    // Load user
    $userStmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $userStmt->execute([$order['user_id']]);
    $user = $userStmt->fetch();

    if ($user) {
        // Send payment confirmation email
        sendPaymentConfirmationEmail($user, $order);
    }

    // Generate and deliver the deep dive report
    $delivered = generateAndDeliverDeepDive($order['id']);

    if (!$delivered) {
        // Log for manual follow-up — order is marked paid, delivery can be retried
        error_log("Webhook: report delivery failed for order {$order['id']} user {$order['user_id']}");
    }
}

http_response_code(200);
echo json_encode(['received' => true]);
