<?php
// POST /api/users/update.php (Using POST for easier handling of optional password)
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$admin = requireAuth();
if ($admin['role'] !== 'admin') respondError('Admin access required.', 403);

$body      = getBody();
$userId    = (int)($body['id'] ?? 0);
$name      = trim($body['name']       ?? '');
$email     = trim($body['email']      ?? '');
$dept      = trim($body['department'] ?? '');
$role      = $body['role']            ?? '';
$isRep     = isset($body['is_rep']) ? ($body['is_rep'] ? 1 : 0) : 0;
$pass      = $body['password']        ?? ''; // Optional new password

if (!$userId || !$name || !$email || !$role) respondError('ID, name, email, and role are required.');
if (!in_array($role, ['student', 'faculty_advisor', 'admin'])) respondError('Invalid role.');
if ($role !== 'student') { $isRep = 0; $eventQuota = 0; }

$pdo = getDB();

// Check if email taken by someone else
$check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
$check->execute([$email, $userId]);
if ($check->fetch()) respondError('Email is already in use by another user.', 409);

// Detect whether `is_rep` column exists by attempting a lightweight select (safer if information_schema access is restricted)
try {
    $pdo->query('SELECT is_rep FROM users LIMIT 1');
    $hasIsRep = true;
} catch (PDOException $e) {
    $hasIsRep = false;
}

// Build dynamic UPDATE to avoid SQL errors on missing columns
$parts = ['name = ?', 'email = ?', 'role = ?', 'department = ?'];
$params = [$name, $email, $role, $dept];

if ($hasIsRep && $role === 'student') {
    $parts[] = 'is_rep = ?';
    $params[] = $isRep;
}

$params[] = $userId;
$sql = 'UPDATE users SET ' . implode(', ', $parts) . ' WHERE id = ?';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Update password if provided
if ($pass) {
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $userId]);
}

respond(true, null, 'User updated successfully.');
