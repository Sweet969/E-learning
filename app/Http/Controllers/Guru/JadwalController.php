<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use App\Services\GuruMapelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(private GuruMapelService $guruMapelService)
    {
    }

    /**
     * Halaman terpadu "Jadwal & Mapel Saya": kelas & mata pelajaran yang diampu,
     * jadwal mengajar mingguan, dan agenda pertemuan mendatang.
     * Guru hanya dapat melihat penugasan mengajarnya sendiri pada tahun ajaran aktif.
     */
    public function index(Request $request): View
    {
        $guru = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        // Jika tidak ada tahun ajaran aktif: jangan tampilkan pengajaran lama,
        // seluruh data dikosongkan agar view menampilkan kondisi kosong yang aman & informatif.
        if (!$tahunAjaranAktif) {
            return view('guru.jadwal.index', [
                'guru'                 => $guru,
                'tahunAjaranAktif'     => null,
                'mapelCards'           => collect(),
                'pengajaranList'       => collect(),
                'kelasList'            => collect(),
                'selectedKelasId'      => null,
                'jadwalMingguan'       => collect(),
                'jadwalPerHari'        => collect(),
                'pertemuanMendatang'   => collect(),
                'totalKelasDiajar'     => 0,
                'totalMapelDiajar'     => 0,
                'totalSesiKeseluruhan' => 0,
                'totalSesiDitampilkan' => 0,
            ]);
        }

        // Otorisasi ketat: Selalu gunakan ID guru yang sedang login (auth user),
        // dan WAJIB dibatasi ke tahun ajaran yang sedang aktif.
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->get();

        $pengajaranIds = $pengajaranList->pluck('id');

        // Filter opsional berdasarkan kelas (hanya boleh memilih kelas yang memang diampu guru tersebut pada TA aktif)
        $selectedKelasId = $request->get('kelas_id');
        $filteredPengajaranIds = $pengajaranIds;
        if ($selectedKelasId) {
            $filteredPengajaranIds = $pengajaranList->where('kelas_id', $selectedKelasId)->pluck('id');
        }

        $today = today()->toDateString();

        // 1. Ambil Jadwal Rutin Mengajar Mingguan (Pola Jadwal) yang sedang berlaku aktif
        $jadwalMingguan = PolaJadwal::with(['pengajaran.mataPelajaran', 'pengajaran.kelas', 'pengajaran.guru'])
            ->whereIn('pengajaran_id', $filteredPengajaranIds)
            ->whereDate('tanggal_mulai', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('tanggal_selesai')
                  ->orWhereDate('tanggal_selesai', '>=', $today);
            })
            ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        // Kelompokkan jadwal mingguan berdasarkan hari
        $jadwalPerHari = $jadwalMingguan->groupBy('hari');

        // 2. Ambil Agenda Jadwal Pertemuan Mengajar Mendatang (Hanya yang dikonfirmasi)
        $pertemuanMendatang = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.kelas'])
            ->whereIn('pengajaran_id', $filteredPengajaranIds)
            ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->take(10)
            ->get();

        // Daftar kelas yang diampu guru untuk dropdown filter pada TA aktif
        $kelasList = $pengajaranList->pluck('kelas')->unique('id')->filter();

        // Statistik mengajar: dibedakan antara total keseluruhan penugasan pada TA aktif dan sesi yang sedang ditampilkan
        $totalKelasDiajar = $pengajaranList->pluck('kelas_id')->unique()->count();
        $totalMapelDiajar = $pengajaranList->pluck('mata_pelajaran_id')->unique()->count();
        $totalSesiKeseluruhan = PolaJadwal::whereIn('pengajaran_id', $pengajaranIds)
            ->whereDate('tanggal_mulai', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('tanggal_selesai')
                  ->orWhereDate('tanggal_selesai', '>=', $today);
            })
            ->count();
        $totalSesiDitampilkan = $jadwalMingguan->count();

        $mapelCards = $this->guruMapelService->buildCards($guru->id, $tahunAjaranAktif);

        return view('guru.jadwal.index', compact(
            'guru',
            'tahunAjaranAktif',
            'mapelCards',
            'pengajaranList',
            'kelasList',
            'selectedKelasId',
            'jadwalMingguan',
            'jadwalPerHari',
            'pertemuanMendatang',
            'totalKelasDiajar',
            'totalMapelDiajar',
            'totalSesiKeseluruhan',
            'totalSesiDitampilkan'
        ));
    }
}
