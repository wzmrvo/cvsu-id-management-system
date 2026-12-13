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

        $request->validate([
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:5120'],
            'signature_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'signature_data' => ['nullable', 'string'],
            'affidavit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $this->submissionService->resubmitCorrection($application, $request->user(), [
                'photo' => $request->file('photo'),
                'signature_file' => $request->file('signature_file'),
                'signature_data' => $request->input('signature_data'),
                'affidavit' => $request->file('affidavit'),
            ]);
        } catch (DomainException $e) {
            return back()->withErrors(['resubmit' => $e->getMessage()]);
        }

        return redirect()->route('student.status')->with('status', 'Correction resubmitted for registrar review.');
    }
}
