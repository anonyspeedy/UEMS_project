<?php
// GET /api/events/my_proposals.php  → events created by this student
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();
$pdo  = getDB();

$stmt = $pdo->prepare('
    SELECT e.*, COUNT(r.id) AS registration_count
    FROM events e
    LEFT JOIN registrations r ON r.event_id = e.id
    WHERE e.organizer_id = ?
    GROUP BY e.id
    ORDER BY e.created_at DESC
');
$stmt->execute([$user['id']]);
respond(true, $stmt->fetchAll());
