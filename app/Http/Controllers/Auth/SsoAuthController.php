<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class SsoAuthController extends Controller
{
    public function __construct(private readonly SsoService $ssoService)
    {
    }

    /**
     * Tampilkan halaman masuk SSO SINERGO beserta panel pengujian lokal jika diizinkan.
     */
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(SsoService::homeRouteForRole($request->user()->role));
        }

        $devLoginEnabled = $this->isDevLoginEnabled();
        $devUsers = [];

        if ($devLoginEnabled) {
            try {
                $devUsers = User::query()
                    ->select(['id', 'name', 'email', 'role', 'nim', 'nip'])
                    ->orderBy('role')
                    ->orderBy('name')
                    ->get()
                    ->toArray();
            } catch (Throwable) {
                $devUsers = [];
            }
        }

        return Inertia::render('Auth/Login', [
            'ssoConfigured' => filled(config('sso.url')) && filled(config('sso.client_id')),
            'devLoginEnabled' => $devLoginEnabled,
            'devUsers' => $devUsers,
        ]);
    }

    /**
     * Arahkan pengguna ke endpoint otorisasi SSO dengan parameter state, nonce, dan PKCE S256.
     */
    public function redirectToSso(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $pkce = $this->ssoService->generatePkcePair();

        $request->session()->put([
            'sso_state' => $state,
            'sso_nonce' => $nonce,
            'sso_code_verifier' => $pkce['verifier'],
        ]);

        $authorizeUrl = $this->ssoService->buildAuthorizationUrl(
            $state,
            $nonce,
            $pkce['challenge']
        );

        return redirect()->away($authorizeUrl);
    }

    /**
     * Tangani callback OIDC, verifikasi state dan ID token, lalu sinkronkan pengguna ke PostgreSQL.
     */
    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('sso_state', '');
        $expectedNonce = (string) $request->session()->pull('sso_nonce', '');
        $codeVerifier = (string) $request->session()->pull('sso_code_verifier', '');

        $providedState = (string) $request->query('state', '');
        if ($expectedState === '' || $providedState === '' || ! hash_equals($expectedState, $providedState)) {
            return redirect()->route('login')
                ->with('error', 'Sesi autentikasi SSO tidak valid atau sudah kedaluwarsa. Silakan coba masuk kembali.');
        }

        if ($request->filled('error')) {
            return redirect()->route('login')
                ->with('error', 'Proses otorisasi SSO dibatalkan atau ditolak oleh server identitas.');
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '' || $expectedNonce === '' || $codeVerifier === '') {
            return redirect()->route('login')
                ->with('error', 'Parameter otorisasi SSO tidak lengkap.');
        }

        try {
            $tokens = $this->ssoService->exchangeCodeForTokens($code, $codeVerifier);
            $idToken = (string) ($tokens['id_token'] ?? '');
            if ($idToken === '') {
                return redirect()->route('login')
                    ->with('error', 'ID token SSO tidak ditemukan pada respons otorisasi.');
            }

            $claims = $this->ssoService->verifyIdToken($idToken, $expectedNonce);

            if (
                (! isset($claims['email']) || ! isset($claims['role']) || ! isset($claims['name']))
                && ! empty($tokens['access_token'])
            ) {
                $userInfo = $this->ssoService->fetchUserInfo((string) $tokens['access_token']);
                $claims = array_merge($userInfo, $claims);
            }

            $user = $this->ssoService->syncUser($claims);

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('sso_id_token', $idToken);

            return redirect()->intended(SsoService::homeRouteForRole($user->role));
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', 'Verifikasi identitas SSO gagal. Pastikan akun terdaftar pada SSO SINERGO.');
        }
    }

    /**
     * Masuk cepat menggunakan akun database lokal saat mode pengembangan dan SSO secret belum diisi.
     */
    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless($this->isDevLoginEnabled(), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);
        if ($this->ssoService->normalizeRole($user->role) === null) {
            return redirect()->route('login')
                ->with('error', 'Role akun tidak dikenali oleh Modul Sidang.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(SsoService::homeRouteForRole($user->role));
    }

    /**
     * Akhiri sesi aplikasi lokal dan arahkan ke endpoint logout SSO bila login berasal dari SSO.
     */
    public function logout(Request $request): SymfonyResponse
    {
        $idToken = $request->session()->get('sso_id_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (is_string($idToken) && $idToken !== '') {
            return Inertia::location($this->ssoService->buildLogoutUrl($idToken));
        }

        return redirect()->route('login');
    }

    private function isDevLoginEnabled(): bool
    {
        return app()->environment('local') && empty(config('sso.client_secret'));
    }
}
