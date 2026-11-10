<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Models\Kelas;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $search = $request->get('search');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();

        $kelasList = Kelas::with(['tahunAjaran', 'waliKelas'])
            ->withCount('siswaKelas')
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('tingkat', 'like', "%{$search}%")
                        ->orWhere('jenjang', 'like', "%{$search}%");
                });
            })
            ->orderBy('jenjang')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kelas.index', compact('kelasList', 'tahunAjaranList', 'selectedTahunId', 'search'));
    }

    public function create(): View
    {
        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $guruList = User::guru()->aktif()->orderBy('name')->get();

        return view('admin.kelas.create', compact('tahunAjaranList', 'tahunAjaranAktif', 'guruList'));
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        Kelas::create($request->validated());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $request->tahun_ajaran_id])
            ->with('success', 'Rombongan belajar (kelas) berhasil dibuat.');
    }

    public function edit(Kelas $kelas): View
    {
        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $guruList = User::guru()->aktif()->orderBy('name')->get();

        return view('admin.kelas.edit', compact('kelas', 'tahunAjaranList', 'guruList'));
    }

    public function update(KelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $kelas->update($request->validated());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])
            ->with('success', 'Data rombel kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->siswaKelas()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena sudah memiliki siswa terdaftar.');
        }

        if ($kelas->pengajaran()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena sudah memiliki penugasan guru.');
        }

        $tahunId = $kelas->tahun_ajaran_id;
        $kelas->delete();

        return redirect()->route('admin.kelas.index', ['tahun_ajaran_id' => $tahunId])
            ->with('success', 'Rombel kelas berhasil dihapus.');
    }

    /**
     * Halaman manajemen anggota siswa pada kelas ini.
     */
    public function siswa(Kelas $kelas): View
    {
        $kelas->load(['tahunAjaran', 'waliKelas']);

        // Siswa yang sudah terdaftar di kelas ini
        $anggotaKelas = SiswaKelas::with('siswa')
            ->where('kelas_id', $kelas->id)
            ->get();

        // Cari ID siswa yang sudah terdaftar di kelas MANAPUN pada tahun ajaran ini
        $siswaSudahTerdaftarIds = SiswaKelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->pluck('siswa_id');

        // Siswa aktif yang belum punya kelas pada tahun ajaran ini
        $siswaTersedia = User::siswa()
            ->aktif()
            ->whereNotIn('id', $siswaSudahTerdaftarIds)
            ->orderBy('name')
            ->get();

        return view('admin.kelas.siswa', compact('kelas', 'anggotaKelas', 'siswaTersedia'));
    }

    /**
     * Tambahkan siswa ke kelas.
     */
    public function addSiswa(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->validate([
            'siswa_id' => ['required', 'exists:users,id'],
        ], [
            'siswa_id.required' => 'Pilih siswa yang akan ditambahkan.',
        ]);

        $siswaId = $request->input('siswa_id');

        // Validasi siswa belum terdaftar di kelas manapun pada tahun ajaran ini
        $sudahAda = SiswaKelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('siswa_id', $siswaId)
            ->exists();

        if ($sudahAda) {
            return back()->with('error', 'Siswa ini sudah terdaftar di rombel kelas lain pada tahun ajaran ini.');
        }

        SiswaKelas::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'kelas_id'        => $kelas->id,
            'siswa_id'        => $siswaId,
        ]);

        return back()->with('success', 'Siswa berhasil dimasukkan ke dalam kelas.');
    }

    /**
     * Hapus siswa dari kelas.
     */
    public function removeSiswa(Kelas $kelas, User $siswa): RedirectResponse
    {
        SiswaKelas::where('kelas_id', $kelas->id)
            ->where('siswa_id', $siswa->id)
            ->delete();

        return back()->with('success', "Siswa {$siswa->name} berhasil dikeluarkan dari kelas.");
    }
}
