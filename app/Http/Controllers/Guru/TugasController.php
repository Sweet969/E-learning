<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\NilaiTugasRequest;
use App\Http\Requests\Guru\TugasRequest;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\NilaiService;
use Illuminate\Http\Request;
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

        $selectedPengajaranId = $request->query('pengajaran_id');

        return view('guru.tugas.create', compact('pengajaranList', 'selectedPengajaranId'));
    }

    public function store(TugasRequest $request)
    {
        $fileSoalPath = null;
        if ($request->hasFile('file_soal')) {
            $fileSoalPath = $request->file('file_soal')->store('tugas', 'private');
        }

        $tugas = Tugas::create([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_soal' => $fileSoalPath,
            'tipe_pengumpulan' => $request->tipe_pengumpulan,
            'batas_pengumpulan' => $request->batas_pengumpulan,
            'is_nilai_published' => false,
        ]);

        return redirect()->route('guru.tugas.index', ['pengajaran_id' => $tugas->pengajaran_id])
            ->with('success', 'Tugas baru berhasil dibuat.');
    }

    public function edit(Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        return view('guru.tugas.edit', compact('tugas', 'pengajaranList'));
    }

    public function update(TugasRequest $request, Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $filePath = $tugas->file_soal;
        if ($request->hasFile('file_soal')) {
            $oldPath = $filePath;
            $filePath = $request->file('file_soal')->store('tugas', 'private');

            if ($oldPath) {
                if (Storage::disk('private')->exists($oldPath)) {
                    Storage::disk('private')->delete($oldPath);
                } elseif (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        $tugas->update([
            'pengajaran_id' => $request->pengajaran_id,
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_soal' => $filePath,
            'tipe_pengumpulan' => $request->tipe_pengumpulan,
            'batas_pengumpulan' => $request->batas_pengumpulan,
        ]);

        return redirect()->route('guru.tugas.index', ['pengajaran_id' => $tugas->pengajaran_id])
            ->with('success', 'Data tugas berhasil diperbarui.');
    }

    public function destroy(Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus tugas ini.');
        }

        if ($tugas->file_soal) {
            if (Storage::disk('private')->exists($tugas->file_soal)) {
                Storage::disk('private')->delete($tugas->file_soal);
            } elseif (Storage::disk('public')->exists($tugas->file_soal)) {
                Storage::disk('public')->delete($tugas->file_soal);
            }
        }

        $pengajaranId = $tugas->pengajaran_id;
        $tugas->delete();

        return redirect()->route('guru.tugas.index', ['pengajaran_id' => $pengajaranId])
            ->with('success', 'Tugas berhasil dihapus.');
    }

    public function downloadSoal(Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk lembar soal ini.');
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

    public function downloadJawaban(Tugas $tugas, PengumpulanTugas $pengumpulan)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id() || $pengumpulan->tugas_id !== $tugas->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk berkas jawaban ini.');
        }

        if (!$pengumpulan->file_jawaban) {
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

    public function penilaian(Tugas $tugas, NilaiService $nilaiService)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $kelas = $tugas->pengajaran->kelas;
        $siswaList = $kelas->siswa()->orderBy('name')->get();

        $pengumpulanList = $tugas->pengumpulan()
            ->with('siswa')
            ->get()
            ->keyBy('siswa_id');

        $canPublish = $nilaiService->canPublishNilaiTugas($tugas);

        return view('guru.tugas.penilaian', compact('tugas', 'siswaList', 'pengumpulanList', 'canPublish'));
    }

    public function simpanNilai(NilaiTugasRequest $request, Tugas $tugas, PengumpulanTugas $pengumpulan)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id() || $pengumpulan->tugas_id !== $tugas->id) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $pengumpulan->update([
            'nilai' => $request->nilai,
            'catatan_guru' => $request->catatan_guru,
        ]);

        return back()->with('success', 'Nilai tugas untuk ' . $pengumpulan->siswa->name . ' berhasil disimpan.');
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
