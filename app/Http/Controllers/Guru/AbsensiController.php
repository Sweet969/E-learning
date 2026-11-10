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
        if (!$tahunAjaranAktif) {
            $pengajaranList = collect();
            $jadwalList = JadwalPertemuan::whereRaw('1 = 0')->paginate(15);

            return view('guru.absensi.index', compact(
                'jadwalList',
                'pengajaranList',
                'selectedPengajaranId',
                'selectedTanggal',
                'tahunAjaranAktif'
            ));
        }

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->get();

        $jadwalList = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->withCount('absensi')
            ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->whereHas('pengajaran', function ($q) use ($guru, $selectedPengajaranId, $tahunAjaranAktif) {
                $q->where('guru_id', $guru->id)
                  ->where('tahun_ajaran_id', $tahunAjaranAktif->id);
                if ($selectedPengajaranId) {
                    $q->where('id', $selectedPengajaranId);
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

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaranAktif || $jadwal->pengajaran->tahun_ajaran_id !== $tahunAjaranAktif->id) {
            abort(403, 'Jadwal pertemuan ini bukan bagian dari tahun ajaran aktif.');
        }

        if (!$jadwal->isDikonfirmasi()) {
            abort(403, 'Jadwal pertemuan ini belum dikonfirmasi oleh Administrator.');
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

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaranAktif || $jadwal->pengajaran->tahun_ajaran_id !== $tahunAjaranAktif->id) {
            abort(403, 'Jadwal pertemuan ini bukan bagian dari tahun ajaran aktif.');
        }

        if (!$jadwal->isDikonfirmasi()) {
            abort(403, 'Jadwal pertemuan ini belum dikonfirmasi oleh Administrator.');
        }

        $request->validate([
            'absensi'               => ['required', 'array', 'min:1'],
            'absensi.*.status'      => ['required', 'in:hadir,izin,sakit,alpa'],
            'absensi.*.keterangan'  => ['nullable', 'string', 'max:255'],
        ], [
            'absensi.required'      => 'Data absensi siswa tidak boleh kosong.',
            'absensi.min'           => 'Data absensi siswa tidak boleh kosong.',
        ]);

        $inputAbsensi = $request->input('absensi');

        // Ambil seluruh ID siswa yang sah terdaftar di rombel kelas dan tahun ajaran jadwal ini
        $validSiswaIds = User::siswa()
            ->whereHas('siswaKelas', function ($q) use ($jadwal) {
                $q->where('kelas_id', $jadwal->pengajaran->kelas_id)
                  ->where('tahun_ajaran_id', $jadwal->pengajaran->tahun_ajaran_id);
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        $submittedStudentIds = array_map('intval', array_keys($inputAbsensi));
        $invalidIds = array_diff($submittedStudentIds, $validSiswaIds);

        if (!empty($invalidIds)) {
            abort(403, 'Terdapat siswa yang tidak terdaftar pada kelas dan tahun ajaran pengajaran ini.');
        }

        $result = DB::transaction(function () use ($inputAbsensi, $validSiswaIds, $jadwal) {
            $currentPengajaran = Pengajaran::findOrFail($jadwal->pengajaran_id);

            // 1. Kunci seluruh kelompok pengajaran terkait (Level 1) secara terurut id ASC
            $relatedPengajaranIds = Pengajaran::where('tahun_ajaran_id', $currentPengajaran->tahun_ajaran_id)
                ->where(function ($q) use ($currentPengajaran) {
                    $q->where('guru_id', $currentPengajaran->guru_id)
                      ->orWhere('kelas_id', $currentPengajaran->kelas_id);
                })
                ->orderBy('id')
                ->pluck('id')
                ->all();
            Pengajaran::whereIn('id', $relatedPengajaranIds)->orderBy('id')->lockForUpdate()->get();

            // 2. Kunci record jadwal_pertemuan yang sama dengan lockForUpdate() (Level 3)
            $lockedJadwal = JadwalPertemuan::where('id', $jadwal->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 3. Verifikasi konsistensi parent setelah lock jadwal diperoleh
            if (!in_array((int) $lockedJadwal->pengajaran_id, $relatedPengajaranIds, true) || (int) $lockedJadwal->pengajaran_id !== (int) $jadwal->pengajaran_id) {
                return 'parent_mismatch';
            }

            if (!$lockedJadwal->isDikonfirmasi()) {
                abort(403, 'Jadwal pertemuan ini belum dikonfirmasi oleh Administrator.');
            }

            foreach ($inputAbsensi as $siswaId => $data) {
                $siswaId = (int) $siswaId;
                if (!in_array($siswaId, $validSiswaIds, true)) {
                    continue;
                }

                Absensi::updateOrCreate(
                    [
                        'jadwal_pertemuan_id' => $lockedJadwal->id,
                        'siswa_id'            => $siswaId,
                    ],
                    [
                        'status'     => $data['status'],
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
            }

            return 'success';
        });

        if ($result === 'parent_mismatch') {
            return redirect()->route('guru.absensi.index')->with('error', 'Jadwal pertemuan telah dipindahkan ke pengajaran lain secara bersamaan. Silakan muat ulang halaman.');
        }

        return redirect()->route('guru.absensi.index', [
            'pengajaran_id' => $jadwal->pengajaran_id,
        ])->with('success', "Absensi Pertemuan ke-{$jadwal->pertemuan_ke} ({$jadwal->pengajaran->mataPelajaran->nama}) berhasil disimpan.");
    }
}
