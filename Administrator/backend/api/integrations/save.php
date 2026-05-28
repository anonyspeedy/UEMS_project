<?php
// POST save integrations (overwrite list)
require_once __DIR__ . '/../../config/helpers.php';

$admin = requireAuth();
if (($admin['role'] ?? '') !== 'admin') respondError('Admin access required', 403);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respondError('Method not allowed', 405);

$body = getBody();
$apis = $body['apis'] ?? null;
if (!is_array($apis)) respondError('Invalid payload');

$file = __DIR__ . '/../../config/integrations.json';
if (!is_writable(dirname($file))) {
    // try creating file
    @touch($file);
}

file_put_contents($file, json_encode($apis, JSON_PRETTY_PRINT));

respond(true, $apis, 'Saved');
