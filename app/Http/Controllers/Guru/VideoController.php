<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\VideoRequest;
use App\Models\Pengajaran;
use App\Models\VideoPembelajaran;
use Illuminate\Http\Request;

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
        ->with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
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

        return view('guru.video.create', compact('pengajaranList', 'selectedPengajaranId'));
    }

    public function store(VideoRequest $request)
    {
        VideoPembelajaran::create([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'url_video' => $request->url_video,
            'urutan' => $request->input('urutan', 0) ?? 0,
        ]);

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

        return view('guru.video.edit', compact('video', 'pengajaranList'));
    }

    public function update(VideoRequest $request, VideoPembelajaran $video)
    {
        if ($video->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk video pembelajaran ini.');
        }

        $video->update([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'url_video' => $request->url_video,
            'urutan' => $request->input('urutan', 0) ?? 0,
        ]);

        return redirect()->route('guru.video.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Video pembelajaran berhasil diperbarui.');
    }

    public function destroy(VideoPembelajaran $video)
    {
        if ($video->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus video ini.');
        }

        $pengajaranId = $video->pengajaran_id;
        $video->delete();

        return redirect()->route('guru.video.index', ['pengajaran_id' => $pengajaranId])
            ->with('success', 'Video pembelajaran berhasil dihapus.');
    }
}
