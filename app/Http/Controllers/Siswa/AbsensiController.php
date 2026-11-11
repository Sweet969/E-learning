<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\MataPelajaran;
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
            $absensiList = Absensi::whereRaw('1 = 0')->paginate(15)->withQueryString();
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
                'mapelList'        => collect(),
                'selectedMapelId'  => null,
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

        // Pilihan mata pelajaran hanya dari pengajaran kelas aktif siswa pada tahun ajaran aktif
        $mapelList = $kelas
            ? MataPelajaran::whereHas('pengajaran', function ($q) use ($tahunAjaranAktif, $kelas) {
                $q->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                  ->where('kelas_id', $kelas->id);
            })->orderBy('nama')->get()
            : collect();

        // Validasi parameter filter mata pelajaran secara aman (hanya jika ada di daftar mapel kelas aktif)
        $rawMapelId = $request->query('mata_pelajaran_id');
        $selectedMapelId = ($rawMapelId && $mapelList->contains('id', (int) $rawMapelId))
            ? (int) $rawMapelId
            : null;

        // Riwayat absensi siswa pada tahun ajaran aktif (hanya jadwal terkonfirmasi, urut kronologis terbaru)
        $absensiList = Absensi::with([
                'jadwalPertemuan.pengajaran.mataPelajaran',
                'jadwalPertemuan.pengajaran.guru',
            ])
            ->select('absensi.*')
            ->join('jadwal_pertemuan', 'absensi.jadwal_pertemuan_id', '=', 'jadwal_pertemuan.id')
            ->join('pengajaran', 'jadwal_pertemuan.pengajaran_id', '=', 'pengajaran.id')
            ->where('absensi.siswa_id', $siswa->id)
            ->where('jadwal_pertemuan.status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->where('pengajaran.tahun_ajaran_id', $tahunAjaranAktif->id)
            ->when($selectedMapelId, fn($q) => $q->where('pengajaran.mata_pelajaran_id', $selectedMapelId))
            ->orderByDesc('jadwal_pertemuan.tanggal')
            ->orderByDesc('jadwal_pertemuan.jam_mulai')
            ->orderByDesc('absensi.id')
            ->paginate(15)
            ->withQueryString();

        // Statistik kehadiran dengan 1 query agregasi tunggal (mengikuti filter mata pelajaran)
        $statsRaw = Absensi::join('jadwal_pertemuan', 'absensi.jadwal_pertemuan_id', '=', 'jadwal_pertemuan.id')
            ->join('pengajaran', 'jadwal_pertemuan.pengajaran_id', '=', 'pengajaran.id')
            ->where('absensi.siswa_id', $siswa->id)
            ->where('jadwal_pertemuan.status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->where('pengajaran.tahun_ajaran_id', $tahunAjaranAktif->id)
            ->when($selectedMapelId, fn($q) => $q->where('pengajaran.mata_pelajaran_id', $selectedMapelId))
            ->selectRaw("
                SUM(CASE WHEN absensi.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN absensi.status = 'izin'  THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN absensi.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN absensi.status = 'alpa'  THEN 1 ELSE 0 END) as alpa
            ")
            ->first();

        $hadir = (int) ($statsRaw?->hadir ?? 0);
        $izin  = (int) ($statsRaw?->izin ?? 0);
        $sakit = (int) ($statsRaw?->sakit ?? 0);
        $alpa  = (int) ($statsRaw?->alpa ?? 0);
        $total = $hadir + $izin + $sakit + $alpa;
        $persenKehadiran = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        $stats = compact('hadir', 'izin', 'sakit', 'alpa', 'total', 'persenKehadiran');

        return view('siswa.absensi.index', compact(
            'siswa',
            'tahunAjaranAktif',
            'kelas',
            'mapelList',
            'selectedMapelId',
            'absensiList',
            'stats'
        ));
    }
}
