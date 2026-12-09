<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** API language: ?lang=, then Accept-Language, then Arabic. */
class ApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        $lang = $request->query('lang') ?: substr((string) $request->header('Accept-Language'), 0, 2);
        app()->setLocale(in_array($lang, ['ar', 'en']) ? $lang : 'ar');
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
