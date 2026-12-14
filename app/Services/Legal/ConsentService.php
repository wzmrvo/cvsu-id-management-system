<?php

namespace App\Services\Legal;

use App\Enums\ConsentPurpose;
use App\Models\Application;
use App\Models\Consent;
use App\Models\LegalDocument;
use App\Models\User;
use App\Services\ActivityLogger;

class ConsentService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function record(
        ?User $user,
        ConsentPurpose $purpose,
        string $source,
        ?Application $application = null,
        ?int $legalDocumentId = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Consent {
        $doc = $legalDocumentId !== null
            ? LegalDocument::query()->find($legalDocumentId)
            : LegalDocument::currentFor($purpose->documentType());

        $consent = Consent::query()->create([
            'user_id' => $user?->id,
            'application_id' => $application?->id,
            'purpose' => $purpose,
            'legal_document_id' => $doc?->id,
            'purpose_text_hash' => $purpose->textHash(),
            'granted' => true,
            'granted_at' => now(),
            'ip_address' => $ip,
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            'source' => $source,
        ]);

        $this->activityLogger->log(
            'consent.granted',
            $user,
            $application ?? $user,
            [
                'purpose' => $purpose->value,
                'legal_document_id' => $doc?->id,
                'source' => $source,
            ],
            $ip,
            $userAgent,
        );

        return $consent;
    }

    public function withdraw(
        User $user,
        ConsentPurpose $purpose,
        string $source = 'profile_privacy',
        ?string $ip = null,
        ?string $userAgent = null,
    ): Consent {
        $doc = LegalDocument::currentFor($purpose->documentType());

        $consent = Consent::query()->create([
            'user_id' => $user->id,
            'application_id' => null,
            'purpose' => $purpose,
            'legal_document_id' => $doc?->id,
            'purpose_text_hash' => $purpose->textHash(),
            'granted' => false,
            'withdrawn_at' => now(),
            'ip_address' => $ip,
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            'source' => $source,
        ]);

        $this->activityLogger->log(
            'consent.withdrawn',
            $user,
            $user,
            [
                'purpose' => $purpose->value,
                'source' => $source,
            ],
            $ip,
            $userAgent,
        );

        return $consent;
    }

    public function hasValidConsent(User $user, ConsentPurpose $purpose): bool
    {
        $latest = Consent::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose->value)
            ->latest('id')
            ->first();

        if ($latest === null || ! $latest->granted) {
            return false;
        }

        return ! $this->requiresReconsent($user, $purpose, $latest);
    }

    public function requiresReconsent(User $user, ConsentPurpose $purpose, ?Consent $latest = null): bool
    {
        $latest ??= Consent::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose->value)
            ->latest('id')
            ->first();

        if ($latest === null || ! $latest->granted) {
            return true;
        }

        $currentDoc = LegalDocument::currentFor($purpose->documentType());
        if ($currentDoc === null || $latest->legal_document_id === $currentDoc->id) {
            return false;
        }

        return LegalDocument::query()
            ->where('type', $purpose->documentType()->value)
            ->where('id', '>', (int) ($latest->legal_document_id ?? 0))
            ->where('is_material', true)
            ->exists();
    }
}
