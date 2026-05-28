<?php
// POST /backend/api/auth/reset_password.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$body = getBody();
$token = $body['token'] ?? '';
$newPass = $body['new_password'] ?? '';

if (empty($token) || empty($newPass)) respondError('Token and new password are required.');
if (strlen($newPass) < 8) respondError('New password must be at least 8 characters.');

$pdo = getDB();

// Find user by reset token and check expiry
$stmt = $pdo->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    respondError('Invalid or expired password reset token.', 400);
}

$userId = $user['id'];

// Hash the new password
$newHash = password_hash($newPass, PASSWORD_BCRYPT);

// Update password and clear reset token
$updateStmt = $pdo->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?');
$updateStmt->execute([$newHash, $userId]);

// Log the action
$logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, role, action, description) VALUES (?, ?, 'Password Reset', 'User reset their password via token')");
$logStmt->execute([$userId, 'student', "User reset their password"]);

respond(true, null, 'Password has been reset successfully. You can now log in with your new password.');
