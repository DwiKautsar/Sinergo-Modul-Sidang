<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class SsoAuthController extends Controller
{
    public function __construct(private readonly SsoService $ssoService)
    {
    }

    /**
     * Arahkan pengguna langsung ke halaman otorisasi SSO Sacibiru dengan PKCE S256, state, dan nonce.
     */
    public function redirectToSso(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(SsoService::homeRouteForRole($request->user()->role));
        }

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
    public function callback(Request $request): SymfonyResponse
    {
        $expectedState = (string) $request->session()->pull('sso_state', '');
        $expectedNonce = (string) $request->session()->pull('sso_nonce', '');
        $codeVerifier = (string) $request->session()->pull('sso_code_verifier', '');

        $providedState = (string) $request->query('state', '');
        if ($expectedState === '' || $providedState === '' || ! hash_equals($expectedState, $providedState)) {
            return $this->renderSsoError(
                $request,
                'Sesi autentikasi SSO tidak valid atau sudah kedaluwarsa. Silakan coba masuk kembali melalui SSO.'
            );
        }

        if ($request->filled('error')) {
            $description = trim(strip_tags((string) $request->query('error_description', '')));
            $safeDescription = $description !== '' ? Str::limit($description, 200) : '';
            $message = $safeDescription !== ''
                ? 'Otorisasi SSO ditolak: '.$safeDescription
                : 'Proses otorisasi SSO dibatalkan atau ditolak oleh server identitas.';

            return $this->renderSsoError($request, $message);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '' || $expectedNonce === '' || $codeVerifier === '') {
            return $this->renderSsoError($request, 'Parameter otorisasi SSO tidak lengkap.');
        }

        try {
            $tokens = $this->ssoService->exchangeCodeForTokens($code, $codeVerifier);
            $idToken = (string) ($tokens['id_token'] ?? '');
            if ($idToken === '') {
                return $this->renderSsoError($request, 'ID token SSO tidak ditemukan pada respons otorisasi.');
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
        } catch (Throwable $e) {
            Log::warning('SSO callback failed', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->renderSsoError(
                $request,
                'Verifikasi identitas SSO gagal atau role akun tidak memiliki akses ke Modul Sidang.'
            );
        }
    }

    /**
     * Akhiri sesi aplikasi lokal dan arahkan ke endpoint logout SSO Sacibiru.
     */
    public function logout(Request $request): SymfonyResponse
    {
        $idToken = $request->session()->get('sso_id_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(
            $this->ssoService->buildLogoutUrl(is_string($idToken) ? $idToken : null)
        );
    }

    private function renderSsoError(Request $request, string $message): SymfonyResponse
    {
        return Inertia::render('Auth/SsoError', [
            'message' => $message,
            'logoutUrl' => $this->ssoService->buildLogoutUrl(),
        ])->toResponse($request)->setStatusCode(401);
    }
}
