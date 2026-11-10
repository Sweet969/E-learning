<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TahunAjaranRequest;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');

        $tahunAjaran = TahunAjaran::withCount('kelas')
            ->when($search, function ($query, $search) {
                return $query->where('nama', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.tahun-ajaran.index', compact('tahunAjaran', 'search'));
    }

    public function create(): View
    {
        return view('admin.tahun-ajaran.create');
    }

    public function store(TahunAjaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isAktif = $request->boolean('is_aktif');

        DB::transaction(function () use ($validated, $isAktif) {
            if ($isAktif) {
                TahunAjaran::query()->update(['is_aktif' => false]);
            }

            $validated['is_aktif'] = $isAktif;
            TahunAjaran::create($validated);
        });

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun Ajaran baru berhasil ditambahkan.');
    }

    public function edit(TahunAjaran $tahunAjaran): View
    {
        return view('admin.tahun-ajaran.edit', compact('tahunAjaran'));
    }

    public function update(TahunAjaranRequest $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $validated = $request->validated();
        $isAktif = $request->boolean('is_aktif');

        DB::transaction(function () use ($validated, $isAktif, $tahunAjaran) {
            if ($isAktif) {
                TahunAjaran::where('id', '!=', $tahunAjaran->id)->update(['is_aktif' => false]);
            }

            $validated['is_aktif'] = $isAktif;
            $tahunAjaran->update($validated);
        });

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Data Tahun Ajaran berhasil diperbarui.');
    }

    public function toggleAktif(TahunAjaran $tahunAjaran): RedirectResponse
    {
        DB::transaction(function () use ($tahunAjaran) {
            TahunAjaran::query()->update(['is_aktif' => false]);
            $tahunAjaran->update(['is_aktif' => true]);
        });

        return back()->with('success', "Tahun Ajaran {$tahunAjaran->nama} ({$tahunAjaran->semester}) sekarang aktif.");
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        // Cegah hapus jika sudah memiliki data kelas atau penugasan
        if ($tahunAjaran->kelas()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus Tahun Ajaran ini karena sudah memiliki data kelas.');
        }

        if ($tahunAjaran->pengajaran()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus Tahun Ajaran ini karena sudah memiliki data penugasan pengajaran.');
        }

        if ($tahunAjaran->is_aktif) {
            return back()->with('error', 'Tahun Ajaran yang sedang aktif tidak dapat dihapus. Aktifkan Tahun Ajaran lain terlebih dahulu.');
        }

        $tahunAjaran->delete();

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun Ajaran berhasil dihapus.');
    }
}
