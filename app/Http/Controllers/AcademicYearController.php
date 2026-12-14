<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\s*-\s*\d{4}$/', 'max:24'],
        ], [
            'academic_year.regex' => 'Enter a valid school year format like 2026-2027.',
        ]);

        $normalized = preg_replace('/\s+/', '', $data['academic_year']) ?? $data['academic_year'];

        Setting::query()->updateOrCreate(
            ['key' => 'academic_year'],
            [
                'value' => ['label' => $normalized],
                'updated_by' => $request->user()->id,
            ],
        );

        $this->activityLogger->log('settings.academic_year_updated', $request->user(), null, [
            'academic_year' => $normalized,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', "Academic Year updated to {$normalized}.");
    }
}
