<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationSubmissionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentStatusController extends Controller
{
    public function __construct(private readonly ApplicationSubmissionService $submissionService) {}

    public function show(Request $request): View
    {
        $application = Application::query()
            ->where('user_id', $request->user()->id)
            ->with(['reviews', 'documents', 'activeSchedule.claimingSlot'])
            ->latest('id')
            ->first();

        return view('student.status', [
            'application' => $application,
        ]);
    }

    public function resubmit(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('update', $application);

        $data = $request->validate([
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'signature_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'signature_data' => ['nullable', 'string'],
            'affidavit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:32'],
            'street_address' => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:120'],
            'city_municipality' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'blood_type' => ['nullable', 'string', 'max:16'],
        ]);

        try {
            $this->submissionService->resubmitCorrection($application, $request->user(), [
                'photo' => $request->file('photo'),
                'signature_file' => $request->file('signature_file'),
                'signature_data' => $request->input('signature_data'),
                'affidavit' => $request->file('affidavit'),
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_contact' => $data['guardian_contact'] ?? null,
                'street_address' => $data['street_address'] ?? null,
                'barangay' => $data['barangay'] ?? null,
                'city_municipality' => $data['city_municipality'] ?? null,
                'province' => $data['province'] ?? null,
                'blood_type' => $data['blood_type'] ?? null,
            ]);
        } catch (DomainException $e) {
            return back()->withErrors(['resubmit' => $e->getMessage()]);
        }

        return redirect()->route('student.status')->with('status', 'Correction resubmitted for registrar review.');
    }

    public function destroy(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('update', $application);

        try {
            $this->submissionService->withdrawToTrash($application, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['application' => $e->getMessage()]);
        }

        return redirect()->route('student.application')
            ->with('status', 'Your ID application has been withdrawn and moved to Trash. Any reserved claiming slot was released.');
    }
}
