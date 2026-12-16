<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /** Kode bahasa pada akun dipetakan ke nama file terjemahan. */
    public const LOCALES = ['ID' => 'id', 'GB' => 'en', 'JP' => 'ja'];

    public static function for(?string $language): string
    {
        return self::LOCALES[$language ?? ''] ?? 'id';
    }

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::for($request->user()?->language));

        return $next($request);
    }
}
