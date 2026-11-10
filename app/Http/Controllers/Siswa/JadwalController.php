<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Menampilkan Jadwal Pelajaran untuk Siswa.
     * Siswa hanya dapat melihat jadwal kelas aktif miliknya pada tahun ajaran aktif.
     */
    public function index(Request $request): View
    {
        $siswa = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();

        // Jika tidak ada tahun ajaran aktif: jangan tampilkan jadwal dari kelas TA lama,
        // seluruh data dikosongkan agar view menampilkan kondisi kosong yang aman & informatif.
        if (!$tahunAjaranAktif) {
            return view('siswa.jadwal.index', [
                'siswa'              => $siswa,
                'kelas'              => null,
                'tahunAjaranAktif'   => null,
                'jadwalMingguan'     => collect(),
                'jadwalPerHari'      => collect(),
                'pertemuanMendatang' => collect(),
                'totalMapel'         => 0,
            ]);
        }

        // Otorisasi ketat: Kelas aktif selalu diambil dari relasi siswa pada tahun ajaran aktif,
        // mengabaikan parameter request atau manipulasi URL apapun untuk mencegah IDOR.
        $kelas = $siswa->kelasAktif;

        $jadwalMingguan = collect();
        $jadwalPerHari = collect();
        $pertemuanMendatang = collect();
        $totalMapel = 0;

        if ($kelas) {
            $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru', 'kelas'])
                ->where('kelas_id', $kelas->id)
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->get();

            $pengajaranIds = $pengajaranList->pluck('id');
            $totalMapel = $pengajaranList->pluck('mata_pelajaran_id')->unique()->count();

            $today = today()->toDateString();

            // 1. Ambil Jadwal Rutin Mingguan (Pola Jadwal) yang sedang berlaku aktif
            $jadwalMingguan = PolaJadwal::with(['pengajaran.mataPelajaran', 'pengajaran.guru', 'pengajaran.kelas'])
                ->whereIn('pengajaran_id', $pengajaranIds)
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

            // 2. Ambil Agenda Jadwal Pertemuan Mendatang (Hanya yang dikonfirmasi)
            $pertemuanMendatang = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                ->whereIn('pengajaran_id', $pengajaranIds)
                ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->take(10)
                ->get();
        }

        return view('siswa.jadwal.index', compact(
            'siswa',
            'kelas',
            'tahunAjaranAktif',
            'jadwalMingguan',
            'jadwalPerHari',
            'pertemuanMendatang',
            'totalMapel'
        ));
    }
}
