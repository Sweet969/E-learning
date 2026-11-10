<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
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

        // Jika tidak ada tahun ajaran aktif, tampilkan kondisi kosong
        if (!$tahunAjaranAktif) {
            $absensiList = Absensi::whereRaw('1 = 0')->paginate(15);
            $stats = [
                'hadir'           => 0,
                'izin'            => 0,
                'sakit'           => 0,
                'alpa'            => 0,
                'total'           => 0,
                'persenKehadiran' => 0,
            ];

            return view('siswa.absensi.index', [
                'siswa'            => $siswa,
                'tahunAjaranAktif' => null,
                'kelas'            => null,
                'absensiList'      => $absensiList,
                'stats'            => $stats,
            ]);
        }

        // Rombel kelas aktif siswa
        $siswaKelas = SiswaKelas::with(['kelas.waliKelas'])
            ->where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->first();

        $kelas = $siswaKelas?->kelas;

        // Riwayat absensi siswa pada tahun ajaran aktif (Hanya jadwal terkonfirmasi)
        $absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
            ->where('siswa_id', $siswa->id)
            ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
            ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
            ->orderByDesc('jadwal_pertemuan_id')
            ->paginate(15);

        // Statistik Kehadiran pada tahun ajaran aktif (Hanya jadwal terkonfirmasi)
        $statsQuery = fn(string $status) => Absensi::where('siswa_id', $siswa->id)
            ->where('status', $status)
            ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
            ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
            ->count();

        $hadir = $statsQuery(Absensi::STATUS_HADIR);
        $izin  = $statsQuery(Absensi::STATUS_IZIN);
        $sakit = $statsQuery(Absensi::STATUS_SAKIT);
        $alpa  = $statsQuery(Absensi::STATUS_ALPA);
        $total = $hadir + $izin + $sakit + $alpa;
        $persenKehadiran = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        $stats = compact('hadir', 'izin', 'sakit', 'alpa', 'total', 'persenKehadiran');

        return view('siswa.absensi.index', compact('siswa', 'tahunAjaranAktif', 'kelas', 'absensiList', 'stats'));
    }
}
