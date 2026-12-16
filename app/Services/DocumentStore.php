<?php

namespace App\Services;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DocumentStore
{
    public const int MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public const int MAX_IMAGE_DIM = 800;

    public function diskName(): string
    {
        return (string) config('filesystems.default', 'local');
    }

    /**
     * Store an uploaded document on the private disk, stripping image EXIF data and superseding any prior active doc.
     */
    public function storeUpload(
        Application $application,
        DocumentType $type,
        UploadedFile $file,
        User $actor,
        ?ApplicationDocument $derivedFrom = null,
    ): ApplicationDocument {
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Uploaded file exceeds the 5 MB maximum size.');
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $relativePath = sprintf('private/applications/%s/%s.%s', $application->public_id, Str::uuid()->toString(), $ext);

        $width = null;
        $height = null;

        if ($mime === 'image/png' && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $raw = file_get_contents($file->getRealPath());
            $gd = $raw !== false ? @imagecreatefromstring($raw) : false;

            if ($gd === false) {
                throw new RuntimeException('Unable to decode uploaded image.');
            }

            $gd = $this->downscaleGd($gd, self::MAX_IMAGE_DIM);
            $width = imagesx($gd);
            $height = imagesy($gd);

            ob_start();
            imagesavealpha($gd, true);
            imagepng($gd);
            $contents = (string) ob_get_clean();
            imagedestroy($gd);
        } elseif (in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
            $info = @getimagesize($file->getRealPath());
            if ($info !== false) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
            if (function_exists('imagecreatefromjpeg') && function_exists('imagejpeg')) {
                $gd = @imagecreatefromjpeg($file->getRealPath());
                if ($gd === false && function_exists('imagecreatefromstring')) {
                    $raw = @file_get_contents($file->getRealPath());
                    $gd = $raw !== false ? @imagecreatefromstring($raw) : false;
                }
                if ($gd === false) {
                    $contents = (string) file_get_contents($file->getRealPath());
                } else {
                    $gd = $this->downscaleGd($gd, self::MAX_IMAGE_DIM);
                    $width = imagesx($gd);
                    $height = imagesy($gd);
                    ob_start();
                    imagejpeg($gd, null, 85);
                    $contents = (string) ob_get_clean();
                    imagedestroy($gd);
                }
            } else {
                $contents = (string) file_get_contents($file->getRealPath());
            }
        } else {
            $contents = (string) file_get_contents($file->getRealPath());
        }

        Storage::disk($this->diskName())->put($relativePath, $contents);

        return $this->recordDocument(
            application: $application,
            type: $type,
            path: $relativePath,
            originalName: basename($file->getClientOriginalName()),
            mime: $mime,
            contents: $contents,
            width: $width,
            height: $height,
            actor: $actor,
            derivedFrom: $derivedFrom,
        );
    }

    /**
     * Store a base64 PNG data URL (e.g., drawn signature pad) privately.
     */
    public function storeDataUrl(
        Application $application,
        DocumentType $type,
        string $dataUrl,
        string $originalName,
        User $actor,
        ?ApplicationDocument $derivedFrom = null,
    ): ApplicationDocument {
        if (! preg_match('/^data:image\/(png|jpeg|jpg);base64,([A-Za-z0-9+\/=]+)$/', $dataUrl, $matches)) {
            throw new RuntimeException('Invalid image data URL.');
        }

        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || $decoded === '') {
            throw new RuntimeException('Unable to decode image.');
        }

        $info = @getimagesizefromstring($decoded);
        if ($info === false) {
            throw new RuntimeException('Data URL is not a valid image.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $contents = $decoded;

        if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $gd = @imagecreatefromstring($decoded);
            if ($gd !== false) {
                $width = imagesx($gd);
                $height = imagesy($gd);
                ob_start();
                imagesavealpha($gd, true);
                imagepng($gd);
                $contents = (string) ob_get_clean();
                imagedestroy($gd);
            }
        }

        $relativePath = sprintf('private/applications/%s/%s.png', $application->public_id, Str::uuid()->toString());
        Storage::disk($this->diskName())->put($relativePath, $contents);

        return $this->recordDocument(
            application: $application,
            type: $type,
            path: $relativePath,
            originalName: $originalName,
            mime: 'image/png',
            contents: $contents,
            width: $width,
            height: $height,
            actor: $actor,
            derivedFrom: $derivedFrom,
        );
    }

    private function recordDocument(
        Application $application,
        DocumentType $type,
        string $path,
        string $originalName,
        string $mime,
        string $contents,
        ?int $width,
        ?int $height,
        User $actor,
        ?ApplicationDocument $derivedFrom = null,
    ): ApplicationDocument {
        ApplicationDocument::query()
            ->where('application_id', $application->id)
            ->where('type', $type->value)
            ->where('state', DocumentState::Active->value)
            ->update(['state' => DocumentState::Superseded->value]);

        return ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'type' => $type,
            'disk' => $this->diskName(),
            'path' => $path,
            'original_name' => $originalName,
            'mime' => $mime,
            'size_bytes' => strlen($contents),
            'width' => $width,
            'height' => $height,
            'sha256' => hash('sha256', $contents),
            'state' => DocumentState::Active,
            'derived_from_id' => $derivedFrom?->id,
            'uploaded_by' => $actor->id,
        ]);
    }

    private function downscaleGd(\GdImage $src, int $maxSide): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxSide && $h <= $maxSide) {
            return $src;
        }

        $scale = min($maxSide / max(1, $w), $maxSide / max(1, $h));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($dst === false) {
            return $src;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);

        return $dst;
    }
}
