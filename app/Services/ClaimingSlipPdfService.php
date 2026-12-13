<?php

namespace App\Services;

use App\Models\ClaimSchedule;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ClaimingSlipPdfService
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    public function renderBinary(ClaimSchedule $schedule): string
    {
        $schedule->loadMissing(['application', 'claimingSlot']);
        $locationSetting = Setting::getValue('claiming_location', ['text' => "Registrar's Office · ID Processing Desk, Main Campus, Indang, Cavite"]);
        $qrSvg = $this->qrCodeService->svgForReference((string) $schedule->reference_no, 140);

        return Pdf::loadView('pdf.claiming-slip', [
            'schedule' => $schedule,
            'application' => $schedule->application,
            'location' => (string) ($locationSetting['text'] ?? "Registrar's Office"),
            'qrSvg' => $qrSvg,
        ])->output();
    }

    public function download(ClaimSchedule $schedule): Response
    {
        $pdf = $this->renderBinary($schedule);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="claiming-slip-'.$schedule->reference_no.'.pdf"',
        ]);
    }
}
