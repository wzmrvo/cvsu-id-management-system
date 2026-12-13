<?php

namespace App\Services;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\EnhancementStatus;
use App\Models\ApplicationDocument;
use App\Models\PhotoEnhancement;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GeminiPhotoEnhancer implements PhotoEnhancer
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * Auto-enhance a student's uploaded 1x1 photo before form submission.
     * Returns limit_hit=true on 429/quota or when disabled so UI can notify and show the manual prompt.
     *
     * @return array{ok: bool, limit_hit: bool, message: string, data_url: ?string}
     */
    public function enhanceUploadedFile(UploadedFile $file, ?string $customPrompt = null): array
    {
        $enabled = (bool) config('services.gemini.photo_enhancement_enabled', false);
        $apiKey = (string) config('services.gemini.key', '');

        if (! $enabled || $apiKey === '') {
            return $this->localStudioPolish(
                $file,
                'Applied free local 1x1 studio polish (crop, lighting & contrast). For white-polo AI editing, copy the prompt below into gemini.google.com and upload the result.'
            );
        }

        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            return ['ok' => false, 'limit_hit' => false, 'message' => 'Unable to read uploaded photo.', 'data_url' => null];
        }

        $model = (string) config('services.gemini.model', 'gemini-2.5-flash-image');
        $prompt = trim((string) ($customPrompt ?: config('services.gemini.prompt')));
        $mime = $file->getMimeType() ?: 'image/jpeg';

        try {
            $response = Http::timeout(45)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'contents' => [[
                        'parts' => [
                            ['text' => $prompt],
                            ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($raw)]],
                        ],
                    ]],
                    'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE']],
                ],
            );
        } catch (\Throwable) {
            return $this->localStudioPolish(
                $file,
                'Gemini AI service is unreachable. Applied free local 1x1 studio polish instead. For white-polo AI editing, copy the prompt below into gemini.google.com and upload the result.'
            );
        }

        if ($response->status() === 429 || str_contains((string) $response->body(), 'RESOURCE_EXHAUSTED')) {
            return $this->localStudioPolish(
                $file,
                'Gemini API usage limit reached. Applied free local 1x1 studio polish instead. For white-polo AI editing, copy the prompt below into gemini.google.com and upload the result.'
            );
        }

        if (! $response->successful()) {
            return $this->localStudioPolish(
                $file,
                'Gemini AI could not process this photo right now. Applied free local 1x1 studio polish instead. For white-polo AI editing, copy the prompt below into gemini.google.com and upload the result.'
            );
        }

        $parts = $response->json('candidates.0.content.parts', []);
        foreach ($parts as $part) {
            if (isset($part['inlineData']['data'])) {
                $outMime = $part['inlineData']['mimeType'] ?? 'image/png';

                return [
                    'ok' => true,
                    'limit_hit' => false,
                    'message' => 'Photo automatically enhanced with AI!',
                    'data_url' => 'data:'.$outMime.';base64,'.$part['inlineData']['data'],
                ];
            }
        }

        return $this->localStudioPolish(
            $file,
            'Gemini AI did not return an enhanced image. Applied free local 1x1 studio polish instead. For white-polo AI editing, copy the prompt below into gemini.google.com and upload the result.'
        );
    }

    /**
     * Apply free local GD 1x1 studio polish (center square crop, lighting/contrast balance, near-white border cleanup).
     *
     * @return array{ok: bool, limit_hit: bool, message: string, data_url: string|null}
     */
    private function localStudioPolish(UploadedFile $file, string $notice): array
    {
        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            return ['ok' => false, 'limit_hit' => true, 'message' => 'Unable to read uploaded photo.', 'data_url' => null];
        }

        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'Unable to process uploaded photo. Please use the prompt below in your own Gemini / AI tool.',
                'data_url' => null,
            ];
        }

        $srcWidth = imagesx($src);
        $srcHeight = imagesy($src);
        $side = min($srcWidth, $srcHeight);
        $srcX = (int) floor(($srcWidth - $side) / 2);
        $srcY = (int) floor(($srcHeight - $side) / 2);

        $targetSize = 600;
        $dst = imagecreatetruecolor($targetSize, $targetSize);
        if ($dst === false) {
            imagedestroy($src);

            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'Unable to initialize image canvas. Please use the prompt below in your own Gemini / AI tool.',
                'data_url' => null,
            ];
        }

        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $side, $side);

        imagefilter($dst, IMG_FILTER_BRIGHTNESS, 8);
        imagefilter($dst, IMG_FILTER_CONTRAST, -6);

        $borderMargin = (int) round($targetSize * 0.12);
        $saturationFactor = 0.85;
        for ($y = 0; $y < $targetSize; $y++) {
            for ($x = 0; $x < $targetSize; $x++) {
                $rgb = imagecolorat($dst, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $inOuterBorder = $x < $borderMargin || $x >= ($targetSize - $borderMargin) || $y < $borderMargin;
                if ($inOuterBorder && $r >= 215 && $g >= 215 && $b >= 215) {
                    imagesetpixel($dst, $x, $y, $white);

                    continue;
                }

                $luma = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                $nr = (int) max(0, min(255, round($luma + (($r - $luma) * $saturationFactor))));
                $ng = (int) max(0, min(255, round($luma + (($g - $luma) * $saturationFactor))));
                $nb = (int) max(0, min(255, round($luma + (($b - $luma) * $saturationFactor))));
                $color = ($nr << 16) | ($ng << 8) | $nb;
                imagesetpixel($dst, $x, $y, $color);
            }
        }

        ob_start();
        imagepng($dst);
        $pngBytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if ($pngBytes === false || $pngBytes === '') {
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'Unable to encode polished photo. Please use the prompt below in your own Gemini / AI tool.',
                'data_url' => null,
            ];
        }

        return [
            'ok' => true,
            'limit_hit' => true,
            'message' => $notice,
            'data_url' => 'data:image/png;base64,'.base64_encode($pngBytes),
        ];
    }

    /**
     * Enhance a photo using the Gemini API ONLY when explicitly enabled by config (default off).
     *
     * @param  list<string>  $operations
     */
    public function enhance(
        ApplicationDocument $source,
        array $operations,
        User $actor,
        ?string $instruction = null,
    ): PhotoEnhancement {
        $enabled = (bool) config('services.gemini.photo_enhancement_enabled', false);
        $apiKey = (string) config('services.gemini.key', '');

        if (! $enabled || $apiKey === '') {
            throw new DomainException('Gemini AI photo enhancement is disabled by configuration (default off for privacy).');
        }

        $raw = Storage::disk($source->disk)->get($source->path);
        if ($raw === null) {
            throw new DomainException('Source photo file could not be read.');
        }

        $model = (string) config('services.gemini.model', 'gemini-2.0-flash-exp-image-generation');
        $prompt = trim((string) ($instruction ?: config('services.gemini.prompt')));

        $response = Http::timeout(45)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
            [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $source->mime,
                                    'data' => base64_encode($raw),
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseModalities' => ['TEXT', 'IMAGE'],
                ],
            ],
        );

        if (! $response->successful()) {
            throw new DomainException('Gemini photo enhancement request failed.');
        }

        $parts = $response->json('candidates.0.content.parts', []);
        $imageBase64 = null;
        $outMime = 'image/png';
        foreach ($parts as $part) {
            if (isset($part['inlineData']['data'])) {
                $imageBase64 = $part['inlineData']['data'];
                $outMime = $part['inlineData']['mimeType'] ?? 'image/png';
                break;
            }
        }

        if ($imageBase64 === null) {
            throw new DomainException('Gemini response did not include an enhanced image.');
        }

        $decoded = base64_decode($imageBase64, true);
        if ($decoded === false) {
            throw new DomainException('Unable to decode Gemini image output.');
        }

        $ext = $outMime === 'image/jpeg' ? 'jpg' : 'png';
        $newPath = sprintf(
            'private/applications/%s/%s.%s',
            $source->application->public_id,
            Str::uuid()->toString(),
            $ext,
        );
        Storage::disk($source->disk)->put($newPath, $decoded);

        $derived = ApplicationDocument::query()->create([
            'application_id' => $source->application_id,
            'type' => DocumentType::PhotoEnhanced,
            'disk' => $source->disk,
            'path' => $newPath,
            'original_name' => 'gemini_enhanced_'.$source->original_name,
            'mime' => $outMime,
            'size_bytes' => strlen($decoded),
            'width' => $source->width,
            'height' => $source->height,
            'sha256' => hash('sha256', $decoded),
            'state' => DocumentState::Active,
            'derived_from_id' => $source->id,
            'uploaded_by' => $actor->id,
        ]);

        $enhancement = PhotoEnhancement::query()->create([
            'application_id' => $source->application_id,
            'source_document_id' => $source->id,
            'result_document_id' => $derived->id,
            'requested_by' => $actor->id,
            'instruction' => $prompt,
            'operations' => $operations,
            'provider' => 'gemini',
            'status' => EnhancementStatus::Completed,
        ]);

        $this->activityLogger->log('photo.enhanced_gemini', $actor, $source->application, [
            'enhancement_id' => $enhancement->id,
            'source_document_id' => $source->id,
            'result_document_id' => $derived->id,
        ]);

        return $enhancement;
    }
}
