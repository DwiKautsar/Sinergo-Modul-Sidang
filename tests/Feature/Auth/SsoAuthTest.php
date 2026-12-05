<?php

namespace Tests\Feature\Auth;

use App\Services\SsoService;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SsoAuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_root_and_protected_portals(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/mahasiswa/beranda')->assertRedirect('/login');
        $this->get('/dosen/beranda')->assertRedirect('/login');
        $this->get('/kaprodi/beranda')->assertRedirect('/login');
    }

    public function test_authenticated_user_root_redirects_to_role_home(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/')->assertRedirect('/mahasiswa/beranda');

        $this->actingAsDosen();
        $this->get('/')->assertRedirect('/dosen/beranda');

        $this->actingAsKaprodi();
        $this->get('/')->assertRedirect('/kaprodi/beranda');
    }

    public function test_rbac_blocks_cross_portal_access_with_403(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/mahasiswa/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);

        $this->actingAsDosen();
        $this->get('/dosen/beranda')->assertStatus(200);
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);

        $this->actingAsKaprodi();
        $this->get('/kaprodi/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(200);
        $this->get('/mahasiswa/beranda')->assertStatus(403);
    }

    public function test_sso_login_redirect_contains_pkce_state_and_nonce(): void
    {
        $response = $this->get('/auth/login');

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://verval-two.vercel.app/api/sso/authorize?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('code', $query['response_type'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertNotEmpty($query['code_challenge'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertNotEmpty($query['nonce'] ?? null);

        $response->assertSessionHas('sso_state', $query['state']);
        $response->assertSessionHas('sso_nonce', $query['nonce']);
        $this->assertNotEmpty(session('sso_code_verifier'));
    }

    public function test_sso_callback_rejects_mismatched_state(): void
    {
        $response = $this->withSession([
            'sso_state' => 'expected-state-value',
            'sso_nonce' => 'expected-nonce-value',
            'sso_code_verifier' => 'expected-verifier-value',
        ])->get('/auth/callback?state=tampered-state&code=dummy-code');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_sso_role_normalization_is_fail_closed_for_unknown_roles(): void
    {
        $service = app(SsoService::class);

        $this->assertSame('mahasiswa', $service->normalizeRole('Mahasiswa'));
        $this->assertSame('dosen', $service->normalizeRole('Dosen'));
        $this->assertSame('kaprodi', $service->normalizeRole('Kaprodi'));
        $this->assertSame('staff_kaprodi', $service->normalizeRole('Staff_Kaprodi'));
        $this->assertSame('admin', $service->normalizeRole('Admin'));
        $this->assertNull($service->normalizeRole('superadmin'));
        $this->assertNull($service->normalizeRole(''));
    }

    public function test_dev_login_returns_404_when_sso_client_secret_is_configured(): void
    {
        Config::set('sso.client_secret', 'configured-secret-value');

        $this->post('/auth/dev-login', ['user_id' => 1])
            ->assertStatus(404);
    }

    public function test_logout_invalidates_local_session_and_redirects(): void
    {
        $this->actingAsMahasiswa();

        $this->post('/auth/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
