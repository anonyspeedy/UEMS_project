<?php
// PUT /api/events/approve.php
// Body: { event_id, action: "approved"|"rejected", reason? }
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') respondError('Method not allowed', 405);

$user = requireAuth();
if (!in_array($user['role'], ['faculty_advisor', 'admin'])) {
    respondError('Only faculty advisors or admins can approve/reject events.', 403);
}

$body     = getBody();
$eventId  = (int)($body['event_id'] ?? 0);
$action   = $body['action'] ?? '';
$reason   = $body['reason'] ?? null;

if (!$eventId || !in_array($action, ['approved', 'rejected'])) {
    respondError('event_id and action (approved|rejected) are required.');
}

$pdo = getDB();

// Verify the event exists and belongs to this advisor (unless admin)
$check = $pdo->prepare('SELECT * FROM events WHERE id = ?');
$check->execute([$eventId]);
$event = $check->fetch();
if (!$event) respondError('Event not found.', 404);

// Since Faculty Advisor assignment was removed, allow any advisor to approve
// if ($user['role'] === 'faculty_advisor' && $event['advisor_id'] !== $user['id']) {
//     respondError('You are not assigned as the advisor for this event.', 403);
// }

$stmt = $pdo->prepare('UPDATE events SET status = ?, rejection_reason = ? WHERE id = ?');
$stmt->execute([$action, $reason, $eventId]);

// Log
$log = $pdo->prepare('INSERT INTO system_logs (user_id, role, action, description, level) VALUES (?,?,?,?,?)');
$actionLabel = strtoupper($action === 'approved' ? 'EVENT_APPROVED' : 'EVENT_REJECTED');
$log->execute([$user['id'], $user['role'], $actionLabel, "Event #{$eventId} '{$event['title']}' was {$action}.", 'info']);

respond(true, null, "Event has been {$action}.");
