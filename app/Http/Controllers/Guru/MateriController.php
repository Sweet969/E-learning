<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\MateriRequest;
use App\Models\Materi;
use App\Models\Pengajaran;
use Illuminate\Http\Request;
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

        $selectedPengajaranId = $request->query('pengajaran_id');

        return view('guru.materi.create', compact('pengajaranList', 'selectedPengajaranId'));
    }

    public function store(MateriRequest $request)
    {
        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store('materi', 'private');
        }

        Materi::create([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_path' => $filePath,
            'urutan' => $request->input('urutan', 0) ?? 0,
        ]);

        return redirect()->route('guru.materi.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Materi pembelajaran berhasil diunggah.');
    }

    public function edit(Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        return view('guru.materi.edit', compact('materi', 'pengajaranList'));
    }

    public function update(MateriRequest $request, Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
        }

        $filePath = $materi->file_path;
        if ($request->hasFile('file_materi')) {
            $oldFilePath = $filePath;
            $filePath = $request->file('file_materi')->store('materi', 'private');

            if ($oldFilePath) {
                if (Storage::disk('private')->exists($oldFilePath)) {
                    Storage::disk('private')->delete($oldFilePath);
                } elseif (Storage::disk('public')->exists($oldFilePath)) {
                    Storage::disk('public')->delete($oldFilePath);
                }
            }
        }

        $materi->update([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_path' => $filePath,
            'urutan' => $request->input('urutan', 0) ?? 0,
        ]);

        return redirect()->route('guru.materi.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Materi pembelajaran berhasil diperbarui.');
    }

    public function destroy(Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus materi ini.');
        }

        if ($materi->file_path) {
            if (Storage::disk('private')->exists($materi->file_path)) {
                Storage::disk('private')->delete($materi->file_path);
            } elseif (Storage::disk('public')->exists($materi->file_path)) {
                Storage::disk('public')->delete($materi->file_path);
            }
        }

        $pengajaranId = $materi->pengajaran_id;
        $materi->delete();

        return redirect()->route('guru.materi.index', ['pengajaran_id' => $pengajaranId])
            ->with('success', 'Materi pembelajaran berhasil dihapus.');
    }

    public function download(Materi $materi)
    {
        if ($materi->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke berkas materi ini.');
        }

        if (!$materi->file_path) {
            return back()->with('error', 'Berkas materi tidak ditemukan pada server.');
        }

        if (Storage::disk('private')->exists($materi->file_path)) {
            return Storage::disk('private')->download($materi->file_path, basename($materi->file_path));
        }

        if (Storage::disk('public')->exists($materi->file_path)) {
            return Storage::disk('public')->download($materi->file_path, basename($materi->file_path));
        }

        return back()->with('error', 'Berkas materi tidak ditemukan pada server.');
    }
}
