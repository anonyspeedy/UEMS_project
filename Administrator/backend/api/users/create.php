<?php
// POST /api/users/create.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$admin = requireAuth();
if ($admin['role'] !== 'admin') respondError('Admin access required.', 403);

$body  = getBody();
$name  = trim($body['name']       ?? '');
$email = trim($body['email']      ?? '');
$pass  = $body['password']        ?? '';
$dept  = trim($body['department'] ?? '');
$role      = $body['role']            ?? 'student';
$isRep     = $body['is_rep']            ? 1 : 0;

if (!$name || !$email || !$pass) respondError('Name, email, and password are required.');
if (!in_array($role, ['student', 'faculty_advisor', 'admin'])) respondError('Invalid role.');
if ($role !== 'student') { $isRep = 0; $eventQuota = 0; }

$pdo  = getDB();
$check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) respondError('A user with this email already exists.', 409);

// Detect whether `is_rep` column exists by attempting a lightweight select (safer if information_schema access is restricted)
try {
	$pdo->query('SELECT is_rep FROM users LIMIT 1');
	$hasIsRep = true;
} catch (PDOException $e) {
	$hasIsRep = false;
}

$hash = password_hash($pass, PASSWORD_BCRYPT);

// Build dynamic INSERT depending on available columns
$cols = ['name','email','password','role','department','status'];
$vals = [$name, $email, $hash, $role, $dept, 'active'];

if ($hasIsRep && $role === 'student') {
	$cols[] = 'is_rep';
	$vals[] = $isRep;
}
// event_quota removed from schema — no handling here

$placeholders = implode(',', array_fill(0, count($cols), '?'));
$sql = 'INSERT INTO users (' . implode(',', $cols) . ") VALUES ($placeholders)";
$stmt = $pdo->prepare($sql);
$stmt->execute($vals);

respond(true, ['id' => $pdo->lastInsertId()], 'User created successfully.', 201);
