<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\LegalDocumentType;
use App\Models\DataSubjectRequest;
use App\Models\LegalDocument;
use App\Services\Legal\ConsentService;
use App\Services\Legal\LegalDocumentRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function privacy(LegalDocumentRenderer $renderer): View
    {
        return $this->showDocument(LegalDocumentType::PrivacyPolicy, $renderer);
    }

    public function terms(LegalDocumentRenderer $renderer): View
    {
        return $this->showDocument(LegalDocumentType::Terms, $renderer);
    }

    public function cookies(LegalDocumentRenderer $renderer): View
    {
        return $this->showDocument(LegalDocumentType::CookiePolicy, $renderer);
    }

    public function version(string $version, LegalDocumentRenderer $renderer, ?string $type = null): View
    {
        $docType = $type !== null ? LegalDocumentType::from($type) : LegalDocumentType::PrivacyPolicy;

        $document = LegalDocument::query()
            ->where('type', $docType->value)
            ->where('version', $version)
            ->firstOrFail();

        $versions = LegalDocument::query()
            ->where('type', $docType->value)
            ->orderByDesc('id')
            ->get(['version', 'effective_at', 'is_current']);

        return view('legal.document', [
            'document' => $document,
            'renderedBody' => $renderer->render($document),
            'versions' => $versions,
            'reviewed' => $renderer->isReviewed(),
        ]);
    }

    public function rights(Request $request, LegalDocumentRenderer $renderer): View
    {
        $myRequests = $request->user()
            ? DataSubjectRequest::query()->where('user_id', $request->user()->id)->latest('id')->get()
            : collect();

        return view('legal.rights', [
            'reviewed' => $renderer->isReviewed(),
            'myRequests' => $myRequests,
        ]);
    }

    public function reconsent(Request $request): View
    {
        $purposeParam = $request->string('purpose')->toString();
        $purpose = ConsentPurpose::tryFrom($purposeParam)
            ?? ($request->user()?->isStudent() ? ConsentPurpose::AccountRegistration : ConsentPurpose::AcceptableUse);

        $document = LegalDocument::currentFor($purpose->documentType());

        return view('legal.reconsent', [
            'purpose' => $purpose,
            'document' => $document,
        ]);
    }

    public function storeReconsent(Request $request, ConsentService $consentService): RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', 'string'],
            'consent_accepted' => ['accepted'],
            'legal_document_id' => ['nullable', 'integer'],
        ], [
            'consent_accepted.accepted' => 'You must confirm this acknowledgment to continue.',
        ]);

        $purpose = ConsentPurpose::from($data['purpose']);
        $consentService->record(
            user: $request->user(),
            purpose: $purpose,
            source: 'reconsent_screen',
            legalDocumentId: isset($data['legal_document_id']) ? (int) $data['legal_document_id'] : null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $defaultRedirect = $request->user()->isRegistrar()
            ? route('registrar.overview')
            : ($request->user()->isAdmin() ? route('admin.dashboard') : route('student.dashboard'));

        return redirect()->intended($defaultRedirect)->with('status', 'Consent recorded.');
    }

    private function showDocument(LegalDocumentType $type, LegalDocumentRenderer $renderer): View
    {
        $document = LegalDocument::currentFor($type)
            ?? LegalDocument::query()->where('type', $type->value)->latest('id')->firstOrFail();

        $versions = LegalDocument::query()
            ->where('type', $type->value)
            ->orderByDesc('id')
            ->get(['version', 'effective_at', 'is_current']);

        return view('legal.document', [
            'document' => $document,
            'renderedBody' => $renderer->render($document),
            'versions' => $versions,
            'reviewed' => $renderer->isReviewed(),
        ]);
    }

    public function devMailPreview(string $template): View
    {
        if (! app()->environment('local')) {
            abort(404);
        }

        $events = __('notifications.events');
        if (! is_array($events) || ! array_key_exists($template, $events)) {
            abort(404);
        }

        $copy = $events[$template];

        return view('emails.application-status', [
            'firstName' => 'Juan',
            'title' => $copy['title'],
            'summary' => $copy['summary'],
            'nextStep' => $copy['next_step'],
            'ctaLabel' => $copy['cta'],
            'actionUrl' => url('/student/status'),
            'referenceNo' => 'CVSU-261215-001',
            'slotDate' => '2026-12-15',
            'slotTime' => '08:00 - 12:00',
            'slotLabel' => 'AM',
            'location' => "Registrar's Office · ID Processing Desk, Main Campus, Indang, Cavite",
            'remarks' => in_array($template, ['application_needs_correction', 'application_rejected'], true)
                ? 'Please upload a clearer 1x1 photo with a plain white background.'
                : null,
            'deadline' => $template === 'application_needs_correction' ? 'Dec 18, 2026 · 5:00 PM' : null,
            'replyTo' => null,
            'officeName' => __('notifications.office_name'),
            'officeContact' => __('notifications.office_contact'),
            'logoPath' => public_path('images/cvsu-logo.png'),
        ]);
    }
}
