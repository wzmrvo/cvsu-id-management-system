<?php

namespace App\Http\Controllers\Api;

use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Http\Controllers\Controller;
use App\Models\PrintAgent;
use App\Models\PrintJob;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrintAgentController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function nextJob(Request $request): JsonResponse
    {
        $agent = $this->authenticateAgent($request);
        if ($agent === null) {
            return response()->json(['message' => 'Unauthorized print agent.'], 401);
        }

        $agent->update(['last_seen_at' => now()]);

        $job = DB::transaction(function (): ?PrintJob {
            /** @var PrintJob|null $candidate */
            $candidate = PrintJob::query()
                ->where('driver', PrintJobDriver::Agent->value)
                ->where(function ($q): void {
                    $q->where('status', PrintJobStatus::Queued->value)
                        ->orWhere(function ($sub): void {
                            $sub->where('status', PrintJobStatus::Leased->value)
                                ->where('leased_until', '<', now());
                        });
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($candidate === null) {
                return null;
            }

            $candidate->update([
                'status' => PrintJobStatus::Leased,
                'leased_until' => now()->addMinutes(2),
                'attempts' => $candidate->attempts + 1,
            ]);

            return $candidate;
        });

        if ($job === null) {
            return response()->json(['job' => null]);
        }

        return response()->json([
            'job' => [
                'id' => $job->id,
                'printer_name' => $job->printer_name,
                'sha256' => $job->file_sha256,
                'leased_until' => $job->leased_until?->toIso8601String(),
            ],
        ]);
    }

    public function file(Request $request, PrintJob $job): StreamedResponse|JsonResponse
    {
        $agent = $this->authenticateAgent($request);
        if ($agent === null) {
            return response()->json(['message' => 'Unauthorized print agent.'], 401);
        }

        if ($job->file_path === null || ! Storage::disk('local')->exists($job->file_path)) {
            return response()->json(['message' => 'Print file not found.'], 404);
        }

        return Storage::disk('local')->response($job->file_path, "card-job-{$job->id}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function result(Request $request, PrintJob $job): JsonResponse
    {
        $agent = $this->authenticateAgent($request);
        if ($agent === null) {
            return response()->json(['message' => 'Unauthorized print agent.'], 401);
        }

        $data = $request->validate([
            'status' => ['required', 'in:printed,failed'],
            'error' => ['nullable', 'string', 'max:500'],
        ]);

        if (in_array($job->status, [PrintJobStatus::Printed, PrintJobStatus::Failed], true)) {
            return response()->json(['status' => $job->status->value, 'idempotent' => true]);
        }

        $newStatus = $data['status'] === 'printed' ? PrintJobStatus::Printed : PrintJobStatus::Failed;

        $job->update([
            'status' => $newStatus,
            'printed_at' => $newStatus === PrintJobStatus::Printed ? now() : null,
            'error' => $data['error'] ?? null,
            'leased_until' => null,
        ]);

        $this->activityLogger->log('print_agent.job_'.$newStatus->value, null, $job->application, [
            'print_job_id' => $job->id,
            'agent_id' => $agent->id,
        ]);

        return response()->json(['status' => $job->status->value]);
    }

    private function authenticateAgent(Request $request): ?PrintAgent
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return null;
        }

        return PrintAgent::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->first();
    }
}
