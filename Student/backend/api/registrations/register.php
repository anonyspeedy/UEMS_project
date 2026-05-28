<?php
// POST /api/registrations/register.php  → student registers for an event
// DELETE /api/registrations/register.php → student unregisters
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

$user = requireAuth();
if ($user['role'] !== 'student') respondError('Only students can register for events.', 403);

$pdo  = getDB();
$body = getBody();
$eventId = (int)($body['event_id'] ?? 0);
if (!$eventId) respondError('event_id is required.');

// Verify the event is approved
$ev = $pdo->prepare('SELECT id, title, status FROM events WHERE id = ?');
$ev->execute([$eventId]);
$event = $ev->fetch();
if (!$event) respondError('Event not found.', 404);
if ($event['status'] !== 'approved') respondError('You can only register for approved events.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('INSERT IGNORE INTO registrations (event_id, user_id) VALUES (?,?)');
    $stmt->execute([$eventId, $user['id']]);
    respond(true, null, 'Registered successfully.', 201);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $stmt = $pdo->prepare('DELETE FROM registrations WHERE event_id = ? AND user_id = ?');
    $stmt->execute([$eventId, $user['id']]);
    respond(true, null, 'Unregistered successfully.');
}

respondError('Method not allowed.', 405);
