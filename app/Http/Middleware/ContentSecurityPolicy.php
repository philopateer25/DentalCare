<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict, nonce-based CSP for public Inertia pages (the marketing site).
 * No inline script runs without the per-request nonce Vite stamps on its tags.
 */
class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        [$devScript, $devConnect] = $this->viteDevSources();

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$devScript,
            // React/Inertia set style attributes and the progress bar injects a <style> tag.
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com".$devScript,
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data:",
            "connect-src 'self'".$devConnect,
            "manifest-src 'self'",
            "worker-src 'self'",
            "frame-src 'none'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        if (app()->environment('production')) {
            $directives[] = 'upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }

    /**
     * Allow the Vite dev server (HMR) only while it is running locally.
     *
     * @return array{0: string, 1: string}
     */
    private function viteDevSources(): array
    {
        if (app()->environment('production') || ! is_file($hot = Vite::hotFile())) {
            return ['', ''];
        }

        $url = trim((string) file_get_contents($hot));
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return ['', ''];
        }

        $host = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        $ws = $parts['scheme'] === 'https' ? 'wss' : 'ws';

        return [" {$parts['scheme']}://{$host}", " {$parts['scheme']}://{$host} {$ws}://{$host}"];
    }
}
