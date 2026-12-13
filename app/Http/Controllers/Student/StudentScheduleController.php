<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\ClaimingSlipPdfService;
use App\Services\QrCodeService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StudentScheduleController extends Controller
{
    public function show(Request $request, QrCodeService $qrCodeService): View
    {
        $application = Application::query()
            ->where('user_id', $request->user()->id)
            ->with(['activeSchedule.claimingSlot'])
            ->latest('id')
            ->first();

        $schedule = $application?->activeSchedule;
        $qrSvg = ($schedule && $schedule->reference_no)
            ? $qrCodeService->svgForReference($schedule->reference_no, 160)
            : null;

        $locationSetting = Setting::getValue('claiming_location', ['text' => "Registrar's Office · ID Processing Desk, Main Campus, Indang, Cavite"]);
        $availableSlots = ClaimingSlot::query()
            ->where('slot_date', '>=', now()->addDays(2)->toDateString())
            ->where('is_open', true)
            ->whereColumn('booked_count', '<', 'capacity')
            ->orderBy('slot_date')
            ->orderBy('starts_at')
            ->get();

        return view('student.schedule', [
            'application' => $application,
            'schedule' => $schedule,
            'qrSvg' => $qrSvg,
            'location' => (string) ($locationSetting['text'] ?? "Registrar's Office"),
            'availableSlots' => $availableSlots,
        ]);
    }

    public function downloadSlip(Request $request, ClaimSchedule $schedule, ClaimingSlipPdfService $pdfService): Response
    {
        abort_unless($schedule->application->user_id === $request->user()->id, 403);
        abort_if($schedule->reference_no === null, 404, 'Claiming slip is issued only after approval.');

        return $pdfService->download($schedule);
    }

    public function reschedule(Request $request, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'claiming_slot_id' => ['required', 'integer', 'exists:claiming_slots,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $application = Application::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->firstOrFail();

        try {
            $bookingService->reschedule(
                application: $application,
                newSlotId: (int) $data['claiming_slot_id'],
                actor: $request->user(),
                studentReason: $data['reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['reschedule' => $e->getMessage()]);
        }

        return redirect()->route('student.schedule')->with('status', 'Your claiming schedule has been updated.');
    }
}
