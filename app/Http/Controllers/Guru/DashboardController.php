<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Guru dashboard.
     */
    public function index(Request $request): View
    {
        $guru = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        // Pengajaran guru di tahun ajaran aktif
        $pengajaran = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->withCount('jadwalPertemuan')
            ->where('guru_id', $guru->id)
            ->when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
            ->get();

        $pengajaranIds = $pengajaran->pluck('id');

        $stats = [
            'total_kelas_diajar' => $pengajaran->pluck('kelas_id')->unique()->count(),
            'total_mapel_diajar' => $pengajaran->pluck('mata_pelajaran_id')->unique()->count(),
            'total_materi'       => Materi::whereIn('pengajaran_id', $pengajaranIds)->count(),
            'total_tugas'        => Tugas::whereIn('pengajaran_id', $pengajaranIds)->count(),
            'total_kuis'         => Kuis::whereIn('pengajaran_id', $pengajaranIds)->count(),
        ];

        // Jadwal mengajar guru (hari ini atau pertemuan mendatang/terdekat pada tahun ajaran aktif)
        $baseJadwalQuery = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->whereHas('pengajaran', function ($q) use ($guru, $tahunAjaranAktif) {
                $q->where('guru_id', $guru->id);
                if ($tahunAjaranAktif) {
                    $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
                }
            })
            ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI);

        $jadwalHariIni = (clone $baseJadwalQuery)
            ->whereDate('tanggal', today())
            ->orderBy('jam_mulai')
            ->get();

        // Jika ada jadwal hari ini, prioritaskan. Jika tidak ada, ambil jadwal mendatang terdekat.
        if ($jadwalHariIni->isNotEmpty()) {
            $jadwalList = $jadwalHariIni;
        } else {
            $jadwalList = (clone $baseJadwalQuery)
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->take(6)
                ->get();

            // Jika tidak ada jadwal mendatang, ambil pertemuan terakhir agar guru tetap dapat melihat info jadwal
            if ($jadwalList->isEmpty()) {
                $jadwalList = (clone $baseJadwalQuery)
                    ->orderByDesc('tanggal')
                    ->orderByDesc('jam_mulai')
                    ->take(6)
                    ->get();
            }
        }

        $tugasMenungguPenilaian = Tugas::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->whereIn('pengajaran_id', $pengajaranIds)
            ->whereHas('pengumpulan', fn($q) => $q->whereNotNull('submitted_at')->whereNull('nilai'))
            ->withCount(['pengumpulan as belum_dinilai_count' => fn($q) => $q->whereNotNull('submitted_at')->whereNull('nilai')])
            ->orderBy('batas_pengumpulan')
            ->take(5)
            ->get();

        $materiTerbaru = Materi::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->whereIn('pengajaran_id', $pengajaranIds)
            ->latest()
            ->take(4)
            ->get();

        $kuisAktif = Kuis::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->whereIn('pengajaran_id', $pengajaranIds)
            ->where('waktu_selesai', '>=', now())
            ->orderBy('waktu_mulai')
            ->take(4)
            ->get();

        return view('guru.dashboard.index', compact(
            'guru',
            'tahunAjaranAktif',
            'pengajaran',
            'stats',
            'jadwalHariIni',
            'jadwalList',
            'tugasMenungguPenilaian',
            'materiTerbaru',
            'kuisAktif'
        ));
    }
}
