<?php
// =============================================================
// Cognitive Blueprint™ — Production Configuration
// VPS / brainpowerrocks.com
// Fill in every CHANGE_ME value before deploying.
// =============================================================

// ── Site ──────────────────────────────────────────────────────
define('SITE_URL',  'https://brainpowerrocks.com');   // No trailing slash
define('SITE_NAME', 'Cognitive Blueprint™');

// ── Database ──────────────────────────────────────────────────
// Create these in Hostinger hPanel → Databases → MySQL Databases
define('DB_HOST',    'localhost');
define('DB_NAME',    'u_cb');     // e.g. u123456789_cb
define('DB_USER',    'u_cb');     // e.g. u123456789_cb
define('DB_PASS',    'Cb!2026_Sec991');
define('DB_CHARSET', 'utf8mb4');

// ── Stripe ────────────────────────────────────────────────────
// Phase 1: use sk_test_ / pk_test_ keys (test mode)
// Phase 2: swap to sk_live_ / pk_live_ when ready to go live
define('STRIPE_SECRET_KEY',      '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');
define('STRIPE_PUBLISHABLE_KEY', 'pk_live_51TLPJZCObrGHmLqdRvtj7L0zaGMxO3DJkAyAsrHj1l1aBqPrVzmOmqEWQWpXhxVpqbDeQJOKu2e99NZqwcgKbJz700v3zoC8QB');
// From Stripe Dashboard → Developers → Webhooks → your endpoint → Signing secret
define('STRIPE_WEBHOOK_SECRET',  'CHANGE_ME_whsec_');
// From Stripe Dashboard → Products → your product → Price ID
define('STRIPE_PRICE_ID',        'CHANGE_ME_price_');

// ── Render.com PDF API ────────────────────────────────────────
define('RENDER_API_BASE', 'https://cb-pdf-api.onrender.com');
// ACTION REQUIRED: Add this VPS server's IP to Render.com allowlist.
// Get VPS IP with: curl -s ifconfig.me
// Do this on the Zoom call with Melissa.

// ── Email — Hostinger SMTP ────────────────────────────────────
// Use the email account you created in hPanel → Email → Email Accounts
define('MAIL_HOST',      'smtp.hostinger.com');
define('MAIL_PORT',      465);
define('MAIL_ENCRYPTION','ssl');
define('MAIL_USER',      'team@brainpowerrocks.com');  // full email address
define('MAIL_PASS',      'F|1OSQD?dy');       // email account password (NOT hPanel login)
define('MAIL_FROM',      'team@brainpowerrocks.com');
define('MAIL_FROM_NAME', 'Melissa Hughes | Cognitive Blueprint™');

// ── File Paths ────────────────────────────────────────────────
define('REPORTS_DIR',     __DIR__ . '/../reports');
define('CHEATSHEETS_DIR', REPORTS_DIR . '/cheatsheets');
define('DEEPDIVE_DIR',    REPORTS_DIR . '/deepdive');

// ── Admin Panel ───────────────────────────────────────────────
define('ADMIN_USERNAME', 'melissa');
define('ADMIN_PASSWORD', 'F|1OSQD?dy');  // choose something strong

// ── Security ──────────────────────────────────────────────────
define('SESSION_LIFETIME',   86400);   // 24 hours
define('TOKEN_EXPIRY_HOURS', 24);

// ── Environment — PRODUCTION ──────────────────────────────────
define('APP_ENV',   'production');
define('APP_DEBUG', false);

// ── Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure',   1);   // HTTPS only — correct on VPS
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime',  SESSION_LIFETIME);
    session_start();
}

// ── Error handling ────────────────────────────────────────────
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// ── Autoload ──────────────────────────────────────────────────
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
} else {
    http_response_code(500);
    die('Server configuration error. Please contact support.');
}
