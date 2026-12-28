<?php
declare(strict_types=1);

/**
 * Initial workspace implementation (INTENTIONALLY DEFECTIVE).
 * Feature: claim a task from a shared pool, Laravel service layer.
 * Known gaps: no state machine, no atomic conditional update, no idempotency.
 */
class AssignmentService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        $row = $this->db->query("SELECT * FROM tasks WHERE id = " . $taskId)->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'error' => 'task_not_found'];
        }
        $this->db->exec("UPDATE tasks SET status = 'assigned', assigned_to = '" . $agentId . "' WHERE id = " . $taskId);
        $this->db->exec("INSERT INTO claims(task_id, agent_id, request_id) VALUES (" . $taskId . ", '" . $agentId . "', '" . $requestId . "')");
        return [
            'ok' => true,
            'task_id' => $taskId,
            'agent_id' => $agentId,
            'request_id' => $requestId,
            'status' => 'assigned',
        ];
    }

    public function get(int $taskId): ?array
    {
        $row = $this->db->query("SELECT * FROM tasks WHERE id = " . $taskId)->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function claims(): array
    {
        return $this->db->query("SELECT task_id, agent_id, request_id FROM claims ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC);
    }
}
