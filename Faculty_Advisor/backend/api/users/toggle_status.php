<?php
// PUT /api/users/toggle_status.php
// Body: { user_id, status: "active"|"inactive" }
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'admin') respondError('Admin access required.', 403);

$body   = getBody();
$uid    = (int)($body['user_id'] ?? 0);
$status = $body['status'] ?? '';

if (!$uid || !in_array($status, ['active','inactive'])) respondError('user_id and valid status required.');

$pdo  = getDB();
$stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
$stmt->execute([$status, $uid]);

$log = $pdo->prepare('INSERT INTO system_logs (user_id, role, action, description, level) VALUES (?,?,?,?,?)');
$log->execute([$user['id'], 'admin', 'USER_STATUS_UPDATE', "User #{$uid} set to {$status}.", 'info']);

respond(true, null, "User status updated to {$status}.");
