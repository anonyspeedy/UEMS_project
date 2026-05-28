<?php
// GET /api/users/profile.php  -> return current user's fresh DB record
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$payload = requireAuth();
$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, name, email, role, department, year_of_study AS year, bio, is_rep, status FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$payload['id']]);
$user = $stmt->fetch();
if (!$user) respondError('User not found.', 404);

// Ensure boolean/int normalization
$user['is_rep'] = (int)($user['is_rep'] ?? 0);

// Return current token from Authorization header if present
$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = str_replace('Bearer ', '', $header);

respond(true, array_merge($user, ['token' => $token]));

?>
