<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Terapkan header keamanan HTTP (OWASP ASVS / Secure Headers) pada seluruh respons web.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy());
        }

        return $response;
    }

    private function buildContentSecurityPolicy(): string
    {
        $ssoOrigin = $this->extractOrigin((string) config('sso.base_url', ''));
        $formAction = $ssoOrigin !== null ? "'self' {$ssoOrigin}" : "'self'";

        if (app()->environment('local') && is_file(public_path('hot'))) {
            $viteUrl = trim((string) @file_get_contents(public_path('hot')));
            $viteOrigin = $this->extractOrigin($viteUrl);
            $viteWs = $viteOrigin !== null
                ? preg_replace('/^http(s?):\/\//i', 'ws$1://', $viteOrigin)
                : null;

            $scriptSources = trim("'self' 'unsafe-inline' ".($viteOrigin ?? ''));
            $styleSources = trim("'self' 'unsafe-inline' https://fonts.bunny.net ".($viteOrigin ?? ''));
            $fontSources = "'self' data: https://fonts.bunny.net";
            $connectSources = trim("'self' ".($viteOrigin ?? '').' '.($viteWs ?? ''));

            return implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'none'",
                "form-action {$formAction}",
                "script-src {$scriptSources}",
                "style-src {$styleSources}",
                "img-src 'self' data: blob:".($viteOrigin !== null ? " {$viteOrigin}" : ''),
                "font-src {$fontSources}",
                "connect-src {$connectSources}",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action {$formAction}",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
        ]);
    }

    private function extractOrigin(string $url): ?string
    {
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);
        if (! empty($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
