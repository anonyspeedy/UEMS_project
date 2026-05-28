<?php
// GET /api/logs/list.php  → admin only
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'admin') respondError('Admin access required.', 403);

$pdo   = getDB();
$level = $_GET['level'] ?? null;
$limit = min((int)($_GET['limit'] ?? 50), 200);

$sql    = 'SELECT l.*, u.name AS user_name FROM system_logs l LEFT JOIN users u ON l.user_id = u.id';
$params = [];
if ($level) { $sql .= ' WHERE l.level = ?'; $params[] = $level; }
$sql .= ' ORDER BY l.created_at DESC LIMIT ?';
$params[] = $limit;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
respond(true, $stmt->fetchAll());
