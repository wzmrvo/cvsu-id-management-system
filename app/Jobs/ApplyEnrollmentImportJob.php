<?php

namespace App\Jobs;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\ImportRowAction;
use App\Models\Application;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\EnrollmentRecordChange;
use App\Models\ProgramDuration;
use App\Models\StudentAccountSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ApplyEnrollmentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $importId,
        public readonly int $actorId,
        public readonly string $conflictResolution = 'keep_mine',
    ) {}

    public function handle(): void
    {
        $import = EnrollmentImport::query()->find($this->importId);
        if ($import === null || ! in_array($import->status, ['queued', 'processing'], true)) {
            return;
        }

        $import->update(['status' => 'processing']);

        $identityFields = [
            'last_name', 'first_name', 'middle_name', 'program', 'sex',
            'blood_type', 'guardian_name', 'guardian_contact',
            'academic_year', 'semester', 'year_level', 'section', 'email', 'address',
        ];

        EnrollmentImportRow::query()
            ->where('import_id', $import->id)
            ->where('applied', false)
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($import, $identityFields): void {
                DB::transaction(function () use ($rows, $import, $identityFields): void {
                    foreach ($rows as $row) {
                        $data = $row->normalized ?? [];
                        $action = $row->action;

                        if ($action === ImportRowAction::Create) {
                            $attrs = ['student_number' => $row->student_number];
                            foreach ($identityFields as $f) {
                                $attrs[$f] = $data[$f] ?? null;
                            }
                            $attrs['import_id'] = $import->id;
                            $attrs['last_import_id'] = $import->id;
                            $attrs['first_seen_import_id'] = $import->id;
                            $attrs['last_seen_at'] = now();
                            $attrs['source'] = 'csv';
                            $attrs['source_hash'] = hash('sha256', json_encode($attrs));

                            $record = EnrollmentRecord::query()->create($attrs);

                            ProgramDuration::query()->firstOrCreate(
                                ['program' => $record->program],
                                ['years' => null, 'is_confirmed' => false],
                            );

                            EnrollmentRecordChange::query()->create([
                                'import_id' => $import->id,
                                'enrollment_record_id' => $record->id,
                                'action' => 'create',
                                'before' => null,
                                'after' => $attrs,
                                'source' => 'csv',
                                'created_by' => $this->actorId,
                            ]);
                        } elseif (in_array($action, [ImportRowAction::Update, ImportRowAction::Conflict], true)) {
                            $record = EnrollmentRecord::query()->where('student_number', $row->student_number)->first();
                            if ($record !== null) {
                                $manualFields = $record->manual_fields ?? [];
                                $before = [];
                                $after = [];
                                $updates = ['last_import_id' => $import->id, 'last_seen_at' => now()];

                                foreach ($identityFields as $f) {
                                    $newVal = $data[$f] ?? null;
                                    $oldVal = $record->{$f};

                                    if (in_array($f, $manualFields, true) && $this->conflictResolution === 'keep_mine') {
                                        continue;
                                    }

                                    if ((string) $oldVal !== (string) $newVal) {
                                        $before[$f] = $oldVal;
                                        $after[$f] = $newVal;
                                        $updates[$f] = $newVal;
                                    }
                                }

                                if ($this->conflictResolution === 'use_csv' && $manualFields !== []) {
                                    $updates['manual_fields'] = [];
                                }

                                $record->update($updates);

                                if ($after !== []) {
                                    EnrollmentRecordChange::query()->create([
                                        'import_id' => $import->id,
                                        'enrollment_record_id' => $record->id,
                                        'action' => 'update',
                                        'before' => $before,
                                        'after' => $after,
                                        'source' => 'csv',
                                        'created_by' => $this->actorId,
                                    ]);
                                }
                            }
                        } elseif ($action === ImportRowAction::Unchanged) {
                            EnrollmentRecord::query()
                                ->where('student_number', $row->student_number)
                                ->update(['last_import_id' => $import->id, 'last_seen_at' => now()]);
                        } elseif ($action === ImportRowAction::Remove) {
                            $hasOpenApp = Application::query()
                                ->where('student_number', $row->student_number)
                                ->whereIn('status', [
                                    ApplicationStatus::Draft->value,
                                    ApplicationStatus::Submitted->value,
                                    ApplicationStatus::NeedsCorrection->value,
                                    ApplicationStatus::Approved->value,
                                ])
                                ->exists();

                            $hasActiveSchedule = ClaimSchedule::query()
                                ->whereHas('application', fn ($q) => $q->where('student_number', $row->student_number))
                                ->whereIn('status', [
                                    ClaimScheduleStatus::ProvisionalHold->value,
                                    ClaimScheduleStatus::Scheduled->value,
                                ])
                                ->exists();

                            if (! $hasOpenApp && ! $hasActiveSchedule) {
                                $targetStatus = AcademicStatus::tryFrom((string) $import->remove_target_status) ?? AcademicStatus::Inactive;
                                StudentAccountSetting::query()->updateOrCreate(
                                    ['student_number' => $row->student_number],
                                    [
                                        'academic_status' => $targetStatus,
                                        'status_changed_at' => now(),
                                        'status_changed_by' => $this->actorId,
                                        'status_reason' => $import->note ?: 'Updated via Remove CSV import',
                                    ],
                                );
                            }
                        }

                        $row->update(['applied' => true]);
                    }
                });
            });

        $import->update([
            'status' => 'completed',
            'confirmed_at' => $import->confirmed_at ?? now(),
        ]);
    }
}
