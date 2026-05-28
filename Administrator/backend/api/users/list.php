<?php
// GET  /api/users/list.php    → admin only
// GET  /api/users/profile.php → own profile
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'admin') respondError('Admin access required.', 403);

$pdo  = getDB();
$role = $_GET['role'] ?? null;

// Detect whether `is_rep` column exists. Try a lightweight select and fall back if it errors
try {
	$pdo->query('SELECT is_rep FROM users LIMIT 1');
	$hasIsRep = true;
} catch (PDOException $e) {
	$hasIsRep = false;
}

$parts = ['id', 'name', 'email', 'role', 'department', 'status'];
if ($hasIsRep) {
	$parts[] = 'is_rep';
} else {
	$parts[] = '0 AS is_rep';
}
$parts[] = 'created_at';
$select = implode(', ', $parts);

$sql    = "SELECT $select FROM users";
$params = [];
if ($role) { $sql .= ' WHERE role = ?'; $params[] = $role; }
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
respond(true, $stmt->fetchAll());
