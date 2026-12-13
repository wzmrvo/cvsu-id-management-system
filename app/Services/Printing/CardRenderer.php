<?php

namespace App\Services\Printing;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CardRenderer
{
    /**
     * Render the active CardTemplate + verified application assets to a deterministic CR80 PDF stored privately.
     *
     * @return array{path: string, sha256: string, binary: string}
     */
    public function renderToPrivatePdf(Application $application, CardTemplate $template): array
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
        if (! empty($signatory['signature_path']) && Storage::disk('local')->exists($signatory['signature_path'])) {
            $rawSig = Storage::disk('local')->get($signatory['signature_path']);
            $signatorySigDataUri = $rawSig !== null ? 'data:image/png;base64,'.base64_encode($rawSig) : null;
        }

        $mi = $application->middle_name ? strtoupper(substr(trim($application->middle_name), 0, 1)).'.' : '';
        $fullName = trim("{$application->first_name} {$mi} {$application->last_name}");
        $fullAddress = implode(', ', array_filter([
            $application->street_address,
            $application->barangay,
            $application->city_municipality,
            $application->province,
        ]));

        // Convert mm to points (1 mm = 2.83464567 pt) for deterministic DomPDF page size
        $wPt = (float) $template->width_mm * 2.83464567;
        $hPt = (float) $template->height_mm * 2.83464567;

        $binary = Pdf::loadView('pdf.id-card', [
            'application' => $application,
            'template' => $template,
            'fullName' => $fullName,
            'fullAddress' => $fullAddress,
            'logoDataUri' => $logoDataUri,
            'photoDataUri' => $this->docToDataUri($photoDoc),
            'signatureDataUri' => $this->docToDataUri($sigDoc),
            'signatoryName' => (string) ($signatory['name'] ?? 'University Registrar'),
            'signatoryTitle' => (string) ($signatory['title'] ?? 'University Registrar'),
            'signatorySignatureDataUri' => $signatorySigDataUri,
        ])->setPaper([0, 0, $wPt, $hPt])->output();

        $path = sprintf('private/print-jobs/%s/%s.pdf', $application->public_id, Str::uuid()->toString());
        Storage::disk('local')->put($path, $binary);

        return [
            'path' => $path,
            'sha256' => hash('sha256', $binary),
            'binary' => $binary,
        ];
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
        if ($doc === null || ! Storage::disk($doc->disk)->exists($doc->path)) {
            return null;
        }

        $bytes = Storage::disk($doc->disk)->get($doc->path);
        if ($bytes === null) {
            return null;
        }

        return 'data:'.$doc->mime.';base64,'.base64_encode($bytes);
    }
}
