<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

$pdo = db();
$rows = $pdo->query("SELECT id FROM uploaded_files WHERE mv_status IN ('in_progress', 'in_queue_to_start', 'paused', 'finished') ORDER BY id DESC")->fetchAll();

foreach ($rows as $row) {
    try {
        $result = sync_uploaded_file((int)$row['id']);
        echo 'File #' . $row['id'] . ' synced. Status: ' . ($result['info']['status'] ?? 'unknown') . '. Stored: ' . $result['stored_count'] . PHP_EOL;
    } catch (Throwable $e) {
        echo 'File #' . $row['id'] . ' failed: ' . $e->getMessage() . PHP_EOL;
    }
}
