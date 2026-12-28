<?php
/**
 * Zero-dependency standalone entry point (no composer install needed).
 * Usage: php -S 127.0.0.1:8000 serve.php
 */
declare(strict_types=1);
require __DIR__ . '/app/Services/AssignmentService.php';

$db = new PDO('sqlite:' . __DIR__ . '/storage/assignment.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA busy_timeout = 5000');
$db->exec('CREATE TABLE IF NOT EXISTS tasks (id INTEGER PRIMARY KEY, title TEXT NOT NULL, status TEXT NOT NULL DEFAULT "pending", assigned_to TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS claims (task_id INTEGER, agent_id TEXT, request_id TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS idempotency (request_id TEXT PRIMARY KEY, task_id INTEGER, agent_id TEXT, result TEXT)');
$db->exec('INSERT OR IGNORE INTO tasks(id,title,status) VALUES (1,"Draft release notes","pending"),(2,"Review pull request","pending"),(3,"Triage inbox","pending")');

$service = new AssignmentService($db);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
header('Content-Type: application/json');

if ($method === 'POST' && preg_match('#^/api/tasks/(\d+)/claim$#', $path, $m)) {
    echo json_encode($service->claim((int) $m[1], (string) ($_POST['agent_id'] ?? ''), (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '')));
} elseif ($method === 'GET' && preg_match('#^/api/tasks/(\d+)$#', $path, $m)) {
    echo json_encode($service->get((int) $m[1]));
} else {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'not_found']);
}
