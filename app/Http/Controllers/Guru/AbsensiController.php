<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\LaporanService;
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
    public function index(Request $request, LaporanService $laporanService): View
    {
        if ($request->query('tampilan') === 'rekap') {
            return view('guru.absensi.index', array_merge(
                [
                    'tampilan'          => 'rekap',
                    'tahunAjaranAktif'  => TahunAjaran::where('is_aktif', true)->first(),
                ],
                $this->dataRekap($request, $laporanService)
            ));
        }

        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $guru = Auth::user();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedPengajaranId = $request->get('pengajaran_id');
        $selectedTanggal = $request->get('tanggal');

        // Pengajaran guru di tahun ajaran aktif
        if (!$tahunAjaranAktif) {
            $pengajaranList = collect();
            $jadwalList = JadwalPertemuan::whereRaw('1 = 0')->paginate(15)->withQueryString();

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
            ->when($selectedTanggal, fn($q) => $q->where('tanggal', $selectedTanggal))
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'desc')
            ->orderBy('id', 'desc')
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
     * Data rekapitulasi absensi siswa untuk guru (Read-Only), ditampilkan pada tab "Rekap Kehadiran".
     */
    private function dataRekap(Request $request, LaporanService $laporanService): array
    {
        $request->validate([
            'tanggal_mulai'   => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_mulai.date_format'      => 'Format tanggal mulai harus YYYY-MM-DD.',
            'tanggal_selesai.date_format'    => 'Format tanggal selesai harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);

        $guru = Auth::user();

        // 1. Ambil seluruh tahun ajaran di mana guru ini memiliki penugasan mengajar
        $tahunAjaranList = TahunAjaran::whereHas('pengajaran', fn($q) => $q->where('guru_id', $guru->id))
            ->orderByDesc('id')
            ->get();

        // Jika guru belum pernah memiliki riwayat pengajaran sama sekali, tampilkan empty state
        if ($tahunAjaranList->isEmpty()) {
            return [
                'hasTeachingHistory' => false,
                'tahunAjaranList'    => collect(),
                'selectedTahunId'    => null,
                'kelasList'          => collect(),
                'selectedKelasId'    => null,
                'mapelList'          => collect(),
                'selectedMapelId'    => null,
                'selectedPengajaran' => null,
                'tanggalMulai'       => null,
                'tanggalSelesai'     => null,
                'dataLaporan'        => ['total_pertemuan' => 0, 'rekap' => []],
                'summary'            => [
                    'total_siswa'         => 0,
                    'total_pertemuan'     => 0,
                    'rata_rata_kehadiran' => 0,
                ],
            ];
        }

        // 2. Tentukan Tahun Ajaran Default Cerdas:
        // - Tahun ajaran aktif jika guru mengajar di tahun tersebut
        // - Jika tidak, gunakan tahun ajaran terbaru tempat guru memiliki pengajaran
        $taAktif = TahunAjaran::where('is_aktif', true)->first();
        $guruHasTeachingInActive = $taAktif && Pengajaran::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $taAktif->id)
            ->exists();

        $defaultTahunId = $guruHasTeachingInActive
            ? $taAktif->id
            : $tahunAjaranList->first()->id;

        $selectedTahunId = $defaultTahunId;
        if ($request->filled('tahun_ajaran_id')) {
            $inputTahunId = (int) $request->get('tahun_ajaran_id');
            if (!$tahunAjaranList->contains('id', $inputTahunId)) {
                abort(403, 'Anda tidak memiliki hak akses atau riwayat pengajaran pada tahun ajaran yang dipilih.');
            }
            $selectedTahunId = $inputTahunId;
        }

        // 3. Ambil pengajaran guru pada tahun ajaran terpilih
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $selectedTahunId)
            ->get();

        // Ambil daftar kelas yang diajar guru pada tahun ajaran ini
        $kelasList = $pengajaranList->pluck('kelas')->unique('id')->sortBy(function ($k) {
            return $k->jenjang . ' ' . $k->tingkat . ' - ' . $k->nama;
        })->values();

        // 4. Seleksi Kelas Cerdas:
        // Jika hanya ada 1 kelas, otomatis dipilih. Jika ada beberapa, biarkan guru memilih.
        $selectedKelasId = null;
        if ($request->filled('kelas_id')) {
            $inputKelasId = (int) $request->get('kelas_id');
            if (!$kelasList->contains('id', $inputKelasId)) {
                abort(403, 'Anda tidak memiliki hak akses pengajaran pada kelas yang dipilih.');
            }
            $selectedKelasId = $inputKelasId;
        } elseif ($kelasList->count() === 1) {
            $selectedKelasId = $kelasList->first()->id;
        }

        // 5. Seleksi Mapel Cerdas:
        $mapelList = collect();
        if ($selectedKelasId) {
            $mapelList = $pengajaranList->where('kelas_id', $selectedKelasId)
                ->pluck('mataPelajaran')
                ->unique('id')
                ->sortBy('nama')
                ->values();
        }

        $selectedMapelId = null;
        if ($request->filled('mata_pelajaran_id')) {
            $inputMapelId = (int) $request->get('mata_pelajaran_id');
            if (!$mapelList->contains('id', $inputMapelId)) {
                abort(403, 'Anda tidak memiliki penugasan pengajaran pada mata pelajaran yang dipilih.');
            }
            $selectedMapelId = $inputMapelId;
        } elseif ($selectedKelasId && $mapelList->count() === 1) {
            $selectedMapelId = $mapelList->first()->id;
        }

        // 6. Validasi Kepemilikan Mutlak & Penentuan Pengajaran:
        $selectedPengajaranId = $request->filled('pengajaran_id') ? (int) $request->get('pengajaran_id') : null;
        $selectedPengajaran = null;

        if ($selectedPengajaranId) {
            $p = Pengajaran::find($selectedPengajaranId);
            // Proteksi IDOR: Jika pengajaran bukan milik guru ini -> HTTP 403 Forbidden!
            if (!$p || (int) $p->guru_id !== (int) $guru->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk melihat rekapitulasi pengajaran ini.');
            }
            if ((int) $p->tahun_ajaran_id !== (int) $selectedTahunId) {
                abort(403, 'Pengajaran tidak sesuai dengan tahun ajaran yang dipilih.');
            }
            $selectedPengajaran = $p;
            $selectedKelasId = (int) $p->kelas_id;
            $selectedMapelId = (int) $p->mata_pelajaran_id;
        } elseif ($selectedKelasId && $selectedMapelId) {
            $selectedPengajaran = $pengajaranList->where('kelas_id', $selectedKelasId)
                ->where('mata_pelajaran_id', $selectedMapelId)
                ->first();

            if (!$selectedPengajaran) {
                abort(403, 'Anda tidak memiliki penugasan pengajaran pada kelas dan mata pelajaran yang dipilih.');
            }
        }

        // 7. Ambil Data Rekapitulasi via LaporanService jika Pengajaran Sudah Terpilih
        $tanggalMulai = $request->get('tanggal_mulai');
        $tanggalSelesai = $request->get('tanggal_selesai');

        $dataLaporan = ['total_pertemuan' => 0, 'rekap' => []];
        $summary = [
            'total_siswa'         => 0,
            'total_pertemuan'     => 0,
            'rata_rata_kehadiran' => 0,
        ];

        if ($selectedPengajaran) {
            $dataLaporan = $laporanService->getRekapAbsensi(
                $selectedTahunId,
                $selectedPengajaran->kelas_id,
                $selectedPengajaran->mata_pelajaran_id,
                $tanggalMulai,
                $tanggalSelesai,
                $selectedPengajaran->id,
                $guru->id
            );

            $totalSiswa = count($dataLaporan['rekap']);
            $totalPersen = collect($dataLaporan['rekap'])->sum('persentase');
            $rataRata = $totalSiswa > 0 ? round($totalPersen / $totalSiswa, 1) : 0;

            $summary = [
                'total_siswa'         => $totalSiswa,
                'total_pertemuan'     => $dataLaporan['total_pertemuan'],
                'rata_rata_kehadiran' => $rataRata,
            ];
        }

        return [
            'hasTeachingHistory' => true,
            'tahunAjaranList'    => $tahunAjaranList,
            'selectedTahunId'    => $selectedTahunId,
            'kelasList'          => $kelasList,
            'selectedKelasId'    => $selectedKelasId,
            'mapelList'          => $mapelList,
            'selectedMapelId'    => $selectedMapelId,
            'selectedPengajaran' => $selectedPengajaran,
            'tanggalMulai'       => $tanggalMulai,
            'tanggalSelesai'     => $tanggalSelesai,
            'dataLaporan'        => $dataLaporan,
            'summary'            => $summary,
        ];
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
     * Simpan absensi siswa (diproteksi oleh CheckAbsensiLock dan pengecekan ganda controller).
     */
    public function simpan(Request $request, JadwalPertemuan $jadwal): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $guru = Auth::user();

        if ($jadwal->pengajaran->guru_id !== $guru->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola absensi jadwal ini.');
        }

        if (!$jadwal->isAbsensiTerbuka()) {
            $deadline = $jadwal->getBatasAbsensi();
            $toleransi = \App\Models\Pengaturan::getBatasEditAbsensiJam();
            $deadlineStr = $deadline->format('d/m/Y') . ' pukul ' . $deadline->format('H:i') . ' WIB';
            $pesan = "Batas waktu pengisian/pengubahan absensi untuk pertemuan ini telah berakhir pada {$deadlineStr} (toleransi {$toleransi} jam setelah jadwal selesai). Absensi telah terkunci.";

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $pesan], 403);
            }

            return back()->with('error', $pesan);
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
