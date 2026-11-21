<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    /**
     * Memperpanjang sesi aktif pengguna (keep-alive) dan mengembalikan informasi masa aktif sesi.
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Anda dinonaktifkan atau sesi tidak valid. Silakan login kembali.',
            ], 403);
        }

        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $lifetimeSeconds = $lifetimeMinutes * 60;
        $now = now()->timestamp;
        $lastActivity = $request->session()->get('last_activity');

        // Validasi batas kedaluwarsa strict (now >= expires_at => expired)
        if ($lastActivity !== null && $now >= ((int) $lastActivity + $lifetimeSeconds)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'status'  => 'error',
                'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.',
            ], 401);
        }

        // Sentuh sesi agar masa aktif diperbarui pada driver session Laravel
        $request->session()->put('last_activity', $now);
        $expiresAt = $now + $lifetimeSeconds;

        return response()->json([
            'status'            => 'success',
            'message'           => 'Sesi berhasil diperpanjang.',
            'server_time'       => $now,
            'expires_at'        => $expiresAt,
            'lifetime_seconds'  => $lifetimeSeconds,
            'warning_threshold' => 60,
            'remaining_seconds' => $lifetimeSeconds,
        ]);
    }

    /**
     * Memeriksa status sesi pengguna saat ini.
     */
    public function check(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !$user->is_active) {
            return response()->json([
                'authenticated' => false,
                'is_active'     => false,
            ], 401);
        }

        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $lifetimeSeconds = $lifetimeMinutes * 60;
        $now = now()->timestamp;
        $lastActivity = $request->session()->get('last_activity', $now);
        $expiresAt = $lastActivity + $lifetimeSeconds;

        // Validasi batas kedaluwarsa strict: tepat pada atau setelah deadline dinyatakan expired (401)
        if ($now >= $expiresAt) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'authenticated' => false,
                'is_active'     => false,
                'status'        => 'expired',
                'message'       => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.',
            ], 401);
        }

        $remainingSeconds = max(0, $expiresAt - $now);

        return response()->json([
            'authenticated'     => true,
            'is_active'         => true,
            'user_id'           => $user->id,
            'role'              => $user->role,
            'server_time'       => $now,
            'expires_at'        => $expiresAt,
            'lifetime_seconds'  => $lifetimeSeconds,
            'warning_threshold' => 60,
            'remaining_seconds' => $remainingSeconds,
        ]);
    }
}
