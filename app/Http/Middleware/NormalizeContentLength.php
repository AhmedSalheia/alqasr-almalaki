<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * During `php artisan native:jump` the Windows proxy forwards the phone's Content-Length header
 * and adds its own, so PHP can see "534000, 534000". Laravel then compares that text with
 * post_max_size and throws "The POST data is too large" for perfectly small requests.
 * Keep only the number. Runs before Laravel's own size check; harmless everywhere else.
 */
class NormalizeContentLength
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['CONTENT_LENGTH', 'HTTP_CONTENT_LENGTH'] as $key) {
            $value = $request->server->get($key);
            if (is_string($value) && str_contains($value, ',')) {
                $clean = (string) (int) trim(explode(',', $value)[0]);
                $request->server->set($key, $clean);
                $_SERVER[$key] = $clean;
            }
        }
        if ($request->headers->has('Content-Length') && str_contains((string) $request->headers->get('Content-Length'), ',')) {
            $request->headers->set('Content-Length', (string) $request->server->get('CONTENT_LENGTH'));
        }

        return $next($request);
    }
}
