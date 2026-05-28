<?php
// POST /api/auth/login.php
// POST /api/auth/register.php  → see register.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$body  = getBody();
$email = trim($body['email'] ?? '');
$pass  = $body['password'] ?? '';

if (!$email || !$pass) respondError('Email and password are required.');

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND status = "active" LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($pass, $user['password'])) {
    respondError('Invalid email or password.', 401);
}

$token = generateToken([
    'id'         => $user['id'],
    'name'       => $user['name'],
    'email'      => $user['email'],
    'role'       => $user['role'],
    'dept'       => $user['department'],
    'year'       => $user['year_of_study'],
    'bio'        => $user['bio'],
    'is_rep'     => (int)($user['is_rep'] ?? 0),
    'h'          => substr($user['password'], 0, 10),
]);

// Log the login
$log = $pdo->prepare('INSERT INTO system_logs (user_id, role, action, description, level) VALUES (?,?,?,?,?)');
$log->execute([$user['id'], $user['role'], 'LOGIN', "{$user['name']} logged in.", 'info']);

respond(true, [
    'token' => $token,
    'user'  => [
        'id'         => $user['id'],
        'name'       => $user['name'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'dept'       => $user['department'],
        'year'       => $user['year_of_study'],
        'bio'        => $user['bio'],
        'is_rep'     => (int)($user['is_rep'] ?? 0),
        'token'      => $token // Including token in user object for convenience
    ],
], 'Login successful.');
