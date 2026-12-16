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
        $photoDoc = $this->resolveVerifiedPhoto($application);
        $sigDoc = $this->resolveActiveDocument($application, DocumentType::Signature);

        $logoPath = public_path('images/cvsu-logo.png');
        $logoDataUri = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath)) : null;

        $signatory = Setting::getValue('registrar_signatory', [
            'name' => 'EDWINA O. RODEROS, RPm',
            'title' => 'University Registrar',
            'signature_path' => null,
        ]);

        $signatorySigDataUri = null;
        if (! empty($signatory['signature_path']) && Storage::disk('local')->exists((string) $signatory['signature_path'])) {
            $rawSig = Storage::disk('local')->get((string) $signatory['signature_path']);
            $signatorySigDataUri = $rawSig !== null ? $this->bytesToDownscaledDataUri($rawSig, 'image/png', 600) : null;
        }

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
            'logoDataUri' => $logoDataUri,
            'photoDataUri' => $this->docToDataUri($photoDoc),
            'signatureDataUri' => $this->docToDataUri($sigDoc),
            'signatoryName' => (string) ($signatory['name'] ?? 'University Registrar'),
            'signatoryTitle' => (string) ($signatory['title'] ?? 'University Registrar'),
            'signatorySignatureDataUri' => $signatorySigDataUri,
        ])->setPaper([0, 0, $wPt, $hPt])->output();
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

    private function docToDataUri(?ApplicationDocument $doc): ?string
    {
        if ($doc === null || ! $doc->disk || ! $doc->path || ! Storage::disk($doc->disk)->exists($doc->path)) {
            return null;
        }

        $bytes = Storage::disk($doc->disk)->get($doc->path);
        if ($bytes === null || $bytes === '') {
            return null;
        }

        $mime = $doc->mime ?: 'image/png';

        return $this->bytesToDownscaledDataUri($bytes, $mime, 600);
    }

    private function bytesToDownscaledDataUri(string $bytes, string $mime, int $maxDim): string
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

        if ($w <= $maxDim && $h <= $maxDim) {
            imagedestroy($src);

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $scale = min($maxDim / max(1, $w), $maxDim / max(1, $h));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($dst === false) {
            imagedestroy($src);

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        ob_start();
        if ($mime === 'image/jpeg' && function_exists('imagejpeg')) {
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
