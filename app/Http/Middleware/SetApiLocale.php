<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        $rawLocale = $request->query('lang') ?? $request->header('Accept-Language');
        $cleanLocale = $rawLocale ? strtolower(trim((string) $rawLocale)) : null;

        $locale = in_array($cleanLocale, ['ar', 'en'], true) ? $cleanLocale : null;

        $request->attributes->set('api_locale', $locale);
        app()->setLocale($locale ?? 'ar');

        return $next($request);
    }
}