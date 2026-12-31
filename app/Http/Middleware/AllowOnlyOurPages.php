<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps other websites and simple scripts away from the public API.
 *
 * Browsers say which site a request comes from, and page scripts can't change
 * that. Someone determined can still copy it, so the rate limits matter too.
 */
class AllowOnlyOurPages
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isFromOurPages($request)) {
            Log::info('Public API request from elsewhere', $request->only('date', 'type') + [
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
            ]);

            abort_if(config('app.block_other_sites'), 403, 'This API only serves our own website.');
        }

        return $next($request);
    }

    protected function isFromOurPages(Request $request): bool
    {
        if ($request->hasHeader('Sec-Fetch-Site')) {
            return $request->header('Sec-Fetch-Site') === 'same-origin';
        }

        // Safari sends that header only since version 16.4.
        return parse_url($request->headers->get('referer', ''), PHP_URL_HOST) === $request->getHost();
    }
}
