<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\Auth\SsoAuthController;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function test_web_responses_include_owasp_security_headers_and_csp(): void
    {
        $this->actingAsMahasiswa();

        $response = $this->get('/mahasiswa/beranda');
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $permissionsPolicy = (string) $response->headers->get('Permissions-Policy');
        $this->assertStringContainsString('camera=()', $permissionsPolicy);
        $this->assertStringContainsString('microphone=()', $permissionsPolicy);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self' https://verval-two.vercel.app", $csp);
    }

    public function test_filename_sanitizer_strips_traversal_crlf_quotes_and_special_chars(): void
    {
        $traversal = FilenameSanitizer::sanitize('../../.env');
        $this->assertStringNotContainsString('..', $traversal);
        $this->assertStringNotContainsString('/', $traversal);
        $this->assertStringNotContainsString('\\', $traversal);

        $headerInjection = FilenameSanitizer::sanitize("evil\"\r\nContent-Type: text/html; name=.pdf");
        $this->assertStringNotContainsString("\r", $headerInjection);
        $this->assertStringNotContainsString("\n", $headerInjection);
        $this->assertStringNotContainsString('"', $headerInjection);
        $this->assertStringNotContainsString(';', $headerInjection);

        $this->assertSame('dokumen.pdf', FilenameSanitizer::sanitize('...   ...'));
        $this->assertSame(
            'Skripsi Final (Rev 2) - 2105001.pdf',
            FilenameSanitizer::sanitize('Skripsi Final (Rev 2) - 2105001.pdf')
        );
    }

    public function test_sso_auth_rate_limiter_blocks_after_30_requests_per_minute(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])->get('/login');
            $response->assertStatus(302);
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])->get('/login');
        $throttled->assertStatus(429);
    }

    public function test_file_upload_rate_limiter_blocks_after_20_requests_per_minute(): void
    {
        $this->actingAsMahasiswa(['id' => 99901]);

        for ($i = 0; $i < 20; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])
                ->from('/mahasiswa/jadwal-sidang')
                ->post('/mahasiswa/resume-kehadiran', []);
            $response->assertStatus(302);
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])
            ->from('/mahasiswa/jadwal-sidang')
            ->post('/mahasiswa/resume-kehadiran', []);
        $throttled->assertStatus(429);
    }

    public function test_nim_route_constraint_rejects_traversal_and_invalid_characters(): void
    {
        $this->actingAsKaprodi();

        $this->get('/dosen/bimbingan/..%2Fetc')->assertStatus(404);
        $this->get('/dosen/bimbingan/bad;nim')->assertStatus(404);
        $this->get('/kaprodi/yudisium/a/skl')->assertStatus(404);
    }

    public function test_sso_intended_redirect_blocks_open_redirect_and_cross_role_paths(): void
    {
        $makeRequest = function (?string $intended): Request {
            $request = Request::create('http://localhost/auth/callback', 'GET');
            $session = new Store('test', new ArraySessionHandler(120));
            $session->start();
            if ($intended !== null) {
                $session->put('url.intended', $intended);
            }
            $request->setLaravelSession($session);

            return $request;
        };

        $this->assertSame('/mahasiswa/beranda', SsoAuthController::resolveSafeIntendedUrl($makeRequest('https://evil.example/phish'), 'mahasiswa'));
        $this->assertSame('/mahasiswa/beranda', SsoAuthController::resolveSafeIntendedUrl($makeRequest('//evil.example/phish'), 'mahasiswa'));
        $this->assertSame('/mahasiswa/beranda', SsoAuthController::resolveSafeIntendedUrl($makeRequest('/kaprodi/plotting'), 'mahasiswa'));
        $this->assertSame('/dosen/beranda', SsoAuthController::resolveSafeIntendedUrl($makeRequest('/mahasiswa/beranda'), 'dosen'));
        $this->assertSame('/mahasiswa/bimbingan?tab=1', SsoAuthController::resolveSafeIntendedUrl($makeRequest('/mahasiswa/bimbingan?tab=1'), 'mahasiswa'));
        $this->assertSame('/dosen/bimbingan', SsoAuthController::resolveSafeIntendedUrl($makeRequest('/dosen/bimbingan'), 'kaprodi'));
    }
}
