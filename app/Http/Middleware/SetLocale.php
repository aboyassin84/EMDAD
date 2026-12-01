<?php


namespace App\Http\Middleware;

use Illuminate\Support\Facades\Log;


use Closure;

class SetLocale
{
    public function handle($request, Closure $next)
    {
        // احصل على اللغة من الجلسة أو استخدم اللغة الافتراضية
        $locale = session('locale', config('app.locale'));

        // قم بتعيين اللغة للتطبيق
        app()->setLocale($locale);


        return $next($request);
    }
}