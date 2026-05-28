<?php
// GET /api/notifications/list.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'student') respondError('Notifications are available only for student organizers.', 403);

$pdo = getDB();
$dbName = DB_NAME;
// Check if the events table has an `updated_at` column; fallback to `created_at` if not.
$colStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'events' AND COLUMN_NAME = 'updated_at'");
$colStmt->execute([$dbName]);
$hasUpdated = (bool) $colStmt->fetchColumn();

if ($hasUpdated) {
    $sql = 'SELECT e.id, e.title, e.status, e.rejection_reason, e.updated_at AS updated_at, u.name AS approver_name
        FROM events e
        LEFT JOIN users u ON u.id = e.advisor_id
        WHERE e.organizer_id = ? AND e.status IN ("approved","rejected")
        ORDER BY e.updated_at DESC
        LIMIT 6';
} else {
    $sql = 'SELECT e.id, e.title, e.status, e.rejection_reason, e.created_at AS updated_at, u.name AS approver_name
        FROM events e
        LEFT JOIN users u ON u.id = e.advisor_id
        WHERE e.organizer_id = ? AND e.status IN ("approved","rejected")
        ORDER BY e.created_at DESC
        LIMIT 6';
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

foreach ($notifications as &$note) {
    $note['updated_at_display'] = date('M j, Y H:i', strtotime($note['updated_at']));
    $note['approved_by'] = $note['approver_name'] ?: $note['approved_by'] ?? 'Faculty Advisor';
}

respond(true, $notifications);
