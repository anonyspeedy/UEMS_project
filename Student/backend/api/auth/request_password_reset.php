<?php
// POST /backend/api/auth/request_password_reset.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$body = getBody();
$email = $body['email'] ?? '';

if (empty($email)) respondError('Email is required.');

$pdo = getDB();

// Check if user exists
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // For security, don't reveal if the email doesn't exist
    respond(true, null, 'If an account with that email exists, a password reset link has been sent.');
}

$userId = $user['id'];

// Generate a unique token
$token = bin2hex(random_bytes(32)); // 64 character hex string
$expiry = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token valid for 1 hour

// Store token in database
$updateStmt = $pdo->prepare('UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?');
$updateStmt->execute([$token, $expiry, $userId]);

// --- Email Sending Logic (Placeholder) ---
// In a real application, you would send an email here.
// For now, we'll just log it or return the link for demonstration.

$resetLink = "http://localhost:8000/Student/reset_password.html?token=" . $token; // Assuming your frontend is on port 8000

// Log for demonstration (remove in production)
error_log("Password reset link for {$email}: {$resetLink}");

// Ideally, use a robust email library like PHPMailer or SwiftMailer
// mail($email, 'Password Reset Request', "Click here to reset your password: {$resetLink}");
// -----------------------------------------

respond(true, ['reset_link' => $resetLink], 'If an account with that email exists, a password reset link has been sent.');
