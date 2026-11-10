<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\ForumDiskusi;
use App\Models\Pengajaran;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $topikList = ForumDiskusi::whereNull('parent_id')
            ->whereHas('pengajaran', function ($q) use ($guruId, $selectedPengajaranId) {
                $q->where('guru_id', $guruId);
                if ($selectedPengajaranId) {
                    $q->where('id', $selectedPengajaranId);
                }
            })
            ->with(['user', 'pengajaran.kelas', 'pengajaran.mataPelajaran'])
            ->withCount('replies')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('guru.forum.index', compact('topikList', 'pengajaranList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        return view('guru.forum.create', compact('pengajaranList', 'selectedPengajaranId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'judul'         => ['required', 'string', 'max:200'],
            'isi'           => ['required', 'string'],
        ], [
            'pengajaran_id.required' => 'Pilih rombel kelas & mata pelajaran.',
            'judul.required'         => 'Judul topik diskusi wajib diisi.',
            'isi.required'           => 'Isi topik diskusi wajib dituliskan.',
        ]);

        $pengajaran = Pengajaran::findOrFail($request->pengajaran_id);
        if ($pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pengajaran ini.');
        }

        $topik = ForumDiskusi::create([
            'pengajaran_id' => $pengajaran->id,
            'user_id'       => auth()->id(),
            'parent_id'     => null,
            'judul'         => $request->judul,
            'isi'           => $request->isi,
        ]);

        return redirect()->route('guru.forum.show', $topik)
            ->with('success', 'Topik diskusi baru berhasil diterbitkan.');
    }

    public function show(ForumDiskusi $forum)
    {
        if ($forum->parent_id !== null) {
            return redirect()->route('guru.forum.show', $forum->parent_id);
        }

        if ($forum->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke forum ini.');
        }

        $forum->load(['user', 'pengajaran.kelas', 'pengajaran.mataPelajaran', 'replies.user']);

        return view('guru.forum.show', compact('forum'));
    }

    public function reply(Request $request, ForumDiskusi $forum)
    {
        if ($forum->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $request->validate([
            'isi' => ['required', 'string'],
        ], [
            'isi.required' => 'Balasan komentar tidak boleh kosong.',
        ]);

        ForumDiskusi::create([
            'pengajaran_id' => $forum->pengajaran_id,
            'user_id'       => auth()->id(),
            'parent_id'     => $forum->id,
            'judul'         => null,
            'isi'           => $request->isi,
        ]);

        $forum->touch();

        return back()->with('success', 'Balasan Anda berhasil dikirim.');
    }

    public function destroy(ForumDiskusi $forum)
    {
        if ($forum->pengajaran->guru_id !== auth()->id() && $forum->user_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak menghapus komentar/topik ini.');
        }

        $isTopik = $forum->isTopik();
        $parentId = $forum->parent_id;

        $forum->delete();

        if ($isTopik) {
            return redirect()->route('guru.forum.index')
                ->with('success', 'Topik diskusi beserta seluruh balasannya berhasil dihapus.');
        }

        return redirect()->route('guru.forum.show', $parentId)
            ->with('success', 'Komentar balasan berhasil dihapus.');
    }
}
