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

$sql    = 'SELECT id, name, email, role, department, status, created_at FROM users';
$params = [];
if ($role) { $sql .= ' WHERE role = ?'; $params[] = $role; }
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
respond(true, $stmt->fetchAll());
