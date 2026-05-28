<?php
// POST /api/auth/register.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$body  = getBody();
$name  = trim($body['name']       ?? '');
$email = trim($body['email']      ?? '');
$pass  = $body['password']        ?? '';
$dept  = trim($body['department'] ?? '');
$role  = $body['role']            ?? 'student';

// Only students can self-register; admin creates faculty accounts
if (!in_array($role, ['student'])) $role = 'student';

if (!$name || !$email || !$pass) respondError('Name, email, and password are required.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respondError('Invalid email format.');
if (strlen($pass) < 6) respondError('Password must be at least 6 characters.');

$pdo  = getDB();
$check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) respondError('An account with this email already exists.', 409);

$hash = password_hash($pass, PASSWORD_BCRYPT);
$stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, department) VALUES (?,?,?,?,?)');
$stmt->execute([$name, $email, $hash, $role, $dept]);
$userId = $pdo->lastInsertId();

$token = generateToken([
    'id'         => $userId,
    'name'       => $name,
    'email'      => $email,
    'role'       => $role,
    'dept'       => $dept,
    'year'       => null,
    'bio'        => null,
    'is_rep'     => 0,
]);

respond(true, [
    'token' => $token,
    'user'  => [
        'id'    => $userId,
        'name'  => $name,
        'email' => $email,
        'role'  => $role,
        'dept'  => $dept,
        'year'  => null,
        'bio'   => null,
        'token' => $token
    ]
], 'Account created.', 201);
