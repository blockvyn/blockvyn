<?php
/**
 * POST /api/verify-otp.php
 * Body: { "email": "user@domain.com", "otp": "123456" }
 * Response: { "success": true, "token": "..." } or { "success": false, "error": "..." }
 */
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$input = getJsonInput();
$email = filter_var(trim($input['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$otp = preg_replace('/\D/', '', $input['otp'] ?? '');

if (!$email || strlen($otp) !== 6) {
    jsonError('Invalid email or OTP format');
}

$sessionKey = 'otp_' . md5($email);
$stored = $_SESSION[$sessionKey] ?? null;

if (!$stored) {
    jsonError('No OTP found. Please request a new code.', 404);
}

// Expired?
if (time() > $stored['expires']) {
    unset($_SESSION[$sessionKey]);
    jsonError('OTP has expired. Please request a new code.', 410);
}

// Too many failed attempts?
if ($stored['attempts'] >= 5) {
    unset($_SESSION[$sessionKey]);
    jsonError('Too many failed attempts. Please request a new code.', 429);
}

// Wrong code
if (!hash_equals($stored['code'], $otp)) {
    $_SESSION[$sessionKey]['attempts']++;
    $remaining = 5 - $_SESSION[$sessionKey]['attempts'];
    jsonError("Invalid code. {$remaining} attempts remaining.", 401);
}

// SUCCESS — clean up & issue signed token
unset($_SESSION[$sessionKey]);

$secret = env('AUTH_SECRET', 'change-me-please-set-in-env');
$payload = json_encode([
    'email' => $email,
    'method' => 'email',
    'iat' => time(),
    'exp' => time() + (86400 * 30) // 30 days
]);
$signature = hash_hmac('sha256', $payload, $secret);
$token = base64_encode($payload) . '.' . $signature;

jsonResponse([
    'success' => true,
    'token' => $token,
    'email' => $email,
    'message' => 'Login successful'
]);
