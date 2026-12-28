<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\AssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController
{
    public function __construct(private AssignmentService $service) {}

    public function claim(Request $request, int $taskId): JsonResponse
    {
        $result = $service_result = $this->service->claim(
            $taskId,
            (string) $request->input('agent_id', ''),
            (string) $request->header('X-Request-Id', '')
        );
        return response()->json($result, $result['ok'] ? 200 : 409);
    }

    public function show(int $taskId): JsonResponse
    {
        return response()->json($this->service->get($taskId));
    }
}
