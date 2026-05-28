<?php
// GET integrations
require_once __DIR__ . '/../../config/helpers.php';

// File to store integrations
$file = __DIR__ . '/../../config/integrations.json';
if (!file_exists($file)) {
    file_put_contents($file, json_encode([]));
}

$raw = file_get_contents($file);
$data = json_decode($raw, true) ?: [];

respond(true, $data, 'ok');
