<?php
// GET /backend/api/scholarships/list.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$pdo = getDB();

// Ensure table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS scholarships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(100) DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    source VARCHAR(255) DEFAULT NULL,
    tag VARCHAR(100) DEFAULT NULL,
    posted_at DATETIME DEFAULT NULL,
    link TEXT,
    raw JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY ux_scholarships_source_external (source, external_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$now = time();
$remote = 'https://jsonplaceholder.typicode.com/posts';
$meta_source = 'database';

$ch = curl_init($remote);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response !== false && $http >= 200 && $http < 300) {
    $data = json_decode($response, true);
    if (is_array($data)) {
        $meta_source = $remote;
        $insert = $pdo->prepare('INSERT INTO scholarships (external_id, title, source, tag, posted_at, link, raw) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), tag=VALUES(tag), posted_at=VALUES(posted_at), link=VALUES(link), raw=VALUES(raw)');
        foreach ($data as $item) {
            $external = isset($item['id']) ? (string)$item['id'] : null;
            $title = $item['title'] ?? 'Untitled Scholarship';
            $posted_at = date('Y-m-d H:i:s', $now - rand(0, 30 * 86400));
            $link = 'https://jsonplaceholder.typicode.com/posts/' . ($external ?? rand(1000, 9999));
            $raw = json_encode($item);
            try {
                $insert->execute([$external, $title, 'jsonplaceholder.typicode.com', 'General', $posted_at, $link, $raw]);
            } catch (Exception $e) {
                // ignore insert errors for individual items
            }
        }
    }
}

// Fetch from DB for response
$stmt = $pdo->prepare('SELECT id, external_id, title, source, tag, posted_at, link, created_at FROM scholarships ORDER BY COALESCE(posted_at, created_at) DESC LIMIT 200');
$stmt->execute();
$sch = $stmt->fetchAll();

$meta = ['source' => $meta_source, 'endpoint' => '/Student/backend/api/scholarships/list.php', 'last_sync' => date(DATE_ISO8601, $now), 'count' => count($sch)];

respond(true, ['scholarships' => $sch, 'meta' => $meta], 'ok');
