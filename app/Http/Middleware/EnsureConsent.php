<?php

namespace App\Http\Middleware;

use App\Enums\ConsentPurpose;
use App\Services\Legal\ConsentService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureConsent
{
    public function __construct(private readonly ConsentService $consentService) {}

    public function handle(Request $request, Closure $next, string $purpose): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $enum = ConsentPurpose::from($purpose);
        if (! $this->consentService->hasValidConsent($user, $enum)) {
            session()->put('url.intended', $request->fullUrl());

            return redirect()->route('legal.reconsent', ['purpose' => $enum->value]);
        }

        return $next($request);
    }
}
