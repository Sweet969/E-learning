<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackSessionActivity
{
    /**
     * Allowlist route server-side yang diklasifikasikan sebagai pasif (tidak memperpanjang last_activity).
     *
     * @var array<int, string>
     */
    protected const PASSIVE_ROUTE_NAMES = [
        'session.check',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Abaikan guest (halaman login, landing, asset publik), namun periksa apakah request menghasilkan login baru
        if (!Auth::check()) {
            $response = $next($request);

            if (Auth::check() && $response->getStatusCode() < 400) {
                $user = Auth::user();
                if ($user && $user->is_active) {
                    $lifetimeMinutes = (int) config('session.lifetime', 120);
                    $lifetimeSeconds = $lifetimeMinutes * 60;
                    $now = now()->timestamp;
                    $request->session()->put('last_activity', $now);
                    $effectiveLastActivity = $now;
                    $expiresAt = (int) $effectiveLastActivity + $lifetimeSeconds;
                    $remaining = max(0, $expiresAt - $now);

                    $response->headers->set('X-Session-Server-Time', (string) $now);
                    $response->headers->set('X-Session-Last-Activity', (string) $effectiveLastActivity);
                    $response->headers->set('X-Session-Expires-At', (string) $expiresAt);
                    $response->headers->set('X-Session-Lifetime', (string) $lifetimeSeconds);
                    $response->headers->set('X-Session-Warning-Threshold', '60');
                    $response->headers->set('X-Session-Remaining-Seconds', (string) $remaining);
                    $response->headers->set('X-Session-Status', 'active');
                }
            }

            return $response;
        }

        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $lifetimeSeconds = $lifetimeMinutes * 60;
        $now = now()->timestamp;
        $lastActivity = $request->session()->get('last_activity');

        // 2. Strict Idle Expiry Boundary (now >= expires_at => expired)
        // Pengguna tidak dapat memperpanjang atau menghidupkan kembali sesi yang telah expired
        $expiresAt = $lastActivity !== null ? ((int) $lastActivity + $lifetimeSeconds) : null;
        if ($expiresAt !== null && $now >= $expiresAt) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'expired',
                    'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.',
                ], 401);
            }

            return redirect()->route('login', ['expired' => 1])
                ->with('error', 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.');
        }

        // 3. Klasifikasi Request: Server-Side Route Allowlist
        $isPassive = $this->isPassiveRequest($request);

        // CATATAN ARSITEKTUR KRITIS (D29R-01 CLOSURE):
        // JANGAN ubah last_activity di session SEBELUM $next($request)!
        // Pembaruan aktivitas HANYA boleh dilakukan setelah status respons HTTP diketahui.

        // 4. Eksekusi request aplikasi
        $response = $next($request);

        // 5. Evaluasi status respons aktual (Section 3 D2.9S)
        $statusCode = $response->getStatusCode();

        // Kebijakan status aktivitas yang diizinkan memperbarui sesi:
        // - 200..399: Request sukses atau navigasi redirect
        // - 403, 404, 422: Interaksi pengguna nyata saat terautentikasi
        // Dikecualikan:
        // - 401: Tidak terautentikasi / sesi kedaluwarsa
        // - 419: CSRF token mismatch / kedaluwarsa
        // - >= 500: Server error / crash
        $isEligibleActiveStatus = ($statusCode >= 200 && $statusCode < 400)
            || in_array($statusCode, [403, 404, 422], true);

        if (!$isPassive && Auth::check() && $isEligibleActiveStatus) {
            // HANYA perbarui last_activity jika request aktif menghasilkan respons yang sah
            $request->session()->put('last_activity', $now);
            $effectiveLastActivity = $now;
            $sessionStatus = 'active';
        } else {
            // Respons 500, 401, 419, atau request pasif: JANGAN ubah last_activity di sesi server
            $effectiveLastActivity = $lastActivity ?? $now;
            $sessionStatus = $isPassive ? 'passive' : 'none';
        }

        // 6. Lampirkan metadata expiry sesi ke response (Section D & D2.9S)
        // Hanya disematkan jika user terautentikasi dan status respons bukan error server / auth failure
        $isEligibleMetadata = Auth::check() && $statusCode < 500 && $statusCode !== 401 && $statusCode !== 419;

        if ($isEligibleMetadata && $sessionStatus !== 'none') {
            $effectiveExpiresAt = (int) $effectiveLastActivity + $lifetimeSeconds;
            $remaining = max(0, $effectiveExpiresAt - $now);

            $response->headers->set('X-Session-Server-Time', (string) $now);
            $response->headers->set('X-Session-Last-Activity', (string) $effectiveLastActivity);
            $response->headers->set('X-Session-Expires-At', (string) $effectiveExpiresAt);
            $response->headers->set('X-Session-Lifetime', (string) $lifetimeSeconds);
            $response->headers->set('X-Session-Warning-Threshold', '60');
            $response->headers->set('X-Session-Remaining-Seconds', (string) $remaining);
            $response->headers->set('X-Session-Status', $sessionStatus);
        }

        return $response;
    }

    /**
     * Memeriksa apakah request merupakan endpoint pemeriksaan status pasif yang tidak memperpanjang sesi.
     * Klasifikasi sepenuhnya ditentukan secara server-side melalui allowlist route,
     * BUKAN berdasarkan header yang dikirim oleh client.
     */
    protected function isPassiveRequest(Request $request): bool
    {
        $routeName = $request->route()?->getName();
        if ($routeName !== null && in_array($routeName, self::PASSIVE_ROUTE_NAMES, true)) {
            return true;
        }

        if ($request->is('session/check')) {
            return true;
        }

        return false;
    }
}
