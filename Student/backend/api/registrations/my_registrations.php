<?php
// GET /api/registrations/my_registrations.php  → events the logged-in student is registered for
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();

$pdo = getDB();
$sql = '
    SELECT e.*, u.name AS organizer_name,
           COUNT(DISTINCT r2.id) AS registration_count,
           1 AS is_registered
    FROM registrations r
    JOIN events e ON e.id = r.event_id
    JOIN users u ON u.id = e.organizer_id
    LEFT JOIN registrations r2 ON r2.event_id = e.id
    WHERE r.user_id = ?
    GROUP BY e.id
    ORDER BY e.date ASC
';
$stmt = $pdo->prepare($sql);
$stmt->execute([$user['id']]);
respond(true, $stmt->fetchAll());
