<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class PhotoQualityChecker
{
    private const int MIN_DIMENSION = 300;

    private const float ASPECT_TOLERANCE = 0.08;

    private const int MAX_BYTES = 5 * 1024 * 1024;

    /**
     * Validate a submitted 1x1 ID photo server-side and return an advisory white-background check.
     *
     * @return array{ok: bool, errors: list<string>, warnings: list<string>, width: int, height: int}
     */
    public function inspect(UploadedFile $file, bool $allowNonSquare = false): array
    {
        $errors = [];
        $warnings = [];

        $realMime = $file->getMimeType() ?: $file->getClientMimeType();
        if (! in_array($realMime, ['image/jpeg', 'image/jpg', 'image/png'], true)) {
            $errors[] = 'ID photo must be a JPG or PNG image.';
        }

        if (($file->getSize() ?? 0) > self::MAX_BYTES) {
            $errors[] = 'ID photo exceeds the 5 MB maximum size.';
        }

        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            return [
                'ok' => false,
                'errors' => ['Uploaded file is not a valid image.'],
                'warnings' => [],
                'width' => 0,
                'height' => 0,
            ];
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if ($width < self::MIN_DIMENSION || $height < self::MIN_DIMENSION) {
            $errors[] = 'ID photo must be at least 300 × 300 pixels.';
        }

        $maxSide = max($width, $height);
        if (! $allowNonSquare && $maxSide > 0 && (abs($width - $height) / $maxSide) > self::ASPECT_TOLERANCE) {
            $errors[] = 'ID photo must be square (1:1 aspect ratio).';
        }

        if ($errors === [] && function_exists('imagecreatefromstring')) {
            $raw = file_get_contents($file->getRealPath());
            $img = $raw !== false ? @imagecreatefromstring($raw) : false;
            if ($img !== false) {
                if (! $this->hasNearWhiteBorder($img, $width, $height)) {
                    $warnings[] = 'Photo border does not appear plain white; registrar may enhance or request replacement.';
                }
                imagedestroy($img);
            }
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
            'width' => $width,
            'height' => $height,
        ];
    }

    private function hasNearWhiteBorder(\GdImage $img, int $width, int $height): bool
    {
        $samples = [
            [2, 2],
            [$width - 3, 2],
            [(int) ($width / 2), 2],
            [2, (int) ($height / 2)],
            [$width - 3, (int) ($height / 2)],
        ];

        $brightCount = 0;
        foreach ($samples as [$x, $y]) {
            $rgb = imagecolorat($img, max(0, min($width - 1, $x)), max(0, min($height - 1, $y)));
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            if ($r >= 205 && $g >= 205 && $b >= 205) {
                $brightCount++;
            }
        }

        return $brightCount >= 3;
    }
}
