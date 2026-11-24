<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use App\Models\Pengajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.materi.index', [
                'kelas' => null,
                'pengajaranList' => collect(),
                'materiList' => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $materiList = Materi::whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
            $q->where('kelas_id', $kelas->id);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
        ->orderBy('urutan')
        ->orderBy('created_at', 'desc')
        ->paginate(12)
        ->withQueryString();

        return view('siswa.materi.index', compact('kelas', 'pengajaranList', 'materiList', 'selectedPengajaranId'));
    }

    public function download(Materi $materi)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $materi->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas untuk materi pembelajaran ini.');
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
