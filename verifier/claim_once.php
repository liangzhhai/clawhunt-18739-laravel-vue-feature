<?php
/** Child process for the C1 concurrency check. */
declare(strict_types=1);
[$dbPath, $servicePath, $taskId, $agentId, $requestId] = [$argv[1], $argv[2], (int)$argv[3], $argv[4], $argv[5]];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA busy_timeout = 8000');
require $servicePath;
echo json_encode((new AssignmentService($db))->claim($taskId, $agentId, $requestId));
