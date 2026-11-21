<?php

namespace App\Http\Middleware;

use App\Models\JadwalPertemuan;
use App\Models\Pengaturan;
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
                $deadline = $jadwal->getBatasAbsensi();
                $toleransi = Pengaturan::getBatasEditAbsensiJam();
                $deadlineStr = $deadline->format('d/m/Y') . ' pukul ' . $deadline->format('H:i') . ' WIB';

                $pesan = "Batas waktu pengisian/pengubahan absensi untuk pertemuan ini telah berakhir pada {$deadlineStr} (toleransi {$toleransi} jam setelah jadwal selesai). Absensi telah terkunci.";

                if ($request->expectsJson() || $request->wantsJson()) {
                    return response()->json(['message' => $pesan], 403);
                }

                return back()->with('error', $pesan);
            }
        }

        return $next($request);
    }
}
