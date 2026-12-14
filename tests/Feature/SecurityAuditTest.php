<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LegalDocument;
use App\Models\PrintAgent;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\ActivityLogger;
use App\Services\Legal\LegalDocumentRenderer;
use App\Services\Notifications\MailConfigGuard;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get('/sign-in');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_permissions_policy_allows_camera_only_on_registrar_claiming(): void
    {
        $registrar = User::factory()->create([
            'role' => UserRole::Registrar,
        ]);

        $response = $this->actingAs($registrar)->get('/registrar/claiming');

        $response->assertOk();
        $response->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    }

    public function test_production_boot_guard_refuses_debug_mode_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['app.debug' => true]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Refusing to boot in production');

        (new AppServiceProvider($this->app))->boot(app(MailConfigGuard::class));
    }

    public function test_dev_mail_preview_is_disabled_outside_local_environment(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->actingAs($admin)->get('/dev/mail-preview/application_approved')->assertNotFound();

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->actingAs($admin)->get('/dev/mail-preview/application_approved')->assertNotFound();
    }

    public function test_qr_svg_and_legal_document_renderer_do_not_emit_unsafe_html(): void
    {
        $qrSvg = app(QrCodeService::class)->svgForReference('CVSU-261214-001');
        $this->assertStringContainsString('<svg', $qrSvg);
        $this->assertStringNotContainsString('<script', strtolower($qrSvg));

        $doc = new LegalDocument([
            'type' => 'privacy_policy',
            'version' => '1.0.0',
            'locale' => 'en',
            'title' => 'Test Policy',
            'body' => "# Heading\n\n<script>alert('xss')</script>\n\n[Bad Link](javascript:alert(1))",
        ]);

        $rendered = app(LegalDocumentRenderer::class)->render($doc);
        $this->assertStringNotContainsString('<script', strtolower($rendered));
        $this->assertStringNotContainsString('javascript:', strtolower($rendered));
    }

    public function test_print_agent_api_requires_active_sha256_hashed_bearer_token(): void
    {
        $this->getJson('/api/print-agent/jobs/next')->assertUnauthorized();

        $plainToken = 'test-print-agent-secret-token';
        PrintAgent::query()->create([
            'name' => 'HDP6600-Desk-1',
            'token_hash' => hash('sha256', $plainToken),
            'printer_name' => 'HID FARGO HDP6600',
            'is_active' => false,
        ]);

        $this->withToken($plainToken)
            ->getJson('/api/print-agent/jobs/next')
            ->assertUnauthorized();

        PrintAgent::query()->where('name', 'HDP6600-Desk-1')->update(['is_active' => true]);

        $this->withToken($plainToken)
            ->getJson('/api/print-agent/jobs/next')
            ->assertOk()
            ->assertJson(['job' => null]);
    }

    public function test_activity_verify_chain_command_succeeds_on_valid_chain(): void
    {
        $user = User::factory()->create();
        app(ActivityLogger::class)->log('audit.test_event', $user, null, ['ok' => true]);

        $this->artisan('activity:verify-chain')->assertExitCode(0);
    }
}
