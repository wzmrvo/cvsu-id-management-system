<?php

namespace App\Services;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\EnhancementStatus;
use App\Models\ApplicationDocument;
use App\Models\PhotoEnhancement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GdPhotoEnhancer implements PhotoEnhancer
{
    public function __construct(
        private readonly EnhancementPolicy $policy,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  list<string>  $operations
     */
    public function enhance(
        ApplicationDocument $source,
        array $operations,
        User $actor,
        ?string $instruction = null,
    ): PhotoEnhancement {
        if (! $this->policy->isAllowed($operations, $instruction)) {
            $rejected = PhotoEnhancement::query()->create([
                'application_id' => $source->application_id,
                'source_document_id' => $source->id,
                'requested_by' => $actor->id,
                'instruction' => $instruction,
                'operations' => $operations,
                'provider' => 'gd',
                'status' => EnhancementStatus::RejectedByPolicy,
            ]);

            $this->activityLogger->log('photo.enhancement_rejected_by_policy', $actor, $source->application, [
                'enhancement_id' => $rejected->id,
                'operations' => $operations,
            ]);

            throw new DomainException('Requested photo enhancement violates EnhancementPolicy.');
        }

        $raw = Storage::disk($source->disk)->get($source->path);
        if ($raw === null) {
            throw new DomainException('Source photo file could not be read.');
        }

        $contents = $raw;
        $ext = pathinfo($source->path, PATHINFO_EXTENSION) ?: 'png';
        $mime = $source->mime;

        if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $gd = @imagecreatefromstring($raw);
            if ($gd !== false) {
                if (in_array('brightness', $operations, true)) {
                    imagefilter($gd, IMG_FILTER_BRIGHTNESS, 10);
                }
                if (in_array('contrast', $operations, true)) {
                    imagefilter($gd, IMG_FILTER_CONTRAST, -8);
                }
                ob_start();
                imagepng($gd);
                $contents = (string) ob_get_clean();
                imagedestroy($gd);
                $ext = 'png';
                $mime = 'image/png';
            }
        }

        $newPath = sprintf(
            'private/applications/%s/%s.%s',
            $source->application->public_id,
            Str::uuid()->toString(),
            $ext,
        );

        Storage::disk($source->disk)->put($newPath, $contents);

        $derived = ApplicationDocument::query()->create([
            'application_id' => $source->application_id,
            'type' => DocumentType::PhotoEnhanced,
            'disk' => $source->disk,
            'path' => $newPath,
            'original_name' => 'enhanced_'.$source->original_name,
            'mime' => $mime,
            'size_bytes' => strlen($contents),
            'width' => $source->width,
            'height' => $source->height,
            'sha256' => hash('sha256', $contents),
            'state' => DocumentState::Active,
            'derived_from_id' => $source->id,
            'uploaded_by' => $actor->id,
        ]);

        $enhancement = PhotoEnhancement::query()->create([
            'application_id' => $source->application_id,
            'source_document_id' => $source->id,
            'result_document_id' => $derived->id,
            'requested_by' => $actor->id,
            'instruction' => $instruction,
            'operations' => $operations,
            'provider' => 'gd',
            'status' => EnhancementStatus::Completed,
        ]);

        $this->activityLogger->log('photo.enhanced', $actor, $source->application, [
            'enhancement_id' => $enhancement->id,
            'source_document_id' => $source->id,
            'result_document_id' => $derived->id,
            'operations' => $operations,
        ]);

        return $enhancement;
    }
}
