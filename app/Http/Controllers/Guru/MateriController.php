<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\MateriRequest;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Support\GuruMapelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    public function index(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $materiList = Materi::whereHas('pengajaran', function ($q) use ($guruId, $selectedPengajaranId) {
            $q->where('guru_id', $guruId);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
        ->orderBy('urutan')
        ->orderBy('created_at', 'desc')
        ->paginate(10)
        ->withQueryString();

        return view('guru.materi.index', compact('materiList', 'pengajaranList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, true);

        return view('guru.materi.create', array_merge(compact('pengajaranList'), $context));
    }

    public function store(MateriRequest $request)
    {
        GuruMapelContext::resolveReturnMapelId($request);

        $filePath = null;
        $originalFilename = null;
        if ($request->hasFile('file_materi')) {
            $uploadData = \App\Services\FileStorageService::storePrivate($request->file('file_materi'), 'materi');
            $filePath = $uploadData['path'];
            $originalFilename = $uploadData['original_name'];
        }

        Materi::create([
            'pengajaran_id'       => $request->pengajaran_id,
            'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
            'judul'               => $request->judul,
            'deskripsi'           => $request->deskripsi,
            'file_path'           => $filePath,
            'original_filename'   => $originalFilename,
            'urutan'              => $request->input('urutan', 0) ?? 0,
            'is_published'        => $request->boolean('is_published', true),
        ]);

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.materi.index',
            ['pengajaran_id' => $request->pengajaran_id],
            'Materi pembelajaran berhasil diunggah.'
        );
    }

    public function edit(Request $request, Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $context = GuruMapelContext::buildFormContext($request, $guruId, $pengajaranList, false);

        return view('guru.materi.edit', array_merge(compact('materi', 'pengajaranList'), $context));
    }

    public function update(MateriRequest $request, Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $newFilePath = null;
        $newOriginalFilename = null;
        if ($request->hasFile('file_materi')) {
            $uploadData = \App\Services\FileStorageService::storePrivate($request->file('file_materi'), 'materi');
            $newFilePath = $uploadData['path'];
            $newOriginalFilename = $uploadData['original_name'];
        }

        $oldFilePath = null;

        try {
            DB::transaction(function () use ($request, $materi, $newFilePath, $newOriginalFilename, &$oldFilePath) {
                $lockedMateri = Materi::where('id', $materi->id)->lockForUpdate()->first();
                if (!$lockedMateri) {
                    abort(404, 'Materi pembelajaran tidak ditemukan.');
                }

                if ($lockedMateri->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
                }

                $oldFilePath = $lockedMateri->file_path;

                $data = [
                    'pengajaran_id'       => $request->pengajaran_id,
                    'jadwal_pertemuan_id' => $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null,
                    'judul'               => $request->judul,
                    'deskripsi'           => $request->deskripsi,
                    'urutan'              => $request->input('urutan', 0) ?? 0,
                    'is_published'        => $request->boolean('is_published', true),
                ];

                if ($newFilePath) {
                    $data['file_path'] = $newFilePath;
                    $data['original_filename'] = $newOriginalFilename;
                }

                $lockedMateri->update($data);
            });
        } catch (\Throwable $e) {
            // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
            if ($newFilePath) {
                try {
                    if (Storage::disk('private')->exists($newFilePath)) {
                        $deleted = Storage::disk('private')->delete($newFilePath);
                        if (!$deleted) {
                            Log::error('Gagal membersihkan berkas materi baru setelah rollback database', [
                                'materi_id' => $materi->id,
                                'new_path'  => $newFilePath,
                                'error'     => 'Storage delete returned false',
                            ]);
                        }
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas materi baru setelah rollback database', [
                        'materi_id' => $materi->id,
                        'new_path'  => $newFilePath,
                        'error'     => $cleanupEx->getMessage(),
                    ]);
                }
            }

            Log::error('Pembaruan materi gagal dalam transaksi database', [
                'materi_id' => $materi->id,
                'guru_id'   => auth()->id(),
                'new_path'  => $newFilePath,
                'error'     => $e->getMessage(),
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
                    Log::warning('Gagal menghapus berkas materi lama setelah pembaruan database berhasil', [
                        'materi_id' => $materi->id,
                        'old_path'  => $oldFilePath,
                        'error'     => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteOldEx) {
                // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
                Log::warning('Gagal menghapus berkas materi lama setelah pembaruan database berhasil', [
                    'materi_id' => $materi->id,
                    'old_path'  => $oldFilePath,
                    'error'     => $deleteOldEx->getMessage(),
                ]);
            }
        }

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.materi.index',
            ['pengajaran_id' => $request->pengajaran_id],
            'Materi pembelajaran berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus materi ini.');
        }

        GuruMapelContext::resolveReturnMapelId($request);

        $filePath = $materi->file_path;
        $pengajaranId = $materi->pengajaran_id;

        try {
            DB::transaction(function () use ($materi, &$filePath, &$pengajaranId) {
                $lockedMateri = Materi::where('id', $materi->id)->lockForUpdate()->first();
                if (!$lockedMateri) {
                    abort(404, 'Data materi tidak ditemukan.');
                }

                if ($lockedMateri->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk menghapus materi ini.');
                }

                $filePath = $lockedMateri->file_path;
                $pengajaranId = $lockedMateri->pengajaran_id;

                $lockedMateri->delete();
            });
        } catch (\Throwable $e) {
            Log::error('Penghapusan materi gagal dalam transaksi database', [
                'materi_id' => $materi->id,
                'guru_id'   => auth()->id(),
                'file_path' => $filePath,
                'error'     => $e->getMessage(),
            ]);

            throw $e;
        }

        // Setelah transaksi DB berhasil di-commit: Hapus berkas fisik secara aman
        if ($filePath) {
            try {
                $deleted = false;
                if (Storage::disk('private')->exists($filePath)) {
                    $deleted = Storage::disk('private')->delete($filePath);
                } elseif (Storage::disk('public')->exists($filePath)) {
                    $deleted = Storage::disk('public')->delete($filePath);
                }

                if (!$deleted && (Storage::disk('private')->exists($filePath) || Storage::disk('public')->exists($filePath))) {
                    Log::warning('Gagal menghapus berkas materi setelah penghapusan database berhasil', [
                        'materi_id' => $materi->id,
                        'file_path' => $filePath,
                        'error'     => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteEx) {
                // Catat kegagalan pembersihan berkas; jangan batalkan respon sukses ke pengguna
                Log::warning('Gagal menghapus berkas materi setelah penghapusan database berhasil', [
                    'materi_id' => $materi->id,
                    'file_path' => $filePath,
                    'error'     => $deleteEx->getMessage(),
                ]);
            }
        }

        return GuruMapelContext::redirectAfterAction(
            $request,
            'guru.materi.index',
            ['pengajaran_id' => $pengajaranId],
            'Materi pembelajaran berhasil dihapus.'
        );
    }

    public function download(Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke berkas materi ini.');
        }

        if (!$materi->file_path) {
            return back()->with('error', 'Berkas materi tidak ditemukan pada server.');
        }

        $downloadFilename = $materi->original_filename ?: basename($materi->file_path);

        if (Storage::disk('private')->exists($materi->file_path)) {
            return Storage::disk('private')->download($materi->file_path, $downloadFilename);
        }

        if (Storage::disk('public')->exists($materi->file_path)) {
            return Storage::disk('public')->download($materi->file_path, $downloadFilename);
        }

        return back()->with('error', 'Berkas materi tidak ditemukan pada server.');
    }
}
