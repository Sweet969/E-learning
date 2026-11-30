<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\VideoPembelajaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MapelController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        if (!$tahunAjaranAktif) {
            return view('guru.mapel.index', [
                'tahunAjaranAktif' => null,
                'mapelCards'       => collect(),
            ]);
        }

        $pengajaranList = Pengajaran::with([
                'mataPelajaran',
                'kelas',
                'jadwalPertemuan' => fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai'),
            ])
            ->where('guru_id', $user->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->get();

        $pengajaranIds = $pengajaranList->pluck('id');
        $kelasIds = $pengajaranList->pluck('kelas_id')->unique()->values();

        $siswaCountsByKelas = $kelasIds->isEmpty()
            ? collect()
            : SiswaKelas::whereIn('kelas_id', $kelasIds)
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');

        $perluDinilaiCounts = $pengajaranIds->isEmpty()
            ? collect()
            : PengumpulanTugas::join('tugas', 'pengumpulan_tugas.tugas_id', '=', 'tugas.id')
                ->whereIn('tugas.pengajaran_id', $pengajaranIds)
                ->whereNull('tugas.deleted_at')
                ->whereNotNull('pengumpulan_tugas.submitted_at')
                ->whereNull('pengumpulan_tugas.nilai')
                ->selectRaw('tugas.pengajaran_id, COUNT(*) as total')
                ->groupBy('tugas.pengajaran_id')
                ->pluck('total', 'tugas.pengajaran_id');

        $mapelCards = $pengajaranList->map(function (Pengajaran $pengajaran) use ($siswaCountsByKelas, $perluDinilaiCounts) {
            $pertemuan = $pengajaran->jadwalPertemuan;
            $totalPertemuan = $pertemuan->count();
            $selesaiCount = $pertemuan->filter(fn(JadwalPertemuan $j) => $j->status === 'selesai')->count();
            $berikutnya = $pertemuan->first(fn(JadwalPertemuan $j) => in_array($j->status, ['berlangsung', 'terjadwal'], true));

            return [
                'pengajaran'          => $pengajaran,
                'color'               => $pengajaran->accent_color,
                'siswa_count'         => (int) ($siswaCountsByKelas[$pengajaran->kelas_id] ?? 0),
                'selesai_count'       => $selesaiCount,
                'total_pertemuan'     => $totalPertemuan,
                'progress_pct'        => $totalPertemuan > 0 ? (int) round(($selesaiCount / $totalPertemuan) * 100) : 0,
                'tugas_perlu_dinilai' => (int) ($perluDinilaiCounts[$pengajaran->id] ?? 0),
                'berikutnya'          => $berikutnya,
            ];
        })->values();

        return view('guru.mapel.index', compact('tahunAjaranAktif', 'mapelCards'));
    }

    public function show(Pengajaran $pengajaran): View
    {
        $user = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        if (
            !$tahunAjaranAktif
            || (int) $pengajaran->guru_id !== (int) $user->id
            || (int) $pengajaran->tahun_ajaran_id !== (int) $tahunAjaranAktif->id
        ) {
            abort(403, 'Anda tidak memiliki hak akses untuk kelas dan mata pelajaran ini.');
        }

        $pengajaran->load(['mataPelajaran', 'kelas', 'tahunAjaran']);

        $totalSiswa = SiswaKelas::where('kelas_id', $pengajaran->kelas_id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->count();

        $pertemuanList = JadwalPertemuan::where('pengajaran_id', $pengajaran->id)
            ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->orderBy('pertemuan_ke')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $pertemuanIds = $pertemuanList->pluck('id');

        $absensiSummaryMap = $pertemuanIds->isEmpty()
            ? collect()
            : Absensi::whereIn('jadwal_pertemuan_id', $pertemuanIds)
                ->selectRaw("
                    jadwal_pertemuan_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status IN ('izin', 'sakit') THEN 1 ELSE 0 END) as izin_sakit,
                    SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha
                ")
                ->groupBy('jadwal_pertemuan_id')
                ->get()
                ->keyBy('jadwal_pertemuan_id');

        $materiAll = Materi::where('pengajaran_id', $pengajaran->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $videoAll = VideoPembelajaran::where('pengajaran_id', $pengajaran->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $tugasAll = Tugas::where('pengajaran_id', $pengajaran->id)
            ->withCount([
                'pengumpulan as dikumpulkan_count' => fn($q) => $q->whereNotNull('submitted_at'),
                'pengumpulan as perlu_dinilai_count' => fn($q) => $q->whereNotNull('submitted_at')->whereNull('nilai'),
            ])
            ->orderBy('batas_pengumpulan')
            ->get();

        $kuisAll = Kuis::where('pengajaran_id', $pengajaran->id)
            ->withCount([
                'soal',
                'hasilKuis as selesai_count' => fn($q) => $q->whereNotNull('selesai_at'),
            ])
            ->orderBy('waktu_mulai')
            ->get();

        $umum = [
            'materi' => $materiAll->whereNull('jadwal_pertemuan_id')->values(),
            'video'  => $videoAll->whereNull('jadwal_pertemuan_id')->values(),
            'tugas'  => $tugasAll->whereNull('jadwal_pertemuan_id')->values(),
            'kuis'   => $kuisAll->whereNull('jadwal_pertemuan_id')->values(),
        ];

        $hasUmum = $umum['materi']->isNotEmpty()
            || $umum['video']->isNotEmpty()
            || $umum['tugas']->isNotEmpty()
            || $umum['kuis']->isNotEmpty();

        $autoOpenPertemuan = $pertemuanList->first(fn(JadwalPertemuan $p) => $p->status === 'berlangsung')
            ?? $pertemuanList->first(fn(JadwalPertemuan $p) => $p->status === 'terjadwal');
        $autoOpenId = $autoOpenPertemuan?->id;

        $materiByPertemuan = $materiAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id');
        $videoByPertemuan  = $videoAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id');
        $tugasByPertemuan  = $tugasAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id');
        $kuisByPertemuan   = $kuisAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id');

        $pertemuanItems = $pertemuanList->map(function (JadwalPertemuan $p) use (
            $absensiSummaryMap,
            $materiByPertemuan,
            $videoByPertemuan,
            $tugasByPertemuan,
            $kuisByPertemuan,
            $autoOpenId
        ) {
            return [
                'jadwal'          => $p,
                'is_open'         => $autoOpenId === $p->id,
                'absensi_summary' => $absensiSummaryMap->get($p->id),
                'materi'          => $materiByPertemuan->get($p->id, collect()),
                'video'           => $videoByPertemuan->get($p->id, collect()),
                'tugas'           => $tugasByPertemuan->get($p->id, collect()),
                'kuis'            => $kuisByPertemuan->get($p->id, collect()),
            ];
        });

        $nowWib = Carbon::now('Asia/Jakarta');
        $headerSummary = [
            'total_siswa'         => $totalSiswa,
            'pertemuan_count'     => $pertemuanList->count(),
            'tugas_perlu_dinilai' => (int) $tugasAll->sum('perlu_dinilai_count'),
            'kuis_aktif'          => $kuisAll->filter(fn(Kuis $k) => $k->waktu_mulai && $k->waktu_selesai && $nowWib->between($k->waktu_mulai, $k->waktu_selesai))->count(),
        ];

        $accentColor = $pengajaran->accent_color;

        return view('guru.mapel.show', compact(
            'pengajaran',
            'totalSiswa',
            'umum',
            'hasUmum',
            'pertemuanItems',
            'headerSummary',
            'accentColor'
        ));
    }
}
