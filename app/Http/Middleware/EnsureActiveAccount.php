<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        if (! Auth::user()->status_akun) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Akun ini telah dinonaktifkan.']);
        }

        $lastActivity = (int) $request->session()->get('last_activity_at', time());
        $timeout = max(1, (int) config('session.lifetime')) * 60;

        if (time() - $lastActivity > $timeout) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Sesi Anda berakhir. Silakan masuk kembali.']);
        }

        $request->session()->put('last_activity_at', time());

        return $next($request);
    }
}
