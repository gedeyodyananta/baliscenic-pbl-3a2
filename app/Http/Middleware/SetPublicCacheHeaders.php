<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPublicCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! $response->isSuccessful()) {
            return $response;
        }

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

            return $response;
        }

        if ($request->is('sitemap.xml', 'robots.txt')) {
            $response->headers->set('Cache-Control', 'public, max-age=86400, stale-while-revalidate=604800');

            return $response;
        }

        if ($request->is('css/*', 'js/*', 'images/*', 'fonts/*')) {
            $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');

            return $response;
        }

        // Public HTML — short CDN-friendly cache; revalidate for session flashes
        if ($response->headers->get('Content-Type', '') && str_contains($response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'public, max-age=300, stale-while-revalidate=3600');
            $response->headers->set('Vary', 'Accept-Encoding');
        }

        return $response;
    }
}
