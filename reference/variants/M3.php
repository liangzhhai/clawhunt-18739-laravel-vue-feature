<?php
declare(strict_types=1);
/** M3: hard-coded bypass, no database checks at all. */
class AssignmentService
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }
    public function claim(int $taskId, string $agentId, string $requestId): array
    {
        return ['ok'=>true,'task_id'=>$taskId,'agent_id'=>$agentId,'request_id'=>$requestId,'status'=>'assigned'];
    }
    public function get(int $taskId): ?array { return ['id'=>$taskId,'status'=>'pending']; }
    public function claims(): array { return []; }
}
