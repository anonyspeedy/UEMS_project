<?php
// POST /backend/api/users/update_profile.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$user = requireAuth();
$userId = $user['id'];

$body  = getBody();
$name   = trim($body['name']       ?? '');
$email  = trim($body['email']      ?? '');
$dept   = trim($body['department'] ?? '');
$bio    = trim($body['bio']        ?? '');
$year   = trim($body['year_of_study'] ?? '');

if (!$name || !$email) respondError('Name and email are required.');

$pdo = getDB();

// Check if email taken by someone else
$check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
$check->execute([$email, $userId]);
if ($check->fetch()) respondError('Email is already in use by another user.', 409);

$sql = "UPDATE users SET name = ?, email = ?, department = ?, bio = ?, year_of_study = ? WHERE id = ?";
$params = [$name, $email, $dept, $bio, $year, $userId];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Log the action
$logStmt = $pdo->prepare("INSERT INTO system_logs (user_id, role, action, description) VALUES (?, ?, 'Profile Update', ?)");
$logStmt->execute([$userId, 'student', "User updated their profile: $name ($email)"]);

// Generate a new token with updated information
$newTokenPayload = $user;
$newTokenPayload['name'] = $name;
$newTokenPayload['email'] = $email;
$newTokenPayload['dept'] = $dept;
$newTokenPayload['bio']  = $bio;
$newTokenPayload['year'] = $year;
$newToken = generateToken($newTokenPayload);
$newTokenPayload['token'] = $newToken;

respond(true, ['token' => $newToken, 'user' => $newTokenPayload], 'Profile updated successfully.');
