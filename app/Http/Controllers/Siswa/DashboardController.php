<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\HasilKuis;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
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

        // Jadwal pelajaran siswa (hari ini atau pertemuan mendatang/terdekat untuk kelas aktif)
        $jadwalHariIni = collect();
        $jadwalList = collect();
        $tugasMendatang = collect();
        $tugasBelumDikumpulkan = collect();
        $kuisAktif = collect();
        $materiTerbaru = collect();
        $nilaiTerbaru = collect();

        if ($kelas) {
            $baseJadwalQuery = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereHas('pengajaran', function ($q) use ($kelas, $tahunAjaranAktif) {
                    $q->where('kelas_id', $kelas->id);
                    if ($tahunAjaranAktif) {
                        $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
                    }
                })
                ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI);

            $jadwalHariIni = (clone $baseJadwalQuery)
                ->whereDate('tanggal', today())
                ->orderBy('jam_mulai')
                ->get();

            if ($jadwalHariIni->isNotEmpty()) {
                $jadwalList = $jadwalHariIni;
            } else {
                $jadwalList = (clone $baseJadwalQuery)
                    ->whereDate('tanggal', '>=', today())
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai')
                    ->take(6)
                    ->get();

                if ($jadwalList->isEmpty()) {
                    $jadwalList = (clone $baseJadwalQuery)
                        ->orderByDesc('tanggal')
                        ->orderByDesc('jam_mulai')
                        ->take(6)
                        ->get();
                }
            }

            $pengajaranKelasIds = Pengajaran::where('kelas_id', $kelas->id)
                ->when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                ->pluck('id');

            $tugasMendatang = Tugas::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->where('batas_pengumpulan', '>=', now())
                ->orderBy('batas_pengumpulan')
                ->take(5)
                ->get();

            $tugasBelumDikumpulkan = Tugas::with(['pengajaran.mataPelajaran'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->where('batas_pengumpulan', '>=', now())
                ->whereDoesntHave('pengumpulan', fn($q) => $q->where('siswa_id', $siswa->id)->whereNotNull('submitted_at'))
                ->orderBy('batas_pengumpulan')
                ->take(5)
                ->get();

            $kuisAktif = Kuis::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->where('waktu_mulai', '<=', now())
                ->where('waktu_selesai', '>=', now())
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('kuis', 'is_published'), fn($q) => $q->where('is_published', true))
                ->orderBy('waktu_selesai')
                ->take(5)
                ->get();

            $materiTerbaru = Materi::with(['pengajaran.mataPelajaran'])
                ->whereIn('pengajaran_id', $pengajaranKelasIds)
                ->latest()
                ->take(4)
                ->get();

            $nilaiTugas = PengumpulanTugas::with(['tugas.pengajaran.mataPelajaran'])
                ->where('siswa_id', $siswa->id)
                ->whereNotNull('nilai')
                ->whereHas('tugas', fn($q) => $q->whereIn('pengajaran_id', $pengajaranKelasIds)->where('is_nilai_published', true))
                ->latest('updated_at')
                ->take(4)
                ->get()
                ->map(fn($item) => [
                    'jenis' => 'Tugas',
                    'judul' => $item->tugas?->judul ?? '-',
                    'mapel' => $item->tugas?->pengajaran?->mataPelajaran?->nama ?? '-',
                    'nilai' => $item->nilai,
                    'tanggal' => $item->updated_at,
                ]);

            $nilaiKuis = HasilKuis::with(['kuis.pengajaran.mataPelajaran'])
                ->where('siswa_id', $siswa->id)
                ->whereNotNull('nilai')
                ->whereNotNull('selesai_at')
                ->whereHas('kuis', fn($q) => $q->whereIn('pengajaran_id', $pengajaranKelasIds)->where('is_nilai_published', true))
                ->latest('selesai_at')
                ->take(4)
                ->get()
                ->map(fn($item) => [
                    'jenis' => 'Kuis',
                    'judul' => $item->kuis?->judul ?? '-',
                    'mapel' => $item->kuis?->pengajaran?->mataPelajaran?->nama ?? '-',
                    'nilai' => $item->nilai,
                    'tanggal' => $item->selesai_at,
                ]);

            $nilaiTerbaru = $nilaiTugas->concat($nilaiKuis)
                ->sortByDesc('tanggal')
                ->take(5)
                ->values();
        }

        // Ringkasan absensi semester ini (tahun ajaran aktif)
        if ($tahunAjaranAktif) {
            $absensiStats = [
                'hadir' => Absensi::where('siswa_id', $siswa->id)
                    ->where('status', 'hadir')
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
                    ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                    ->count(),
                'izin'  => Absensi::where('siswa_id', $siswa->id)
                    ->where('status', 'izin')
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
                    ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                    ->count(),
                'sakit' => Absensi::where('siswa_id', $siswa->id)
                    ->where('status', 'sakit')
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
                    ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                    ->count(),
                'alpa'  => Absensi::where('siswa_id', $siswa->id)
                    ->where('status', 'alpa')
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
                    ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
                    ->count(),
            ];
        } else {
            $absensiStats = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        }

        return view('siswa.dashboard.index', compact(
            'siswa',
            'tahunAjaranAktif',
            'kelas',
            'jadwalHariIni',
            'jadwalList',
            'tugasMendatang',
            'tugasBelumDikumpulkan',
            'kuisAktif',
            'materiTerbaru',
            'nilaiTerbaru',
            'absensiStats'
        ));
    }
}
