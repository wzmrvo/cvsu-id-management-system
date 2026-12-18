<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_custom_error_pages_render_with_exact_status_branding_and_testing_indicator(): void
    {
        config([
            'app.debug' => false,
            'app.testing_phase' => true,
            'app.testing_phase_label' => 'TESTING ENVIRONMENT',
        ]);

        Route::middleware('web')->group(function (): void {
            Route::get('/_test/err/{code}', function (int $code): never {
                if ($code === 419) {
                    throw new TokenMismatchException('CSRF token mismatch.');
                }

                if ($code === 429) {
                    throw new TooManyRequestsHttpException(30, 'Too Many Attempts.');
                }

                throw new HttpException($code, 'Internal debug message must stay hidden');
            })->whereNumber('code');
        });

        $cases = [
            400 => ['Bad Request', "We couldn't process your request."],
            401 => ['Unauthorized', 'Please sign in to continue.'],
            403 => ['Forbidden', "You don't have permission to access this resource."],
            404 => ['Not Found', "The page you're looking for could not be found."],
            405 => ['Method Not Allowed', 'This action is not available through this request.'],
            408 => ['Request Timeout', 'The request took too long to complete.'],
            419 => ['Page Expired', 'Your session expired. Please refresh and try again.'],
            422 => ['Validation Error', 'Some information needs your attention.'],
            429 => ['Too Many Requests', "You're making requests too quickly. Please wait before trying again."],
            500 => ['Internal Server Error', 'Something went wrong while processing your request.'],
            502 => ['Bad Gateway', 'The server is temporarily having trouble responding.'],
            503 => ['System Temporarily Unavailable', "We're currently unable to process your request. This may be due to temporary server unavailability or maintenance."],
            504 => ['Gateway Timeout', 'The server took too long to respond.'],
        ];

        foreach ($cases as $status => [$title, $message]) {
            $response = $this->get("/_test/err/{$status}");

            $response->assertStatus($status);
            $response->assertSee("HTTP {$status}");
            $response->assertSee($title);
            $response->assertSee($message);
            $response->assertSee('Cavite State University');
            $response->assertSee('cvsu-logo.png');
            $response->assertSee('TESTING ENVIRONMENT');
            $response->assertDontSee('Internal debug message must stay hidden');
            $response->assertDontSee('ethiodeploy.app');
            $response->assertDontSee('ethiodeploy.xyz');
            $this->assertNotEmpty($response->headers->get('X-Request-Id'));
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_503_dedicated_unavailability_page_is_honest_and_actionable(): void
    {
        config(['app.debug' => false, 'app.support_email' => 'registrar@cvsu.edu.ph']);

        Route::middleware('web')->get('/_test/unavailable', function (): never {
            abort(503, 'Maintenance secret detail');
        });

        $response = $this->get('/_test/unavailable');

        $response->assertStatus(503);
        $response->assertSee('System Temporarily Unavailable');
        $response->assertSee("We're currently unable to process your request. This may be due to temporary server unavailability or maintenance.");
        $response->assertSee('Please wait a moment and try again. If the problem continues, contact the system administrator.');
        $response->assertSee('The system is temporarily unavailable.');
        $response->assertSee('Try Again');
        $response->assertSee('Return Home');
        $response->assertSee('Contact Support');
        $response->assertSee('mailto:registrar@cvsu.edu.ph');
        $response->assertDontSee('waking up');
        $response->assertDontSee('Maintenance secret detail');
    }

    public function test_429_respects_retry_after_header_without_auto_reload_loops(): void
    {
        config(['app.debug' => false]);

        Route::middleware('web')->get('/_test/rate-limit', function (): never {
            throw new TooManyRequestsHttpException(45, 'Rate limit exceeded');
        });

        $response = $this->get('/_test/rate-limit');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After', '45');
        $response->assertSee('Please wait');
        $response->assertSee('45');
        $response->assertDontSee('http-equiv="refresh"', false);
        $response->assertDontSee('window.location.reload', false);
    }

    public function test_405_method_not_allowed_renders_custom_page_and_logs_diagnostics_safely(): void
    {
        config(['app.debug' => false]);
        Log::spy();

        $student = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'privacy.check.student@cvsu.edu.ph',
        ]);

        $response = $this->actingAs($student)
            ->from('/student/dashboard')
            ->get('/sign-out');

        $response->assertStatus(405);
        $response->assertSee('Method Not Allowed');
        $response->assertSee('This action is not available through this request.');
        $response->assertSee('Return to Previous Page');
        $this->assertNotEmpty($response->headers->get('Allow'));
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));

        Log::shouldHaveReceived('log')->withArgs(function (string $level, string $message, array $context): bool {
            if ($message !== 'HTTP error response') {
                return false;
            }

            $serialized = json_encode($context);

            return $level === 'warning'
                && ($context['status'] ?? null) === 405
                && ($context['method'] ?? null) === 'GET'
                && ($context['path'] ?? null) === '/sign-out'
                && ! empty($context['allowed_methods'])
                && ! empty($context['request_id'])
                && ! empty($context['timestamp'])
                && is_string($serialized)
                && ! str_contains($serialized, 'privacy.check.student@cvsu.edu.ph');
        })->once();
    }

    public function test_unsafe_post_errors_never_resubmit_or_auto_reload(): void
    {
        config(['app.debug' => false]);

        Route::middleware('web')->post('/_test/post-419', function (): never {
            throw new TokenMismatchException('CSRF token mismatch.');
        })->withoutMiddleware([ValidateCsrfToken::class]);

        Route::middleware('web')->post('/_test/post-500', function (): never {
            throw new RuntimeException('Simulated post failure');
        })->withoutMiddleware([ValidateCsrfToken::class]);

        $r419 = $this->from('/student/application')->post('/_test/post-419');
        $r419->assertStatus(419);
        $r419->assertSee('Refresh Page');
        $r419->assertSee('href="/student/application"', false);
        $r419->assertDontSee('window.location.reload', false);

        $r500 = $this->from('/student/application')->post('/_test/post-500');
        $r500->assertStatus(500);
        $r500->assertSee('Return to Previous Page');
        $r500->assertSee('href="/student/application"', false);
        $r500->assertDontSee('window.location.reload', false);
    }

    public function test_error_pages_do_not_expose_sensitive_exception_details_or_secrets(): void
    {
        config(['app.debug' => false]);

        Route::middleware('web')->get('/_test/leak', function (): never {
            throw new RuntimeException('SQLSTATE[28000] password=super_secret_db_pass in /var/www/secret.php');
        });

        $htmlResponse = $this->get('/_test/leak');
        $htmlResponse->assertStatus(500);
        $htmlResponse->assertSee('Something went wrong while processing your request.');
        $htmlResponse->assertDontSee('SQLSTATE');
        $htmlResponse->assertDontSee('super_secret_db_pass');
        $htmlResponse->assertDontSee('/var/www/secret.php');
        $htmlResponse->assertDontSee('Stack trace');
        $htmlResponse->assertDontSee('Whoops');

        $jsonResponse = $this->getJson('/_test/leak');
        $jsonResponse->assertStatus(500);
        $jsonResponse->assertDontSee('super_secret_db_pass');
        $jsonResponse->assertDontSee('/var/www/secret.php');
    }

    public function test_authenticated_and_unauthenticated_flows_and_testing_banner_toggle(): void
    {
        config(['app.debug' => false]);

        // Guest auth redirect remains intact
        $this->get('/student/dashboard')->assertRedirect('/sign-in');

        // Student forbidden page links back to student dashboard
        $student = User::factory()->create(['role' => UserRole::Student]);
        $this->actingAs($student)->get('/admin')
            ->assertStatus(403)
            ->assertSee('Forbidden')
            ->assertSee('/student/dashboard');

        // Registrar 404 page links back to registrar workspace
        $registrar = User::factory()->registrar()->create();
        $this->actingAs($registrar)->get('/non-existent-registrar-route-xyz')
            ->assertStatus(404)
            ->assertSee('Not Found')
            ->assertSee('/registrar');

        // Normal web validation flow remains a 302 redirect with errors (as guest)
        auth()->logout();
        $this->from('/sign-in')
            ->post('/sign-in', ['email' => 'not-an-email', 'password' => ''])
            ->assertRedirect('/sign-in')
            ->assertSessionHasErrors();

        // Testing indicator respects configuration flag
        config(['app.testing_phase' => false]);
        $this->get('/non-existent-public-route-xyz')
            ->assertStatus(404)
            ->assertDontSee('TESTING ENVIRONMENT');
    }

    public function test_error_templates_contain_no_hardcoded_deployment_hostnames(): void
    {
        $files = array_merge(
            File::glob(resource_path('views/errors/*.blade.php')) ?: [],
            File::glob(resource_path('views/components/errors/*.blade.php')) ?: [],
        );

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $contents = File::get($file);
            $this->assertStringNotContainsString('ethiodeploy.app', $contents, "Found hardcoded .app hostname in {$file}");
            $this->assertStringNotContainsString('ethiodeploy.xyz', $contents, "Found hardcoded .xyz hostname in {$file}");
        }
    }
}
