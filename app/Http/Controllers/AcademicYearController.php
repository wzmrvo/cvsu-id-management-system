<?php

namespace App\Http\Controllers;

use App\Services\AcademicTermService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function __construct(private readonly AcademicTermService $termService) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:24'],
            'semester' => ['nullable', 'in:1st,2nd,Midyear'],
        ]);

        $normalized = preg_replace('/\s+/', '', $data['academic_year']) ?? $data['academic_year'];
        $semester = $data['semester'] ?? $this->termService->current()['semester'];

        try {
            $changed = $this->termService->apply(
                newYear: $normalized,
                newSemester: $semester,
                actor: $request->user(),
                reason: 'Updated from header switcher',
                typedConfirm: 'CONFIRM',
            );
        } catch (DomainException $e) {
            return back()->withErrors(['academic_year' => $e->getMessage()]);
        }

        if (! $changed) {
            return back()->with('status', 'Academic term is already set to that value.');
        }

        return back()->with('status', "Academic Year updated to {$normalized} ({$semester}).");
    }

    public function applyTerm(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:24'],
            'semester' => ['required', 'in:1st,2nd,Midyear'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'close_old_slots' => ['nullable', 'boolean'],
            'typed_confirm' => ['nullable', 'string', 'max:24'],
        ]);

        try {
            $changed = $this->termService->apply(
                newYear: preg_replace('/\s+/', '', $data['academic_year']) ?? $data['academic_year'],
                newSemester: $data['semester'],
                actor: $request->user(),
                reason: $data['reason'],
                closeOldOpenSlots: (bool) ($data['close_old_slots'] ?? false),
                typedConfirm: $data['typed_confirm'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['academic_year' => $e->getMessage()]);
        }

        return back()->with('status', $changed
            ? "Academic term updated to {$data['academic_year']} ({$data['semester']})."
            : 'Academic term is already set to that value.');
    }

    public function undoTerm(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        try {
            $this->termService->undo($request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['academic_year' => $e->getMessage()]);
        }

        return back()->with('status', 'Academic term change was undone.');
    }
}
