<?php

namespace App\Console\Commands;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\ApplicationDocument;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredDocumentsCommand extends Command
{
    protected $signature = 'privacy:purge-expired {--execute : Actually delete expired files instead of running a dry-run}';

    protected $description = 'Purge expired uploaded photos, signatures, CORs, and affidavits after legal.retention_photos_days';

    public function handle(ActivityLogger $activityLogger): int
    {
        $raw = Setting::getValue('legal.retention_photos_days', ['value' => '[TO BE CONFIRMED BY THE UNIVERSITY]'])['value'] ?? '';

        if (! is_numeric($raw) || (int) $raw < 1) {
            $this->error('Refusing to run: legal.retention_photos_days is still a placeholder or not a positive integer.');

            return self::FAILURE;
        }

        $days = (int) $raw;
        $cutoff = now()->subDays($days);
        $execute = (bool) $this->option('execute');

        $types = [
            DocumentType::PhotoSubmitted->value,
            DocumentType::PhotoEnhanced->value,
            DocumentType::PhotoFaceToFace->value,
            DocumentType::Signature->value,
            DocumentType::CertificateOfRegistration->value,
            DocumentType::AffidavitOfLoss->value,
        ];

        $query = ApplicationDocument::query()
            ->whereIn('type', $types)
            ->where('created_at', '<=', $cutoff)
            ->where('original_name', '!=', '[purged]')
            ->whereHas('application', fn ($q) => $q->whereIn('status', [
                ApplicationStatus::Claimed->value,
                ApplicationStatus::Rejected->value,
            ]));

        $count = $query->count();
        if (! $execute) {
            $this->info("[Dry-run] Found {$count} expired document(s) older than {$days} days (cutoff: {$cutoff->toDateTimeString()}). Pass --execute to purge.");

            return self::SUCCESS;
        }

        $purged = 0;
        $query->chunkById(100, function ($docs) use (&$purged): void {
            foreach ($docs as $doc) {
                if ($doc->path && Storage::disk($doc->disk ?: 'local')->exists($doc->path)) {
                    Storage::disk($doc->disk ?: 'local')->delete($doc->path);
                }

                $doc->update([
                    'state' => DocumentState::Superseded,
                    'original_name' => '[purged]',
                ]);
                $purged++;
            }
        });

        $activityLogger->log('privacy.purged_expired_documents', null, null, [
            'count' => $purged,
            'retention_days' => $days,
        ]);

        $this->info("Purged {$purged} expired document(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
