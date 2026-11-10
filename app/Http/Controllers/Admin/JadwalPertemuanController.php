<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalPertemuanRequest;
use App\Http\Requests\Admin\PolaJadwalRequest;
use App\Models\Kelas;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\JadwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPertemuanController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedGuruId = $request->get('guru_id');
        $selectedTanggal = $request->get('tanggal');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();

        $jadwalList = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru', 'pengajaran.tahunAjaran'])
            ->withCount('absensi')
            ->when($selectedTahunId, function ($q) use ($selectedTahunId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('tahun_ajaran_id', $selectedTahunId));
            })
            ->when($selectedKelasId, function ($q) use ($selectedKelasId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('kelas_id', $selectedKelasId));
            })
            ->when($selectedGuruId, function ($q) use ($selectedGuruId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('guru_id', $selectedGuruId));
            })
            ->when($selectedTanggal, fn($q) => $q->whereDate('tanggal', $selectedTanggal))
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jadwal-pertemuan.index', compact(
            'jadwalList',
            'tahunAjaranList',
            'kelasList',
            'guruList',
            'selectedTahunId',
            'selectedKelasId',
            'selectedGuruId',
            'selectedTanggal'
        ));
    }

    public function create(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->get();

        return view('admin.jadwal-pertemuan.create', compact('pengajaranList', 'selectedTahunId'));
    }

    public function store(JadwalPertemuanRequest $request): RedirectResponse
    {
        $jadwal = JadwalPertemuan::create($request->validated());

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $jadwal->pengajaran->tahun_ajaran_id,
            'kelas_id'        => $jadwal->pengajaran->kelas_id,
        ])->with('success', "Jadwal Pertemuan ke-{$jadwal->pertemuan_ke} berhasil dibuat.");
    }

    public function edit(JadwalPertemuan $jadwal): View
    {
        $jadwal->load(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru']);
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->where('tahun_ajaran_id', $jadwal->pengajaran->tahun_ajaran_id)
            ->get();

        return view('admin.jadwal-pertemuan.edit', compact('jadwal', 'pengajaranList'));
    }

    public function update(JadwalPertemuanRequest $request, JadwalPertemuan $jadwal): RedirectResponse
    {
        $jadwal->update($request->validated());

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $jadwal->pengajaran->tahun_ajaran_id,
            'kelas_id'        => $jadwal->pengajaran->kelas_id,
        ])->with('success', 'Jadwal pertemuan berhasil diperbarui.');
    }

    public function destroy(JadwalPertemuan $jadwal): RedirectResponse
    {
        $pengajaran = $jadwal->pengajaran;
        $jadwal->delete();

        return redirect()->route('admin.jadwal.index', [
            'tahun_ajaran_id' => $pengajaran?->tahun_ajaran_id,
            'kelas_id'        => $pengajaran?->kelas_id,
        ])->with('success', 'Jadwal pertemuan berhasil dihapus.');
    }

    // ==========================================
    // POLA JADWAL & GENERATE OTOMATIS
    // ==========================================

    public function polaIndex(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();

        $polaList = PolaJadwal::with(['pengajaran.kelas', 'pengajaran.mataPelajaran', 'pengajaran.guru'])
            ->when($selectedTahunId, function ($q) use ($selectedTahunId) {
                $q->whereHas('pengajaran', fn($sub) => $sub->where('tahun_ajaran_id', $selectedTahunId));
            })
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jadwal-pertemuan.pola-index', compact('polaList', 'tahunAjaranList', 'selectedTahunId'));
    }

    public function polaCreate(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'guru'])
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->get();

        return view('admin.jadwal-pertemuan.pola-create', compact('pengajaranList', 'tahunAjaranAktif', 'selectedTahunId'));
    }

    public function polaStore(PolaJadwalRequest $request, JadwalService $jadwalService): RedirectResponse
    {
        $pola = PolaJadwal::create($request->validated());

        $pesan = 'Pola jadwal mingguan berhasil disimpan.';

        if ($request->boolean('auto_generate')) {
            $count = $jadwalService->generateFromPola($pola);
            $pesan .= " Sebanyak {$count} pertemuan otomatis berhasil digenerate.";
        }

        return redirect()->route('admin.jadwal.pola.index', [
            'tahun_ajaran_id' => $pola->pengajaran->tahun_ajaran_id,
        ])->with('success', $pesan);
    }

    public function polaGenerate(PolaJadwal $pola, JadwalService $jadwalService): RedirectResponse
    {
        $count = $jadwalService->generateFromPola($pola);

        return back()->with('success', "Generate berhasil: {$count} jadwal pertemuan baru ditambahkan.");
    }

    public function polaDestroy(PolaJadwal $pola): RedirectResponse
    {
        $tahunId = $pola->pengajaran?->tahun_ajaran_id;
        $pola->delete();

        return redirect()->route('admin.jadwal.pola.index', ['tahun_ajaran_id' => $tahunId])
            ->with('success', 'Pola jadwal berhasil dihapus.');
    }
}
