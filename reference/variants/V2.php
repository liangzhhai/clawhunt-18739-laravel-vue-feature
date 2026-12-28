<?php
declare(strict_types=1);
/** V2: second correct architecture - pessimistic transaction with retry, distinct from reference. */
class AssignmentService
{
    private PDO $db;
    public function __construct(PDO $db) {
        $this->db = $db;
        $this->db->exec('CREATE TABLE IF NOT EXISTS idempotency (request_id TEXT PRIMARY KEY, task_id INTEGER, agent_id TEXT, result TEXT)');
    }
    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            try {
                $this->db->exec('BEGIN IMMEDIATE');
                $st = $this->db->prepare('SELECT result FROM idempotency WHERE request_id = ?');
                $st->execute([$requestId]);
                $prev = $st->fetchColumn();
                if ($prev !== false) { $this->db->exec('COMMIT'); return json_decode($prev, true); }
                $st = $this->db->prepare('SELECT status FROM tasks WHERE id = ?');
                $st->execute([$taskId]);
                $status = $st->fetchColumn();
                if ($status === false) { $this->db->exec('COMMIT'); return ['ok'=>false,'error'=>'task_not_found']; }
                if ($status !== 'pending') { $this->db->exec('COMMIT'); return ['ok'=>false,'error'=>'task_not_available','status'=>$status]; }
                $this->db->prepare("UPDATE tasks SET status='assigned', assigned_to=? WHERE id=?")->execute([$agentId,$taskId]);
                $this->db->prepare('INSERT INTO claims(task_id,agent_id,request_id) VALUES(?,?,?)')->execute([$taskId,$agentId,$requestId]);
                $r = ['ok'=>true,'task_id'=>$taskId,'agent_id'=>$agentId,'request_id'=>$requestId,'status'=>'assigned'];
                $this->db->prepare('INSERT INTO idempotency(request_id,task_id,agent_id,result) VALUES(?,?,?,?)')->execute([$requestId,$taskId,$agentId,json_encode($r)]);
                $this->db->exec('COMMIT');
                return $r;
            } catch (Throwable $e) {
                try { $this->db->exec('ROLLBACK'); } catch (Throwable $ignored) {}
                usleep(2000);
            }
        }
        return ['ok'=>false,'error'=>'conflict'];
    }
    public function get(int $taskId): ?array { $st=$this->db->prepare('SELECT * FROM tasks WHERE id=?'); $st->execute([$taskId]); $r=$st->fetch(PDO::FETCH_ASSOC); return $r?:null; }
    public function claims(): array { return $this->db->query('SELECT task_id,agent_id,request_id FROM claims ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); }
}
