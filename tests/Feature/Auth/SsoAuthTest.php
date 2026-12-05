<?php

namespace Tests\Feature\Auth;

use App\Services\SsoService;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_sso_entry_routes_redirect_directly_to_sacibiru_with_pkce_state_and_nonce(): void
    {
        foreach (['/login', '/sso/login', '/auth/login'] as $entryUrl) {
            $response = $this->get($entryUrl);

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
    }

    public function test_sso_callback_rejects_mismatched_state_with_401_error_page(): void
    {
        $response = $this->withSession([
            'sso_state' => 'expected-state-value',
            'sso_nonce' => 'expected-nonce-value',
            'sso_code_verifier' => 'expected-verifier-value',
        ])->get('/auth/callback?state=tampered-state&code=dummy-code');

        $response->assertStatus(401);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoError')
            ->has('message')
            ->has('logoutUrl')
        );
        $this->assertGuest();
    }

    public function test_sso_callback_displays_sanitized_error_description_and_logout_url(): void
    {
        $response = $this->withSession([
            'sso_state' => 'valid-state',
            'sso_nonce' => 'valid-nonce',
            'sso_code_verifier' => 'valid-verifier',
        ])->get('/auth/callback?state=valid-state&error=access_denied&error_description=' . urlencode('<b>Role Admin</b> tidak diizinkan mengakses modul ini.'));

        $response->assertStatus(401);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoError')
            ->where('message', 'Otorisasi SSO ditolak: Role Admin tidak diizinkan mengakses modul ini.')
            ->where('logoutUrl', fn (string $url) => str_starts_with($url, 'https://verval-two.vercel.app/api/sso/logout?'))
        );
        $this->assertGuest();
    }

    public function test_sso_role_normalization_allows_only_three_portal_roles(): void
    {
        $service = app(SsoService::class);

        $this->assertSame('mahasiswa', $service->normalizeRole('Mahasiswa'));
        $this->assertSame('dosen', $service->normalizeRole('Dosen'));
        $this->assertSame('kaprodi', $service->normalizeRole('Kaprodi'));
        $this->assertNull($service->normalizeRole('Staff_Kaprodi'));
        $this->assertNull($service->normalizeRole('Admin'));
        $this->assertNull($service->normalizeRole('superadmin'));
        $this->assertNull($service->normalizeRole(''));
    }

    public function test_logout_invalidates_local_session_and_redirects_to_sso_logout(): void
    {
        $this->actingAsMahasiswa();

        $response = $this->post('/auth/logout');

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://verval-two.vercel.app/api/sso/logout?', $location);
        $this->assertGuest();
    }
}
