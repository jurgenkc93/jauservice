<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class PublicUrlScheme
{
    public function handle(Request $request, Closure $next): Response
    {
        // TLS may terminate at Coolify while the container receives plain HTTP.
        // The deployment's public URL is authoritative for generated URL schemes.
        if (config('app.env') === 'production' && parse_url((string)config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceScheme('https');
            $assets = config('app.asset_url');
            if (is_string($assets) && preg_match('#^http://#i', $assets)) {
                URL::useAssetOrigin(preg_replace('#^http://#i', 'https://', $assets));
            }
        }
        return $next($request);
    }
}
