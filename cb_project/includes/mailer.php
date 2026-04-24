<?php
// =============================================================
// Mailer — PHPMailer wrapper
// All transactional emails sent from this file
// =============================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USER;
    $mail->Password   = MAIL_PASS;
    $mail->SMTPSecure = MAIL_ENCRYPTION === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    return $mail;
}

// ── Email: Verify account ─────────────────────────────────────
function sendVerificationEmail(array $user, string $token): bool {
    $link = SITE_URL . '/verify.php?token=' . urlencode($token);
    $name = htmlspecialchars($user['first_name']);
    $body = "
    <div style='font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;color:#1f2f46'>
      <div style='padding:40px 0 20px'>
        <p style='font-size:13px;color:#b18b52;letter-spacing:.08em;text-transform:uppercase;margin:0'>Cognitive Blueprint™</p>
      </div>
      <h2 style='font-size:24px;font-weight:700;margin:0 0 16px'>Hi {$name}, confirm your email</h2>
      <p style='color:#4d617a;line-height:1.7;margin:0 0 28px'>
        You're one step away from discovering your Cognitive Blueprint™.
        Click the button below to verify your email address and activate your account.
      </p>
      <a href='{$link}' style='display:inline-block;background:#22364f;color:#fff;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:600;font-size:15px'>
        Verify my email
      </a>
      <p style='color:#9fb0c3;font-size:13px;margin-top:28px'>
        This link expires in 24 hours. If you didn't create an account, you can ignore this email.
      </p>
    </div>";
    try {
        $mail = createMailer();
        $mail->addAddress($user['email'], $user['first_name'] . ' ' . $user['last_name']);
        $mail->Subject = 'Verify your Cognitive Blueprint™ account';
        $mail->Body    = $body;
        $mail->AltBody = "Verify your account: {$link}";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Verification email failed: ' . $e->getMessage());
        return false;
    }
}

// ── Email: Payment confirmation ───────────────────────────────
function sendPaymentConfirmationEmail(array $user, array $order): bool {
    $name    = htmlspecialchars($user['first_name']);
    $amount  = '$' . number_format($order['amount_paid'] / 100, 2);
    $dashUrl = SITE_URL . '/dashboard.php';
    $body = "
    <div style='font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;color:#1f2f46'>
      <div style='padding:40px 0 20px'>
        <p style='font-size:13px;color:#b18b52;letter-spacing:.08em;text-transform:uppercase;margin:0'>Cognitive Blueprint™</p>
      </div>
      <h2 style='font-size:24px;font-weight:700;margin:0 0 16px'>Payment confirmed, {$name}</h2>
      <p style='color:#4d617a;line-height:1.7;margin:0 0 12px'>
        Your payment of <strong>{$amount}</strong> was received. Your personalized Deep Dive Report is being generated now and will arrive in a separate email shortly.
      </p>
      <p style='color:#4d617a;line-height:1.7;margin:0 0 28px'>
        You can also access all your reports at any time from your personal dashboard.
      </p>
      <a href='{$dashUrl}' style='display:inline-block;background:#22364f;color:#fff;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:600;font-size:15px'>
        Go to my dashboard
      </a>
      <p style='color:#9fb0c3;font-size:13px;margin-top:28px'>
        Order #{$order['id']} · {$order['created_at']}
      </p>
    </div>";
    try {
        $mail = createMailer();
        $mail->addAddress($user['email'], $user['first_name'] . ' ' . $user['last_name']);
        $mail->Subject = 'Payment confirmed — your Deep Dive Report is being prepared';
        $mail->Body    = $body;
        $mail->AltBody = "Payment confirmed. Your Deep Dive Report is being generated. Visit your dashboard: {$dashUrl}";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Payment confirmation email failed: ' . $e->getMessage());
        return false;
    }
}

// ── Email: Deep Dive Report delivery ─────────────────────────
function sendReportEmail(array $user, array $order, string $pdfPath): bool {
    $name     = htmlspecialchars($user['first_name']);
    $dashUrl  = SITE_URL . '/dashboard.php';
    $filename = basename($pdfPath);
    $body = "
    <div style='font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;color:#1f2f46'>
      <div style='padding:40px 0 20px'>
        <p style='font-size:13px;color:#b18b52;letter-spacing:.08em;text-transform:uppercase;margin:0'>Cognitive Blueprint™</p>
      </div>
      <h2 style='font-size:24px;font-weight:700;margin:0 0 16px'>Your Deep Dive Report is here, {$name}</h2>
      <p style='color:#4d617a;line-height:1.7;margin:0 0 16px'>
        Your personalized Cognitive Blueprint™ Deep Dive Report is attached to this email.
        This is the full analysis of your thinking style — how it shows up under pressure, how to use it intentionally, and how to work more effectively with people who think differently.
      </p>
      <p style='color:#4d617a;line-height:1.7;margin:0 0 28px'>
        Your report is also permanently saved to your account dashboard. You can download it again at any time.
      </p>
      <a href='{$dashUrl}' style='display:inline-block;background:#22364f;color:#fff;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:600;font-size:15px'>
        View my dashboard
      </a>
      <p style='color:#4d617a;line-height:1.7;margin-top:28px;font-size:14px'>
        Share your result with your team. Most workplace friction is not an effort problem. It is a thinking mismatch in a nice outfit.
      </p>
      <p style='color:#9fb0c3;font-size:13px;margin-top:20px'>
        — Melissa Hughes
      </p>
    </div>";
    try {
        $mail = createMailer();
        $mail->addAddress($user['email'], $user['first_name'] . ' ' . $user['last_name']);
        $mail->Subject = 'Your Cognitive Blueprint™ Deep Dive Report';
        $mail->Body    = $body;
        $mail->AltBody = "Your Deep Dive Report is attached. You can also access it from your dashboard: {$dashUrl}";
        if (file_exists($pdfPath)) {
            $mail->addAttachment($pdfPath, 'CognitiveBlueprint-DeepDive-Report.pdf');
        }
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Report delivery email failed: ' . $e->getMessage());
        return false;
    }
}
