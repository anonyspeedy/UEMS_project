<?php
// GET /api/events/list_approved.php  → public approved events with registration counts
// No auth required – students can browse without logging in
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$pdo = getDB();

// Try to get current user ID (optional auth)
$currentUserId = null;
$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token  = str_replace('Bearer ', '', $header);
if ($token) {
    $payload = json_decode(base64_decode($token), true);
    if ($payload && isset($payload['exp']) && $payload['exp'] >= time()) {
        $currentUserId = $payload['id'] ?? null;
    }
}

$sql = '
    SELECT e.*,
           u.name AS organizer_name,
           COUNT(DISTINCT r.id) AS registration_count,
           MAX(CASE WHEN r.user_id = ? THEN 1 ELSE 0 END) AS is_registered
    FROM events e
    JOIN users u ON e.organizer_id = u.id
    LEFT JOIN registrations r ON r.event_id = e.id
    WHERE e.status = "approved"
    GROUP BY e.id
    ORDER BY e.date ASC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$currentUserId]);
respond(true, $stmt->fetchAll());
