<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\SubmitTugasRequest;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Illuminate\Http\Request;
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

        $filePath = $pengumpulan?->file_jawaban;
        $teksJawaban = $pengumpulan?->teks_jawaban;
        $linkYoutube = $pengumpulan?->link_youtube;

        if ($tugas->tipe_pengumpulan === 'file') {
            if ($request->hasFile('file_jawaban')) {
                $oldFilePath = $filePath;
                $filePath = $request->file('file_jawaban')->store('tugas/jawaban', 'private');

                if ($oldFilePath) {
                    if (Storage::disk('private')->exists($oldFilePath)) {
                        Storage::disk('private')->delete($oldFilePath);
                    } elseif (Storage::disk('public')->exists($oldFilePath)) {
                        Storage::disk('public')->delete($oldFilePath);
                    }
                }
            }
        } elseif ($tugas->tipe_pengumpulan === 'teks') {
            $teksJawaban = $request->input('teks_jawaban');
        } elseif ($tugas->tipe_pengumpulan === 'link_youtube') {
            $linkYoutube = $request->input('link_youtube');
        }

        PengumpulanTugas::updateOrCreate(
            [
                'tugas_id' => $tugas->id,
                'siswa_id' => $user->id,
            ],
            [
                'file_jawaban' => $filePath,
                'teks_jawaban' => $teksJawaban,
                'link_youtube' => $linkYoutube,
                'submitted_at' => now(),
            ]
        );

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

        if (Storage::disk('private')->exists($tugas->file_soal)) {
            return Storage::disk('private')->download($tugas->file_soal, basename($tugas->file_soal));
        }

        if (Storage::disk('public')->exists($tugas->file_soal)) {
            return Storage::disk('public')->download($tugas->file_soal, basename($tugas->file_soal));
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

        if (Storage::disk('private')->exists($pengumpulan->file_jawaban)) {
            return Storage::disk('private')->download($pengumpulan->file_jawaban, basename($pengumpulan->file_jawaban));
        }

        if (Storage::disk('public')->exists($pengumpulan->file_jawaban)) {
            return Storage::disk('public')->download($pengumpulan->file_jawaban, basename($pengumpulan->file_jawaban));
        }

        return back()->with('error', 'Berkas jawaban tidak ditemukan pada server.');
    }
}
