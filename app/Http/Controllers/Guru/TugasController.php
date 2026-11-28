<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\NilaiTugasRequest;
use App\Http\Requests\Guru\TugasRequest;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\NilaiService;
use App\Services\TugasGradingService;
use App\Support\GuruMapelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TugasController extends Controller
{
    public function index(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $tugasList = Tugas::whereHas('pengajaran', function ($q) use ($guruId, $selectedPengajaranId) {
            $q->where('guru_id', $guruId);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
        ->withCount('pengumpulan')
        ->orderBy('created_at', 'desc')
        ->paginate(10)
        ->withQueryString();

        return view('guru.tugas.index', compact('tugasList', 'pengajaranList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, true);

        return view('guru.tugas.create', array_merge(compact('pengajaranList'), $context));
    }

    public function store(TugasRequest $request)
    {
        GuruMapelContext::resolveReturnMapelId($request);

        $fileSoalPath = null;
        $fileSoalOriginalName = null;
        if ($request->hasFile('file_soal')) {
            $uploadData = \App\Services\FileStorageService::storePrivate($request->file('file_soal'), 'tugas');
            $fileSoalPath = $uploadData['path'];
            $fileSoalOriginalName = $uploadData['original_name'];
        }

        $tugas = Tugas::create([
            'pengajaran_id'           => $request->pengajaran_id,
            'jadwal_pertemuan_id'     => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
            'judul'                   => $request->judul,
            'deskripsi'               => $request->deskripsi,
            'file_soal'               => $fileSoalPath,
            'file_soal_original_name' => $fileSoalOriginalName,
            'tipe_pengumpulan'        => $request->tipe_pengumpulan,
            'batas_pengumpulan'       => $request->batas_pengumpulan,
            'is_nilai_published'      => false,
        ]);

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.tugas.index',
            ['pengajaran_id' => $tugas->pengajaran_id],
            'Tugas baru berhasil dibuat.'
        );
    }

    public function edit(Request $request, Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, false);

        return view('guru.tugas.edit', array_merge(compact('tugas', 'pengajaranList'), $context));
    }

    public function update(TugasRequest $request, Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $newFilePath = null;
        $newOriginalName = null;
        if ($request->hasFile('file_soal')) {
            $uploadData = \App\Services\FileStorageService::storePrivate($request->file('file_soal'), 'tugas');
            $newFilePath = $uploadData['path'];
            $newOriginalName = $uploadData['original_name'];
        }

        $oldFilePath = null;

        try {
            DB::transaction(function () use ($request, $tugas, $newFilePath, $newOriginalName, &$oldFilePath) {
                $lockedTugas = Tugas::where('id', $tugas->id)->lockForUpdate()->first();
                if (!$lockedTugas) {
                    abort(404, 'Data tugas tidak ditemukan.');
                }

                if ($lockedTugas->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
                }

                $oldFilePath = $lockedTugas->file_soal;

                $data = [
                    'pengajaran_id'       => $request->pengajaran_id,
                    'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
                    'judul'               => $request->judul,
                    'deskripsi'           => $request->deskripsi,
                    'tipe_pengumpulan'    => $request->tipe_pengumpulan,
                    'batas_pengumpulan'   => $request->batas_pengumpulan,
                ];

                if ($newFilePath) {
                    $data['file_soal'] = $newFilePath;
                    $data['file_soal_original_name'] = $newOriginalName;
                }

                $lockedTugas->update($data);
            });
        } catch (\Throwable $e) {
            // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
            if ($newFilePath) {
                try {
                    if (Storage::disk('private')->exists($newFilePath)) {
                        $deleted = Storage::disk('private')->delete($newFilePath);
                        if (!$deleted) {
                            Log::error('Gagal membersihkan berkas soal baru setelah rollback database', [
                                'tugas_id' => $tugas->id,
                                'new_path' => $newFilePath,
                                'error'    => 'Storage delete returned false',
                            ]);
                        }
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas soal baru setelah rollback database', [
                        'tugas_id' => $tugas->id,
                        'new_path' => $newFilePath,
                        'error'    => $cleanupEx->getMessage(),
                    ]);
                }
            }

            Log::error('Pembaruan tugas gagal dalam transaksi database', [
                'tugas_id' => $tugas->id,
                'guru_id'  => auth()->id(),
                'new_path' => $newFilePath,
                'error'    => $e->getMessage(),
            ]);

            throw $e;
        }

        // Setelah transaksi DB berhasil di-commit: Hapus berkas lama secara aman
        if ($newFilePath && $oldFilePath && $oldFilePath !== $newFilePath) {
            try {
                $deleted = false;
                if (Storage::disk('private')->exists($oldFilePath)) {
                    $deleted = Storage::disk('private')->delete($oldFilePath);
                } elseif (Storage::disk('public')->exists($oldFilePath)) {
                    $deleted = Storage::disk('public')->delete($oldFilePath);
                }

                if (!$deleted && (Storage::disk('private')->exists($oldFilePath) || Storage::disk('public')->exists($oldFilePath))) {
                    Log::warning('Gagal menghapus berkas soal lama setelah pembaruan database berhasil', [
                        'tugas_id' => $tugas->id,
                        'old_path' => $oldFilePath,
                        'error'    => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteOldEx) {
                // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
                Log::warning('Gagal menghapus berkas soal lama setelah pembaruan database berhasil', [
                    'tugas_id' => $tugas->id,
                    'old_path' => $oldFilePath,
                    'error'    => $deleteOldEx->getMessage(),
                ]);
            }
        }

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.tugas.index',
            ['pengajaran_id' => $request->pengajaran_id],
            'Data tugas berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus tugas ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $pengajaranId = $tugas->pengajaran_id;
        $tugas->delete();

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.tugas.index',
            ['pengajaran_id' => $pengajaranId],
            'Tugas berhasil dihapus.'
        );
    }

    public function downloadSoal(Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk lembar soal ini.');
        }

        if (!$tugas->file_soal) {
            return back()->with('error', 'Berkas soal tidak ditemukan pada server.');
        }

        $downloadName = $tugas->file_soal_original_name ?: basename($tugas->file_soal);

        if (Storage::disk('private')->exists($tugas->file_soal)) {
            return Storage::disk('private')->download($tugas->file_soal, $downloadName);
        }

        if (Storage::disk('public')->exists($tugas->file_soal)) {
            return Storage::disk('public')->download($tugas->file_soal, $downloadName);
        }

        return back()->with('error', 'Berkas soal tidak ditemukan pada server.');
    }

    public function downloadJawaban(Tugas $tugas, PengumpulanTugas $pengumpulan)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id() || $pengumpulan->tugas_id !== $tugas->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk berkas jawaban ini.');
        }

        if (!$pengumpulan->file_jawaban) {
            return back()->with('error', 'Berkas jawaban tidak ditemukan pada server.');
        }

        $downloadName = $pengumpulan->file_jawaban_original_name ?: basename($pengumpulan->file_jawaban);

        if (Storage::disk('private')->exists($pengumpulan->file_jawaban)) {
            return Storage::disk('private')->download($pengumpulan->file_jawaban, $downloadName);
        }

        if (Storage::disk('public')->exists($pengumpulan->file_jawaban)) {
            return Storage::disk('public')->download($pengumpulan->file_jawaban, $downloadName);
        }

        return back()->with('error', 'Berkas jawaban tidak ditemukan pada server.');
    }

    public function penilaian(Tugas $tugas, NilaiService $nilaiService)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $kelas = $tugas->pengajaran->kelas;
        $siswaList = $kelas->siswa()->orderBy('name')->get();

        $pengumpulanList = $tugas->pengumpulan()
            ->with(['siswa', 'riwayatPenilaian.actor'])
            ->get()
            ->keyBy('siswa_id');

        $canPublish = $nilaiService->canPublishNilaiTugas($tugas);

        return view('guru.tugas.penilaian', compact('tugas', 'siswaList', 'pengumpulanList', 'canPublish'));
    }

    public function simpanNilai(
        NilaiTugasRequest $request,
        Tugas $tugas,
        PengumpulanTugas $pengumpulan,
        TugasGradingService $gradingService
    ) {
        if (!$pengumpulan->relationLoaded('tugas') && $tugas) {
            $pengumpulan->setRelation('tugas', $tugas);
        }

        if (!$tugas->pengajaran || (int) $tugas->pengajaran->guru_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (auth()->check() && auth()->user()->cannot('grade', $pengumpulan)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if ((int) $pengumpulan->tugas_id !== (int) $tugas->id) {
            abort(403, 'Pengumpulan tidak sesuai dengan tugas.');
        }

        $result = $gradingService->gradeByGuru(
            pengumpulan: $pengumpulan,
            nilai: $request->nilai,
            catatan: $request->catatan_guru,
            idempotencyKey: $request->idempotency_key,
            expectedRevisiKe: (int) $request->expected_revisi_ke,
            guru: auth()->user()
        );

        $msg = (is_array($result) && !empty($result['is_replay']))
            ? 'Nilai tugas telah berhasil disimpan sebelumnya (replay idempotent).'
            : 'Nilai tugas untuk ' . $pengumpulan->siswa->name . ' berhasil disimpan.';

        $correlation = [
            'idempotency_key' => (string) $request->idempotency_key,
            'domain'          => 'tugas',
            'target_id'       => (string) $pengumpulan->id,
            'status'          => 'completed',
            'is_replay'       => !empty($result['is_replay']),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'success'         => true,
                'message'         => $msg,
                'data'            => $result,
                'correlation'     => $correlation,
                'idempotency_key' => (string) $request->idempotency_key,
                'domain'          => 'tugas',
                'target_id'       => (string) $pengumpulan->id,
                'status'          => 'completed',
            ]);
        }

        return back()
            ->with('success', $msg)
            ->with('idempotency_success', $correlation);
    }

    public function riwayatNilai(Tugas $tugas, PengumpulanTugas $pengumpulan)
    {
        $this->authorize('viewHistory', $pengumpulan);

        if ((int) $pengumpulan->tugas_id !== (int) $tugas->id) {
            abort(403, 'Pengumpulan tidak sesuai dengan tugas.');
        }

        $user = auth()->user();
        $query = $pengumpulan->riwayatPenilaian()->with('actor')->orderBy('revisi_ke', 'asc');

        // Kebijakan 3: Guru lama hanya boleh melihat baris riwayat yang dibuat oleh dirinya sendiri
        $pengajaran = $tugas->pengajaran;
        $isActive = $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;
        if ($user->isGuru() && !$isActive && !$user->isAdmin()) {
            $query->where('actor_id', $user->id);
        }

        $riwayat = $query->get();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'riwayat' => $riwayat,
            ]);
        }

        return view('components.riwayat-penilaian-table', [
            'riwayat' => $riwayat,
            'targetTitle' => 'Tugas: ' . $tugas->judul . ' - ' . ($pengumpulan->siswa ? $pengumpulan->siswa->name : ''),
        ]);
    }

    public function publish(Tugas $tugas, NilaiService $nilaiService)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        if (!$nilaiService->publishNilaiTugas($tugas)) {
            return back()->with('error', 'Gagal mempublikasikan nilai! Pastikan semua siswa yang mengumpulkan tugas sudah dinilai terlebih dahulu.');
        }

        return back()->with('success', 'Nilai tugas berhasil dipublikasikan. Siswa sekarang dapat melihat nilai masing-masing.');
    }

    public function unpublish(Tugas $tugas, NilaiService $nilaiService)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $nilaiService->unpublishNilaiTugas($tugas);

        return back()->with('success', 'Publikasi nilai tugas dibatalkan.');
    }
}
