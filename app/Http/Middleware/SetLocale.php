<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?: session('locale');
        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = $this->default();
        }
        App::setLocale($locale);

        return $next($request);
    }

    private function default(): string
    {
        try {
            $d = Setting::get('default_locale');
        } catch (\Throwable) {
            $d = null; // settings table may not exist yet (before first migration)
        }

        return in_array($d, self::SUPPORTED, true) ? $d : config('app.locale', 'id');
    }
}
