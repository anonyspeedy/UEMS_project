<?php
// GET /api/stats/dashboard.php  → admin dashboard summary stats
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$user = requireAuth();
if ($user['role'] !== 'admin') respondError('Admin access required.', 403);

$pdo = getDB();

// Total users
$totalUsers = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
// Students
$students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
// Faculty
$faculty = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'faculty_advisor'")->fetchColumn();
// Total events
$totalEvents = $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn();
// Approved events
$approvedEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'approved'")->fetchColumn();
// Pending events
$pendingEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();
// Rejected events
$rejectedEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'rejected'")->fetchColumn();
// Total registrations
$totalRegistrations = $pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();

// Events by category
$catStmt = $pdo->query('SELECT category, COUNT(*) as count FROM events GROUP BY category ORDER BY count DESC');
$eventsByCategory = $catStmt->fetchAll();

// Top organizers (students who created the most events)
$topStmt = $pdo->query('
    SELECT u.name, u.department, COUNT(e.id) as events_count,
           SUM(CASE WHEN e.status = "approved" THEN 1 ELSE 0 END) as approved_count,
           COALESCE(SUM(rc.reg_count), 0) as total_attendees
    FROM events e
    JOIN users u ON u.id = e.organizer_id
    LEFT JOIN (SELECT event_id, COUNT(*) as reg_count FROM registrations GROUP BY event_id) rc ON rc.event_id = e.id
    GROUP BY u.id
    ORDER BY events_count DESC
    LIMIT 5
');
$topOrganizers = $topStmt->fetchAll();

// Recent events (last 10)
$recentEventsStmt = $pdo->query('
    SELECT e.*, u.name AS organizer_name, COUNT(r.id) as registration_count
    FROM events e
    JOIN users u ON u.id = e.organizer_id
    LEFT JOIN registrations r ON r.event_id = e.id
    GROUP BY e.id
    ORDER BY e.created_at DESC
    LIMIT 10
');
$recentEvents = $recentEventsStmt->fetchAll();

respond(true, [
    'total_users'        => (int)$totalUsers,
    'students'           => (int)$students,
    'faculty'            => (int)$faculty,
    'total_events'       => (int)$totalEvents,
    'approved_events'    => (int)$approvedEvents,
    'pending_events'     => (int)$pendingEvents,
    'rejected_events'    => (int)$rejectedEvents,
    'total_registrations'=> (int)$totalRegistrations,
    'events_by_category' => $eventsByCategory,
    'top_organizers'     => $topOrganizers,
    'recent_events'      => $recentEvents,
]);
