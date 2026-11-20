<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengajaranRequest;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajaranController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedGuruId = $request->get('guru_id');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();

        $pengajaranList = Pengajaran::with(['tahunAjaran', 'kelas', 'guru', 'mataPelajaran'])
            ->withCount(['jadwalPertemuan', 'materi', 'tugas', 'kuis'])
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->when($selectedKelasId, fn($q) => $q->where('kelas_id', $selectedKelasId))
            ->when($selectedGuruId, fn($q) => $q->where('guru_id', $selectedGuruId))
            ->orderBy('kelas_id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pengajaran.index', compact(
            'pengajaranList',
            'tahunAjaranList',
            'kelasList',
            'guruList',
            'selectedTahunId',
            'selectedKelasId',
            'selectedGuruId'
        ));
    }

    public function create(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();
        $mapelList = MataPelajaran::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->orderBy('nama')->get();

        return view('admin.pengajaran.create', compact(
            'tahunAjaranList',
            'kelasList',
            'guruList',
            'mapelList',
            'selectedTahunId'
        ));
    }

    public function store(PengajaranRequest $request): RedirectResponse
    {
        Pengajaran::create($request->validated());

        return redirect()->route('admin.pengajaran.index', ['tahun_ajaran_id' => $request->tahun_ajaran_id])
            ->with('success', 'Penugasan guru (pengajaran) berhasil ditambahkan.');
    }

    public function edit(Pengajaran $pengajaran): View
    {
        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();
        $mapelList = MataPelajaran::where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)->orderBy('nama')->get();

        return view('admin.pengajaran.edit', compact(
            'pengajaran',
            'tahunAjaranList',
            'kelasList',
            'guruList',
            'mapelList'
        ));
    }

    public function update(PengajaranRequest $request, Pengajaran $pengajaran): RedirectResponse
    {
        $pengajaran->update($request->validated());

        return redirect()->route('admin.pengajaran.index', ['tahun_ajaran_id' => $pengajaran->tahun_ajaran_id])
            ->with('success', 'Data penugasan pengajaran berhasil diperbarui.');
    }

    public function destroy(Pengajaran $pengajaran): RedirectResponse
    {
        if ($pengajaran->jadwalPertemuan()->exists()) {
            return back()->with('error', 'Penugasan ini tidak dapat dihapus karena sudah memiliki jadwal pertemuan.');
        }

        if ($pengajaran->materi()->exists() || $pengajaran->tugas()->exists() || $pengajaran->kuis()->exists()) {
            return back()->with('error', 'Penugasan ini tidak dapat dihapus karena sudah memiliki materi, tugas, atau kuis.');
        }

        $tahunId = $pengajaran->tahun_ajaran_id;
        $pengajaran->delete();

        return redirect()->route('admin.pengajaran.index', ['tahun_ajaran_id' => $tahunId])
            ->with('success', 'Penugasan pengajaran berhasil dihapus.');
    }
}
