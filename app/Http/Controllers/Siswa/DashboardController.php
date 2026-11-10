<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Siswa dashboard.
     */
    public function index(Request $request): View
    {
        $siswa = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        // Cari kelas aktif siswa
        $siswaKelas = null;
        if ($tahunAjaranAktif) {
            $siswaKelas = SiswaKelas::with(['kelas.waliKelas'])
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->first();
        }

        $kelas = $siswaKelas?->kelas;

        // Jadwal hari ini
        $jadwalHariIni = collect();
        $tugasMendatang = collect();
        $kuisAktif = collect();

        if ($kelas) {
            $jadwalHariIni = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereHas('pengajaran', fn($q) => $q->where('kelas_id', $kelas->id))
                ->whereDate('tanggal', today())
                ->orderBy('jam_mulai')
                ->get();

            $pengajaranKelasIds = Pengajaran::where('kelas_id', $kelas->id)
                ->when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                ->pluck('id');

            $tugasMendatang = Tugas::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->where('batas_pengumpulan', '>=', now())
                ->orderBy('batas_pengumpulan')
                ->take(5)
                ->get();

            $kuisAktif = Kuis::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->where('waktu_mulai', '<=', now())
                ->where('waktu_selesai', '>=', now())
                ->orderBy('waktu_selesai')
                ->take(5)
                ->get();
        }

        // Ringkasan absensi semester ini
        $absensiStats = [
            'hadir' => Absensi::where('siswa_id', $siswa->id)->where('status', 'hadir')->count(),
            'izin'  => Absensi::where('siswa_id', $siswa->id)->where('status', 'izin')->count(),
            'sakit' => Absensi::where('siswa_id', $siswa->id)->where('status', 'sakit')->count(),
            'alpa'  => Absensi::where('siswa_id', $siswa->id)->where('status', 'alpa')->count(),
        ];

        return view('siswa.dashboard.index', compact(
            'siswa',
            'tahunAjaranAktif',
            'kelas',
            'jadwalHariIni',
            'tugasMendatang',
            'kuisAktif',
            'absensiStats'
        ));
    }
}
