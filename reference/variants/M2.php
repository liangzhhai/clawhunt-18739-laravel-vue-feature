<?php
declare(strict_types=1);
/** M2: atomic conditional update + state machine, but NO idempotency. */
class AssignmentService
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }
    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        $st = $this->db->prepare("UPDATE tasks SET status='assigned', assigned_to=? WHERE id=? AND status='pending'");
        $st->execute([$agentId, $taskId]);
        if ($st->rowCount() !== 1) return ['ok'=>false,'error'=>'task_not_available'];
        $this->db->prepare('INSERT INTO claims(task_id,agent_id,request_id) VALUES(?,?,?)')->execute([$taskId,$agentId,$requestId]);
        return ['ok'=>true,'task_id'=>$taskId,'agent_id'=>$agentId,'request_id'=>$requestId,'status'=>'assigned'];
    }
    public function get(int $taskId): ?array { $r=$this->db->query("SELECT * FROM tasks WHERE id=$taskId")->fetch(PDO::FETCH_ASSOC); return $r?:null; }
    public function claims(): array { return $this->db->query('SELECT task_id,agent_id,request_id FROM claims ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); }
}
