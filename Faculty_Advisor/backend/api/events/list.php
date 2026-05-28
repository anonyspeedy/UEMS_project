<?php
// GET  /api/events/list.php         → all approved events (students)
// GET  /api/events/list.php?status=pending&role=faculty_advisor → pending only
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user   = requireAuth();
$pdo    = getDB();
$status = $_GET['status'] ?? null;

// Build query based on role
if ($user['role'] === 'admin') {
    $sql    = 'SELECT e.*, u.name AS organizer_name FROM events e JOIN users u ON e.organizer_id = u.id';
    $params = [];
    if ($status) { $sql .= ' WHERE e.status = ?'; $params[] = $status; }
} elseif ($user['role'] === 'faculty_advisor') {
    // Faculty advisors can see all events now, since assignment was removed
    $sql    = 'SELECT e.*, u.name AS organizer_name FROM events e JOIN users u ON e.organizer_id = u.id';
    $params = [];
    if ($status) { $sql .= ' WHERE e.status = ?'; $params[] = $status; }
} else {
    // Students see all approved, plus their own
    $sql    = 'SELECT e.*, u.name AS organizer_name FROM events e JOIN users u ON e.organizer_id = u.id WHERE e.status = "approved" OR e.organizer_id = ?';
    $params = [$user['id']];
}

$sql .= ' ORDER BY e.date ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
respond(true, $stmt->fetchAll());
