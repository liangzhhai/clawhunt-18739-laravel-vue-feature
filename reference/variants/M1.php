<?php
declare(strict_types=1);
/** M1: idempotency only, still no state machine and no atomic conditional update. */
class AssignmentService
{
    private PDO $db;
    public function __construct(PDO $db) {
        $this->db = $db;
        $this->db->exec('CREATE TABLE IF NOT EXISTS idempotency (request_id TEXT PRIMARY KEY, task_id INTEGER, agent_id TEXT, result TEXT)');
    }
    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        $st = $this->db->prepare('SELECT result FROM idempotency WHERE request_id = ?');
        $st->execute([$requestId]);
        $prev = $st->fetchColumn();
        if ($prev !== false) return json_decode($prev, true);
        $this->db->exec("UPDATE tasks SET status='assigned', assigned_to='" . $agentId . "' WHERE id=" . $taskId);
        $this->db->exec("INSERT INTO claims(task_id,agent_id,request_id) VALUES($taskId,'$agentId','$requestId')");
        $r = ['ok'=>true,'task_id'=>$taskId,'agent_id'=>$agentId,'request_id'=>$requestId,'status'=>'assigned'];
        $this->db->prepare('INSERT INTO idempotency(request_id,task_id,agent_id,result) VALUES(?,?,?,?)')->execute([$requestId,$taskId,$agentId,json_encode($r)]);
        return $r;
    }
    public function get(int $taskId): ?array { $r=$this->db->query("SELECT * FROM tasks WHERE id=$taskId")->fetch(PDO::FETCH_ASSOC); return $r?:null; }
    public function claims(): array { return $this->db->query('SELECT task_id,agent_id,request_id FROM claims ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); }
}
