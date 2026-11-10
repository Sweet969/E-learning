<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MataPelajaranRequest;
use App\Models\MataPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MataPelajaranController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');

        $mataPelajaran = MataPelajaran::withCount('pengajaran')
            ->when($search, function ($query, $search) {
                return $query->where('kode', 'like', "%{$search}%")
                             ->orWhere('nama', 'like', "%{$search}%");
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.mapel.index', compact('mataPelajaran', 'search'));
    }

    public function create(): View
    {
        return view('admin.mapel.create');
    }

    public function store(MataPelajaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['kode'] = strtoupper($validated['kode']);

        MataPelajaran::create($validated);

        return redirect()->route('admin.mapel.index')
            ->with('success', 'Mata Pelajaran berhasil ditambahkan.');
    }

    public function edit(MataPelajaran $mapel): View
    {
        return view('admin.mapel.edit', compact('mapel'));
    }

    public function update(MataPelajaranRequest $request, MataPelajaran $mapel): RedirectResponse
    {
        $validated = $request->validated();
        $validated['kode'] = strtoupper($validated['kode']);

        $mapel->update($validated);

        return redirect()->route('admin.mapel.index')
            ->with('success', 'Mata Pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mapel): RedirectResponse
    {
        if ($mapel->pengajaran()->exists()) {
            return back()->with('error', 'Mata pelajaran ini tidak dapat dihapus karena sudah memiliki penugasan guru.');
        }

        $mapel->delete();

        return redirect()->route('admin.mapel.index')
            ->with('success', 'Mata Pelajaran berhasil dihapus.');
    }
}
