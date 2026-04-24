<?php
// =============================================================
// create_checkout.php
// POST-only. Creates Stripe Checkout Session, saves order to DB,
// redirects user to Stripe. Result_id is linked BEFORE payment.
// =============================================================
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireVerified();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/product.php'); exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    flashSet('error', 'Invalid request. Please try again.');
    header('Location: ' . SITE_URL . '/product.php'); exit;
}

$user = getCurrentUser();

// Must have a saved result
$stmt = db()->prepare('SELECT * FROM assessment_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1');
$stmt->execute([$user['id']]);
$result = $stmt->fetch();

if (!$result) {
    flashSet('error', 'Please complete the assessment before purchasing.');
    header('Location: ' . SITE_URL . '/assessment.php'); exit;
}

// Check if already paid
$existing = db()->prepare("SELECT id FROM orders WHERE user_id = ? AND status IN ('paid','fulfilled')");
$existing->execute([$user['id']]);
if ($existing->fetch()) {
    flashSet('info', 'You already own this report.');
    header('Location: ' . SITE_URL . '/dashboard.php'); exit;
}

try {
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

    // Check if promo codes are enabled in product settings
    $promoEnabled = getProductSetting('promo_codes_enabled', '1') === '1';

    $session = \Stripe\Checkout\Session::create([
        'payment_method_types'  => ['card'],
        'mode'                  => 'payment',
        'customer_email'        => $user['email'],
        'allow_promotion_codes' => $promoEnabled,  // Melissa controls this from admin panel
        'line_items'            => [[
            'price'    => STRIPE_PRICE_ID,
            'quantity' => 1,
        ]],
        'success_url' => SITE_URL . '/payment_success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'  => SITE_URL . '/payment_cancel.php',
        'metadata'    => [
            'user_id'   => $user['id'],
            'result_id' => $result['id'],
        ],
    ]);

    // Save pending order BEFORE redirecting — this is the critical fix
    db()->prepare('
        INSERT INTO orders (user_id, result_id, stripe_session_id, status, created_at)
        VALUES (?, ?, ?, \'pending\', NOW())
    ')->execute([$user['id'], $result['id'], $session->id]);

    // Store in session as backup reference
    $_SESSION['pending_stripe_session'] = $session->id;

    header('Location: ' . $session->url); exit;

} catch (\Stripe\Exception\ApiErrorException $e) {
    error_log('Stripe checkout error: ' . $e->getMessage());
    flashSet('error', 'Payment setup failed. Please try again or contact support.');
    header('Location: ' . SITE_URL . '/product.php'); exit;
}
