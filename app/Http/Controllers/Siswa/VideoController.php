<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajaran;
use App\Models\VideoPembelajaran;
use App\Services\FileStorageService;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.video.index', [
                'kelas'                => null,
                'pengajaranList'       => collect(),
                'videoList'            => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $videoList = VideoPembelajaran::where('is_published', true)
            ->whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
                $q->where('kelas_id', $kelas->id)
                    ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id);
                if ($selectedPengajaranId) {
                    $q->where('id', $selectedPengajaranId);
                }
            })
            ->with(['pengajaran.mataPelajaran', 'pengajaran.guru', 'jadwalPertemuan'])
            ->orderBy('urutan')
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        return view('siswa.video.index', compact('kelas', 'pengajaranList', 'videoList', 'selectedPengajaranId'));
    }

    public function stream(VideoPembelajaran $video)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        $video->loadMissing('pengajaran');

        if (
            !$kelas
            || !$video->is_published
            || !$video->pengajaran
            || (int) $video->pengajaran->kelas_id !== (int) $kelas->id
            || (int) $video->pengajaran->tahun_ajaran_id !== (int) $kelas->tahun_ajaran_id
        ) {
            abort(403, 'Anda tidak memiliki hak akses untuk video pembelajaran ini.');
        }

        if ($video->source_type !== 'file') {
            abort(404, 'Video ini bukan berkas lokal.');
        }

        return FileStorageService::streamPrivateMp4($video->file_path);
    }
}
