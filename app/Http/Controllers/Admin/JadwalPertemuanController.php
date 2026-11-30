<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalPertemuanRequest;
use App\Http\Requests\Admin\PolaJadwalRequest;
use App\Models\Kelas;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\JadwalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JadwalPertemuanController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedGuruId = $request->get('guru_id');
        $selectedTanggal = $request->get('tanggal');
        $selectedStatus = $request->get('status');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();

        $jadwalList = JadwalPertemuan::with([
                'pengajaran.kelas',
                'pengajaran.mataPelajaran',
                'pengajaran.guru',
                'pengajaran.tahunAjaran',
                'polaJadwal',
            ])
            ->withCount('absensi')
            ->when($selectedTahunId, function ($q) use ($selectedTahunId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('tahun_ajaran_id', $selectedTahunId));
            })
            ->when($selectedKelasId, function ($q) use ($selectedKelasId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('kelas_id', $selectedKelasId));
            })
            ->when($selectedGuruId, function ($q) use ($selectedGuruId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('guru_id', $selectedGuruId));
            })
            ->when($selectedTanggal, fn($q) => $q->where('tanggal', $selectedTanggal))
            ->when($selectedStatus && in_array($selectedStatus, ['draft', 'dikonfirmasi', 'dibatalkan']), function ($q) use ($selectedStatus) {
                $q->where('status_konfirmasi', $selectedStatus);
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jadwal-pertemuan.index', compact(
            'jadwalList',
            'tahunAjaranList',
            'kelasList',
            'guruList',
            'selectedTahunId',
            'selectedKelasId',
            'selectedGuruId',
            'selectedTanggal',
            'selectedStatus'
        ));
    }

    public function create(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->get();

        return view('admin.jadwal-pertemuan.create', compact('pengajaranList', 'selectedTahunId'));
    }

    public function store(JadwalPertemuanRequest $request, JadwalService $jadwalService): RedirectResponse
    {
        // Pertemuan manual Admin langsung berstatus dikonfirmasi (Rule B.2)
        $data = $request->validated();
        $data['status_konfirmasi'] = JadwalPertemuan::STATUS_DIKONFIRMASI;
        $data['is_generated'] = false;
        $data['pola_jadwal_id'] = null;

        $jadwal = DB::transaction(function () use ($data, $jadwalService) {
            $pengajaran = Pengajaran::findOrFail($data['pengajaran_id']);

            // Kunci seluruh data induk pengajaran terkait (guru atau kelas yang sama) secara terurut untuk mencegah race condition
            $relatedPengajaranIds = Pengajaran::where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)
                ->where(function ($q) use ($pengajaran) {
                    $q->where('guru_id', $pengajaran->guru_id)
                      ->orWhere('kelas_id', $pengajaran->kelas_id);
                })
                ->orderBy('id')
                ->pluck('id')
                ->all();
            Pengajaran::whereIn('id', $relatedPengajaranIds)->lockForUpdate()->get();

            // Verifikasi bentrok jadwal di dalam transaksi setelah lock diperoleh
            $conflict = $jadwalService->validateConflict(
                $data['pengajaran_id'],
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            if ($conflict) {
                return $conflict;
            }

            return JadwalPertemuan::create($data);
        });

        if (is_string($jadwal)) {
            return back()->withInput()->withErrors(['jam_mulai' => $jadwal]);
        }

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $jadwal->pengajaran->tahun_ajaran_id,
            'kelas_id'        => $jadwal->pengajaran->kelas_id,
        ])->with('success', "Jadwal Pertemuan ke-{$jadwal->pertemuan_ke} berhasil dibuat dan dikonfirmasi.");
    }

    public function edit(JadwalPertemuan $jadwal): View
    {
        $jadwal->load(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru']);
        $hasAbsensi = $jadwal->absensi()->exists();

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->where('tahun_ajaran_id', $jadwal->pengajaran->tahun_ajaran_id)
            ->get();

        return view('admin.jadwal-pertemuan.edit', compact('jadwal', 'pengajaranList', 'hasAbsensi'));
    }

    public function update(JadwalPertemuanRequest $request, JadwalPertemuan $jadwal, JadwalService $jadwalService): RedirectResponse
    {
        $pengajaran = null;

        $result = DB::transaction(function () use ($request, $jadwal, $jadwalService, &$pengajaran) {
            $currentPengajaran = Pengajaran::findOrFail($jadwal->pengajaran_id);
            $targetPengajaranId = (int) $request->input('pengajaran_id', $currentPengajaran->id);
            $targetPengajaran = Pengajaran::findOrFail($targetPengajaranId);
            $pengajaran = $targetPengajaran;

            // Kumpulkan seluruh guru, kelas, dan tahun ajaran dari pengajaran asal MAUPUN tujuan
            $guruIds = array_unique([$currentPengajaran->guru_id, $targetPengajaran->guru_id]);
            $kelasIds = array_unique([$currentPengajaran->kelas_id, $targetPengajaran->kelas_id]);
            $taIds = array_unique([$currentPengajaran->tahun_ajaran_id, $targetPengajaran->tahun_ajaran_id]);

            // 1. Kunci seluruh pengajaran terkait (Level 1) secara terurut id ASC untuk kedua cluster (asal dan tujuan)
            $relatedPengajaranIds = Pengajaran::whereIn('tahun_ajaran_id', $taIds)
                ->where(function ($q) use ($guruIds, $kelasIds) {
                    $q->whereIn('guru_id', $guruIds)
                      ->orWhereIn('kelas_id', $kelasIds);
                })
                ->orderBy('id')
                ->pluck('id')
                ->all();
            Pengajaran::whereIn('id', $relatedPengajaranIds)->orderBy('id')->lockForUpdate()->get();

            // 2. Kunci record jadwal_pertemuan (Level 3) setelah lock pengajaran diperoleh
            $lockedJadwal = JadwalPertemuan::where('id', $jadwal->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 3. Verifikasi konsistensi parent setelah lock jadwal diperoleh
            if (!in_array((int) $lockedJadwal->pengajaran_id, $relatedPengajaranIds, true)) {
                return 'parent_mismatch';
            }

            if ($lockedJadwal->absensi()->exists()) {
                // Sesuai aturan integritas akademik, identitas pertemuan yang sudah berabsensi terkunci:
                // Dilarang mengubah: pengajaran_id, pertemuan_ke, tanggal, jam_mulai, jam_selesai.
                $oldPengajaranId = (int) $lockedJadwal->pengajaran_id;
                $oldPertemuanKe  = (int) $lockedJadwal->pertemuan_ke;
                $oldTanggal      = $lockedJadwal->tanggal->format('Y-m-d');
                $oldJamMulai     = substr($lockedJadwal->jam_mulai, 0, 5);
                $oldJamSelesai   = substr($lockedJadwal->jam_selesai, 0, 5);

                $newPengajaranId = (int) $request->input('pengajaran_id');
                $newPertemuanKe  = (int) $request->input('pertemuan_ke');
                $newTanggal      = Carbon::parse($request->input('tanggal'))->format('Y-m-d');
                $newJamMulai     = substr($request->input('jam_mulai'), 0, 5);
                $newJamSelesai   = substr($request->input('jam_selesai'), 0, 5);

                if (
                    $oldPengajaranId !== $newPengajaranId ||
                    $oldPertemuanKe  !== $newPertemuanKe ||
                    $oldTanggal      !== $newTanggal ||
                    $oldJamMulai     !== $newJamMulai ||
                    $oldJamSelesai   !== $newJamSelesai
                ) {
                    return 'has_absensi_identity_changed';
                }

                // Hanya izinkan memperbarui topik
                $lockedJadwal->update([
                    'topik' => $request->input('topik'),
                ]);
            } else {
                // Verifikasi bentrok di dalam transaksi setelah lock diperoleh menggunakan data kondisi terkini
                $conflict = $jadwalService->validateConflict(
                    $targetPengajaranId,
                    $request->input('tanggal'),
                    $request->input('jam_mulai'),
                    $request->input('jam_selesai'),
                    $lockedJadwal->id
                );

                if ($conflict) {
                    return $conflict;
                }

                $lockedJadwal->update($request->validated());
            }

            return 'success';
        });

        if ($result === 'parent_mismatch') {
            return back()->with('error', 'Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.');
        }

        if ($result === 'has_absensi_identity_changed') {
            return back()->with('error', 'Identitas pertemuan (pengajaran, pertemuan ke, tanggal, dan jam) tidak dapat diubah karena sudah memiliki data absensi siswa.');
        }

        if ($result !== 'success') {
            return back()->withInput()->withErrors(['jam_mulai' => $result]);
        }

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $pengajaran?->tahun_ajaran_id,
            'kelas_id'        => $pengajaran?->kelas_id,
        ])->with('success', 'Jadwal pertemuan berhasil diperbarui.');
    }

    public function destroy(JadwalPertemuan $jadwal): RedirectResponse
    {
        $pengajaran = null;

        $result = DB::transaction(function () use ($jadwal, &$pengajaran) {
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

            // 2. Kunci record jadwal_pertemuan (Level 3) setelah lock pengajaran diperoleh
            $lockedJadwal = JadwalPertemuan::where('id', $jadwal->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedJadwal) {
                return 'not_found';
            }

            // 3. Verifikasi konsistensi parent setelah lock jadwal diperoleh
            if (!in_array((int) $lockedJadwal->pengajaran_id, $relatedPengajaranIds, true)) {
                return 'parent_mismatch';
            }

            // Periksa keberadaan absensi & konten di dalam transaksi setelah lock diperoleh
            if ($lockedJadwal->absensi()->exists()) {
                return 'has_absensi';
            }

            $contentCount = $lockedJadwal->countBoundContent();
            if ($contentCount > 0) {
                return 'has_content:' . $contentCount;
            }

            $pengajaran = $currentPengajaran;
            $lockedJadwal->delete();

            return 'deleted';
        });

        if ($result === 'parent_mismatch') {
            return back()->with('error', 'Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.');
        }

        if ($result === 'has_absensi') {
            return back()->with('error', 'Jadwal pertemuan tidak dapat dihapus karena sudah memiliki data absensi siswa.');
        }

        if (str_starts_with((string) $result, 'has_content:')) {
            $count = (int) substr((string) $result, strlen('has_content:'));
            return back()->with('error', "Jadwal pertemuan tidak dapat dihapus karena masih memiliki {$count} konten (materi/video/tugas/kuis). Gunakan tombol Batalkan untuk membatalkan pertemuan dan memindahkan konten ke Materi & Tugas Umum.");
        }

        if ($result === 'not_found') {
            return redirect()->route('admin.jadwal.index')->with('error', 'Jadwal pertemuan tidak ditemukan.');
        }

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $pengajaran?->tahun_ajaran_id,
            'kelas_id'        => $pengajaran?->kelas_id,
        ])->with('success', 'Jadwal pertemuan berhasil dihapus.');
    }

    /**
     * Konfirmasi satu jadwal pertemuan (Draft -> Dikonfirmasi)
     */
    public function konfirmasi(JadwalPertemuan $jadwal, JadwalService $jadwalService): RedirectResponse
    {
        $result = DB::transaction(function () use ($jadwal, $jadwalService) {
            $pengajaran = Pengajaran::findOrFail($jadwal->pengajaran_id);

            // 1. Kunci seluruh data induk pengajaran terkait secara terurut (Level 1)
            $relatedPengajaranIds = Pengajaran::where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)
                ->where(function ($q) use ($pengajaran) {
                    $q->where('guru_id', $pengajaran->guru_id)
                      ->orWhere('kelas_id', $pengajaran->kelas_id);
                })
                ->orderBy('id')
                ->pluck('id')
                ->all();
            Pengajaran::whereIn('id', $relatedPengajaranIds)->orderBy('id')->lockForUpdate()->get();

            // 2. Kunci record jadwal_pertemuan (Level 3) setelah lock pengajaran diperoleh
            $lockedJadwal = JadwalPertemuan::where('id', $jadwal->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 3. Verifikasi konsistensi parent setelah lock jadwal diperoleh
            if (!in_array((int) $lockedJadwal->pengajaran_id, $relatedPengajaranIds, true)) {
                return 'parent_mismatch';
            }

            if ($lockedJadwal->isDikonfirmasi()) {
                return 'already_confirmed';
            }

            if ($lockedJadwal->isDibatalkan()) {
                return 'is_cancelled';
            }

            // Validasi bentrok jadwal setelah lock diperoleh menggunakan pengajaran_id aktual
            $conflict = $jadwalService->validateConflict(
                $lockedJadwal->pengajaran_id,
                $lockedJadwal->tanggal->format('Y-m-d'),
                $lockedJadwal->jam_mulai,
                $lockedJadwal->jam_selesai,
                $lockedJadwal->id
            );

            if ($conflict) {
                return $conflict;
            }

            $lockedJadwal->update([
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]);

            return 'success';
        });

        if ($result === 'parent_mismatch') {
            return back()->with('error', 'Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.');
        }

        if ($result === 'already_confirmed') {
            return back()->with('info', "Pertemuan ke-{$jadwal->pertemuan_ke} sudah dikonfirmasi.");
        }

        if ($result === 'is_cancelled') {
            return back()->with('error', "Pertemuan ke-{$jadwal->pertemuan_ke} telah dibatalkan dan tidak dapat dikonfirmasi.");
        }

        if ($result !== 'success') {
            return back()->with('error', "Konfirmasi gagal: {$result}");
        }

        return back()->with('success', "Pertemuan ke-{$jadwal->pertemuan_ke} berhasil dikonfirmasi.");
    }

    /**
     * Konfirmasi massal pertemuan (Bulk Confirmation)
     */
    public function bulkKonfirmasi(Request $request, JadwalService $jadwalService): RedirectResponse
    {
        $request->validate([
            'jadwal_ids'   => ['required', 'array', 'min:1'],
            'jadwal_ids.*' => ['required', 'integer', 'exists:jadwal_pertemuan,id'],
        ], [
            'jadwal_ids.required' => 'Pilih minimal satu jadwal pertemuan untuk dikonfirmasi.',
            'jadwal_ids.min'      => 'Pilih minimal satu jadwal pertemuan untuk dikonfirmasi.',
        ]);

        $maxAttempts = 3;
        $attempt = 0;
        $result = null;

        while ($attempt < $maxAttempts) {
            $attempt++;

            $result = DB::transaction(function () use ($request, $jadwalService) {
                // 1. Ambil snapshot awal pengajaran_id target tanpa lock
                $initialJadwals = JadwalPertemuan::whereIn('id', $request->jadwal_ids)->get(['id', 'pengajaran_id']);
                $initialPengajaranIds = $initialJadwals->pluck('pengajaran_id')->unique()->all();

                $pengajarans = Pengajaran::whereIn('id', $initialPengajaranIds)->get();
                $guruIds = $pengajarans->pluck('guru_id')->unique()->all();
                $kelasIds = $pengajarans->pluck('kelas_id')->unique()->all();
                $taIds = $pengajarans->pluck('tahun_ajaran_id')->unique()->all();

                // 2. Kunci seluruh pengajaran terkait terlebih dahulu (Level 1) secara terurut id ASC
                $relatedPengajaranIds = Pengajaran::whereIn('tahun_ajaran_id', $taIds)
                    ->where(function ($q) use ($guruIds, $kelasIds) {
                        $q->whereIn('guru_id', $guruIds)
                          ->orWhereIn('kelas_id', $kelasIds);
                    })
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();
                Pengajaran::whereIn('id', $relatedPengajaranIds)->orderBy('id')->lockForUpdate()->get();

                // 3. Kunci seluruh jadwal_pertemuan yang dipilih (Level 3) secara terurut berdasarkan id ASC
                $jadwals = JadwalPertemuan::with('pengajaran')
                    ->whereIn('id', $request->jadwal_ids)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // 4. Verifikasi apakah ada jadwal yang pengajarannya berubah secara concurrent ke luar kelompok yang terkunci
                $actualPengajaranIds = $jadwals->pluck('pengajaran_id')->unique()->all();
                $unlockedIds = array_diff($actualPengajaranIds, $relatedPengajaranIds);
                if (!empty($unlockedIds)) {
                    // Induk berubah secara konkuren; batalkan transaksi ini dan ulangi dengan snapshot baru
                    return 'retry_needed';
                }

                // 5. Verifikasi seluruh jadwal sebelum ada yang diubah (Atomicity)
                foreach ($jadwals as $j) {
                    if ($j->isDibatalkan()) {
                        return "Pertemuan Ke-{$j->pertemuan_ke} pada tanggal {$j->tanggal->format('d/m/Y')} telah dibatalkan dan tidak dapat dikonfirmasi.";
                    }

                    $conflict = $jadwalService->validateConflict(
                        $j->pengajaran_id,
                        $j->tanggal->format('Y-m-d'),
                        $j->jam_mulai,
                        $j->jam_selesai,
                        $j->id
                    );

                    if ($conflict) {
                        return "Konfirmasi massal dibatalkan karena bentrok pada Pertemuan Ke-{$j->pertemuan_ke}: {$conflict}";
                    }
                }

                // 6. Jika seluruhnya valid tanpa bentrok, lakukan konfirmasi
                $confirmedCount = 0;
                foreach ($jadwals as $j) {
                    if (!$j->isDikonfirmasi()) {
                        $j->update([
                            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
                        ]);
                        $confirmedCount++;
                    }
                }

                return $confirmedCount;
            });

            if ($result !== 'retry_needed') {
                break;
            }
        }

        if ($result === 'retry_needed') {
            return back()->with('error', 'Terjadi perubahan pengajaran pada jadwal yang dipilih secara bersamaan. Silakan ulangi operasi.');
        }

        if (is_string($result)) {
            return back()->with('error', $result);
        }

        return back()->with('success', "Sebanyak {$result} jadwal pertemuan berhasil dikonfirmasi.");
    }

    /**
     * Membatalkan pertemuan (Hanya jika belum memiliki absensi)
     */
    public function batalkan(JadwalPertemuan $jadwal): RedirectResponse
    {
        $result = DB::transaction(function () use ($jadwal) {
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

            // 2. Kunci record jadwal_pertemuan (Level 3) setelah lock pengajaran diperoleh
            $lockedJadwal = JadwalPertemuan::where('id', $jadwal->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 3. Verifikasi konsistensi parent setelah lock jadwal diperoleh
            if (!in_array((int) $lockedJadwal->pengajaran_id, $relatedPengajaranIds, true)) {
                return 'parent_mismatch';
            }

            if ($lockedJadwal->absensi()->exists()) {
                return 'has_absensi';
            }

            $movedCount = $lockedJadwal->detachBoundContent();

            $lockedJadwal->update([
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIBATALKAN,
            ]);

            return 'success:' . $movedCount;
        });

        if ($result === 'parent_mismatch') {
            return back()->with('error', 'Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.');
        }

        if ($result === 'has_absensi') {
            return back()->with('error', 'Jadwal pertemuan yang sudah memiliki data absensi siswa tidak dapat dibatalkan.');
        }

        $movedCount = str_starts_with((string) $result, 'success:')
            ? (int) substr((string) $result, strlen('success:'))
            : 0;

        $pesan = "Jadwal Pertemuan ke-{$jadwal->pertemuan_ke} berhasil dibatalkan.";
        if ($movedCount > 0) {
            $pesan .= " {$movedCount} konten dipindahkan ke Materi & Tugas Umum.";
        }

        return back()->with('success', $pesan);
    }

    // ==========================================
    // POLA JADWAL & GENERATE OTOMATIS
    // ==========================================

    public function polaIndex(Request $request, JadwalService $jadwalService): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();

        $polaList = PolaJadwal::with(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru', 'pengajaran.tahunAjaran'])
            ->withCount('jadwalPertemuan')
            ->when($selectedTahunId, function ($q) use ($selectedTahunId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('tahun_ajaran_id', $selectedTahunId));
            })
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        $expectedCounts = $polaList->getCollection()
            ->mapWithKeys(fn(PolaJadwal $p) => [$p->id => $jadwalService->countExpectedDates($p)])
            ->all();

        return view('admin.jadwal-pertemuan.pola-index', compact('polaList', 'tahunAjaranList', 'selectedTahunId', 'expectedCounts'));
    }

    public function polaCreate(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->get();

        return view('admin.jadwal-pertemuan.pola-create', compact('pengajaranList', 'tahunAjaranAktif', 'selectedTahunId'));
    }

    public function polaStore(PolaJadwalRequest $request, JadwalService $jadwalService): RedirectResponse
    {
        $pola = PolaJadwal::create($request->validated());

        $pesan = 'Pola jadwal mingguan berhasil disimpan.';

        if ($request->boolean('auto_generate')) {
            $langsungKonfirmasi = $request->boolean('langsung_konfirmasi');
            $stats = $jadwalService->generateFromPolaWithStats($pola, $langsungKonfirmasi);
            $statusLabel = $langsungKonfirmasi ? 'Dikonfirmasi' : 'Draft';
            $pesan .= " Sebanyak {$stats['created']} pertemuan otomatis (status: {$statusLabel}) berhasil digenerate.";
            if ($stats['skipped_conflict'] > 0) {
                $pesan .= " {$stats['skipped_conflict']} tanggal dilewati karena bentrok jadwal.";
            }
        }

        return redirect()->route('admin.jadwal.pola.index', [
            'tahun_ajaran_id' => $pola->pengajaran->tahun_ajaran_id,
        ])->with('success', $pesan);
    }

    public function polaEdit(PolaJadwal $pola): View
    {
        $pola->load('pengajaran.tahunAjaran');
        $tahunAjaranId = $pola->pengajaran?->tahun_ajaran_id;

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->get();

        return view('admin.jadwal-pertemuan.pola-edit', compact('pola', 'pengajaranList'));
    }

    public function polaUpdate(PolaJadwalRequest $request, PolaJadwal $pola): RedirectResponse
    {
        $pola->update($request->validated());

        return redirect()->route('admin.jadwal.pola.index', [
            'tahun_ajaran_id' => $pola->pengajaran?->tahun_ajaran_id,
        ])->with('success', 'Pola jadwal berhasil diperbarui. Klik Sinkronkan pada baris pola untuk menyesuaikan pertemuan mendatang yang masih kosong.');
    }

    public function polaGenerate(Request $request, PolaJadwal $pola, JadwalService $jadwalService): RedirectResponse
    {
        $langsungKonfirmasi = $request->boolean('langsung_konfirmasi', true);
        $stats = $jadwalService->generateFromPolaWithStats($pola, $langsungKonfirmasi);
        $statusLabel = $langsungKonfirmasi ? 'Dikonfirmasi' : 'Draft';

        $pesan = "Generate berhasil: {$stats['created']} jadwal pertemuan baru ({$statusLabel}) ditambahkan.";
        if ($stats['skipped_conflict'] > 0) {
            $pesan .= " {$stats['skipped_conflict']} tanggal dilewati karena bentrok jadwal.";
        }

        return back()->with('success', $pesan);
    }

    public function polaSync(Request $request, PolaJadwal $pola, JadwalService $jadwalService): RedirectResponse
    {
        $langsungKonfirmasi = $request->boolean('langsung_konfirmasi', true);
        $stats = $jadwalService->syncFromPola($pola, $langsungKonfirmasi);

        $pesan = "Sinkronisasi selesai: {$stats['created']} dibuat, {$stats['updated']} diubah, {$stats['skipped_conflict']} dilewati karena bentrok, {$stats['preserved']} dipertahankan.";

        return back()->with('success', $pesan);
    }

    public function polaDestroy(PolaJadwal $pola): RedirectResponse
    {
        $tahunId = $pola->pengajaran?->tahun_ajaran_id;
        $pola->delete();

        return redirect()->route('admin.jadwal.pola.index', ['tahun_ajaran_id' => $tahunId])
            ->with('success', 'Pola jadwal berhasil dihapus. Jadwal pertemuan yang sudah ada tetap dipertahankan.');
    }
}
