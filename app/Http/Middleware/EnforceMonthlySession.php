<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceMonthlySession
{
    /**
     * Pastikan sesi login bertahan hingga 1 bulan dan otomatis logout setelah melewati 1 bulan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $loginStartedAt = $request->session()->get('login_started_at');

            if (! is_numeric($loginStartedAt)) {
                $request->session()->put('login_started_at', now()->timestamp);

                return $next($request);
            }

            $expiredAt = Carbon::createFromTimestamp((int) $loginStartedAt)->addMonth();

            if ($expiredAt->lte(now())) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Sesi login Anda telah berakhir karena sudah mencapai 1 bulan. Silakan login kembali.',
                    ], 401);
                }

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'login' => 'Sesi login Anda telah berakhir karena sudah mencapai 1 bulan. Silakan login kembali.',
                    ]);
            }
        }

        return $next($request);
    }
}
