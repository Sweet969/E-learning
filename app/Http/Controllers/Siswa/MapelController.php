<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\VideoPembelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MapelController extends Controller
{
    private const MAPEL_COLORS = [
        '#193B70',
        '#198754',
        '#D6AD32',
        '#0284C7',
        '#6F42C1',
        '#0D9488',
        '#B45309',
        '#C93636',
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $kelas = $tahunAjaranAktif ? $user->kelasAktif : null;

        if (!$tahunAjaranAktif || !$kelas) {
            return view('siswa.mapel.index', [
                'tahunAjaranAktif' => $tahunAjaranAktif,
                'kelas'            => $kelas,
                'mapelCards'       => collect(),
            ]);
        }

        $pengajaranList = Pengajaran::with([
                'mataPelajaran',
                'guru',
                'kelas',
                'jadwalPertemuan' => fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai'),
            ])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->get();

        $pengajaranIds = $pengajaranList->pluck('id');

        $pendingTugasCounts = Tugas::whereIn('pengajaran_id', $pengajaranIds)
            ->where('batas_pengumpulan', '>=', now())
            ->whereDoesntHave('pengumpulan', fn($q) => $q->where('siswa_id', $user->id)->whereNotNull('submitted_at'))
            ->selectRaw('pengajaran_id, COUNT(*) as total')
            ->groupBy('pengajaran_id')
            ->pluck('total', 'pengajaran_id');

        $mapelCards = $pengajaranList->map(function (Pengajaran $p) use ($pendingTugasCounts) {
            $pertemuan = $p->jadwalPertemuan;
            $totalPertemuan = $pertemuan->count();
            $selesaiCount = $pertemuan->filter(fn(JadwalPertemuan $j) => $j->status === 'selesai')->count();
            $berikutnya = $pertemuan->first(fn(JadwalPertemuan $j) => $j->status !== 'selesai');

            $key = (string) ($p->mataPelajaran?->kode ?: $p->mataPelajaran?->nama ?: $p->id);
            $colorIndex = abs(crc32($key)) % count(self::MAPEL_COLORS);

            return [
                'pengajaran'      => $p,
                'color'           => self::MAPEL_COLORS[$colorIndex],
                'total_pertemuan' => $totalPertemuan,
                'selesai_count'   => $selesaiCount,
                'progress_pct'    => $totalPertemuan > 0 ? (int) round(($selesaiCount / $totalPertemuan) * 100) : 0,
                'tugas_menunggu'  => (int) ($pendingTugasCounts[$p->id] ?? 0),
                'berikutnya'      => $berikutnya,
            ];
        })->sortBy(fn($card) => $card['pengajaran']->mataPelajaran?->nama ?? '')->values();

        return view('siswa.mapel.index', compact('tahunAjaranAktif', 'kelas', 'mapelCards'));
    }

    public function show(Pengajaran $pengajaran): View
    {
        $user = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $kelas = $tahunAjaranAktif ? $user->kelasAktif : null;

        if (
            !$tahunAjaranAktif
            || !$kelas
            || (int) $pengajaran->kelas_id !== (int) $kelas->id
            || (int) $pengajaran->tahun_ajaran_id !== (int) $tahunAjaranAktif->id
        ) {
            abort(403, 'Anda tidak terdaftar di kelas untuk mata pelajaran ini.');
        }

        $pengajaran->load(['mataPelajaran', 'guru', 'kelas', 'tahunAjaran']);

        $pertemuanList = JadwalPertemuan::where('pengajaran_id', $pengajaran->id)
            ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->orderBy('pertemuan_ke')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $absensiMap = Absensi::where('siswa_id', $user->id)
            ->whereIn('jadwal_pertemuan_id', $pertemuanList->pluck('id'))
            ->get()
            ->keyBy('jadwal_pertemuan_id');

        $hasMateriPertemuan = Schema::hasColumn('materi', 'jadwal_pertemuan_id');
        $hasMateriPublished = Schema::hasColumn('materi', 'is_published');
        $hasVideoPertemuan = Schema::hasColumn('video_pembelajaran', 'jadwal_pertemuan_id');
        $hasVideoPublished = Schema::hasColumn('video_pembelajaran', 'is_published');
        $hasTugasPertemuan = Schema::hasColumn('tugas', 'jadwal_pertemuan_id');
        $hasKuisPertemuan = Schema::hasColumn('kuis', 'jadwal_pertemuan_id');

        $materiAll = Materi::where('pengajaran_id', $pengajaran->id)
            ->when($hasMateriPublished, fn($q) => $q->where('is_published', true))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $videoAll = VideoPembelajaran::where('pengajaran_id', $pengajaran->id)
            ->when($hasVideoPublished, fn($q) => $q->where('is_published', true))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $tugasAll = Tugas::where('pengajaran_id', $pengajaran->id)
            ->with(['pengumpulan' => fn($q) => $q->where('siswa_id', $user->id)])
            ->orderBy('batas_pengumpulan')
            ->get();

        $kuisAll = Kuis::where('pengajaran_id', $pengajaran->id)
            ->when(Schema::hasColumn('kuis', 'is_published'), fn($q) => $q->where('is_published', true))
            ->with(['hasilKuis' => fn($q) => $q->where('siswa_id', $user->id)->orderByDesc('percobaan_ke')])
            ->withCount('soal')
            ->orderBy('waktu_mulai')
            ->get();

        $umum = [
            'materi' => $hasMateriPertemuan ? $materiAll->whereNull('jadwal_pertemuan_id')->values() : $materiAll,
            'video'  => $hasVideoPertemuan ? $videoAll->whereNull('jadwal_pertemuan_id')->values() : $videoAll,
            'tugas'  => $hasTugasPertemuan ? $tugasAll->whereNull('jadwal_pertemuan_id')->values() : $tugasAll,
            'kuis'   => $hasKuisPertemuan ? $kuisAll->whereNull('jadwal_pertemuan_id')->values() : $kuisAll,
        ];

        $hasUmum = $umum['materi']->isNotEmpty()
            || $umum['video']->isNotEmpty()
            || $umum['tugas']->isNotEmpty()
            || $umum['kuis']->isNotEmpty();

        // Tentukan pertemuan yang otomatis terbuka: sedang berlangsung, atau terdekat yang akan datang
        $autoOpenPertemuan = $pertemuanList->first(fn(JadwalPertemuan $p) => $p->status === 'berlangsung')
            ?? $pertemuanList->first(fn(JadwalPertemuan $p) => $p->status === 'terjadwal');
        $autoOpenId = $autoOpenPertemuan?->id;

        $materiByPertemuan = $hasMateriPertemuan ? $materiAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id') : collect();
        $videoByPertemuan  = $hasVideoPertemuan ? $videoAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id') : collect();
        $tugasByPertemuan  = $hasTugasPertemuan ? $tugasAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id') : collect();
        $kuisByPertemuan   = $hasKuisPertemuan ? $kuisAll->whereNotNull('jadwal_pertemuan_id')->groupBy('jadwal_pertemuan_id') : collect();

        $pertemuanItems = $pertemuanList->map(function (JadwalPertemuan $p) use (
            $absensiMap,
            $materiByPertemuan,
            $videoByPertemuan,
            $tugasByPertemuan,
            $kuisByPertemuan,
            $autoOpenId
        ) {
            return [
                'jadwal'   => $p,
                'is_open'  => $autoOpenId === $p->id,
                'absensi'  => $absensiMap->get($p->id),
                'materi'   => $materiByPertemuan->get($p->id, collect()),
                'video'    => $videoByPertemuan->get($p->id, collect()),
                'tugas'    => $tugasByPertemuan->get($p->id, collect()),
                'kuis'     => $kuisByPertemuan->get($p->id, collect()),
            ];
        });

        $key = (string) ($pengajaran->mataPelajaran?->kode ?: $pengajaran->mataPelajaran?->nama ?: $pengajaran->id);
        $accentColor = self::MAPEL_COLORS[abs(crc32($key)) % count(self::MAPEL_COLORS)];

        $tugasMenunggu = $tugasAll->filter(function (Tugas $t) {
            $sub = $t->pengumpulan->first();
            return !$sub || $sub->submitted_at === null;
        })->count();

        $publishedGrades = $tugasAll->map(function (Tugas $t) {
            if (!$t->is_nilai_published) {
                return null;
            }
            $sub = $t->pengumpulan->first();
            if (!$sub || $sub->nilai === null) {
                return null;
            }
            return (float) $sub->nilai;
        })->filter(fn($v) => $v !== null)->values();

        $headerSummary = [
            'pertemuan_count'  => $pertemuanList->count(),
            'tugas_menunggu'   => $tugasMenunggu,
            'nilai_count'      => $publishedGrades->count(),
            'rata_nilai_tugas' => $publishedGrades->isNotEmpty() ? round((float) $publishedGrades->avg(), 1) : null,
        ];

        return view('siswa.mapel.show', compact(
            'pengajaran',
            'kelas',
            'umum',
            'hasUmum',
            'pertemuanItems',
            'accentColor',
            'headerSummary'
        ));
    }
}
