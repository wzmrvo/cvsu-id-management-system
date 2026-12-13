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
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'Auto AI enhancement is currently unavailable. Please use the prompt below in your own Gemini / AI tool and upload the result.',
                'data_url' => null,
            ];
        }

        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            return ['ok' => false, 'limit_hit' => false, 'message' => 'Unable to read uploaded photo.', 'data_url' => null];
        }

        $model = (string) config('services.gemini.model', 'gemini-2.0-flash-exp-image-generation');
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
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'AI enhancement service is unreachable. Use the prompt below in your own Gemini / AI tool.',
                'data_url' => null,
            ];
        }

        if ($response->status() === 429 || str_contains((string) $response->body(), 'RESOURCE_EXHAUSTED')) {
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'AI enhancement usage limit reached. Please use the prompt below in your own Gemini / AI tool and upload the enhanced photo.',
                'data_url' => null,
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'limit_hit' => true,
                'message' => 'AI enhancement could not process this photo right now. Use the prompt below in your own AI tool.',
                'data_url' => null,
            ];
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

        return [
            'ok' => false,
            'limit_hit' => true,
            'message' => 'AI did not return an enhanced image. Use the prompt below in your own Gemini / AI tool.',
            'data_url' => null,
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
