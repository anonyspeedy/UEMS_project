<?php
// GET /backend/api/careers/list.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') respondError('Method not allowed', 405);

$pdo = getDB();

// Ensure table exists (safe to call repeatedly)
$pdo->exec("CREATE TABLE IF NOT EXISTS careers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(100) DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    company VARCHAR(255) DEFAULT NULL,
    source VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT NULL,
    posted_at DATETIME DEFAULT NULL,
    link TEXT,
    raw JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY ux_careers_source_external (source, external_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$now = time();
$meta_source = 'database';

// Try to sync from Remotive (if available)
$remote = 'https://remotive.com/api/remote-jobs';
$ch = curl_init($remote);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 6);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response !== false && $http >= 200 && $http < 300) {
    $data = json_decode($response, true);
    if (is_array($data) && isset($data['jobs']) && is_array($data['jobs'])) {
        $meta_source = 'remotive.com';
        $insert = $pdo->prepare('INSERT INTO careers (external_id, title, company, source, category, posted_at, link, raw) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), company=VALUES(company), category=VALUES(category), posted_at=VALUES(posted_at), link=VALUES(link), raw=VALUES(raw)');
        foreach ($data['jobs'] as $job) {
            $external = isset($job['id']) ? (string)$job['id'] : null;
            $title = $job['title'] ?? 'Untitled';
            $company = $job['company_name'] ?? ($job['company'] ?? null);
            $category = $job['category'] ?? null;
            $posted_at = isset($job['publication_date']) ? date('Y-m-d H:i:s', strtotime($job['publication_date'])) : null;
            $link = $job['url'] ?? ($job['job_link'] ?? null);
            $raw = json_encode($job);
            try {
                $insert->execute([$external, $title, $company, 'remotive.com', $category, $posted_at, $link, $raw]);
            } catch (Exception $e) {
                // ignore individual insert failures
            }
        }
    }
}

// Return items from DB
$stmt = $pdo->prepare('SELECT id, external_id, title, company, source, category, posted_at, link, created_at FROM careers ORDER BY COALESCE(posted_at, created_at) DESC LIMIT 200');
$stmt->execute();
$jobs = $stmt->fetchAll();

$meta = [
    'source' => $meta_source,
    'endpoint' => '/Student/backend/api/careers/list.php',
    'last_sync' => date(DATE_ISO8601, $now),
    'count' => count($jobs)
];

respond(true, ['jobs' => $jobs, 'meta' => $meta], 'ok');
