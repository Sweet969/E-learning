<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MataPelajaranRequest;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MataPelajaranController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $tahunAjaranList = TahunAjaran::whereNull('deleted_at')->orderBy('id', 'desc')->get();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id ?? $tahunAjaranList->first()?->id);
        $search = $request->get('search');

        $mataPelajaran = MataPelajaran::with(['tahunAjaran'])
            ->withCount('pengajaran')
            ->when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->when($search, function ($query, $search) {
                return $query->where(function ($sub) use ($search) {
                    $sub->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.mapel.index', compact('mataPelajaran', 'search', 'tahunAjaranList', 'selectedTahunId'));
    }

    public function create(Request $request): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $tahunAjaranList = TahunAjaran::whereNull('deleted_at')->orderBy('id', 'desc')->get();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id ?? $tahunAjaranList->first()?->id);

        return view('admin.mapel.create', compact('tahunAjaranList', 'selectedTahunId'));
    }

    public function store(MataPelajaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if (!empty($validated['kode'])) {
            $validated['kode'] = strtoupper($validated['kode']);
        }

        $mapel = MataPelajaran::create($validated);

        return redirect()->route('admin.mapel.index', ['tahun_ajaran_id' => $mapel->tahun_ajaran_id])
            ->with('success', 'Mata Pelajaran berhasil ditambahkan.');
    }

    public function edit(MataPelajaran $mapel): View
    {
        $tahunAjaranList = TahunAjaran::whereNull('deleted_at')->orderBy('id', 'desc')->get();

        return view('admin.mapel.edit', compact('mapel', 'tahunAjaranList'));
    }

    public function update(MataPelajaranRequest $request, MataPelajaran $mapel): RedirectResponse
    {
        $validated = $request->validated();
        if (!empty($validated['kode'])) {
            $validated['kode'] = strtoupper($validated['kode']);
        }

        $mapel->update($validated);

        return redirect()->route('admin.mapel.index', ['tahun_ajaran_id' => $mapel->tahun_ajaran_id])
            ->with('success', 'Mata Pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mapel): RedirectResponse
    {
        if ($mapel->pengajaran()->exists()) {
            return back()->with('error', 'Mata pelajaran ini tidak dapat dihapus karena sudah memiliki penugasan guru.');
        }

        $tahunId = $mapel->tahun_ajaran_id;
        $mapel->delete();

        return redirect()->route('admin.mapel.index', ['tahun_ajaran_id' => $tahunId])
            ->with('success', 'Mata Pelajaran berhasil dihapus.');
    }
}
