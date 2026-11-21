<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                if (!$user->is_active) {
                    Auth::guard($guard)->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi Administrator sekolah.');
                }

                return match ($user->role) {
                    'admin' => redirect()->route('admin.dashboard'),
                    'guru'  => redirect()->route('guru.dashboard'),
                    'siswa' => redirect()->route('siswa.dashboard'),
                    default => redirect('/'),
                };
            }
        }

        return $next($request);
    }
}
