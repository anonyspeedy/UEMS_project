<?php
// POST /api/events/create.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'student') respondError('Only students can submit event proposals.', 403);

$pdo = getDB();
$currentUserStmt = $pdo->prepare('SELECT is_rep FROM users WHERE id = ? LIMIT 1');
$currentUserStmt->execute([$user['id']]);
$currentUser = $currentUserStmt->fetch();
if (!$currentUser || empty($currentUser['is_rep'])) {
    respondError('Only students assigned as class reps can submit event proposals. Ask your administrator to assign you as a representative.', 403);
}


$body = getBody();
$fields = ['title','date','location'];
foreach ($fields as $f) {
    if (empty($body[$f])) respondError("Field '$f' is required.");
}

$pdo   = getDB();

// Look up advisor by name if provided
$advisorId = null;
if (!empty($body['faculty_advisor'])) {
    $fa = $pdo->prepare('SELECT id FROM users WHERE role = "faculty_advisor" AND name LIKE ? LIMIT 1');
    $fa->execute(['%' . $body['faculty_advisor'] . '%']);
    $row = $fa->fetch();
    if ($row) $advisorId = $row['id'];
}

$stmt = $pdo->prepare('
    INSERT INTO events
        (title, description, category, date, time, location, expected_size, organizer_id, faculty_advisor, advisor_id, status)
    VALUES (?,?,?,?,?,?,?,?,?,?,"pending")
');
$stmt->execute([
    $body['title'],
    $body['description']   ?? '',
    $body['category']      ?? 'General',
    $body['date'],
    $body['time']          ?? '09:00:00',
    $body['location'],
    (int)($body['expected_size'] ?? 0),
    $user['id'],
    $body['faculty_advisor'] ?? '',
    $advisorId,
]);

$eventId = $pdo->lastInsertId();

// Log it
$log = $pdo->prepare('INSERT INTO system_logs (user_id, role, action, description, level) VALUES (?,?,?,?,?)');
$log->execute([$user['id'], $user['role'], 'PROPOSAL_SUBMIT', "Event #{$eventId} '{$body['title']}' submitted.", 'info']);

respond(true, ['event_id' => $eventId], 'Event proposal submitted successfully.', 201);
