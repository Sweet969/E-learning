<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\ForumDiskusi;
use App\Models\Pengajaran;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.forum.index', [
                'kelas' => null,
                'pengajaranList' => collect(),
                'topikList' => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $topikList = ForumDiskusi::whereNull('parent_id')
            ->whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
                $q->where('kelas_id', $kelas->id);
                if ($selectedPengajaranId) {
                    $q->where('id', $selectedPengajaranId);
                }
            })
            ->with(['user', 'pengajaran.mataPelajaran', 'pengajaran.guru'])
            ->withCount('replies')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('siswa.forum.index', compact('kelas', 'pengajaranList', 'topikList', 'selectedPengajaranId'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return redirect()->route('siswa.forum.index')->with('error', 'Anda belum terdaftar di kelas aktif.');
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        return view('siswa.forum.create', compact('pengajaranList', 'selectedPengajaranId'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            abort(403, 'Anda belum terdaftar di kelas aktif.');
        }

        $request->validate([
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'judul'         => ['required', 'string', 'max:200'],
            'isi'           => ['required', 'string'],
        ]);

        $pengajaran = Pengajaran::findOrFail($request->pengajaran_id);
        if ($pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas ini.');
        }

        $topik = ForumDiskusi::create([
            'pengajaran_id' => $pengajaran->id,
            'user_id'       => $user->id,
            'parent_id'     => null,
            'judul'         => $request->judul,
            'isi'           => $request->isi,
        ]);

        return redirect()->route('siswa.forum.show', $topik)
            ->with('success', 'Pertanyaan / topik diskusi Anda berhasil dikirim.');
    }

    public function show(ForumDiskusi $forum)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if ($forum->parent_id !== null) {
            return redirect()->route('siswa.forum.show', $forum->parent_id);
        }

        if (!$kelas || $forum->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Akses forum ditolak.');
        }

        $forum->load(['user', 'pengajaran.mataPelajaran', 'pengajaran.guru', 'replies.user']);

        return view('siswa.forum.show', compact('forum'));
    }

    public function reply(Request $request, ForumDiskusi $forum)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $forum->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Akses forum ditolak.');
        }

        $request->validate([
            'isi' => ['required', 'string'],
        ], [
            'isi.required' => 'Tuliskan komentar atau balasan Anda.',
        ]);

        ForumDiskusi::create([
            'pengajaran_id' => $forum->pengajaran_id,
            'user_id'       => $user->id,
            'parent_id'     => $forum->id,
            'judul'         => null,
            'isi'           => $request->isi,
        ]);

        $forum->touch();

        return back()->with('success', 'Tanggapan Anda berhasil dikirim.');
    }

    public function destroy(ForumDiskusi $forum)
    {
        $user = auth()->user();

        // Siswa hanya boleh menghapus postingan miliknya sendiri
        if ($forum->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat menghapus postingan milik Anda sendiri.');
        }

        $isTopik = $forum->isTopik();
        $parentId = $forum->parent_id;

        $forum->delete();

        if ($isTopik) {
            return redirect()->route('siswa.forum.index')
                ->with('success', 'Topik diskusi berhasil dihapus.');
        }

        return redirect()->route('siswa.forum.show', $parentId)
            ->with('success', 'Komentar Anda berhasil dihapus.');
    }
}
