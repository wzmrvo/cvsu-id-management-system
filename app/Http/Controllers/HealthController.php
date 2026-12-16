<?php

namespace App\Http\Controllers;

use App\Services\SystemHealthService;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(SystemHealthService $health): JsonResponse
    {
        $summary = $health->summary();
        $statusCode = $summary['db'] === 'ok' ? 200 : 503;

        return response()->json([
            'status' => $summary['status'],
            'app' => $summary['app'],
            'db' => $summary['db'],
            'queues' => $summary['queues'],
            'scheduler_heartbeat' => $summary['scheduler_heartbeat'],
            'last_mail' => $summary['last_mail'],
            'disk_free_percent' => $summary['disk_free_percent'],
            'ephemeral_storage_warning' => $summary['ephemeral_storage_warning'],
        ], $statusCode);
    }
}
