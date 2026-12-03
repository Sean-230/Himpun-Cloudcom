<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', self::policy(self::devServerUrl()));

        if ($request->isSecure() || app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Builds the Content-Security-Policy. Every relaxation below is backed by code that exists in resources/:
     *
     * - script-src 'unsafe-eval': the standard Alpine build evaluates x-data / x-text / @click expressions with new Function.
     * - script-src-attr 'unsafe-inline': onclick/onchange/onsubmit attributes in request/index, members/MemberView, dosen/index.
     * - style-src-attr 'unsafe-inline': style="" attributes in dashboard, dashboard-pj, proker/show, proker/create and
     *   components/avatar, plus Alpine :style strings (which are written as attributes).
     *
     * No CDN, no remote fonts (bunny fonts are self-hosted in the Vite build) and no remote images are used.
     * The Vite dev server origin is only added while public/hot exists (see devServerUrl()).
     */
    public static function policy(?string $devServer = null): string
    {
        [$http, $ws] = self::devOrigins($devServer);

        $src = static fn (string $directive, string ...$sources): string => $directive.' '.implode(' ', array_filter($sources));

        return implode('; ', [
            "default-src 'self'",
            $src('script-src', "'self'", "'unsafe-eval'", $http),
            $src('script-src-attr', "'unsafe-inline'"),
            // Vite dev injects <style> tags for CSS hot reload; production has none.
            $src('style-src-elem', "'self'", $devServer ? "'unsafe-inline'" : '', $http),
            $src('style-src-attr', "'unsafe-inline'"),
            $src('img-src', "'self'", $http),
            $src('font-src', "'self'", $http),
            $src('connect-src', "'self'", $http, $ws),
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
        ]);
    }

    /**
     * The Vite dev server URL from public/hot, only outside production.
     */
    private static function devServerUrl(): ?string
    {
        $hot = public_path('hot');

        if (app()->isProduction() || ! is_file($hot)) {
            return null;
        }

        return trim((string) file_get_contents($hot)) ?: null;
    }

    /**
     * @return array{0: string, 1: string} [http origin, websocket origin] of the dev server, or empty strings.
     */
    private static function devOrigins(?string $devServer): array
    {
        $parts = $devServer ? parse_url($devServer) : false;

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return ['', ''];
        }

        $hostPort = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return [
            $parts['scheme'].'://'.$hostPort,
            ($parts['scheme'] === 'https' ? 'wss' : 'ws').'://'.$hostPort,
        ];
    }
}
