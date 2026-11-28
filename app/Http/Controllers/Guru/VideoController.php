<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\VideoRequest;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\VideoPembelajaran;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $videoList = VideoPembelajaran::whereHas('pengajaran', function ($q) use ($guruId, $selectedPengajaranId) {
            $q->where('guru_id', $guruId);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'jadwalPertemuan'])
        ->orderBy('urutan')
        ->orderBy('created_at', 'desc')
        ->paginate(10)
        ->withQueryString();

        return view('guru.video.index', compact('videoList', 'pengajaranList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');
        $pertemuanByPengajaran = $this->getPertemuanGrouped($pengajaranList);

        return view('guru.video.create', compact('pengajaranList', 'selectedPengajaranId', 'pertemuanByPengajaran'));
    }

    public function store(VideoRequest $request)
    {
        $sumber = $request->input('sumber');
        $filePath = null;
        $originalFilename = null;

        if ($sumber === 'file' && $request->hasFile('file_video')) {
            $uploadData = FileStorageService::storePrivate($request->file('file_video'), 'video_pembelajaran');
            $filePath = $uploadData['path'];
            $originalFilename = $uploadData['original_name'];
        }

        $hasFileCols = Schema::hasColumn('video_pembelajaran', 'file_path');
        $hasPertemuanCol = Schema::hasColumn('video_pembelajaran', 'jadwal_pertemuan_id');
        $hasPublishedCol = Schema::hasColumn('video_pembelajaran', 'is_published');

        try {
            DB::transaction(function () use ($request, $sumber, $filePath, $originalFilename, $hasFileCols, $hasPertemuanCol, $hasPublishedCol): void {
                $data = [
                    'pengajaran_id' => $request->pengajaran_id,
                    'judul'         => $request->judul,
                    'deskripsi'     => $request->deskripsi,
                    'url_video'     => $sumber === 'link' ? trim((string) $request->url_video) : null,
                    'urutan'        => $request->input('urutan', 0) ?? 0,
                ];

                if ($hasPertemuanCol) {
                    $data['jadwal_pertemuan_id'] = $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null;
                }
                if ($hasPublishedCol) {
                    $data['is_published'] = $request->boolean('is_published', true);
                }
                if ($hasFileCols) {
                    $data['file_path'] = $sumber === 'file' ? $filePath : null;
                    $data['original_filename'] = $sumber === 'file' ? $originalFilename : null;
                }

                VideoPembelajaran::create($data);
            });
        } catch (\Throwable $e) {
            if ($filePath) {
                $this->compensateRollbackFile($filePath, null, $e);
            }
            throw $e;
        }

        return redirect()->route('guru.video.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Video pembelajaran berhasil ditambahkan.');
    }

    public function edit(VideoPembelajaran $video)
    {
        if ($video->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk video pembelajaran ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $pertemuanByPengajaran = $this->getPertemuanGrouped($pengajaranList);

        return view('guru.video.edit', compact('video', 'pengajaranList', 'pertemuanByPengajaran'));
    }

    public function update(VideoRequest $request, VideoPembelajaran $video)
    {
        if ($video->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk video pembelajaran ini.');
        }

        $sumber = $request->input('sumber');
        $newFilePath = null;
        $newOriginalFilename = null;

        if ($sumber === 'file' && $request->hasFile('file_video')) {
            $uploadData = FileStorageService::storePrivate($request->file('file_video'), 'video_pembelajaran');
            $newFilePath = $uploadData['path'];
            $newOriginalFilename = $uploadData['original_name'];
        }

        $oldFilePath = null;
        $shouldDeleteOldFile = false;

        try {
            DB::transaction(function () use (
                $request,
                $video,
                $sumber,
                $newFilePath,
                $newOriginalFilename,
                &$oldFilePath,
                &$shouldDeleteOldFile
            ): void {
                $lockedVideo = VideoPembelajaran::where('id', $video->id)->lockForUpdate()->first();
                if (!$lockedVideo) {
                    abort(404, 'Video pembelajaran tidak ditemukan.');
                }

                if ($lockedVideo->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk video pembelajaran ini.');
                }

                $oldFilePath = $lockedVideo->file_path;
                $hasFileCols = Schema::hasColumn('video_pembelajaran', 'file_path');
                $hasPertemuanCol = Schema::hasColumn('video_pembelajaran', 'jadwal_pertemuan_id');
                $hasPublishedCol = Schema::hasColumn('video_pembelajaran', 'is_published');

                $data = [
                    'pengajaran_id' => $request->pengajaran_id,
                    'judul'         => $request->judul,
                    'deskripsi'     => $request->deskripsi,
                    'urutan'        => $request->input('urutan', 0) ?? 0,
                ];

                if ($hasPertemuanCol) {
                    $data['jadwal_pertemuan_id'] = $request->filled('jadwal_pertemuan_id') ? $request->jadwal_pertemuan_id : null;
                }
                if ($hasPublishedCol) {
                    $data['is_published'] = $request->boolean('is_published', true);
                }

                if ($sumber === 'link') {
                    $data['url_video'] = trim((string) $request->url_video);
                    if ($hasFileCols) {
                        $data['file_path'] = null;
                        $data['original_filename'] = null;
                        $shouldDeleteOldFile = !empty($oldFilePath);
                    }
                } else {
                    $data['url_video'] = null;
                    if ($hasFileCols && $newFilePath) {
                        $data['file_path'] = $newFilePath;
                        $data['original_filename'] = $newOriginalFilename;
                        $shouldDeleteOldFile = !empty($oldFilePath) && $oldFilePath !== $newFilePath;
                    }
                }

                $lockedVideo->update($data);
            });
        } catch (\Throwable $e) {
            if ($newFilePath) {
                $this->compensateRollbackFile($newFilePath, $video->id, $e);
            }
            throw $e;
        }

        if ($shouldDeleteOldFile && $oldFilePath) {
            $this->deleteStoredFile($oldFilePath, $video->id, 'pembaruan');
        }

        return redirect()->route('guru.video.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Video pembelajaran berhasil diperbarui.');
    }

    public function destroy(VideoPembelajaran $video)
    {
        if ($video->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus video ini.');
        }

        $filePath = $video->file_path;
        $pengajaranId = $video->pengajaran_id;

        try {
            DB::transaction(function () use ($video, &$filePath, &$pengajaranId): void {
                $lockedVideo = VideoPembelajaran::where('id', $video->id)->lockForUpdate()->first();
                if (!$lockedVideo) {
                    abort(404, 'Video pembelajaran tidak ditemukan.');
                }

                if ($lockedVideo->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk menghapus video ini.');
                }

                $filePath = $lockedVideo->file_path;
                $pengajaranId = $lockedVideo->pengajaran_id;
                $lockedVideo->delete();
            });
        } catch (\Throwable $e) {
            Log::error('Penghapusan video gagal dalam transaksi database', [
                'video_id'  => $video->id,
                'guru_id'   => auth()->id(),
                'file_path' => $filePath,
                'error'     => $e->getMessage(),
            ]);
            throw $e;
        }

        if ($filePath) {
            $this->deleteStoredFile($filePath, $video->id, 'penghapusan');
        }

        return redirect()->route('guru.video.index', ['pengajaran_id' => $pengajaranId])
            ->with('success', 'Video pembelajaran berhasil dihapus.');
    }

    private function getPertemuanGrouped($pengajaranList): array
    {
        $ids = $pengajaranList->pluck('id');
        if ($ids->isEmpty()) {
            return [];
        }

        return JadwalPertemuan::whereIn('pengajaran_id', $ids)
            ->orderBy('pertemuan_ke')
            ->orderBy('tanggal')
            ->get(['id', 'pengajaran_id', 'pertemuan_ke', 'tanggal', 'topik'])
            ->groupBy('pengajaran_id')
            ->map(fn($items) => $items->map(fn($p) => [
                'id'    => $p->id,
                'label' => 'Pertemuan ' . $p->pertemuan_ke . ($p->topik ? ' — ' . $p->topik : ''),
            ])->values()->all())
            ->all();
    }

    private function compensateRollbackFile(string $newFilePath, ?int $videoId, \Throwable $originalEx): void
    {
        try {
            if (Storage::disk('private')->exists($newFilePath)) {
                $deleted = Storage::disk('private')->delete($newFilePath);
                if (!$deleted) {
                    Log::error('Gagal membersihkan berkas video baru setelah rollback database', [
                        'video_id' => $videoId,
                        'new_path' => $newFilePath,
                        'error'    => 'Storage delete returned false',
                    ]);
                }
            }
        } catch (\Throwable $cleanupEx) {
            Log::error('Gagal membersihkan berkas video baru setelah rollback database', [
                'video_id' => $videoId,
                'new_path' => $newFilePath,
                'error'    => $cleanupEx->getMessage(),
            ]);
        }

        Log::error('Operasi video gagal dalam transaksi database', [
            'video_id' => $videoId,
            'guru_id'  => auth()->id(),
            'new_path' => $newFilePath,
            'error'    => $originalEx->getMessage(),
        ]);
    }

    private function deleteStoredFile(string $filePath, int $videoId, string $context): void
    {
        try {
            $deleted = false;
            if (Storage::disk('private')->exists($filePath)) {
                $deleted = Storage::disk('private')->delete($filePath);
            } elseif (Storage::disk('public')->exists($filePath)) {
                $deleted = Storage::disk('public')->delete($filePath);
            }

            if (!$deleted && (Storage::disk('private')->exists($filePath) || Storage::disk('public')->exists($filePath))) {
                Log::warning("Gagal menghapus berkas video lama setelah {$context} database berhasil", [
                    'video_id' => $videoId,
                    'path'     => $filePath,
                    'error'    => 'Storage delete returned false',
                ]);
            }
        } catch (\Throwable $deleteEx) {
            Log::warning("Gagal menghapus berkas video lama setelah {$context} database berhasil", [
                'video_id' => $videoId,
                'path'     => $filePath,
                'error'    => $deleteEx->getMessage(),
            ]);
        }
    }
}
