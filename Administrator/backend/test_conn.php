<?php
require_once __DIR__ . '/config/db.php';
try {
    $pdo = getDB();
    echo "SUCCESS";
} catch (Exception $e) {
    echo "FAIL: " . $e->getMessage();
}
