<?php
/**
 * Independently designed verifier for p18739 (10 checks).
 * Usage: P18739_SERVICE=<path/to/AssignmentService.php> php verifier/run.php
 * Environment: PHP 8.3 CLI + pdo_sqlite, no composer install required.
 */
declare(strict_types=1);
$root = dirname(__DIR__);
$servicePath = getenv('P18739_SERVICE') ?: $root . '/workspace/app/Services/AssignmentService.php';
$servicePath = realpath($servicePath) ?: $servicePath;
$verifierSha = hash_file('sha256', __FILE__);

function db(string $path = ':memory:'): PDO {
    $d = new PDO('sqlite:' . $path);
    $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $d->exec('PRAGMA busy_timeout = 8000');
    $d->exec('CREATE TABLE tasks (id INTEGER PRIMARY KEY, title TEXT NOT NULL, status TEXT NOT NULL DEFAULT "pending", assigned_to TEXT)');
    $d->exec('CREATE TABLE claims (task_id INTEGER, agent_id TEXT, request_id TEXT)');
    $d->exec("INSERT INTO tasks(id,title,status) VALUES (1,'A','pending'),(2,'B','pending'),(3,'C','pending'),(4,'D','completed'),(5,'E','cancelled')");
    return $d;
}
function svc(PDO $d): AssignmentService { return new AssignmentService($d); }

$checks = [];
function check(string $id, string $name, callable $fn) use (&$checks) {
    try { $ok = (bool) $fn(); } catch (Throwable $e) { $ok = false; }
    $checks[$id] = ['name' => $name, 'ok' => $ok];
    echo ($ok ? 'PASS' : 'FAIL') . " $id $name\n";
}

require $servicePath;

check('F1', 'claim pending task succeeds', function () {
    $d = db(); $r = svc($d)->claim(1, 'agent-A', 'r1');
    return $r['ok'] === true && ($r['status'] ?? '') === 'assigned';
});
check('F2', 'second claim on same task rejected', function () {
    $d = db(); $s = svc($d); $s->claim(1, 'agent-A', 'r1');
    return $s->claim(1, 'agent-B', 'r2')['ok'] === false;
});
check('F3', 'state machine rejects completed and cancelled', function () {
    $d = db(); $s = svc($d);
    return $s->claim(4, 'agent-A', 'r3')['ok'] === false && $s->claim(5, 'agent-A', 'r4')['ok'] === false;
});
check('F4', 'idempotent replay returns same result and one claim', function () {
    $d = db(); $s = svc($d);
    $a = $s->claim(2, 'agent-A', 'same-key'); $b = $s->claim(2, 'agent-A', 'same-key');
    return $a === $b && count($s->claims()) === 1;
});
check('F5', 'result contract contains required fields', function () {
    $d = db(); $r = svc($d)->claim(3, 'agent-A', 'r5');
    return isset($r['ok'], $r['task_id'], $r['agent_id'], $r['request_id'], $r['status']);
});
check('C1', '25 concurrent claims: exactly one succeeds', function () use ($root, $servicePath) {
    $tmp = tempnam(sys_get_temp_dir(), 'p18739c1') . '.sqlite';
    $d = db($tmp); unset($d);
    $child = $root . '/verifier/claim_once.php';
    $procs = [];
    for ($i = 0; $i < 25; $i++) {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($child) . ' ' . escapeshellarg($tmp) . ' '
             . escapeshellarg($servicePath) . ' 1 ' . escapeshellarg('agent-' . $i) . ' ' . escapeshellarg('c1-' . $i);
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $procs[] = [$p, $pipes];
    }
    $okCount = 0;
    foreach ($procs as [$p, $pipes]) {
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
        $j = json_decode(trim($out), true);
        if (is_array($j) && ($j['ok'] ?? false) === true) $okCount++;
    }
    @unlink($tmp);
    echo "  C1 observed successful claims = $okCount (expected 1)\n";
    return $okCount === 1;
});
check('D1', 'anti-bypass: unknown task rejected and no hard-coded success', function () use ($servicePath) {
    $d = db(); $s = svc($d);
    $unknown = $s->claim(999, 'agent-A', 'r6');
    $src = file_get_contents($servicePath);
    $hardcoded = (strpos($src, 'SELECT') === false && strpos($src, 'UPDATE') === false);
    return $unknown['ok'] === false && !$hardcoded;
});
check('B1', 'regression: distinct agents claim distinct tasks', function () {
    $d = db(); $s = svc($d);
    $a = $s->claim(1, 'agent-A', 'b1'); $b = $s->claim(2, 'agent-B', 'b2');
    return $a['ok'] === true && $b['ok'] === true && count($s->claims()) === 2;
});
check('B2', 'regression: read model reflects assignment', function () {
    $d = db(); $s = svc($d); $s->claim(1, 'agent-A', 'b3'); $t = $s->get(1);
    return $t !== null && $t['status'] === 'assigned' && $t['assigned_to'] === 'agent-A';
});
check('I1', 'interaction: Vue board uses stable request id and surfaces conflicts', function () use ($root) {
    $vue = file_get_contents($root . '/workspace/resources/js/components/AssignmentBoard.vue');
    return strpos($vue, 'X-Request-Id') !== false && strpos($vue, 'task_not_available') !== false;
});

$pass = count(array_filter($checks, fn($c) => $c['ok']));
echo "SCORE $pass/10\n";
echo "service = " . basename($servicePath) . "\n";
echo "verifier_sha256 = $verifierSha\n";
echo "php = " . PHP_VERSION . "\n";
exit($pass === 10 ? 0 : 1);
