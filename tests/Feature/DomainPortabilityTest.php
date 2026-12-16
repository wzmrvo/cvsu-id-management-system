<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DomainPortabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_xyz_url_is_used_for_routes_signed_links_and_google_oauth_callback(): void
    {
        $canonical = 'https://cvsu-id-management-system.ethiodeploy.xyz';

        config([
            'app.url' => $canonical,
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => $canonical.'/auth/google/callback',
        ]);
        URL::forceRootUrl($canonical);
        URL::forceScheme('https');

        try {
            $loginUrl = route('login');
            $resetUrl = route('password.reset', ['token' => 'sample-token', 'email' => 'student@cvsu.edu.ph']);
            $signedDocUrl = URL::temporarySignedRoute('student.documents.show', now()->addMinutes(30), [
                'document' => 1,
            ]);

            $this->assertStringStartsWith($canonical.'/', $loginUrl);
            $this->assertStringStartsWith($canonical.'/', $resetUrl);
            $this->assertStringStartsWith($canonical.'/', $signedDocUrl);
            $this->assertStringNotContainsString('ethiodeploy.app', $loginUrl.$resetUrl.$signedDocUrl);

            $response = $this->get(route('auth.google'));
            $response->assertRedirect();

            $location = (string) $response->headers->get('Location');
            $this->assertStringContainsString('accounts.google.com', $location);
            $this->assertStringContainsString(urlencode($canonical.'/auth/google/callback'), $location);
            $this->assertStringContainsString('state=', $location);
            $this->assertStringNotContainsString('ethiodeploy.app', $location);
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public function test_domain_portability_to_future_cvsu_subdomain_and_local_env(): void
    {
        $future = 'https://id.cvsu.edu.ph';

        config([
            'app.url' => $future,
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => $future.'/auth/google/callback',
        ]);
        URL::forceRootUrl($future);

        try {
            $response = $this->get(route('auth.google'));
            $response->assertRedirect();
            $location = (string) $response->headers->get('Location');
            $this->assertStringContainsString(urlencode($future.'/auth/google/callback'), $location);
        } finally {
            URL::forceRootUrl(null);
        }

        // Local development URL remains unaffected
        $local = 'http://localhost:8000';
        config([
            'app.url' => $local,
            'services.google.redirect' => $local.'/auth/google/callback',
        ]);
        URL::forceRootUrl($local);

        try {
            $this->assertStringStartsWith($local.'/', route('login'));
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public function test_qr_code_encodes_only_reference_and_contains_no_app_domain(): void
    {
        $svg = app(QrCodeService::class)->svgForReference('CVSU-261216-001');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringNotContainsString('ethiodeploy.app', $svg);
        $this->assertStringNotContainsString('ethiodeploy.xyz', $svg);
    }

    public function test_login_and_logout_remain_functional(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'portal.student@cvsu.edu.ph',
            'password' => Hash::make('SecretPass123!'),
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => 'portal.student@cvsu.edu.ph',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
