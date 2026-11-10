<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    /**
     * Daftar jadwal pertemuan yang diajar oleh guru.
     */
    public function index(Request $request): View
    {
        $guru = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedPengajaranId = $request->get('pengajaran_id');
        $selectedTanggal = $request->get('tanggal');

        // Pengajaran guru di tahun ajaran aktif
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guru->id)
            ->when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
            ->get();

        $jadwalList = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->withCount('absensi')
            ->whereHas('pengajaran', function ($q) use ($guru, $selectedPengajaranId, $tahunAjaranAktif) {
                $q->where('guru_id', $guru->id);
                if ($selectedPengajaranId) {
                    $q->where('id', $selectedPengajaranId);
                }
                if ($tahunAjaranAktif) {
                    $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
                }
            })
            ->when($selectedTanggal, fn($q) => $q->whereDate('tanggal', $selectedTanggal))
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('guru.absensi.index', compact(
            'jadwalList',
            'pengajaranList',
            'selectedPengajaranId',
            'selectedTanggal',
            'tahunAjaranAktif'
        ));
    }

    /**
     * Form pengisian absensi siswa pada pertemuan tertentu.
     */
    public function isi(JadwalPertemuan $jadwal): View|RedirectResponse
    {
        $guru = Auth::user();

        // Validasi guru berhak atas jadwal ini
        if ($jadwal->pengajaran->guru_id !== $guru->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola absensi jadwal ini.');
        }

        $jadwal->load(['pengajaran.kelas', 'pengajaran.mataPelajaran']);

        // Ambil seluruh siswa di rombel kelas ini pada tahun ajaran jadwal
        $siswaList = User::siswa()
            ->whereHas('siswaKelas', function ($q) use ($jadwal) {
                $q->where('kelas_id', $jadwal->pengajaran->kelas_id)
                  ->where('tahun_ajaran_id', $jadwal->pengajaran->tahun_ajaran_id);
            })
            ->orderBy('name')
            ->get();

        // Ambil data absensi yang sudah tersimpan
        $existingAbsensi = Absensi::where('jadwal_pertemuan_id', $jadwal->id)
            ->get()
            ->keyBy('siswa_id');

        $isLocked = !$jadwal->isAbsensiTerbuka();

        return view('guru.absensi.isi', compact('jadwal', 'siswaList', 'existingAbsensi', 'isLocked'));
    }

    /**
     * Simpan absensi siswa (diproteksi oleh CheckAbsensiLock).
     */
    public function simpan(Request $request, JadwalPertemuan $jadwal): RedirectResponse
    {
        $guru = Auth::user();

        if ($jadwal->pengajaran->guru_id !== $guru->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola absensi jadwal ini.');
        }

        $request->validate([
            'absensi'               => ['required', 'array'],
            'absensi.*.status'      => ['required', 'in:hadir,izin,sakit,alpa'],
            'absensi.*.keterangan'  => ['nullable', 'string', 'max:255'],
        ], [
            'absensi.required'      => 'Data absensi siswa tidak boleh kosong.',
        ]);

        DB::transaction(function () use ($request, $jadwal) {
            foreach ($request->input('absensi') as $siswaId => $data) {
                Absensi::updateOrCreate(
                    [
                        'jadwal_pertemuan_id' => $jadwal->id,
                        'siswa_id'            => $siswaId,
                    ],
                    [
                        'status'     => $data['status'],
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
            }
        });

        return redirect()->route('guru.absensi.index', [
            'pengajaran_id' => $jadwal->pengajaran_id,
        ])->with('success', "Absensi Pertemuan ke-{$jadwal->pertemuan_ke} ({$jadwal->pengajaran->mataPelajaran->nama}) berhasil disimpan.");
    }
}
