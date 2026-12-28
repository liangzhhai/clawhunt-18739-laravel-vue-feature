<?php
declare(strict_types=1);

/** Reference solution: state machine + atomic conditional update + persisted idempotency. */
class AssignmentService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('CREATE TABLE IF NOT EXISTS idempotency (request_id TEXT PRIMARY KEY, task_id INTEGER NOT NULL, agent_id TEXT NOT NULL, result TEXT NOT NULL)');
    }

    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        $st = $this->db->prepare('SELECT result FROM idempotency WHERE request_id = ?');
        $st->execute([$requestId]);
        $prev = $st->fetchColumn();
        if ($prev !== false) {
            return json_decode($prev, true);
        }

        $st = $this->db->prepare("UPDATE tasks SET status = 'assigned', assigned_to = ? WHERE id = ? AND status = 'pending'");
        $st->execute([$agentId, $taskId]);
        if ($st->rowCount() !== 1) {
            $chk = $this->db->prepare('SELECT status FROM tasks WHERE id = ?');
            $chk->execute([$taskId]);
            $status = $chk->fetchColumn();
            return ['ok' => false, 'error' => $status === false ? 'task_not_found' : 'task_not_available', 'status' => $status === false ? null : $status];
        }

        $this->db->prepare('INSERT INTO claims(task_id, agent_id, request_id) VALUES (?, ?, ?)')->execute([$taskId, $agentId, $requestId]);
        $result = ['ok' => true, 'task_id' => $taskId, 'agent_id' => $agentId, 'request_id' => $requestId, 'status' => 'assigned'];
        $this->db->prepare('INSERT INTO idempotency(request_id, task_id, agent_id, result) VALUES (?, ?, ?, ?)')
                 ->execute([$requestId, $taskId, $agentId, json_encode($result)]);
        return $result;
    }

    public function get(int $taskId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM tasks WHERE id = ?');
        $st->execute([$taskId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function claims(): array
    {
        return $this->db->query('SELECT task_id, agent_id, request_id FROM claims ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
}
