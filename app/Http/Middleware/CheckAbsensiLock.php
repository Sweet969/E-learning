<?php

namespace App\Http\Middleware;

use App\Models\JadwalPertemuan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAbsensiLock
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $jadwal = $request->route('jadwal');

        if ($jadwal instanceof JadwalPertemuan) {
            if (!$jadwal->isAbsensiTerbuka()) {
                $jamSelesaiStr = substr($jadwal->jam_selesai, 0, 5);
                $tanggalStr    = $jadwal->tanggal->format('d/m/Y');

                $pesan = "Jadwal pertemuan ini telah berakhir pada {$tanggalStr} pukul {$jamSelesaiStr}. Absensi telah terkunci dan tidak dapat diubah lagi.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $pesan], 403);
                }

                return back()->with('error', $pesan);
            }
        }

        return $next($request);
    }
}
