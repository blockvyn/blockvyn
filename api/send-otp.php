<?php
/**
 * POST /api/send-otp.php
 * Body: { "email": "user@domain.com" }
 * Response: { "success": true } or { "success": false, "error": "..." }
 */
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$input = getJsonInput();
$email = filter_var(trim($input['email'] ?? ''), FILTER_VALIDATE_EMAIL);

if (!$email) {
    jsonError('Invalid email address');
}

// Rate limit: 1 send per 60 seconds per email
$lastSentKey = 'last_sent_' . md5($email);
if (isset($_SESSION[$lastSentKey]) && (time() - $_SESSION[$lastSentKey]) < 60) {
    $wait = 60 - (time() - $_SESSION[$lastSentKey]);
    jsonError("Please wait {$wait}s before requesting another code", 429);
}

// Generate 6-digit OTP
$otp = sprintf('%06d', mt_rand(0, 999999));

// Store in session
$_SESSION['otp_' . md5($email)] = [
    'code' => $otp,
    'expires' => time() + 600, // 10 minutes
    'attempts' => 0
];
$_SESSION[$lastSentKey] = time();

// Build email
$fromEmail = env('SMTP_FROM_EMAIL', 'noreply@blockvyn.xyz');
$fromName = env('SMTP_FROM_NAME', 'Blockvyn');

$subject = "Your Blockvyn verification code: $otp";

$htmlBody = <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#050505;font-family:Arial,sans-serif;color:#EAEAEA;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#050505;padding:40px 20px;">
<tr><td align="center">
<table width="500" cellpadding="0" cellspacing="0" style="background:#0A0A0A;border:1px solid rgba(168,85,247,0.3);border-radius:8px;padding:40px;">
<tr><td align="center" style="padding-bottom:24px;">
    <div style="font-size:32px;font-weight:bold;color:#A855F7;letter-spacing:2px;">BLOCKVYN</div>
</td></tr>
<tr><td style="border-top:1px solid rgba(255,255,255,0.1);padding-top:24px;">
    <h2 style="color:#FFFFFF;font-size:20px;margin:0 0 16px 0;text-align:center;">Verify Your Email</h2>
    <p style="color:#C0C0C0;font-size:14px;line-height:1.6;text-align:center;margin:0 0 24px 0;">
        Use the code below to complete your login. This code expires in <strong>10 minutes</strong>.
    </p>
    <div style="background:#050505;border:2px solid #A855F7;border-radius:8px;padding:24px;text-align:center;margin:0 0 24px 0;">
        <div style="font-size:42px;font-weight:bold;color:#A855F7;letter-spacing:12px;font-family:monospace;">$otp</div>
    </div>
    <p style="color:#666;font-size:12px;line-height:1.5;text-align:center;margin:24px 0 0 0;">
        Didn't request this code? Ignore this email — your account is safe.<br>
        Do not share this code with anyone.
    </p>
</td></tr>
<tr><td style="border-top:1px solid rgba(255,255,255,0.1);padding-top:24px;margin-top:24px;">
    <p style="color:#555;font-size:11px;text-align:center;margin:0;">
        Blockvyn · AI-Native Web3 Engineering<br>
        <a href="https://blockvyn.xyz" style="color:#A855F7;text-decoration:none;">blockvyn.xyz</a>
    </p>
</td></tr>
</table>
</td></tr>
</table>
</body></html>
HTML;

$plainBody = "Your Blockvyn verification code is: $otp\n\nThis code expires in 10 minutes.\n\nIf you didn't request this, ignore this email.\n\n— Blockvyn";

// Send via SMTP with auth
require_once __DIR__ . '/smtp.php';

$smtpHost = env('SMTP_HOST');
$smtpPort = env('SMTP_PORT', 465);
$smtpUser = env('SMTP_USER');
$smtpPass = env('SMTP_PASSWORD');

if (!$smtpHost || !$smtpUser || !$smtpPass || str_contains($smtpPass, 'PASTE_YOUR')) {
    jsonError('Email service not configured. Operator must set SMTP credentials in .env', 503);
}

try {
    $smtp = new SimpleSMTP();
    $smtp->send([
        'host' => $smtpHost,
        'port' => (int)$smtpPort,
        'user' => $smtpUser,
        'pass' => $smtpPass,
        'from_email' => $fromEmail,
        'from_name' => $fromName,
        'to' => $email,
        'subject' => $subject,
        'html' => $htmlBody,
        'plain' => $plainBody
    ]);
} catch (Exception $e) {
    error_log('SMTP send error: ' . $e->getMessage());
    jsonError('Failed to send email: ' . $e->getMessage(), 500);
}

jsonResponse([
    'success' => true,
    'message' => 'Verification code sent to your email',
    'expires_in' => 600
]);
