<?php
// POST /backend/api/auth/change_password.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$user = requireAuth();
$userId = $user['id'];

$body  = getBody();
$currentPass = $body['current_password'] ?? '';
$newPass     = $body['new_password']     ?? '';

if (!$currentPass || !$newPass) respondError('Current and new passwords are required.');
if (strlen($newPass) < 8) respondError('New password must be at least 8 characters.');

$pdo = getDB();

// Get current password hash
$stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$dbUser = $stmt->fetch();

if (!$dbUser || !password_verify($currentPass, $dbUser['password'])) {
    respondError('Invalid current password.', 401);
}

// Update password
$newHash = password_hash($newPass, PASSWORD_BCRYPT);
$updateStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
$updateStmt->execute([$newHash, $userId]);

// Log the action
$logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, role, action, description) VALUES (?, ?, 'Password Change', 'User changed their password')");
$logStmt->execute([$userId, 'student', "User changed their password"]);

// We might want to invalidate current token, but for now we just return success
// The requireAuth helper checks for status and user existence, so it's relatively safe.
// If we want to force logout, we'd need a password versioning system in the token.

respond(true, null, 'Password changed successfully.');
