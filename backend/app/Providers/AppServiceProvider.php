<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel menggabungkan daftar koneksi dari konfigurasi bawaan.
        config(['database.connections' => []]);
    }

    public function boot(): void
    {
        $reject = fn (Request $request, array $headers) => response()->json([
            'message' => 'Terlalu banyak percobaan. Coba lagi nanti.',
        ], 429, $headers)->header('Cache-Control', 'no-store');

        RateLimiter::for('piket-login', fn (Request $request) => Limit::perMinute(5)->by($request->ip())->response($reject));
        RateLimiter::for('piket-register', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip())->response($reject),
            Limit::perMinute(30)->by('semua')->response($reject),
            Limit::perDay(300)->by('semua-harian')->response($reject),
        ]);
        RateLimiter::for('piket-invite', fn (Request $request) => Limit::perMinute(10)->by($request->ip())->response($reject));
    }
}
