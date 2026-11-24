<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\SubmitTugasRequest;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TugasController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.tugas.index', [
                'kelas' => null,
                'pengajaranList' => collect(),
                'tugasList' => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $tugasList = Tugas::whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
            $q->where('kelas_id', $kelas->id);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with([
            'pengajaran.mataPelajaran',
            'pengajaran.guru',
            'pengumpulan' => fn($q) => $q->where('siswa_id', $user->id),
        ])
        ->orderBy('batas_pengumpulan', 'asc')
        ->paginate(10)
        ->withQueryString();

        return view('siswa.tugas.index', compact('kelas', 'pengajaranList', 'tugasList', 'selectedPengajaranId'));
    }

    public function show(Tugas $tugas)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas tugas ini.');
        }

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $user->id)
            ->first();

        return view('siswa.tugas.show', compact('tugas', 'pengumpulan'));
    }

    public function submit(SubmitTugasRequest $request, Tugas $tugas)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas tugas ini.');
        }

        if ($tugas->isTerlambat()) {
            return back()->with('error', 'Batas waktu pengumpulan tugas telah berakhir.');
        }

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $user->id)
            ->first();

        // Jika sudah dinilai, tidak boleh mengumpulkan ulang
        if ($pengumpulan && $pengumpulan->sudahDinilai()) {
            return back()->with('error', 'Tugas Anda sudah dinilai oleh guru dan tidak dapat diubah.');
        }

        $newFilePath = null;
        $newOriginalName = null;
        if ($tugas->tipe_pengumpulan === 'file' && $request->hasFile('file_jawaban')) {
            $uploaded = FileStorageService::storePrivate($request->file('file_jawaban'), 'tugas/jawaban');
            $newFilePath = $uploaded['path'];
            $newOriginalName = $uploaded['original_name'] ?? $uploaded['original_filename'];
        }

        $oldFilePath = null;
        $pengumpulanId = $pengumpulan?->id;

        try {
            DB::transaction(function () use ($request, $tugas, $user, $newFilePath, $newOriginalName, &$oldFilePath, &$pengumpulanId) {
                // Kunci parent Tugas untuk validasi batas waktu dan status
                $lockedTugas = Tugas::where('id', $tugas->id)->lockForUpdate()->first();
                if (!$lockedTugas) {
                    abort(404, 'Data tugas tidak ditemukan.');
                }

                if ($lockedTugas->isTerlambat()) {
                    throw new \DomainException('Batas waktu pengumpulan tugas telah berakhir.');
                }

                // Kunci record pengumpulan siswa jika sudah ada
                $lockedPengumpulan = PengumpulanTugas::where('tugas_id', $lockedTugas->id)
                    ->where('siswa_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedPengumpulan && $lockedPengumpulan->sudahDinilai()) {
                    throw new \DomainException('Tugas Anda sudah dinilai oleh guru dan tidak dapat diubah.');
                }

                $oldFilePath = $lockedPengumpulan?->file_jawaban;

                $data = [
                    'submitted_at' => now(),
                ];

                if ($lockedTugas->tipe_pengumpulan === 'file') {
                    if ($newFilePath) {
                        $data['file_jawaban'] = $newFilePath;
                        $data['file_jawaban_original_name'] = $newOriginalName;
                    } elseif ($lockedPengumpulan) {
                        $data['file_jawaban'] = $lockedPengumpulan->file_jawaban;
                        $data['file_jawaban_original_name'] = $lockedPengumpulan->file_jawaban_original_name;
                    }
                } elseif ($lockedTugas->tipe_pengumpulan === 'teks') {
                    $data['teks_jawaban'] = $request->input('teks_jawaban');
                } elseif ($lockedTugas->tipe_pengumpulan === 'link_youtube') {
                    $data['link_youtube'] = $request->input('link_youtube');
                }

                if ($lockedPengumpulan) {
                    $lockedPengumpulan->update($data);
                    $pengumpulanId = $lockedPengumpulan->id;
                } else {
                    $data['tugas_id'] = $lockedTugas->id;
                    $data['siswa_id'] = $user->id;
                    $created = PengumpulanTugas::create($data);
                    $pengumpulanId = $created->id;
                }
            });
        } catch (\Throwable $e) {
            // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
            if ($newFilePath) {
                try {
                    if (Storage::disk('private')->exists($newFilePath)) {
                        $deleted = Storage::disk('private')->delete($newFilePath);
                        if (!$deleted) {
                            Log::error('Gagal membersihkan berkas jawaban tugas baru setelah rollback database', [
                                'pengumpulan_tugas_id' => $pengumpulanId,
                                'tugas_id'             => $tugas->id,
                                'siswa_id'             => $user->id,
                                'new_path'             => $newFilePath,
                                'error'                => 'Storage delete returned false',
                            ]);
                        }
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas jawaban tugas baru setelah rollback database', [
                        'pengumpulan_tugas_id' => $pengumpulanId,
                        'tugas_id'             => $tugas->id,
                        'siswa_id'             => $user->id,
                        'new_path'             => $newFilePath,
                        'error'                => $cleanupEx->getMessage(),
                    ]);
                }
            }

            if ($e instanceof \DomainException) {
                return back()->with('error', $e->getMessage());
            }

            Log::error('Pengumpulan tugas siswa gagal dalam transaksi database', [
                'pengumpulan_tugas_id' => $pengumpulanId,
                'tugas_id'             => $tugas->id,
                'siswa_id'             => $user->id,
                'new_path'             => $newFilePath,
                'error'                => $e->getMessage(),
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
                    Log::warning('Gagal menghapus berkas jawaban tugas lama setelah pembaruan database berhasil', [
                        'pengumpulan_tugas_id' => $pengumpulanId,
                        'tugas_id'             => $tugas->id,
                        'siswa_id'             => $user->id,
                        'old_path'             => $oldFilePath,
                        'error'                => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteOldEx) {
                // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
                Log::warning('Gagal menghapus berkas jawaban tugas lama setelah pembaruan database berhasil', [
                    'pengumpulan_tugas_id' => $pengumpulanId,
                    'tugas_id'             => $tugas->id,
                    'siswa_id'             => $user->id,
                    'old_path'             => $oldFilePath,
                    'error'                => $deleteOldEx->getMessage(),
                ]);
            }
        }

        return redirect()->route('siswa.tugas.show', $tugas)
            ->with('success', 'Jawaban tugas Anda berhasil dikumpulkan.');
    }

    public function downloadSoal(Tugas $tugas)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Akses ditolak.');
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

    public function downloadJawaban(Tugas $tugas)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Akses ditolak.');
        }

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $user->id)
            ->first();

        if (!$pengumpulan || !$pengumpulan->file_jawaban) {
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
}
