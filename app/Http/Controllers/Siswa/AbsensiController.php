<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $siswa = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        // Rombel kelas aktif siswa
        $siswaKelas = null;
        if ($tahunAjaranAktif) {
            $siswaKelas = SiswaKelas::with(['kelas.waliKelas'])
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->first();
        }

        $kelas = $siswaKelas?->kelas;

        // Riwayat absensi siswa
        $absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
            ->where('siswa_id', $siswa->id)
            ->whereHas('jadwalPertemuan.pengajaran', function ($q) use ($tahunAjaranAktif) {
                if ($tahunAjaranAktif) {
                    $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
                }
            })
            ->orderByDesc('jadwal_pertemuan_id')
            ->paginate(15);

        // Statistik Kehadiran
        $hadir = Absensi::where('siswa_id', $siswa->id)->where('status', 'hadir')->count();
        $izin  = Absensi::where('siswa_id', $siswa->id)->where('status', 'izin')->count();
        $sakit = Absensi::where('siswa_id', $siswa->id)->where('status', 'sakit')->count();
        $alpa  = Absensi::where('siswa_id', $siswa->id)->where('status', 'alpa')->count();
        $total = $hadir + $izin + $sakit + $alpa;
        $persenKehadiran = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        $stats = compact('hadir', 'izin', 'sakit', 'alpa', 'total', 'persenKehadiran');

        return view('siswa.absensi.index', compact('siswa', 'tahunAjaranAktif', 'kelas', 'absensiList', 'stats'));
    }
}
