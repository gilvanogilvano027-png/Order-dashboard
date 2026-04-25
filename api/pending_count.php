<?php
// api/pending_count.php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit();
}

$pdo   = getDB();
$count = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
echo json_encode(['count' => (int)$count]);
