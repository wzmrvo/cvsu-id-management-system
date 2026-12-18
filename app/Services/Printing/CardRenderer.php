<?php

namespace App\Services\Printing;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CardRenderer
{
    /**
     * Render the active CardTemplate + verified application assets to a deterministic CR80 PDF stored privately.
     *
     * @return array{path: string, sha256: string, binary: string}
     */
    public function renderToPrivatePdf(Application $application, CardTemplate $template): array
    {
        try {
            $binary = $this->renderBinary($application, $template);
            $path = sprintf('private/print-jobs/%s/%s.pdf', $application->public_id, Str::uuid()->toString());
            Storage::disk('local')->put($path, $binary);

            return [
                'path' => $path,
                'sha256' => hash('sha256', $binary),
                'binary' => $binary,
            ];
        } catch (DomainException $e) {
            throw $e;
        } catch (Throwable $e) {
            $errorId = (string) Str::uuid();
            Log::error('CR80 PDF rendering failed', [
                'error_id' => $errorId,
                'application_id' => $application->id,
                'template_id' => $template->id,
                'exception' => $e->getMessage(),
            ]);

            throw new DomainException("Could not generate the CR80 print PDF (ref: {$errorId}).");
        }
    }

    /**
     * Render CR80 PDF binary without persisting a PrintJob or file (for previewing).
     */
    public function renderBinary(Application $application, CardTemplate $template): string
    {
        $application->loadMissing(['claim.faceDocument', 'claim.signatureDocument']);

        $photoDoc = $application->claim?->faceDocument ?? $this->resolveVerifiedPhoto($application);
        $sigDoc = $application->claim?->signatureDocument ?? $this->resolveActiveDocument($application, DocumentType::Signature);

        $logoPath = public_path('images/cvsu-logo.png');
        $logoDataUri = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath)) : null;

        $signatory = Setting::getValue('registrar_signatory', [
            'name' => 'EDWINA O. RODEROS, RPm',
            'title' => 'University Registrar',
            'signature_path' => null,
            'signature_data_uri' => null,
        ]);

        $signatorySigDataUri = null;
        if (! empty($signatory['signature_path']) && Storage::disk('local')->exists((string) $signatory['signature_path'])) {
            $rawSig = Storage::disk('local')->get((string) $signatory['signature_path']);
            $ext = strtolower(pathinfo((string) $signatory['signature_path'], PATHINFO_EXTENSION) ?: 'png');
            $sigMime = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
            $signatorySigDataUri = $rawSig !== null && $rawSig !== '' ? $this->bytesToDownscaledDataUri($rawSig, $sigMime, 600, true) : null;
        }
        if ($signatorySigDataUri === null && ! empty($signatory['signature_data_uri']) && preg_match('/^data:(image\/(?:png|jpeg|jpg));base64,(.+)$/', (string) $signatory['signature_data_uri'], $m)) {
            $rawSig = base64_decode($m[2], true);
            if ($rawSig !== false && $rawSig !== '') {
                $signatorySigDataUri = $this->bytesToDownscaledDataUri($rawSig, $m[1], 600, true);
            }
        }
        if ($signatorySigDataUri === null) {
            $sampleSigPath = public_path('images/sample-signature.svg');
            if (is_file($sampleSigPath)) {
                $signatorySigDataUri = 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($sampleSigPath));
            }
        }

        $termSemRaw = (string) ($application->semester ?: (Setting::getValue('academic.current_semester', ['value' => '1st'])['value'] ?? '1st'));
        $semesterLabel = match (strtolower(trim($termSemRaw))) {
            '1', '1st', 'first', 'first semester', '1st semester' => 'FIRST SEMESTER',
            '2', '2nd', 'second', 'second semester', '2nd semester' => 'SECOND SEMESTER',
            'midyear', 'summer' => 'MIDYEAR',
            default => strtoupper(trim($termSemRaw)),
        };
        $academicYear = (string) ($application->academic_year ?: (Setting::getValue('academic.current_year', ['value' => '2026-2027'])['value'] ?? '2026-2027'));

        $mi = $application->middle_name ? strtoupper(substr(trim((string) $application->middle_name), 0, 1)).'.' : '';
        $fullName = trim(implode(' ', array_filter([
            (string) ($application->first_name ?? ''),
            $mi,
            (string) ($application->last_name ?? ''),
        ])));
        $fullAddress = implode(', ', array_filter([
            $application->street_address ?? null,
            $application->barangay ?? null,
            $application->city_municipality ?? null,
            $application->province ?? null,
        ]));

        // Convert mm to points (1 mm = 2.83464567 pt) for deterministic DomPDF page size
        $wPt = max(100.0, (float) ($template->width_mm ?: 53.98)) * 2.83464567;
        $hPt = max(100.0, (float) ($template->height_mm ?: 85.6)) * 2.83464567;

        return Pdf::loadView('pdf.id-card', [
            'application' => $application,
            'template' => $template,
            'layout' => is_array($template->layout) ? $template->layout : [],
            'fullName' => $fullName !== '' ? $fullName : 'Student Name',
            'fullAddress' => $fullAddress,
            'semesterLabel' => $semesterLabel,
            'academicYear' => $academicYear,
            'logoDataUri' => $logoDataUri,
            'ribbonDataUri' => $this->buildTopRibbonDataUri(),
            'photoDataUri' => $this->docToDataUri($photoDoc),
            'signatureDataUri' => $this->docToDataUri($sigDoc, true),
            'signatoryName' => (string) ($signatory['name'] ?? 'University Registrar'),
            'signatoryTitle' => (string) ($signatory['title'] ?? 'University Registrar'),
            'signatorySignatureDataUri' => $signatorySigDataUri,
        ])->setPaper([0, 0, $wPt, $hPt])->output();
    }

    /**
     * Build a DomPDF-safe slanted green-to-gold corner ribbon SVG matching the web card preview.
     */
    private function buildTopRibbonDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="35" viewBox="0 0 100 35" preserveAspectRatio="none">'
            .'<polygon points="8,0 100,0 100,35 33,35" fill="#1E6B45" fill-opacity="0.16"/>'
            .'<polygon points="26,0 100,0 100,35 44,35" fill="#1E6B45" fill-opacity="0.28"/>'
            .'<polygon points="42,0 100,0 100,35 55,35" fill="#1E6B45" fill-opacity="0.45"/>'
            .'<polygon points="60,0 100,0 100,35 68,35" fill="#6E833B" fill-opacity="0.55"/>'
            .'<polygon points="74,0 100,0 100,35 80,35" fill="#D69E2E" fill-opacity="0.72"/>'
            .'<polygon points="86,0 100,0 100,35 90,35" fill="#D69E2E" fill-opacity="0.80"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Precedence: face-to-face photo -> accepted enhanced photo -> submitted photo.
     */
    public function resolveVerifiedPhoto(Application $application): ?ApplicationDocument
    {
        return $this->resolveActiveDocument($application, DocumentType::PhotoFaceToFace)
            ?? $this->resolveActiveDocument($application, DocumentType::PhotoEnhanced)
            ?? $this->resolveActiveDocument($application, DocumentType::PhotoSubmitted);
    }

    private function resolveActiveDocument(Application $application, DocumentType $type): ?ApplicationDocument
    {
        return ApplicationDocument::query()
            ->where('application_id', $application->id)
            ->where('type', $type->value)
            ->where('state', DocumentState::Active->value)
            ->latest('id')
            ->first();
    }

    private function docToDataUri(?ApplicationDocument $doc, bool $flattenToWhite = false): ?string
    {
        if ($doc === null || ! $doc->path) {
            return null;
        }

        $diskName = $doc->disk ?: (string) config('filesystems.default', 'local');
        if (! Storage::disk($diskName)->exists($doc->path)) {
            return null;
        }

        $bytes = Storage::disk($diskName)->get($doc->path);
        if ($bytes === null || $bytes === '') {
            return null;
        }

        $mime = $doc->mime ?: 'image/png';

        return $this->bytesToDownscaledDataUri($bytes, $mime, 600, $flattenToWhite);
    }

    private function bytesToDownscaledDataUri(string $bytes, string $mime, int $maxDim, bool $flattenToWhite = false): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $w = imagesx($src);
        $h = imagesy($src);

        if (! $flattenToWhite && $w <= $maxDim && $h <= $maxDim) {
            imagedestroy($src);

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $scale = min(1.0, min($maxDim / max(1, $w), $maxDim / max(1, $h)));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($dst === false) {
            imagedestroy($src);

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        if ($flattenToWhite) {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagealphablending($dst, true);
            if ($white !== false) {
                imagefill($dst, 0, 0, $white);
            }
        } else {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        ob_start();
        if (! $flattenToWhite && $mime === 'image/jpeg' && function_exists('imagejpeg')) {
            imagejpeg($dst, null, 85);
        } else {
            imagepng($dst);
            $mime = 'image/png';
        }
        $out = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if (! is_string($out) || $out === '') {
            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        return 'data:'.$mime.';base64,'.base64_encode($out);
    }
}
